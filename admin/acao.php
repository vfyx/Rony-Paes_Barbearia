<?php
/** Ações sobre agendamentos: confirmar, recusar, concluir, falta, cancelar, reabrir, lembrete. */
require __DIR__ . '/../includes/functions.php';
exigir_admin();

$acao = $_POST['acao'] ?? $_GET['acao'] ?? '';
$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
$voltar = $_POST['voltar'] ?? 'agenda.php';
if (!preg_match('#^/(?![/\\\\])[^\s]*$#', $voltar) && !preg_match('#^[a-z]+\.php#', $voltar)) $voltar = 'agenda.php';

$pdo = db();

if ($acao === 'lembrete') {
    if (!hash_equals(csrf_token(), (string)($_GET['csrf'] ?? ''))) exit('Sessão expirada.');
    $st = $pdo->prepare('SELECT a.*, c.nome cliente_nome, c.telefone, s.nome servico_nome, b.nome barbeiro_nome
        FROM agendamentos a JOIN clientes c ON c.id=a.cliente_id JOIN servicos s ON s.id=a.servico_id JOIN barbeiros b ON b.id=a.barbeiro_id
        WHERE a.id = ?');
    $st->execute([$id]);
    $a = $st->fetch();
    if (!$a) exit('Agendamento não encontrado.');
    $pdo->prepare('UPDATE agendamentos SET lembrete_enviado = 1 WHERE id = ?')->execute([$id]);
    $msg = mensagem_lembrete($a);
    if (enviar_whatsapp($a['telefone'], $msg)) {
        echo '<script>alert("Lembrete enviado pela API!");window.close();</script>';
        exit;
    }
    header('Location: ' . link_whatsapp($a['telefone'], $msg)); // abre o WhatsApp com a mensagem pronta
    exit;
}

csrf_validar();

switch ($acao) {
    case 'concluir':
        $pg = in_array($_POST['pagamento'] ?? '', ['pix', 'cartao', 'dinheiro'], true) ? $_POST['pagamento'] : 'pix';
        $pdo->prepare("UPDATE agendamentos SET status='concluido', pagamento=?, confirmado=1 WHERE id=?")->execute([$pg, $id]);
        $_SESSION['flash'] = 'Atendimento concluído e lançado no caixa.';
        break;
    case 'falta':
        $pdo->prepare("UPDATE agendamentos SET status='falta', confirmado=1 WHERE id=?")->execute([$id]);
        $_SESSION['flash'] = 'Falta registrada.';
        break;
    case 'confirmar':
        $pdo->prepare("UPDATE agendamentos SET confirmado=1 WHERE id=? AND status='agendado'")->execute([$id]);
        $_SESSION['flash'] = 'Horário confirmado.';
        break;
    case 'recusar': // libera o horário para outros clientes
        $pdo->prepare("UPDATE agendamentos SET status='cancelado' WHERE id=? AND status='agendado'")->execute([$id]);
        $_SESSION['flash'] = 'Agendamento recusado. O horário voltou a ficar livre.';
        break;
    case 'cancelar':
        $pdo->prepare("UPDATE agendamentos SET status='cancelado' WHERE id=?")->execute([$id]);
        $_SESSION['flash'] = 'Agendamento cancelado.';
        break;
    case 'reabrir':
        $pdo->prepare("UPDATE agendamentos SET status='agendado', pagamento=NULL WHERE id=?")->execute([$id]);
        $_SESSION['flash'] = 'Agendamento reaberto.';
        break;
    case 'novo': // encaixe manual pelo painel
        $nome = trim($_POST['nome'] ?? '');
        $tel = normalizar_telefone($_POST['telefone'] ?? '');
        $servicoId = (int)($_POST['servico'] ?? 0);
        $barbeiroId = (int)($_POST['barbeiro'] ?? 0);
        $inicio = ($_POST['data'] ?? '') . ' ' . ($_POST['hora'] ?? '') . ':00';
        $sv = $pdo->prepare('SELECT * FROM servicos WHERE id=?');
        $sv->execute([$servicoId]);
        $s = $sv->fetch();
        if (!$nome || strlen($tel) < 12 || !$s || !$barbeiroId || strtotime($inicio) === false) {
            $_SESSION['flash'] = 'Preencha todos os campos do encaixe.';
            break;
        }
        $c = $pdo->prepare('SELECT id FROM clientes WHERE telefone=?');
        $c->execute([$tel]);
        $cid = $c->fetchColumn();
        if (!$cid) {
            $pdo->prepare('INSERT INTO clientes (nome, telefone) VALUES (?,?)')->execute([$nome, $tel]);
            $cid = $pdo->lastInsertId();
        }
        $fim = date('Y-m-d H:i:s', strtotime($inicio) + $s['duracao'] * 60);
        // Encaixe feito pelo próprio painel já entra confirmado.
        $pdo->prepare('INSERT INTO agendamentos (cliente_id, barbeiro_id, servico_id, inicio, fim, preco, token, confirmado) VALUES (?,?,?,?,?,?,?,1)')
            ->execute([$cid, $barbeiroId, $servicoId, $inicio, $fim, $s['preco'], bin2hex(random_bytes(12))]);
        $id = (int)$pdo->lastInsertId();
        $_SESSION['flash'] = 'Encaixe adicionado.';
        break;
}

// Mantém o Google Agenda do barbeiro igual ao agendamento (cria, atualiza ou apaga o evento)
if ($id) google_sincronizar($id);

header('Location: ' . $voltar);
