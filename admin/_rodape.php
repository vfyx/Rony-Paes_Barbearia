    </main>
</div>
<!-- Navegação inferior no celular -->
<nav class="md:hidden fixed bottom-0 inset-x-0 bg-card border-t border-white/5 grid grid-cols-6 z-40">
    <?php foreach ($menu as $k => [$rotulo, $icone]): ?>
        <a href="<?= $k ?>.php" class="flex flex-col items-center py-2 text-[11px] <?= $pagina === $k ? 'text-ouro' : 'text-neutral-500' ?>">
            <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="<?= $icone ?>"/></svg><?= $rotulo ?>
        </a>
    <?php endforeach; ?>
</nav>
</body>
</html>
