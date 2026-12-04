<?php
/** Cabeçalho comum (site e painel). Defina $titulo antes de incluir. */
$cfg = config();
$titulo = $titulo ?? $cfg['nome'];
// Ícone da aba: as páginas do painel ficam em /admin, então sobem uma pasta
$raiz = str_contains(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/admin/') ? '../' : '';
$iconeSvg = is_file(__DIR__ . '/../assets/logo.svg') ? 'assets/logo.svg' : '';
$icone = is_file(__DIR__ . '/../assets/favicon.png') ? 'assets/favicon.png' : ''; // PNG para iPhone ("adicionar à tela inicial")
?>
<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?></title>
    <meta name="description" content="<?= e($cfg['nome'] . ' — ' . $cfg['slogan']) ?>">
    <meta name="theme-color" content="<?= e($cfg['cor_fundo']) ?>">
    <?php if ($iconeSvg): ?>
        <link rel="icon" type="image/svg+xml" href="<?= $raiz . $iconeSvg ?>?v=<?= filemtime(__DIR__ . '/../' . $iconeSvg) ?>">
    <?php endif; ?>
    <?php if ($icone): $v = filemtime(__DIR__ . '/../' . $icone); ?>
        <?php if (!$iconeSvg): ?><link rel="icon" type="image/png" href="<?= $raiz . $icone ?>?v=<?= $v ?>"><?php endif; ?>
        <link rel="apple-touch-icon" href="<?= $raiz . $icone ?>?v=<?= $v ?>">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!-- Fontes: Kaushan Script lembra o "Rony Paes" manuscrito do logo; Montserrat, o "B A R B E A R I A" espaçado -->
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700&family=Kaushan+Script&family=Montserrat:wght@500;600;700&display=swap" rel="stylesheet">
    <!-- Tailwind via CDN (ótimo para começar; em produção você pode compilar com o Tailwind CLI) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ouro: '<?= e($cfg['cor_primaria']) ?>',
                        fundo: '<?= e($cfg['cor_fundo']) ?>',
                        card: '<?= e($cfg['cor_card']) ?>',
                    },
                    fontFamily: {
                        titulo: ['"Bebas Neue"', 'sans-serif'],
                        script: ['"Kaushan Script"', 'cursive'],
                        marca: ['Montserrat', 'sans-serif'],
                        sans: ['Inter', 'sans-serif'],
                    },
                },
            },
        };
    </script>
    <style>
        input[type="date"]::-webkit-calendar-picker-indicator { filter: invert(1); }
        .menu-aberto .whats-flutuante { opacity: 0; pointer-events: none; } /* o menu do celular já tem o WhatsApp */
        section[id] { scroll-margin-top: 4.5rem; } /* ao clicar no menu, a seção não fica escondida atrás do topo */    </style>
</head>
<body class="bg-fundo text-neutral-200 font-sans antialiased min-h-screen">
