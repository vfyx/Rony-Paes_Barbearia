    </main>
</div>

<!-- Navegação inferior no celular: o dia a dia + "Mais" -->
<?php $noMais = !in_array($pagina, $menuCelular, true); ?>
<nav class="md:hidden fixed bottom-0 inset-x-0 bg-card border-t border-white/5 grid grid-cols-4 z-40 pb-[env(safe-area-inset-bottom)]">
    <?php foreach ($menuCelular as $k): [$rotulo, $icone] = $menu[$k]; ?>
        <a href="<?= $k ?>.php" class="relative flex flex-col items-center gap-0.5 py-2.5 text-xs <?= $pagina === $k ? 'text-ouro' : 'text-neutral-400' ?>">
            <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="<?= $icone ?>"/></svg><?= $rotulo ?>
            <?php if ($k === 'index') echo $badge('absolute top-1 left-1/2 ml-2'); ?>
        </a>
    <?php endforeach; ?>
    <button type="button" data-abrir-mais aria-expanded="false" aria-controls="menuMais"
        class="flex flex-col items-center gap-0.5 py-2.5 text-xs <?= $noMais ? 'text-ouro' : 'text-neutral-400' ?>">
        <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="M5 10a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg>Mais
    </button>
</nav>
<div id="menuMais" class="md:hidden fixed inset-0 z-50 hidden" role="dialog" aria-label="Mais opções">
    <div data-fechar-mais class="absolute inset-0 bg-black/60"></div>
    <div class="absolute bottom-0 inset-x-0 bg-card border-t border-white/10 rounded-t-2xl p-4 pb-[calc(1rem+env(safe-area-inset-bottom))]">
        <div class="mx-auto mb-4 h-1 w-10 rounded-full bg-white/20"></div>
        <div class="grid grid-cols-2 gap-2">
            <?php foreach ($menu as $k => [$rotulo, $icone]): if (in_array($k, $menuCelular, true)) continue; ?>
                <a href="<?= $k ?>.php" class="flex items-center gap-3 rounded-xl px-4 py-3 <?= $pagina === $k ? 'bg-ouro text-black font-semibold' : 'bg-fundo border border-white/5' ?>">
                    <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="<?= $icone ?>"/></svg><?= $rotulo ?>
                </a>
            <?php endforeach; ?>
            <a href="../index.php" class="flex items-center gap-3 rounded-xl px-4 py-3 bg-fundo border border-white/5">🌐 Ver o site</a>
            <a href="logout.php" class="flex items-center gap-3 rounded-xl px-4 py-3 bg-fundo border border-white/5 text-neutral-400">↩ Sair</a>
        </div>
    </div>
</div>

<!-- Avisos de agendamento novo -->
<div id="avisos" class="fixed z-[60] top-4 right-4 left-4 sm:left-auto sm:w-96 space-y-2 pointer-events-none" aria-live="polite"></div>
<script>window.PAINEL_CSRF = <?= json_encode(csrf_token()) ?>;</script>
<script src="../assets/painel.js"></script>
</body>
</html>
