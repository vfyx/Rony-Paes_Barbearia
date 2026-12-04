<?php
require __DIR__ . '/../includes/functions.php';
if (admin_logado()) { header('Location: index.php'); exit; }

$erro = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $_SESSION['tentativas'] = ($_SESSION['tentativas'] ?? 0) + 1;
    if ($_SESSION['tentativas'] > 5) sleep(2); // freio simples contra força bruta
    if (hash_equals(config('admin_usuario'), (string)($_POST['usuario'] ?? ''))
        && password_verify((string)($_POST['senha'] ?? ''), config('admin_senha_hash'))) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        $_SESSION['tentativas'] = 0;
        header('Location: index.php');
        exit;
    }
    $erro = 'Usuário ou senha incorretos.';
}
$titulo = 'Entrar | Painel';
require __DIR__ . '/../includes/header.php';
?>
<main class="min-h-screen flex items-center justify-center px-4">
    <form method="post" class="w-full max-w-sm bg-card border border-white/5 rounded-2xl p-8 space-y-4">
        <?= csrf_campo() ?>
        <h1 class="font-titulo text-4xl text-white text-center"><?= e(config('nome')) ?></h1>
        <p class="text-center text-sm text-neutral-500 -mt-2">Área do barbeiro</p>
        <?php if ($erro): ?><p class="text-red-400 text-sm text-center"><?= e($erro) ?></p><?php endif; ?>
        <input name="usuario" placeholder="Usuário" required autocomplete="username"
            class="w-full bg-fundo border border-white/10 rounded-xl px-4 py-3 focus:outline-none focus:border-ouro">
        <input name="senha" type="password" placeholder="Senha" required autocomplete="current-password"
            class="w-full bg-fundo border border-white/10 rounded-xl px-4 py-3 focus:outline-none focus:border-ouro">
        <button class="w-full bg-ouro text-black font-semibold py-3 rounded-full">Entrar</button>
        <a href="../index.php" class="block text-center text-sm text-neutral-500 hover:text-white">← Voltar ao site</a>
    </form>
</main>
</body></html>
