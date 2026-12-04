<?php
$cfg = config();
$temLogo = $cfg['logo'] && is_file(__DIR__ . '/../' . $cfg['logo']);
// Versão recortada (sem a borda preta) fica maior e mais legível no topo
if ($temLogo && is_file(__DIR__ . '/../assets/logo-topo.png')) $cfg['logo'] = 'assets/logo-topo.png';
?>
<header class="fixed top-0 inset-x-0 z-40 bg-fundo/80 backdrop-blur border-b border-white/5">
    <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between">
        <a href="index.php" class="flex items-center gap-2" aria-label="<?= e($cfg['nome']) ?> — início">
            <?php if ($temLogo): ?>
                <img src="<?= e($cfg['logo']) ?>?v=<?= filemtime(__DIR__ . '/../' . $cfg['logo']) ?>" alt="<?= e($cfg['nome']) ?>"
                     class="h-14 w-14 rounded-full object-cover">
            <?php else: ?>
                <span class="font-titulo text-2xl tracking-wider text-white"><?= e($cfg['nome']) ?></span>
            <?php endif; ?>
        </a>
        <nav class="hidden md:flex items-center gap-8 text-sm">
            <a href="index.php#servicos" class="hover:text-ouro transition">Serviços</a>
            <a href="destaques.php" class="hover:text-ouro transition">Destaques</a>
            <a href="index.php#equipe" class="hover:text-ouro transition">Equipe</a>
            <a href="index.php#contato" class="hover:text-ouro transition">Contato</a>
            <a href="agendar.php" class="bg-ouro text-black font-semibold px-5 py-2 rounded-full hover:brightness-110 transition">Agendar</a>
        </nav>
        <button id="menuBtn" class="md:hidden p-2" aria-label="Abrir menu">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
    </div>
    <div id="menuMobile" class="hidden md:hidden border-t border-white/5 bg-fundo">
        <a href="index.php#servicos" class="block px-4 py-3">Serviços</a>
        <a href="destaques.php" class="block px-4 py-3">Destaques (antes e depois)</a>
        <a href="index.php#equipe" class="block px-4 py-3">Equipe</a>
        <a href="index.php#contato" class="block px-4 py-3">Contato</a>
        <a href="agendar.php" class="block m-4 text-center bg-ouro text-black font-semibold px-5 py-3 rounded-full">Agendar horário</a>
    </div>
</header>
<script>
    document.getElementById('menuBtn').addEventListener('click', () =>
        document.getElementById('menuMobile').classList.toggle('hidden'));
    document.querySelectorAll('#menuMobile a').forEach(a =>
        a.addEventListener('click', () => document.getElementById('menuMobile').classList.add('hidden')));
</script>
