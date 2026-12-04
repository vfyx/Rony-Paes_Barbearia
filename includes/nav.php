<?php
$cfg = config();
$temLogo = $cfg['logo'] && is_file(__DIR__ . '/../' . $cfg['logo']);
$paginaAtual = basename($_SERVER['SCRIPT_NAME'] ?? '');
$naInicial = $paginaAtual === 'index.php';
// Na página inicial o topo começa transparente sobre a foto e fica sólido ao rolar; nas outras já começa sólido
$base = $naInicial ? '' : 'index.php';

/** Link do topo com sublinhado dourado. $secao = id da seção da página inicial que "acende" o link. */
$link = function (string $href, string $rotulo, string $secao = '', bool $ativo = false): string {
    return '<a href="' . e($href) . '"' . ($secao ? ' data-secao="' . $secao . '"' : '') . ' data-ativo="' . ($ativo ? 'true' : 'false') . '"
        class="relative py-1 text-neutral-200 transition-colors hover:text-white
               after:absolute after:left-0 after:-bottom-1 after:h-0.5 after:w-full after:rounded-full after:bg-ouro
               after:origin-left after:scale-x-0 after:transition-transform after:duration-300 hover:after:scale-x-100
               data-[ativo=true]:text-ouro data-[ativo=true]:after:scale-x-100">' . e($rotulo) . '</a>';
};
?>
<header id="topo" data-transparente="<?= $naInicial ? '1' : '0' ?>" data-solido="<?= $naInicial ? 'false' : 'true' ?>" data-menu="fechado"
        class="group/topo fixed top-0 inset-x-0 z-50 transition-[background-color,box-shadow,backdrop-filter] duration-300
               data-[solido=false]:bg-gradient-to-b data-[solido=false]:from-black/70 data-[solido=false]:to-transparent
               data-[solido=true]:bg-fundo/85 data-[solido=true]:backdrop-blur-md data-[solido=true]:shadow-[0_8px_30px_rgba(0,0,0,.45)]
               data-[menu=aberto]:!bg-none data-[menu=aberto]:!bg-transparent data-[menu=aberto]:!shadow-none data-[menu=aberto]:!backdrop-blur-none">
    <div class="max-w-6xl mx-auto px-4 h-20 group-data-[solido=true]/topo:h-16 transition-[height] duration-300 flex items-center justify-between">
        <a href="index.php" class="group flex items-center outline-none transition-opacity duration-300 group-data-[menu=aberto]/topo:opacity-0 group-data-[menu=aberto]/topo:pointer-events-none" aria-label="<?= e($cfg['nome']) ?> — início">
            <?php if ($temLogo): ?>
                <!-- Ao passar o mouse, o logo gira um pouco e o nome desliza para fora de trás dele -->
                <img src="<?= e($cfg['logo']) ?>?v=<?= filemtime(__DIR__ . '/../' . $cfg['logo']) ?>" alt="<?= e($cfg['nome']) ?>"
                     class="relative z-10 h-16 w-16 group-data-[solido=true]/topo:h-12 group-data-[solido=true]/topo:w-12 rounded-full object-cover
                            transition-all duration-500 ease-out
                            group-hover:-rotate-12 group-hover:scale-105 group-focus-visible:-rotate-12 group-focus-visible:scale-105
                            motion-reduce:transition-none">
                <span aria-hidden="true"
                      class="grid grid-cols-[0fr] group-hover:grid-cols-[1fr] group-focus-visible:grid-cols-[1fr]
                             transition-[grid-template-columns] duration-500 ease-out motion-reduce:transition-none">
                    <span class="overflow-hidden">
                        <?php [$nScript, $nCaixa] = nome_partes(); ?>
                        <span class="flex items-baseline gap-2 pl-3 whitespace-nowrap text-white
                                     -translate-x-full opacity-0 group-hover:translate-x-0 group-hover:opacity-100
                                     group-focus-visible:translate-x-0 group-focus-visible:opacity-100
                                     transition duration-500 ease-out delay-75 motion-reduce:transition-none">
                            <span class="font-script text-2xl"><?= e($nScript) ?></span>
                            <?php if ($nCaixa): ?><span class="font-marca text-[10px] font-semibold uppercase tracking-[0.35em] text-ouro"><?= e($nCaixa) ?></span><?php endif; ?>
                        </span>
                    </span>
                </span>
            <?php else: ?>
                <span class="font-script text-2xl text-white"><?= e($cfg['nome']) ?></span>
            <?php endif; ?>
        </a>

        <nav class="hidden md:flex items-center gap-8 text-sm font-medium">
            <?= $link("$base#servicos", 'Serviços', 'servicos') ?>
            <?= $link('destaques.php', 'Destaques', 'destaques', $paginaAtual === 'destaques.php') ?>
            <?= $link("$base#equipe", 'Equipe', 'equipe') ?>
            <?= $link("$base#contato", 'Contato', 'contato') ?>
            <span class="h-5 w-px bg-white/15"></span>
            <a href="https://instagram.com/<?= e($cfg['instagram']) ?>" target="_blank" rel="noopener" aria-label="Instagram @<?= e($cfg['instagram']) ?>"
               title="@<?= e($cfg['instagram']) ?>" class="text-neutral-200 hover:text-ouro transition-colors">
                <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
            </a>
            <a href="agendar.php"
               class="inline-flex items-center gap-2 bg-ouro text-black font-semibold px-5 py-2.5 rounded-full transition duration-300
                      hover:-translate-y-0.5 hover:shadow-[0_6px_24px_rgba(232,175,45,.45)] <?= $paginaAtual === 'agendar.php' ? 'ring-2 ring-ouro/40 ring-offset-2 ring-offset-fundo' : '' ?>">
                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
                Agendar
            </a>
        </nav>

        <!-- ☰ que vira ✕ -->
        <button id="menuBtn" class="md:hidden relative w-11 h-11 -mr-1.5 text-white group-data-[menu=aberto]/topo:text-ouro" aria-label="Abrir menu" aria-expanded="false" aria-controls="menuMobile">
            <?php foreach (['-translate-y-[7px] group-data-[menu=aberto]/topo:translate-y-0 group-data-[menu=aberto]/topo:rotate-45',
                            'group-data-[menu=aberto]/topo:opacity-0 group-data-[menu=aberto]/topo:scale-x-0',
                            'translate-y-[7px] group-data-[menu=aberto]/topo:translate-y-0 group-data-[menu=aberto]/topo:-rotate-45'] as $traco): ?>
                <span class="absolute left-1/2 top-1/2 -ml-[11px] -mt-px h-0.5 w-[22px] rounded-full bg-current transition duration-300 ease-out <?= $traco ?>"></span>
            <?php endforeach; ?>
        </button>
    </div>
    <!-- Linha dourada que aparece quando o topo fica sólido (como o anel do logo) -->
    <span class="pointer-events-none absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-transparent via-ouro/70 to-transparent
                 opacity-0 group-data-[solido=true]/topo:opacity-100 group-data-[menu=aberto]/topo:!opacity-0 transition-opacity duration-300"></span>
