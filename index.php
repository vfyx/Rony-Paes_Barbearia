<?php
require __DIR__ . '/includes/functions.php';
$cfg = config();
$servicos = db()->query('SELECT * FROM servicos WHERE ativo = 1 ORDER BY ordem, nome')->fetchAll();
$barbeiros = db()->query('SELECT * FROM barbeiros WHERE ativo = 1 ORDER BY ordem, nome')->fetchAll();
$destaques = db()->query('SELECT d.*, b.nome barbeiro_nome FROM destaques d LEFT JOIN barbeiros b ON b.id=d.barbeiro_id
    WHERE d.ativo = 1 ORDER BY d.criado_em DESC, d.id DESC LIMIT 10')->fetchAll();
$titulo = $cfg['nome'] . ' | Agende seu horário';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/nav.php';
?>

<!-- HERO -->
<section class="relative min-h-[92vh] flex items-center pt-20">
    <div class="absolute inset-0">
        <?php
        // Foto do topo: a da barbearia (assets/barbearia.jpg) ou, enquanto não existir, uma genérica
        $hero = (string)$cfg['foto_hero'];
        if (!preg_match('#^https?://#', $hero)) {
            $hero = is_file(__DIR__ . '/' . $hero)
                ? $hero . '?v=' . filemtime(__DIR__ . '/' . $hero)
                : 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&fit=crop&w=1600&q=70';
        }
        ?>
        <img src="<?= e($hero) ?>" alt="" class="w-full h-full object-cover opacity-70">
        <!-- Escurece mais à esquerda (onde fica o texto) e embaixo (emenda com o resto da página) -->
        <div class="absolute inset-0 bg-gradient-to-r from-fundo via-fundo/75 to-fundo/20"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-fundo via-transparent to-fundo/40"></div>
    </div>
    <div class="relative max-w-6xl mx-auto px-4 w-full">
        <?php [$nomeScript, $nomeCaixa] = nome_partes(); $anos = (int)date('Y') - (int)($cfg['desde'] ?? date('Y')); ?>
        <?php if (!empty($cfg['desde'])): ?>
            <!-- Selo "Since 2012" do logo -->
            <div class="inline-flex items-center gap-3 rounded-full border border-ouro/40 bg-black/40 backdrop-blur px-4 py-2 mb-8">
                <span class="font-marca text-[11px] font-semibold uppercase tracking-[0.3em] text-white">Desde</span>
                <?= icone('poste', 'h-6 w-auto text-ouro') ?>
                <span class="font-marca text-[11px] font-semibold uppercase tracking-[0.3em] text-white"><?= (int)$cfg['desde'] ?></span>
                <?php if ($anos > 0): ?><span class="h-4 w-px bg-white/20"></span><span class="text-xs text-neutral-300"><?= $anos ?> anos de tradição</span><?php endif; ?>
            </div>
        <?php endif; ?>
        <!-- Nome no estilo do logo: manuscrito + "BARBEARIA" espaçado entre linhas douradas -->
        <h1 class="text-white leading-none" aria-label="<?= e($cfg['nome']) ?>">
            <span class="block font-script text-7xl sm:text-8xl md:text-9xl pb-2"><?= e($nomeScript) ?></span>
            <?php if ($nomeCaixa): ?>
                <span class="mt-3 flex items-center gap-4 max-w-md">
                    <span class="h-px flex-1 bg-ouro"></span>
                    <span class="font-marca text-lg sm:text-2xl font-semibold uppercase tracking-[0.55em] pl-[0.55em]"><?= e($nomeCaixa) ?></span>
                    <span class="h-px flex-1 bg-ouro"></span>
                </span>
            <?php endif; ?>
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
    <?= titulo_secao('Tabela', 'Serviços') ?>
    <?php
    // Muitos serviços: no computador aparecem 6, no celular 4; o resto abre no "Ver todos"
    $limiteServicos = 6; $limiteCelular = 4; $totalServicos = count($servicos);
    ?>
    <div id="gradeServicos" data-aberto="false" class="group/servicos mt-10 grid gap-3 sm:gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($servicos as $i => $s):
            $oculto = $i >= $limiteServicos ? 'group-data-[aberto=false]/servicos:hidden'
                : ($i >= $limiteCelular ? 'max-sm:group-data-[aberto=false]/servicos:hidden' : ''); ?>
            <a href="agendar.php?servico=<?= $s['id'] ?>" <?= $oculto ? 'data-servico-extra' : '' ?>
               class="<?= $oculto ?> group bg-card border border-white/5 rounded-2xl p-5 sm:p-6 hover:border-ouro/60 transition">
                <div class="flex items-start justify-between gap-4">
                    <h3 class="flex items-center gap-3 text-lg sm:text-xl font-semibold text-white">
                        <!-- Ícone do serviço num círculo dourado, como o anel do logo -->
                        <span class="w-11 h-11 shrink-0 rounded-full border border-ouro/50 text-ouro flex items-center justify-center
                                     transition duration-300 group-hover:bg-ouro group-hover:text-black group-hover:-rotate-6">
                            <?= icone_servico($s) ?>
                        </span>
                        <?= e($s['nome']) ?>
                    </h3>
                    <span class="text-ouro font-bold whitespace-nowrap"><?= dinheiro($s['preco']) ?></span>
                </div>
                <p class="mt-2 text-sm text-neutral-400"><?= e($s['descricao']) ?></p>
                <div class="mt-3 sm:mt-4 flex items-center justify-between text-sm">
                    <span class="text-neutral-500">⏱ <?= (int)$s['duracao'] ?> min</span>
                    <span class="text-ouro sm:opacity-0 sm:group-hover:opacity-100 transition">Agendar →</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
    <?php if ($totalServicos > $limiteCelular): ?>
        <!-- Botão "Ver todos": no computador só aparece com mais de 6 serviços -->
        <div class="mt-8 flex items-center gap-4 <?= $totalServicos > $limiteServicos ? '' : 'sm:hidden' ?>">
            <span class="h-px flex-1 bg-gradient-to-r from-transparent to-ouro/40"></span>
            <button type="button" id="verTodosServicos" aria-expanded="false" aria-controls="gradeServicos"
                class="inline-flex items-center gap-2 whitespace-nowrap rounded-full border border-ouro/50 px-5 sm:px-6 py-3 text-sm font-semibold text-ouro
                       transition hover:bg-ouro hover:text-black">
                <span data-rotulo>Ver todos os serviços</span>
                <svg viewBox="0 0 24 24" class="w-4 h-4 transition-transform duration-300" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <span class="h-px flex-1 bg-gradient-to-l from-transparent to-ouro/40"></span>
        </div>
        <script>
        (() => {
            const grade = document.getElementById('gradeServicos');
            const botao = document.getElementById('verTodosServicos');
            const rotulo = botao.querySelector('[data-rotulo]');
            const extras = [...grade.querySelectorAll('[data-servico-extra]')];
            // quantos estão escondidos nesta tela (o número muda entre celular e computador)
            const atualizarRotulo = () => {
                if (grade.dataset.aberto === 'true') { rotulo.textContent = 'Mostrar menos'; return; }
                const escondidos = extras.filter(el => getComputedStyle(el).display === 'none').length;
                rotulo.innerHTML = 'Ver todos os serviços' + (escondidos ? ` <span class="opacity-70">(+${escondidos})</span>` : '');
            };
            botao.addEventListener('click', () => {
                const antes = extras.filter(el => getComputedStyle(el).display === 'none');
                const abrir = grade.dataset.aberto !== 'true';
                grade.dataset.aberto = String(abrir);
                botao.setAttribute('aria-expanded', String(abrir));
                botao.querySelector('svg').classList.toggle('rotate-180', abrir);
                atualizarRotulo();
                if (abrir) antes.forEach((el, i) => el.animate([{ opacity: 0, transform: 'translateY(12px)' }, { opacity: 1, transform: 'none' }],
                                                               { duration: 400, delay: i * 60, easing: 'ease-out', fill: 'backwards' }));
                else document.getElementById('servicos').scrollIntoView({ behavior: 'smooth' });
            });
            window.addEventListener('resize', atualizarRotulo);
            atualizarRotulo();
        })();
        </script>
    <?php endif; ?>
</section>

<?php if ($destaques): ?>
<!-- DESTAQUES: antes e depois -->
<section id="destaques" class="max-w-6xl mx-auto px-4 pb-20">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <?= titulo_secao('Destaques', 'Antes e depois') ?>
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
        <?= titulo_secao('Profissionais', 'Nossa equipe') ?>
        <div class="mt-12 grid gap-8 grid-cols-2 md:grid-cols-4">
            <?php foreach ($barbeiros as $b): ?>
                <div class="group text-center">
                    <!-- Foto em círculo com anel dourado, como o logo -->
                    <div class="mx-auto w-full max-w-[200px] aspect-square rounded-full border-2 border-ouro p-1.5 transition-transform duration-500 group-hover:-rotate-3">
                        <div class="w-full h-full rounded-full overflow-hidden bg-fundo flex items-center justify-center">
                            <?php if ($b['foto']): ?>
                                <img src="<?= e($b['foto']) ?>" alt="<?= e($b['nome']) ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <span class="font-script text-6xl md:text-7xl text-white"><?= e(mb_substr($b['nome'], 0, 1)) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <h3 class="mt-4 font-script text-3xl text-white"><?= e($b['nome']) ?></h3>
                    <p class="text-sm text-neutral-400"><?= e($b['especialidade']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- CONTATO -->
<section id="contato" class="max-w-6xl mx-auto px-4 py-20 grid gap-10 md:grid-cols-2">
    <div>
        <?= titulo_secao('Visite', 'Onde estamos') ?>
        <p class="mt-6 text-neutral-300"> <?= e($cfg['endereco']) ?></p>
        <ul class="mt-6 space-y-2">
            <?php foreach ($cfg['horario_texto'] as $dia => $hora): ?>
                <li class="flex justify-between border-b border-white/5 pb-2">
                    <span><?= e($dia) ?></span><span class="text-neutral-400"><?= e($hora) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="<?= e(link_whatsapp($cfg['whatsapp'], (string)($cfg['whatsapp_mensagem'] ?? ''))) ?>" target="_blank" class="bg-[#25D366] text-black font-semibold px-6 py-3 rounded-full">WhatsApp</a>
            <a href="https://instagram.com/<?= e($cfg['instagram']) ?>" target="_blank" class="border border-white/20 px-6 py-3 rounded-full hover:border-ouro">@<?= e($cfg['instagram']) ?></a>
        </div>
    </div>
    <div class="rounded-2xl overflow-hidden border border-white/5 min-h-[320px]">
        <iframe class="w-full h-full min-h-[320px] grayscale invert-[.9]" loading="lazy"
            src="https://www.google.com/maps?q=<?= rawurlencode($cfg['endereco']) ?>&output=embed"></iframe>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
