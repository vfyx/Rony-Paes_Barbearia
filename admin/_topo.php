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
    'conta'     => ['Minha conta', 'M12 1 3 5v6c0 5.5 3.8 10.7 9 12 5.2-1.3 9-6.5 9-12V5l-9-4zm0 6a3 3 0 1 1 0 6 3 3 0 0 1 0-6zm0 14.1c-2.5-.8-4.6-2.7-5.6-5 .9-1.4 3.4-2.1 5.6-2.1s4.7.7 5.6 2.1c-1 2.3-3.1 4.2-5.6 5z'],
];
$menuCelular = ['index', 'agenda', 'clientes'];       // o resto fica no "Mais" do celular
$pendentesMenu = total_a_resolver();
$ultimoAgendamento = (int)db()->query('SELECT COALESCE(MAX(id),0) FROM agendamentos')->fetchColumn();
$titulo = $titulo ?? '';
require __DIR__ . '/../includes/header.php';
[$nomeScript, $nomeCaixa] = nome_partes();

/** Bolinha com o número de agendamentos esperando confirmação (atualizada sozinha pelo aviso de novidades). */
$badge = fn(string $extra = '') => '<span data-badge-pendentes class="' . ($pendentesMenu ? '' : 'hidden ') . 'min-w-5 h-5 px-1 rounded-full bg-red-500 text-white text-[11px] font-bold leading-5 text-center ' . $extra . '">' . $pendentesMenu . '</span>';
?>
<div class="md:flex min-h-screen" data-painel data-ultimo-agendamento="<?= $ultimoAgendamento ?>">
    <aside class="hidden md:flex md:flex-col w-60 bg-card border-r border-white/5 p-4 fixed inset-y-0">
        <!-- Marca no estilo do logo -->
        <a href="../index.php" class="flex flex-col items-center text-center px-2 pt-2 pb-6" title="Ver o site">
            <img src="../<?= e(config('logo')) ?>" alt="" class="w-20 h-20 rounded-full">
            <span class="mt-2 font-script text-2xl text-white leading-none"><?= e($nomeScript) ?></span>
            <span class="mt-2 w-full"><?= divisor('Painel', true) ?></span>
        </a>
        <nav class="space-y-1 flex-1">
            <?php foreach ($menu as $k => [$rotulo, $icone]): ?>
                <a href="<?= $k ?>.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm <?= $pagina === $k ? 'bg-ouro text-black font-semibold' : 'hover:bg-white/5' ?>">
                    <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="<?= $icone ?>"/></svg>
                    <span class="flex-1"><?= $rotulo ?></span>
                    <?php if ($k === 'index') echo $badge(); ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <a href="logout.php" class="text-sm text-neutral-500 hover:text-white px-3">Sair</a>
    </aside>

    <main class="flex-1 md:ml-60 p-4 md:p-8 pb-28 md:pb-8 min-w-0">
        <div class="flex items-center gap-3 mb-6">
            <img src="../<?= e(config('logo')) ?>" alt="" class="md:hidden w-10 h-10 rounded-full">
            <h1 class="font-script text-4xl md:text-5xl text-white leading-tight"><?= e($titulo) ?></h1>
        </div>
        <?php if ($pagina !== 'conta' && admin_senha_padrao()): ?>
            <a href="conta.php" class="mb-6 flex items-center gap-3 bg-red-500/10 border border-red-500/40 text-red-300 rounded-xl px-4 py-3 text-sm hover:bg-red-500/15">
                <span class="text-lg">🔒</span>
                <span class="flex-1">Você ainda usa a senha padrão do painel. Troque antes de colocar o site no ar.</span>
                <span class="font-semibold whitespace-nowrap">Trocar →</span>
            </a>
        <?php endif; ?>
        <?php if (!empty($_SESSION['flash'])): ?>
            <div class="mb-6 bg-ouro/10 border border-ouro/40 text-ouro rounded-xl px-4 py-3 text-sm"><?= e($_SESSION['flash']) ?></div>
            <?php unset($_SESSION['flash']); ?>
        <?php endif; ?>
