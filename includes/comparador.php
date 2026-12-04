<?php
/** Cartão "antes e depois" com controle deslizante. Espera $d (linha de destaques + barbeiro_nome). $classeCartao é opcional. */
?>
<figure class="bg-card border border-white/5 rounded-2xl overflow-hidden <?= $classeCartao ?? '' ?>">
    <div class="comparador relative aspect-[4/5] select-none overflow-hidden bg-fundo" style="--pos:50%">
        <img src="<?= e(foto_url($d['foto_depois'])) ?>" alt="Depois" loading="lazy" draggable="false" class="absolute inset-0 w-full h-full object-cover">
        <img src="<?= e(foto_url($d['foto_antes'])) ?>" alt="Antes" loading="lazy" draggable="false"
             class="absolute inset-0 w-full h-full object-cover" style="clip-path: inset(0 calc(100% - var(--pos)) 0 0)">
        <span class="absolute top-3 left-3 text-[11px] uppercase tracking-widest font-semibold bg-black/60 text-white px-2 py-1 rounded">Antes</span>
        <span class="absolute top-3 right-3 text-[11px] uppercase tracking-widest font-semibold bg-ouro text-black px-2 py-1 rounded">Depois</span>
        <div class="pointer-events-none absolute inset-y-0 w-0.5 bg-white/90 shadow" style="left: var(--pos)">
            <span class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white text-black shadow-lg flex items-center justify-center text-sm font-bold">⇆</span>
        </div>
        <input type="range" min="0" max="100" value="50" aria-label="Arraste para comparar antes e depois"
               class="absolute inset-0 w-full h-full opacity-0 cursor-ew-resize">
    </div>
    <?php if ($d['titulo'] || $d['barbeiro_nome']): ?>
        <figcaption class="p-4">
            <?php if ($d['titulo']): ?><p class="font-semibold text-white"><?= e($d['titulo']) ?></p><?php endif; ?>
            <?php if ($d['barbeiro_nome']): ?><p class="text-sm text-neutral-400">por <?= e($d['barbeiro_nome']) ?></p><?php endif; ?>
        </figcaption>
    <?php endif; ?>
</figure>
