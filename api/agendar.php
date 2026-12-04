<?php
/**
 * POST /api/agendar.php  (JSON)
 * { servico, barbeiro (0 = qualquer), data, hora, nome, telefone, csrf }
 */
require __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_resposta(['erro' => 'Método não permitido'], 405);

$in = json_decode(file_get_contents('php://input'), true) ?: [];
if (!hash_equals(csrf_token(), (string)($in['csrf'] ?? ''))) {
    json_resposta(['erro' => 'Sessão expirada, recarregue a página.'], 419);
}

$servicoId = (int)($in['servico'] ?? 0);
$barbeiroId = (int)($in['barbeiro'] ?? 0);
$data = (string)($in['data'] ?? '');
$hora = (string)($in['hora'] ?? '');
$nome = trim((string)($in['nome'] ?? ''));
$telefone = normalizar_telefone((string)($in['telefone'] ?? ''));

if (mb_strlen($nome) < 2 || mb_strlen($nome) > 80) json_resposta(['erro' => 'Informe seu nome.'], 422);
if (strlen($telefone) < 12 || strlen($telefone) > 13) json_resposta(['erro' => 'Informe um WhatsApp válido com DDD.'], 422);
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) || !preg_match('/^\d{2}:\d{2}$/', $hora)) {
    json_resposta(['erro' => 'Data ou horário inválido.'], 422);
}

$pdo = db();
$sv = $pdo->prepare('SELECT * FROM servicos WHERE id = ? AND ativo = 1');
$sv->execute([$servicoId]);
$servico = $sv->fetch();
if (!$servico) json_resposta(['erro' => 'Serviço não encontrado.'], 404);

// Evita que o mesmo cliente acumule muitos horários futuros
$pdo->beginTransaction();
try {
    $candidatos = $barbeiroId
        ? [$barbeiroId]
        : $pdo->query('SELECT id FROM barbeiros WHERE ativo = 1 ORDER BY RAND()')->fetchAll(PDO::FETCH_COLUMN);

    // Trava os barbeiros envolvidos até o fim da transação: dois clientes
    // tentando o mesmo horário ao mesmo tempo entram em fila, e o segundo recebe "horário ocupado".
    if ($candidatos) {
        $marcas = implode(',', array_fill(0, count($candidatos), '?'));
        $pdo->prepare("SELECT id FROM barbeiros WHERE id IN ($marcas) ORDER BY id FOR UPDATE")->execute($candidatos);
    }

    $escolhido = null;
    foreach ($candidatos as $id) {
        if (in_array($hora, horarios_livres((int)$id, $servicoId, $data), true)) { $escolhido = (int)$id; break; }
    }
    if (!$escolhido) {
        $pdo->rollBack();
        json_resposta(['erro' => 'Esse horário acabou de ser ocupado. Escolha outro.'], 409);
    }

    // Cliente (cria ou atualiza o nome)
    $c = $pdo->prepare('SELECT id FROM clientes WHERE telefone = ?');
    $c->execute([$telefone]);
    $clienteId = $c->fetchColumn();
    if ($clienteId) {
        $pdo->prepare('UPDATE clientes SET nome = ? WHERE id = ?')->execute([$nome, $clienteId]);
        $q = $pdo->prepare("SELECT COUNT(*) FROM agendamentos WHERE cliente_id = ? AND status = 'agendado' AND inicio >= NOW()");
        $q->execute([$clienteId]);
        if ($q->fetchColumn() >= 3) {
            $pdo->rollBack();
            json_resposta(['erro' => 'Você já tem 3 horários marcados. Fale com a barbearia pelo WhatsApp.'], 422);
        }
    } else {
        $pdo->prepare('INSERT INTO clientes (nome, telefone) VALUES (?, ?)')->execute([$nome, $telefone]);
        $clienteId = $pdo->lastInsertId();
    }

    $inicio = "$data $hora:00";
    $fim = date('Y-m-d H:i:s', strtotime($inicio) + $servico['duracao'] * 60);
    $token = bin2hex(random_bytes(12));

    $pdo->prepare('INSERT INTO agendamentos (cliente_id, barbeiro_id, servico_id, inicio, fim, preco, token) VALUES (?,?,?,?,?,?,?)')
        ->execute([$clienteId, $escolhido, $servicoId, $inicio, $fim, $servico['preco'], $token]);
    $agendamentoId = (int)$pdo->lastInsertId();
    $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_resposta(['erro' => 'Não foi possível agendar agora. Tente novamente.'], 500);
}

google_sincronizar($agendamentoId); // cria o evento na agenda do barbeiro

$bn = $pdo->prepare('SELECT nome FROM barbeiros WHERE id = ?');
$bn->execute([$escolhido]);
$barbeiroNome = $bn->fetchColumn();

// Confirmação automática se a API estiver ativa
$dados = ['cliente_nome' => $nome, 'servico_nome' => $servico['nome'], 'barbeiro_nome' => $barbeiroNome, 'inicio' => $inicio, 'token' => $token];
enviar_whatsapp($telefone, "✅ Agendamento confirmado!\n\n" . mensagem_lembrete($dados));

// Avisa o dono no WhatsApp (se ligado em Painel > Minha conta e a API estiver ativa)
$telDono = ajuste('whatsapp_avisos') ?? (string)config('whatsapp');
if (ajuste('avisar_whatsapp', '1') === '1' && strlen(so_digitos($telDono)) >= 12) {
    enviar_whatsapp($telDono, "💈 Novo agendamento pelo site!\n\n"
        . "👤 {$nome} (" . formatar_telefone($telefone) . ")\n"
        . "✂️ {$servico['nome']} com {$barbeiroNome}\n"
        . "📅 " . data_br($inicio) . "\n\n"
        . "Confirme no painel: " . url_base() . "/admin/");
}

json_resposta([
    'ok' => true,
    'token' => $token,
    'servico' => $servico['nome'],
    'barbeiro' => $barbeiroNome,
    'quando' => data_br($inicio),
    'preco' => dinheiro($servico['preco']),
    'inicio_iso' => date('Ymd\THis', strtotime($inicio)),
    'fim_iso' => date('Ymd\THis', strtotime($fim)),
]);
