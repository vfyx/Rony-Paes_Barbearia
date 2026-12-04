<?php
require __DIR__ . '/includes/functions.php';
$cfg = config();
$pdo = db();

$filtro = (int)($_GET['barbeiro'] ?? 0);
$sql = 'SELECT d.*, b.nome barbeiro_nome FROM destaques d LEFT JOIN barbeiros b ON b.id=d.barbeiro_id WHERE d.ativo=1';
$p = [];
if ($filtro) { $sql .= ' AND d.barbeiro_id=?'; $p[] = $filtro; }
$st = $pdo->prepare($sql . ' ORDER BY d.criado_em DESC, d.id DESC');
$st->execute($p);
$lista = $st->fetchAll();

// Barbeiros que têm fotos publicadas (para os botões de filtro)
$comFotos = $pdo->query('SELECT b.id, b.nome, COUNT(*) n FROM destaques d JOIN barbeiros b ON b.id=d.barbeiro_id
    WHERE d.ativo=1 GROUP BY b.id, b.nome ORDER BY b.nome')->fetchAll();

$titulo = 'Antes e depois | ' . $cfg['nome'];
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/nav.php';
?>
<main class="max-w-6xl mx-auto px-4 pt-28 pb-10">
    <p class="text-ouro uppercase tracking-[0.3em] text-xs font-semibold">Destaques</p>
    <h1 class="font-titulo text-5xl md:text-6xl text-white mt-2">Antes e depois</h1>
    <p class="mt-3 text-neutral-400 max-w-xl">Cortes reais feitos pela nossa equipe. Arraste a linha sobre a foto para comparar.</p>

    <?php if (count($comFotos) > 1): ?>
        <div class="mt-8 flex flex-wrap gap-2 text-sm">
            <a href="destaques.php" class="px-4 py-2 rounded-full border <?= !$filtro ? 'bg-ouro text-black border-ouro font-semibold' : 'border-white/15 hover:border-ouro' ?>">Todos</a>
            <?php foreach ($comFotos as $b): ?>
                <a href="?barbeiro=<?= $b['id'] ?>" class="px-4 py-2 rounded-full border <?= $filtro === (int)$b['id'] ? 'bg-ouro text-black border-ouro font-semibold' : 'border-white/15 hover:border-ouro' ?>">
                    <?= e($b['nome']) ?> <span class="opacity-60">(<?= (int)$b['n'] ?>)</span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!$lista): ?>
        <div class="mt-10 bg-card border border-white/5 rounded-2xl p-10 text-center">
            <p class="text-neutral-400">Em breve vamos mostrar aqui alguns dos nossos trabalhos.</p>
            <a href="https://instagram.com/<?= e($cfg['instagram']) ?>" target="_blank" rel="noopener" class="inline-block mt-4 text-ouro hover:underline">Enquanto isso, veja no Instagram @<?= e($cfg['instagram']) ?> →</a>
        </div>
    <?php else: ?>
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($lista as $d) include __DIR__ . '/includes/comparador.php'; ?>
        </div>
    <?php endif; ?>

    <div class="mt-14 bg-card border border-white/5 rounded-2xl p-8 text-center">
        <h2 class="font-titulo text-4xl text-white">Gostou? O próximo pode ser você.</h2>
        <a href="agendar.php" class="inline-block mt-5 bg-ouro text-black font-semibold px-8 py-4 rounded-full hover:brightness-110 transition">Agendar meu horário</a>
    </div>
</main>
<script src="assets/comparador.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
