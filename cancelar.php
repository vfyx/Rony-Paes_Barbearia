<?php
require __DIR__ . '/includes/functions.php';
$cfg = config();
$token = (string)($_GET['t'] ?? $_POST['t'] ?? '');

$st = db()->prepare("SELECT a.*, s.nome servico_nome, b.nome barbeiro_nome, c.nome cliente_nome
    FROM agendamentos a JOIN servicos s ON s.id = a.servico_id
    JOIN barbeiros b ON b.id = a.barbeiro_id JOIN clientes c ON c.id = a.cliente_id
    WHERE a.token = ?");
$st->execute([$token]);
$ag = $st->fetch();

$msg = null;
if ($ag && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    if ($ag['status'] === 'agendado' && strtotime($ag['inicio']) > time()) {
        db()->prepare("UPDATE agendamentos SET status = 'cancelado' WHERE id = ?")->execute([$ag['id']]);
        google_sincronizar((int)$ag['id']); // tira da agenda do barbeiro
        $ag['status'] = 'cancelado';
        $msg = 'Horário cancelado. Esperamos você numa próxima!';
    }
}

$titulo = 'Meu agendamento | ' . $cfg['nome'];
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/nav.php';
?>
<main class="max-w-md mx-auto px-4 pt-28 pb-10">
    <?= titulo_secao('Agendamento', 'Meu agendamento', 'h1', false, 'text-5xl') ?>
    <?php if (!$ag): ?>
        <p class="mt-6 text-neutral-400">Agendamento não encontrado.</p>
    <?php else: ?>
        <div class="mt-6 bg-card border border-white/5 rounded-xl p-5 space-y-1 text-sm">
            <p><span class="text-neutral-500">Cliente:</span> <b class="text-white"><?= e($ag['cliente_nome']) ?></b></p>
            <p><span class="text-neutral-500">Serviço:</span> <b class="text-white"><?= e($ag['servico_nome']) ?></b></p>
            <p><span class="text-neutral-500">Barbeiro:</span> <b class="text-white"><?= e($ag['barbeiro_nome']) ?></b></p>
            <p><span class="text-neutral-500">Quando:</span> <b class="text-white"><?= data_br($ag['inicio']) ?></b></p>
            <p><span class="text-neutral-500">Status:</span> <b class="text-ouro"><?= e(ucfirst($ag['status'])) ?></b></p>
        </div>
        <?php if ($msg): ?><p class="mt-4 text-green-400"><?= e($msg) ?></p><?php endif; ?>
        <?php if ($ag['status'] === 'agendado' && strtotime($ag['inicio']) > time()): ?>
            <form method="post" class="mt-6" onsubmit="return confirm('Cancelar este horário?')">
                <?= csrf_campo() ?><input type="hidden" name="t" value="<?= e($token) ?>">
                <button class="w-full border border-red-500/50 text-red-400 py-3 rounded-full hover:bg-red-500/10">Cancelar horário</button>
            </form>
        <?php endif; ?>
        <a href="agendar.php" class="block mt-4 text-center bg-ouro text-black font-semibold py-3 rounded-full">Fazer novo agendamento</a>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
