<?php
require __DIR__ . '/../includes/functions.php';
exigir_admin();
$pdo = db();
$hora = fn($v) => preg_match('/^\d{2}:\d{2}$/', (string)$v) ? $v : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $id = (int)($_POST['id'] ?? 0);
    $acao = $_POST['acao'] ?? 'salvar';

    if ($acao === 'alternar') {
        $pdo->prepare('UPDATE barbeiros SET ativo = 1 - ativo WHERE id=?')->execute([$id]);
    } elseif ($acao === 'folga') {
        $data = $_POST['data'] ?? '';
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
            $pdo->prepare('INSERT INTO bloqueios (barbeiro_id, data, motivo) VALUES (?,?,?)')->execute([$id, $data, trim($_POST['motivo'] ?? '')]);
            $_SESSION['flash'] = 'Folga registrada. Esse dia não aparece mais no agendamento online.';
        }
    } elseif ($acao === 'remover_folga') {
        $pdo->prepare('DELETE FROM bloqueios WHERE id=?')->execute([(int)$_POST['bloqueio']]);
    } elseif ($acao === 'testar_google') {
        $st = $pdo->prepare('SELECT google_agenda_id FROM barbeiros WHERE id=?');
        $st->execute([$id]);
        $agendaId = (string)$st->fetchColumn();
        [$ok, $msg] = $agendaId === '' ? [false, 'Preencha e salve o ID da agenda Google primeiro.'] : google_testar_agenda($agendaId);
        $_SESSION['flash'] = ($ok ? '✅ ' : '⚠️ ') . $msg;
        if ($ok) {
            // Manda para o Google os próximos horários que já estavam marcados
            $fut = $pdo->prepare("SELECT id FROM agendamentos WHERE barbeiro_id=? AND status='agendado' AND inicio >= NOW()");
            $fut->execute([$id]);
            foreach ($fut->fetchAll(PDO::FETCH_COLUMN) as $agId) google_sincronizar((int)$agId);
        }
    } elseif ($acao === 'excluir') {
        // Barbeiro com agendamentos não é apagado, para não perder o histórico de faturamento e comissões.
        $st = $pdo->prepare('SELECT COUNT(*) FROM agendamentos WHERE barbeiro_id=?');
        $st->execute([$id]);
        if ((int)$st->fetchColumn() > 0) {
            $_SESSION['flash'] = 'Esse barbeiro tem agendamentos no histórico e não pode ser excluído. Use "Desativar" para tirá-lo do agendamento online.';
        } else {
            $st = $pdo->prepare('SELECT foto FROM barbeiros WHERE id=?');
            $st->execute([$id]);
            $fotoAntiga = (string)$st->fetchColumn();
            $pdo->prepare('DELETE FROM barbeiros WHERE id=?')->execute([$id]); // as folgas saem junto (ON DELETE CASCADE)
            if ($fotoAntiga !== '') apagar_imagem($fotoAntiga);
            $_SESSION['flash'] = 'Barbeiro excluído.';
        }
        header('Location: barbeiros.php');
        exit;
    } else {
        // Foto: mantém a atual, troca pela enviada ou remove
        $fotoAtual = '';
        if ($id) {
            $st = $pdo->prepare('SELECT foto FROM barbeiros WHERE id=?');
            $st->execute([$id]);
            $fotoAtual = (string)$st->fetchColumn();
        }
        $foto = $fotoAtual;
        if (($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $nova = salvar_imagem($_FILES['foto'], 'equipe');
            if (!$nova) {
                $_SESSION['flash'] = 'Foto inválida. Use JPG, PNG ou WEBP com até 8 MB.';
                header('Location: barbeiros.php' . ($id ? '?editar=' . $id : ''));
                exit;
            }
            $foto = $nova;
        } elseif (isset($_POST['remover_foto'])) {
            $foto = '';
        }

        $dias = array_map('intval', (array)($_POST['dias'] ?? []));
        $dados = [
            trim($_POST['nome'] ?? ''), $foto, trim($_POST['especialidade'] ?? ''),
            min(100, max(0, (float)($_POST['comissao'] ?? 50))), implode(',', $dias),
            $hora($_POST['inicio'] ?? '') ?? '09:00', $hora($_POST['fim'] ?? '') ?? '19:00',
            $hora($_POST['almoco_inicio'] ?? ''), $hora($_POST['almoco_fim'] ?? ''),
            trim($_POST['google_agenda_id'] ?? ''), (int)($_POST['ordem'] ?? 0),
        ];
        if ($dados[0] === '') { $_SESSION['flash'] = 'Informe o nome.'; header('Location: barbeiros.php'); exit; }
        if ($id) {
            $pdo->prepare('UPDATE barbeiros SET nome=?, foto=?, especialidade=?, comissao=?, dias=?, inicio=?, fim=?, almoco_inicio=?, almoco_fim=?, google_agenda_id=?, ordem=? WHERE id=?')
                ->execute([...$dados, $id]);
        } else {
            $pdo->prepare('INSERT INTO barbeiros (nome, foto, especialidade, comissao, dias, inicio, fim, almoco_inicio, almoco_fim, google_agenda_id, ordem) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                ->execute($dados);
        }
        if ($fotoAtual !== '' && $fotoAtual !== $foto) apagar_imagem($fotoAtual); // apaga a foto antiga
        $_SESSION['flash'] = 'Barbeiro salvo.';
    }
    header('Location: barbeiros.php' . ($id && $acao !== 'salvar' ? '?editar=' . $id : ''));
    exit;
}

$lista = $pdo->query('SELECT * FROM barbeiros ORDER BY ativo DESC, ordem, nome')->fetchAll();
$editar = null; $folgas = [];
if (isset($_GET['editar'])) {
    $st = $pdo->prepare('SELECT * FROM barbeiros WHERE id=?');
    $st->execute([(int)$_GET['editar']]);
    $editar = $st->fetch();
    $st = $pdo->prepare("SELECT * FROM bloqueios WHERE barbeiro_id=? AND data >= CURDATE() ORDER BY data");
    $st->execute([(int)$_GET['editar']]);
    $folgas = $st->fetchAll();
}
$diasSel = explode(',', $editar['dias'] ?? '1,2,3,4,5,6');
$campo = 'bg-fundo border border-white/10 rounded-lg px-3 py-2 w-full';
$titulo = 'Equipe';
$pagina = 'barbeiros';
require __DIR__ . '/_topo.php';
?>
<div class="grid gap-8 lg:grid-cols-3">
    <div class="space-y-6 h-fit">
        <form method="post" enctype="multipart/form-data" data-enviando class="bg-card border border-white/5 rounded-xl p-4 space-y-3">
            <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)($editar['id'] ?? 0) ?>">
            <h2 class="font-semibold text-white"><?= $editar ? 'Editar barbeiro' : 'Novo barbeiro' ?></h2>
            <!-- Foto: aparece no site num círculo com anel dourado -->
            <?php $fotoAtual = (string)($editar['foto'] ?? ''); ?>
            <div class="flex items-center gap-4">
                <label class="cursor-pointer shrink-0" title="Escolher foto">
                    <span class="relative block w-24 h-24 rounded-full border-2 border-ouro p-1">
                        <span class="block w-full h-full rounded-full overflow-hidden bg-fundo flex items-center justify-center">
                            <img id="prev-foto" src="<?= $fotoAtual ? e(foto_url($fotoAtual, '../')) : '' ?>" alt="" class="<?= $fotoAtual ? '' : 'hidden' ?> w-full h-full object-cover">
                            <span id="txt-foto" class="<?= $fotoAtual ? 'hidden' : '' ?> text-2xl">📷</span>
                        </span>
                    </span>
                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="sr-only foto-input" data-alvo="foto">
                </label>
                <div class="text-sm">
                    <p class="text-white">Foto do barbeiro</p>
                    <p class="text-xs text-neutral-500">Toque no círculo para <?= $fotoAtual ? 'trocar' : 'escolher' ?>. De preferência o rosto, de frente.</p>
                    <?php if ($fotoAtual): ?>
                        <label class="mt-1 inline-flex items-center gap-1 text-xs text-red-400"><input type="checkbox" name="remover_foto" class="accent-red-500"> remover foto</label>
                    <?php endif; ?>
                </div>
            </div>
            <input name="nome" placeholder="Nome" required value="<?= e($editar['nome'] ?? '') ?>" class="<?= $campo ?>">
            <input name="especialidade" placeholder="Especialidade (ex: degradê)" value="<?= e($editar['especialidade'] ?? '') ?>" class="<?= $campo ?>">
            <div class="grid grid-cols-2 gap-2">
                <label class="block text-xs text-neutral-500">Comissão (%)<input name="comissao" type="number" min="0" max="100" value="<?= e($editar['comissao'] ?? 50) ?>" class="<?= $campo ?> mt-1"></label>
                <label class="block text-xs text-neutral-500">Ordem no site<input name="ordem" type="number" value="<?= e($editar['ordem'] ?? 0) ?>" title="Menor aparece primeiro" class="<?= $campo ?> mt-1"></label>
            </div>
            <div>
                <p class="text-xs text-neutral-500 mb-1">Dias de trabalho</p>
                <div class="flex flex-wrap gap-2">
                    <?php foreach (dias_semana() as $n => $d): ?>
                        <label class="flex items-center gap-1 text-sm bg-fundo border border-white/10 rounded-lg px-2 py-1">
                            <input type="checkbox" name="dias[]" value="<?= $n ?>" <?= in_array((string)$n, $diasSel, true) ? 'checked' : '' ?> class="accent-ouro"><?= $d ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <label class="text-xs text-neutral-500">Entrada<input type="time" name="inicio" value="<?= e($editar['inicio'] ?? '09:00') ?>" class="<?= $campo ?> mt-1"></label>
                <label class="text-xs text-neutral-500">Saída<input type="time" name="fim" value="<?= e($editar['fim'] ?? '19:00') ?>" class="<?= $campo ?> mt-1"></label>
                <label class="text-xs text-neutral-500">Almoço início<input type="time" name="almoco_inicio" value="<?= e($editar['almoco_inicio'] ?? '12:00') ?>" class="<?= $campo ?> mt-1"></label>
                <label class="text-xs text-neutral-500">Almoço fim<input type="time" name="almoco_fim" value="<?= e($editar['almoco_fim'] ?? '13:00') ?>" class="<?= $campo ?> mt-1"></label>
            </div>
            <label class="block text-xs text-neutral-500">ID da agenda Google (geralmente o Gmail do barbeiro)
                <input name="google_agenda_id" placeholder="ex: rony@gmail.com" value="<?= e($editar['google_agenda_id'] ?? '') ?>" class="<?= $campo ?> mt-1">
            </label>
            <?php if (google_ativo()): ?>
                <p class="text-xs text-neutral-500">Compartilhe a agenda com <b class="text-neutral-300 break-all select-all"><?= e(google_email_servico()) ?></b>
                    com a permissão "Fazer alterações nos eventos".</p>
            <?php else: ?>
                <p class="text-xs text-neutral-500">Integração com o Google desligada. Veja o passo a passo em GOOGLE-AGENDA.md.</p>
            <?php endif; ?>
            <button data-botao-envio class="w-full bg-ouro text-black font-semibold py-2 rounded-lg disabled:opacity-50">Salvar</button>
            <?php if ($editar): ?><a href="barbeiros.php" class="block text-center text-sm text-neutral-500">Cancelar edição</a><?php endif; ?>
        </form>

        <?php if ($editar): ?>
            <div class="bg-card border border-white/5 rounded-xl p-4 space-y-3">
                <h2 class="font-semibold text-white">Folgas de <?= e($editar['nome']) ?></h2>
                <form method="post" class="flex gap-2">
                    <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $editar['id'] ?>"><input type="hidden" name="acao" value="folga">
                    <input type="date" name="data" required class="<?= $campo ?>">
                    <input name="motivo" placeholder="Motivo" class="<?= $campo ?>">
                    <button class="bg-ouro text-black px-3 rounded-lg font-semibold">+</button>
                </form>
                <?php foreach ($folgas as $f): ?>
                    <form method="post" class="flex justify-between items-center text-sm">
                        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $editar['id'] ?>"><input type="hidden" name="bloqueio" value="<?= $f['id'] ?>">
                        <span><?= data_br($f['data'], false) ?> <span class="text-neutral-500"><?= e($f['motivo']) ?></span></span>
                        <button name="acao" value="remover_folga" class="text-red-400">remover</button>
                    </form>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="lg:col-span-2 grid gap-3 sm:grid-cols-2 h-fit">
        <?php foreach ($lista as $b): ?>
            <div class="bg-card border border-white/5 rounded-xl p-4 <?= $b['ativo'] ? '' : 'opacity-50' ?>">
                <div class="flex items-center gap-3">
                    <span class="w-12 h-12 shrink-0 rounded-full border border-ouro p-0.5">
                        <span class="block w-full h-full rounded-full overflow-hidden bg-fundo flex items-center justify-center">
                            <?php if ($b['foto']): ?>
                                <img src="<?= e(foto_url($b['foto'], '../')) ?>" alt="" class="w-full h-full object-cover">
                            <?php else: ?>
                                <span class="font-script text-xl text-white"><?= e(mb_substr($b['nome'], 0, 1)) ?></span>
                            <?php endif; ?>
                        </span>
                    </span>
                    <p class="font-semibold text-white"><?= e($b['nome']) ?></p>
                </div>
                <p class="text-sm text-neutral-400"><?= e($b['inicio']) ?>–<?= e($b['fim']) ?> · comissão <?= (float)$b['comissao'] ?>%</p>
                <p class="text-xs text-neutral-500 mt-1">
                    <?= implode(' ', array_map(fn($d) => dias_semana()[(int)$d] ?? '', array_filter(explode(',', $b['dias']), 'strlen'))) ?>
                </p>
                <?php if ($b['google_agenda_id'] !== ''): ?>
                    <form method="post" class="mt-2 flex items-center gap-2 text-xs text-neutral-500">
                        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $b['id'] ?>">
                        <span class="truncate">📅 <?= e($b['google_agenda_id']) ?></span>
                        <button name="acao" value="testar_google" class="shrink-0 underline hover:text-ouro">testar</button>
                    </form>
                <?php endif; ?>
                <div class="flex gap-2 mt-3">
                    <a href="?editar=<?= $b['id'] ?>" class="text-sm px-3 py-2 border border-white/10 rounded-lg hover:border-ouro">Editar / folgas</a>
                    <form method="post"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= $b['id'] ?>">
                        <button name="acao" value="alternar" class="text-sm px-3 py-2 border border-white/10 rounded-lg"><?= $b['ativo'] ? 'Desativar' : 'Ativar' ?></button>
                    </form>
                    <form method="post" onsubmit="return confirm('Excluir <?= e(addslashes($b['nome'])) ?>? Essa ação não pode ser desfeita.')"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= $b['id'] ?>">
                        <button name="acao" value="excluir" class="text-sm px-3 py-2 border border-red-500/30 text-red-400 rounded-lg hover:border-red-400">Excluir</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<script src="../assets/foto-upload.js"></script>
<?php require __DIR__ . '/_rodape.php'; ?>
