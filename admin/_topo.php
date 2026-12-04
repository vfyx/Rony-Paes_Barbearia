<?php
/** Layout do painel. Defina $titulo e $pagina antes de incluir. */
exigir_admin();
$pagina = $pagina ?? '';
$menu = [
    'index'     => ['Painel', 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z'],
    'agenda'    => ['Agenda', 'M7 2v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2H7zm-2 8h14v10H5V10z'],
    'clientes'  => ['Clientes', 'M16 11a4 4 0 1 0-4-4 4 4 0 0 0 4 4zm-8 0a3 3 0 1 0-3-3 3 3 0 0 0 3 3zm0 2c-2.7 0-8 1.3-8 4v3h8v-3c0-1 .4-2 1.2-2.8A11 11 0 0 0 8 13zm8 0c-2.7 0-8 1.3-8 4v3h16v-3c0-2.7-5.3-4-8-4z'],
    'servicos'  => ['Serviços', 'M9.6 6.6a3 3 0 1 0-1.2 1.6L11 11l-2.6 2.8a3 3 0 1 0 1.2 1.6L12 13l7 7h3v-1L9.6 6.6zM7 7a1 1 0 1 1 0-2 1 1 0 0 1 0 2zm0 12a1 1 0 1 1 0-2 1 1 0 0 1 0 2zM22 4h-3l-5 5 2 2 6-6V4z'],
    'destaques' => ['Destaques', 'M4 4h7v16H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1zm9 0h7a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-7V4zm2 11l2-2.5 1.5 2 1-1.2L21 16v1h-6v-2zM5 14l2-2.5 2 2.5v3H5v-3z'],
    'barbeiros' => ['Equipe', 'M12 12a5 5 0 1 0-5-5 5 5 0 0 0 5 5zm0 2c-3.3 0-10 1.7-10 5v3h20v-3c0-3.3-6.7-5-10-5z'],
];
require __DIR__ . '/../includes/header.php';
?>
<div class="md:flex min-h-screen">
    <aside class="hidden md:flex md:flex-col w-60 bg-card border-r border-white/5 p-4 fixed inset-y-0">
        <a href="../index.php" class="font-titulo text-2xl text-white tracking-wider px-2"><?= e(config('nome')) ?></a>
        <p class="px-2 text-xs text-ouro uppercase tracking-widest mb-6">Painel</p>
        <nav class="space-y-1 flex-1">
            <?php foreach ($menu as $k => [$rotulo, $icone]): ?>
                <a href="<?= $k ?>.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm <?= $pagina === $k ? 'bg-ouro text-black font-semibold' : 'hover:bg-white/5' ?>">
                    <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="<?= $icone ?>"/></svg><?= $rotulo ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <a href="logout.php" class="text-sm text-neutral-500 hover:text-white px-3">Sair</a>
    </aside>

    <main class="flex-1 md:ml-60 p-4 md:p-8 pb-24 md:pb-8">
        <div class="flex items-center justify-between mb-6">
            <h1 class="font-titulo text-4xl text-white"><?= e($titulo) ?></h1>
            <a href="logout.php" class="md:hidden text-sm text-neutral-500">Sair</a>
        </div>
        <?php if (!empty($_SESSION['flash'])): ?>
            <div class="mb-6 bg-ouro/10 border border-ouro/40 text-ouro rounded-xl px-4 py-3 text-sm"><?= e($_SESSION['flash']) ?></div>
            <?php unset($_SESSION['flash']); ?>
        <?php endif; ?>
