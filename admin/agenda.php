<?php
require __DIR__ . '/../includes/functions.php';
$pdo = db();
$data = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['data'] ?? '') ? $_GET['data'] : date('Y-m-d');
$filtro = (int)($_GET['barbeiro'] ?? 0);
$barbeiros = $pdo->query('SELECT * FROM barbeiros WHERE ativo=1 ORDER BY ordem, nome')->fetchAll();
$servicos = $pdo->query('SELECT * FROM servicos WHERE ativo=1 ORDER BY ordem, nome')->fetchAll();

$sql = "SELECT a.*, c.nome cliente_nome, c.telefone, s.nome servico_nome, b.nome barbeiro_nome
    FROM agendamentos a JOIN clientes c ON c.id=a.cliente_id JOIN servicos s ON s.id=a.servico_id JOIN barbeiros b ON b.id=a.barbeiro_id
    WHERE date(a.inicio) = ?" . ($filtro ? ' AND a.barbeiro_id = ?' : '') . ' ORDER BY a.inicio';
$st = $pdo->prepare($sql);
$st->execute($filtro ? [$data, $filtro] : [$data]);
$lista = $st->fetchAll();

$ant = date('Y-m-d', strtotime("$data -1 day"));
$prox = date('Y-m-d', strtotime("$data +1 day"));
$q = fn($d) => '?data=' . $d . ($filtro ? '&barbeiro=' . $filtro : '');

$titulo = 'Agenda';
$pagina = 'agenda';
require __DIR__ . '/_topo.php';
?>
<div class="flex flex-wrap items-center gap-2 mb-6">
    <a href="<?= $q($ant) ?>" class="px-3 py-2 bg-card border border-white/10 rounded-lg">←</a>
    <form class="flex gap-2">
        <input type="date" name="data" value="<?= e($data) ?>" onchange="this.form.submit()" class="bg-card border border-white/10 rounded-lg px-3 py-2">
        <select name="barbeiro" onchange="this.form.submit()" class="bg-card border border-white/10 rounded-lg px-3 py-2">
            <option value="0">Todos</option>
            <?php foreach ($barbeiros as $b): ?>
                <option value="<?= $b['id'] ?>" <?= $filtro == $b['id'] ? 'selected' : '' ?>><?= e($b['nome']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <a href="<?= $q($prox) ?>" class="px-3 py-2 bg-card border border-white/10 rounded-lg">→</a>
    <a href="<?= $q(date('Y-m-d')) ?>" class="px-3 py-2 text-sm text-ouro">Hoje</a>
    <button onclick="document.getElementById('encaixe').classList.toggle('hidden')" class="ml-auto bg-ouro text-black font-semibold px-4 py-2 rounded-lg">+ Encaixe</button>
</div>

<form id="encaixe" method="post" action="acao.php" class="hidden mb-6 bg-card border border-ouro/30 rounded-xl p-4 grid gap-3 sm:grid-cols-3">
    <?= csrf_campo() ?><input type="hidden" name="acao" value="novo"><input type="hidden" name="voltar" value="<?= e($_SERVER['REQUEST_URI']) ?>">
    <input name="nome" placeholder="Nome do cliente" required class="bg-fundo border border-white/10 rounded-lg px-3 py-2">
    <input name="telefone" placeholder="WhatsApp com DDD" required class="bg-fundo border border-white/10 rounded-lg px-3 py-2">
    <select name="servico" class="bg-fundo border border-white/10 rounded-lg px-3 py-2">
        <?php foreach ($servicos as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['nome']) ?> (<?= $s['duracao'] ?>min)</option><?php endforeach; ?>
    </select>
    <select name="barbeiro" class="bg-fundo border border-white/10 rounded-lg px-3 py-2">
        <?php foreach ($barbeiros as $b): ?><option value="<?= $b['id'] ?>" <?= $filtro == $b['id'] ? 'selected' : '' ?>><?= e($b['nome']) ?></option><?php endforeach; ?>
    </select>
    <input type="date" name="data" value="<?= e($data) ?>" required class="bg-fundo border border-white/10 rounded-lg px-3 py-2">
    <input type="time" name="hora" required class="bg-fundo border border-white/10 rounded-lg px-3 py-2">
    <button class="sm:col-span-3 bg-ouro text-black font-semibold py-2 rounded-lg">Salvar encaixe</button>
</form>

<h2 class="text-lg text-white font-semibold mb-3"><?= dias_semana()[(int)date('w', strtotime($data))] ?>, <?= data_br($data, false) ?> · <?= count($lista) ?> agendamento(s)</h2>
<div class="space-y-3">
    <?php if (!$lista): ?><p class="text-neutral-500 text-sm">Nada marcado.</p><?php endif; ?>
    <?php foreach ($lista as $a) include __DIR__ . '/_agendamento.php'; ?>
</div>
<?php require __DIR__ . '/_rodape.php'; ?>