</header>

<?php
// Menu do celular em tela cheia (fica fora do <header> para cobrir a tela toda)
$itensMenu = [
    ["$base#servicos", 'Serviços', '<circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M8.6 7.6 20 19M8.6 16.4 20 5"/>'],
    ['destaques.php', 'Antes e depois', '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M12 4v16"/><path d="m6 15 2.5-3 2 2.5M14.5 15l2-2.5 2.5 3"/>'],
    ["$base#equipe", 'Equipe', '<circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-5.5 6-5.5s6 2.2 6 5.5"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.6c2.8-.2 5 1.7 5 4.9"/>'],
    ["$base#contato", 'Onde estamos', '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>'],
];
?>
<div id="menuMobile" data-aberto="false" role="dialog" aria-modal="true" aria-label="Menu"
     class="group/menu md:hidden fixed inset-0 z-40 flex flex-col bg-fundo overflow-y-auto
            invisible opacity-0 transition-[opacity,visibility] duration-300
            data-[aberto=true]:visible data-[aberto=true]:opacity-100">
    <!-- brilho dourado de fundo -->
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_50%_18%,rgba(232,175,45,.14),transparent_55%)]"></div>

    <div class="relative flex-1 flex flex-col px-8 pt-20 pb-[calc(2rem+env(safe-area-inset-bottom))]">
        <?php if ($temLogo): ?>
            <img src="<?= e($cfg['logo']) ?>" alt="<?= e($cfg['nome']) ?>"
                 class="mx-auto w-28 h-28 rounded-full transition duration-500 ease-out scale-90 opacity-0
                        group-data-[aberto=true]/menu:scale-100 group-data-[aberto=true]/menu:opacity-100">
        <?php endif; ?>
        <div class="mt-5"><?= divisor('Menu', true) ?></div>

        <nav class="mt-4">
            <?php foreach ($itensMenu as $i => [$href, $rotulo, $svg]): ?>
                <a href="<?= e($href) ?>"
                   style="transition-delay: <?= 80 + $i * 60 ?>ms"
                   class="flex items-center gap-4 py-3.5 border-b border-white/5 text-white
                          opacity-0 translate-y-3 transition duration-500 ease-out
                          group-data-[aberto=true]/menu:opacity-100 group-data-[aberto=true]/menu:translate-y-0 active:text-ouro">
                    <span class="w-11 h-11 shrink-0 rounded-full border border-ouro/50 text-ouro flex items-center justify-center">
                        <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><?= $svg ?></svg>
                    </span>
                    <span class="flex-1 font-script text-3xl leading-none pt-1"><?= e($rotulo) ?></span>
                    <span class="text-ouro/60 text-xl">›</span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="mt-auto pt-8 space-y-5 opacity-0 translate-y-3 transition duration-500 ease-out delay-300
                    group-data-[aberto=true]/menu:opacity-100 group-data-[aberto=true]/menu:translate-y-0">
            <a href="agendar.php" class="flex items-center justify-center gap-2 bg-ouro text-black font-semibold py-4 rounded-full text-lg shadow-[0_8px_30px_rgba(232,175,45,.35)]">
                <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
                Agendar horário
            </a>
            <div class="flex justify-center gap-4">
                <a href="<?= e(link_whatsapp($cfg['whatsapp'], (string)($cfg['whatsapp_mensagem'] ?? ''))) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"
                   class="w-12 h-12 rounded-full border border-white/15 flex items-center justify-center text-[#25D366]">
                    <svg viewBox="0 0 24 24" class="w-6 h-6" fill="currentColor"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.6-.92-2.2-.24-.58-.49-.5-.67-.5h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.22 1.36.19 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35zM12.05 21.5h-.01a9.4 9.4 0 0 1-4.8-1.31l-.34-.2-3.56.93.95-3.47-.22-.36a9.4 9.4 0 0 1-1.44-5.02c0-5.2 4.23-9.43 9.43-9.43 2.52 0 4.89.98 6.67 2.76a9.37 9.37 0 0 1 2.76 6.67c0 5.2-4.23 9.43-9.44 9.43zm8.03-17.46A11.3 11.3 0 0 0 12.05.7C5.8.7.7 5.79.7 12.05c0 2 .52 3.95 1.52 5.67L.6 23.3l5.72-1.5a11.3 11.3 0 0 0 5.72 1.46h.01c6.26 0 11.35-5.1 11.35-11.35 0-3.03-1.18-5.88-3.32-8.02z"/></svg>
                </a>
                <a href="https://instagram.com/<?= e($cfg['instagram']) ?>" target="_blank" rel="noopener" aria-label="Instagram"
                   class="w-12 h-12 rounded-full border border-white/15 flex items-center justify-center text-white">
                    <svg viewBox="0 0 24 24" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
                </a>
            </div>
            <p class="text-center text-xs text-neutral-500"><?= e($cfg['endereco']) ?></p>
        </div>
    </div>
