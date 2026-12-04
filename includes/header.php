<?php
/** Cabeçalho comum (site e painel). Defina $titulo antes de incluir. */
$cfg = config();
$titulo = $titulo ?? $cfg['nome'];
// Ícone da aba: as páginas do painel ficam em /admin, então sobem uma pasta
$raiz = str_contains(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/admin/') ? '../' : '';
$icone = is_file(__DIR__ . '/../assets/favicon.png') ? 'assets/favicon.png' : '';
?>
<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?></title>
    <meta name="description" content="<?= e($cfg['nome'] . ' — ' . $cfg['slogan']) ?>">
    <meta name="theme-color" content="<?= e($cfg['cor_fundo']) ?>">
    <?php if ($icone): $v = filemtime(__DIR__ . '/../' . $icone); ?>
        <link rel="icon" type="image/png" href="<?= $raiz . $icone ?>?v=<?= $v ?>">
        <link rel="apple-touch-icon" href="<?= $raiz . $icone ?>?v=<?= $v ?>">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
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
                        sans: ['Inter', 'sans-serif'],
                    },
                },
            },
        };
    </script>
    <style>
        .listra { background: repeating-linear-gradient(45deg, <?= e($cfg['cor_primaria']) ?> 0 10px, transparent 10px 20px); }
        input[type="date"]::-webkit-calendar-picker-indicator { filter: invert(1); }
    </style>
</head>
<body class="bg-fundo text-neutral-200 font-sans antialiased min-h-screen">
