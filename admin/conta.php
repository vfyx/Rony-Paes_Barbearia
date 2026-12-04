<?php
require __DIR__ . '/../includes/functions.php';
exigir_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'senha') {
        $atual = (string)($_POST['atual'] ?? '');
        $nova = (string)($_POST['nova'] ?? '');
        if (!password_verify($atual, admin_senha_hash())) {
            $_SESSION['flash'] = 'A senha atual não confere.';
        } elseif (mb_strlen($nova) < 8) {
            $_SESSION['flash'] = 'A nova senha precisa ter pelo menos 8 caracteres.';
        } elseif ($nova !== (string)($_POST['confirmar'] ?? '')) {
            $_SESSION['flash'] = 'A confirmação não é igual à nova senha.';
        } elseif ($nova === 'barbearia123') {
            $_SESSION['flash'] = 'Escolha uma senha diferente da padrão.';
        } else {
            salvar_ajuste('admin_senha_hash', password_hash($nova, PASSWORD_DEFAULT));
            session_regenerate_id(true);
            $_SESSION['flash'] = 'Senha trocada! Use a nova senha no próximo login.';
        }
    } elseif ($acao === 'avisos') {
        $tel = normalizar_telefone((string)($_POST['whatsapp_avisos'] ?? ''));
        if ($tel !== '' && (strlen($tel) < 12 || strlen($tel) > 13)) {
            $_SESSION['flash'] = 'Informe o WhatsApp com DDD, ex: (13) 98230-3725.';
        } else {
            salvar_ajuste('avisar_whatsapp', isset($_POST['avisar_whatsapp']) ? '1' : '0');
            salvar_ajuste('whatsapp_avisos', $tel);
            $_SESSION['flash'] = 'Avisos salvos.';
        }
    }
    header('Location: conta.php');
    exit;
}

$apiAtiva = !empty(config('whatsapp_api')['ativo']);
$avisarWhats = ajuste('avisar_whatsapp', '1') === '1';
$telAvisos = ajuste('whatsapp_avisos') ?? (string)config('whatsapp');
$campo = 'bg-fundo border border-white/10 rounded-lg px-3 py-2 w-full';
$titulo = 'Minha conta';
$pagina = 'conta';
require __DIR__ . '/_topo.php';
?>
<div class="grid gap-6 lg:grid-cols-2 max-w-5xl">
    <form method="post" class="bg-card border border-white/5 rounded-xl p-5 space-y-3 h-fit">
        <?= csrf_campo() ?><input type="hidden" name="acao" value="senha">
        <h2 class="font-semibold text-white">Trocar senha do painel</h2>
        <?php if (admin_senha_padrao()): ?>
            <p class="text-sm text-red-300">Você ainda usa a senha padrão <b>barbearia123</b>. Troque antes de colocar o site no ar.</p>
        <?php endif; ?>
        <p class="text-xs text-neutral-500">Usuário: <b class="text-neutral-300"><?= e(config('admin_usuario')) ?></b></p>
        <input type="password" name="atual" placeholder="Senha atual" required autocomplete="current-password" class="<?= $campo ?>">
        <input type="password" name="nova" placeholder="Nova senha (mínimo 8 caracteres)" required minlength="8" autocomplete="new-password" class="<?= $campo ?>">
        <input type="password" name="confirmar" placeholder="Repita a nova senha" required minlength="8" autocomplete="new-password" class="<?= $campo ?>">
        <button class="w-full bg-ouro text-black font-semibold py-2 rounded-lg">Trocar senha</button>
    </form>

    <div class="space-y-6">
        <form method="post" class="bg-card border border-white/5 rounded-xl p-5 space-y-3">
            <?= csrf_campo() ?><input type="hidden" name="acao" value="avisos">
            <h2 class="font-semibold text-white">Aviso no WhatsApp a cada agendamento novo</h2>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="avisar_whatsapp" <?= $avisarWhats ? 'checked' : '' ?> class="accent-ouro w-4 h-4"> Mandar uma mensagem para:
            </label>
            <input name="whatsapp_avisos" inputmode="tel" placeholder="(13) 98230-3725" value="<?= e($telAvisos ? formatar_telefone($telAvisos) : '') ?>" class="<?= $campo ?>">
            <?php if (!$apiAtiva): ?>
                <p class="text-xs text-yellow-300">A API do WhatsApp ainda está desligada (config.php → whatsapp_api). Enquanto isso, os avisos aparecem só aqui no painel.</p>
            <?php endif; ?>
            <button class="w-full border border-white/15 hover:border-ouro font-semibold py-2 rounded-lg">Salvar avisos</button>
        </form>

        <div class="bg-card border border-white/5 rounded-xl p-5 space-y-3">
            <h2 class="font-semibold text-white">Aviso aqui no painel</h2>
            <p class="text-sm text-neutral-400">Com o painel aberto, a cada 30 segundos ele confere se chegou agendamento novo: toca um som,
                mostra uma mensagem no canto da tela e atualiza o número vermelho no menu.</p>
            <div class="flex flex-wrap gap-2 text-sm">
                <button type="button" id="testarSom" class="px-3 py-2 rounded-lg border border-white/15 hover:border-ouro">🔔 Testar som</button>
                <button type="button" id="ativarNotif" class="px-3 py-2 rounded-lg border border-white/15 hover:border-ouro">Avisar mesmo com outra aba aberta</button>
            </div>
            <p id="statusNotif" class="text-xs text-neutral-500"></p>
        </div>
    </div>
</div>
<script>
document.getElementById('testarSom').addEventListener('click', () => {
    // simula um aviso para conferir o som e a mensagem
    const fake = { novos: [{ cliente: 'Cliente de teste', servico: 'Corte', barbeiro: 'Rony', quando: 'agora' }] };
    const r = window.fetch;
    window.fetch = async () => { window.fetch = r; return new Response(JSON.stringify({ ...fake, pendentes: <?= (int)$pendentesMenu ?>, ultimo: 0 })); };
    setTimeout(() => window.painelVerificarAgora && window.painelVerificarAgora(), 50);
});
const statusNotif = document.getElementById('statusNotif');
const mostrarStatus = () => {
    if (!('Notification' in window)) { statusNotif.textContent = 'Este navegador não tem notificações.'; return; }
    statusNotif.textContent = { granted: 'Notificações ativadas ✓', denied: 'Notificações bloqueadas nas configurações do navegador.', default: '' }[Notification.permission];
};
document.getElementById('ativarNotif').addEventListener('click', async () => {
    if ('Notification' in window) await Notification.requestPermission();
    mostrarStatus();
});
mostrarStatus();
</script>
<?php require __DIR__ . '/_rodape.php'; ?>