</div>
<script>
(() => {
    const topo = document.getElementById('topo');
    const menu = document.getElementById('menuMobile');
    const botao = document.getElementById('menuBtn');
    const transparente = topo.dataset.transparente === '1';

    // Sólido ao rolar
    const atualizar = () => { topo.dataset.solido = String(!transparente || window.scrollY > 40); };
    window.addEventListener('scroll', atualizar, { passive: true });
    atualizar();

    // Menu do celular em tela cheia
    const abrirMenu = (abrir) => {
        menu.dataset.aberto = String(abrir);
        topo.dataset.menu = abrir ? 'aberto' : 'fechado';
        botao.setAttribute('aria-expanded', String(abrir));
        botao.setAttribute('aria-label', abrir ? 'Fechar menu' : 'Abrir menu');
        document.documentElement.classList.toggle('overflow-hidden', abrir); // a página de trás não rola
        document.documentElement.classList.toggle('menu-aberto', abrir);
    };
    botao.addEventListener('click', () => abrirMenu(menu.dataset.aberto !== 'true'));
    menu.querySelectorAll('a').forEach(a => a.addEventListener('click', () => abrirMenu(false)));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') abrirMenu(false); });
    window.addEventListener('resize', () => { if (window.innerWidth >= 768) abrirMenu(false); });

    // Acende o link da seção que está no meio da tela (só na página inicial)
    if (!transparente) return;
    const links = [...topo.querySelectorAll('[data-secao]')];
    const marcarAtual = () => {
        // as seções vêm depois do topo no HTML, então são buscadas na hora
        const secoes = links.map(l => document.getElementById(l.dataset.secao)).filter(Boolean);
        const meio = window.innerHeight / 2;
        const atual = secoes.find(s => { const r = s.getBoundingClientRect(); return r.top <= meio && r.bottom >= meio; });
        links.forEach(l => { l.dataset.ativo = String(!!atual && l.dataset.secao === atual.id); });
    };
    window.addEventListener('scroll', marcarAtual, { passive: true });
    document.addEventListener('DOMContentLoaded', marcarAtual);
})();
</script>
