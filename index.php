<?php
require __DIR__ . '/includes/functions.php';
$cfg = config();
$servicos = db()->query('SELECT * FROM servicos WHERE ativo = 1 ORDER BY ordem, nome')->fetchAll();
$barbeiros = db()->query('SELECT * FROM barbeiros WHERE ativo = 1 ORDER BY nome')->fetchAll();
$destaques = db()->query('SELECT d.*, b.nome barbeiro_nome FROM destaques d LEFT JOIN barbeiros b ON b.id=d.barbeiro_id
    WHERE d.ativo = 1 ORDER BY d.criado_em DESC, d.id DESC LIMIT 10')->fetchAll();
$titulo = $cfg['nome'] . ' | Agende seu horário';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/nav.php';
?>

<!-- HERO -->
<section class="relative min-h-[92vh] flex items-center pt-16">
    <div class="absolute inset-0">
        <img src="<?= e($cfg['foto_hero']) ?>" alt="" class="w-full h-full object-cover opacity-30">
        <div class="absolute inset-0 bg-gradient-to-t from-fundo via-fundo/70 to-fundo/30"></div>
    </div>
    <div class="relative max-w-6xl mx-auto px-4 w-full">
        <div class="h-2 w-24 listra mb-6 rounded"></div>
        <h1 class="font-titulo text-6xl sm:text-7xl md:text-8xl text-white leading-none tracking-wide">
            <?= e($cfg['nome']) ?>
        </h1>
        <p class="mt-4 text-lg md:text-xl text-neutral-300 max-w-xl"><?= e($cfg['slogan']) ?></p>
        <div class="mt-8 flex flex-col sm:flex-row gap-3">
            <a href="agendar.php" class="bg-ouro text-black font-semibold px-8 py-4 rounded-full text-center hover:brightness-110 transition">
                Agendar meu horário
            </a>
            <a href="#servicos" class="border border-white/20 px-8 py-4 rounded-full text-center hover:border-ouro hover:text-ouro transition">
                Ver serviços e preços
            </a>
        </div>
        <p class="mt-6 text-sm text-neutral-400">Agendamento em menos de 1 minuto • Lembrete no WhatsApp</p>
    </div>
</section>

<!-- SERVIÇOS -->
<section id="servicos" class="max-w-6xl mx-auto px-4 py-20">
    <p class="text-ouro uppercase tracking-[0.3em] text-xs font-semibold">Tabela</p>
    <h2 class="font-titulo text-5xl text-white mt-2">Serviços</h2>
    <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($servicos as $s): ?>
            <a href="agendar.php?servico=<?= $s['id'] ?>" class="group bg-card border border-white/5 rounded-2xl p-6 hover:border-ouro/60 transition">
                <div class="flex items-start justify-between gap-4">
                    <h3 class="text-xl font-semibold text-white"><?= e($s['nome']) ?></h3>
                    <span class="text-ouro font-bold whitespace-nowrap"><?= dinheiro($s['preco']) ?></span>
                </div>
                <p class="mt-2 text-sm text-neutral-400"><?= e($s['descricao']) ?></p>
                <div class="mt-4 flex items-center justify-between text-sm">
                    <span class="text-neutral-500">⏱ <?= (int)$s['duracao'] ?> min</span>
                    <span class="text-ouro opacity-0 group-hover:opacity-100 transition">Agendar →</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<?php if ($destaques): ?>
<!-- DESTAQUES: antes e depois -->
<section id="destaques" class="max-w-6xl mx-auto px-4 pb-20">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-ouro uppercase tracking-[0.3em] text-xs font-semibold">Destaques</p>
            <h2 class="font-titulo text-5xl text-white mt-2">Antes e depois</h2>
            <p class="mt-2 text-neutral-400">Arraste a linha sobre a foto para comparar.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="destaques.php" class="text-ouro hover:underline mr-2">Ver todos →</a>
            <button type="button" data-carrossel-ant aria-label="Anterior"
                class="w-11 h-11 rounded-full border border-white/15 hover:border-ouro hover:text-ouro text-xl leading-none disabled:opacity-30 disabled:hover:border-white/15 disabled:hover:text-inherit">‹</button>
            <button type="button" data-carrossel-prox aria-label="Próximo"
                class="w-11 h-11 rounded-full border border-white/15 hover:border-ouro hover:text-ouro text-xl leading-none disabled:opacity-30 disabled:hover:border-white/15 disabled:hover:text-inherit">›</button>
        </div>
    </div>
    <!-- Carrossel: anda pelas setas/bolinhas (arrastar na foto compara o antes e depois) -->
    <div data-carrossel class="mt-10 overflow-hidden">
        <div data-carrossel-trilho class="flex gap-6 transition-transform duration-500 ease-out">
            <?php $classeCartao = 'shrink-0 w-full sm:w-[calc((100%-1.5rem)/2)] lg:w-[calc((100%-3rem)/3)]'; ?>
            <?php foreach ($destaques as $d) include __DIR__ . '/includes/comparador.php'; ?>
            <?php unset($classeCartao); ?>
        </div>
    </div>
    <div data-carrossel-pontos class="mt-6 flex justify-center gap-2"></div>
</section>
<script src="assets/comparador.js" defer></script>
<script src="assets/carrossel.js" defer></script>
<?php endif; ?>

<!-- EQUIPE -->
<section id="equipe" class="bg-card/50 border-y border-white/5">
    <div class="max-w-6xl mx-auto px-4 py-20">
        <p class="text-ouro uppercase tracking-[0.3em] text-xs font-semibold">Profissionais</p>
        <h2 class="font-titulo text-5xl text-white mt-2">Nossa equipe</h2>
        <div class="mt-10 grid gap-6 grid-cols-2 md:grid-cols-4">
            <?php foreach ($barbeiros as $b): ?>
                <div class="text-center">
                    <div class="aspect-square rounded-2xl overflow-hidden bg-fundo border border-white/5 flex items-center justify-center">
                        <?php if ($b['foto']): ?>
                            <img src="<?= e($b['foto']) ?>" alt="<?= e($b['nome']) ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <span class="font-titulo text-6xl text-ouro"><?= e(mb_substr($b['nome'], 0, 1)) ?></span>
                        <?php endif; ?>
                    </div>
                    <h3 class="mt-3 font-semibold text-white"><?= e($b['nome']) ?></h3>
                    <p class="text-sm text-neutral-400"><?= e($b['especialidade']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- CONTATO -->
<section id="contato" class="max-w-6xl mx-auto px-4 py-20 grid gap-10 md:grid-cols-2">
    <div>
        <p class="text-ouro uppercase tracking-[0.3em] text-xs font-semibold">Visite</p>
        <h2 class="font-titulo text-5xl text-white mt-2">Onde estamos</h2>
        <p class="mt-6 text-neutral-300"> <?= e($cfg['endereco']) ?></p>
        <ul class="mt-6 space-y-2">
            <?php foreach ($cfg['horario_texto'] as $dia => $hora): ?>
                <li class="flex justify-between border-b border-white/5 pb-2">
                    <span><?= e($dia) ?></span><span class="text-neutral-400"><?= e($hora) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="<?= e(link_whatsapp($cfg['whatsapp'])) ?>" target="_blank" class="bg-[#25D366] text-black font-semibold px-6 py-3 rounded-full">WhatsApp</a>
            <a href="https://instagram.com/<?= e($cfg['instagram']) ?>" target="_blank" class="border border-white/20 px-6 py-3 rounded-full hover:border-ouro">@<?= e($cfg['instagram']) ?></a>
        </div>
    </div>
    <div class="rounded-2xl overflow-hidden border border-white/5 min-h-[320px]">
        <iframe class="w-full h-full min-h-[320px] grayscale invert-[.9]" loading="lazy"
            src="https://www.google.com/maps?q=<?= rawurlencode($cfg['endereco']) ?>&output=embed"></iframe>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
