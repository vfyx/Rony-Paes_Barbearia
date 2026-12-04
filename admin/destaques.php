<?php
require __DIR__ . '/../includes/functions.php';
exigir_admin();
$pdo = db();
$pasta = __DIR__ . '/../uploads/destaques';

/** Valida e salva uma foto enviada. Retorna o caminho público (uploads/destaques/...) ou null. */
function salvar_foto(array $arq, string $pasta): ?string
{
    if (($arq['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $arq['size'] > 8 * 1024 * 1024) return null;
    $tipos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($arq['tmp_name']);
    if (!isset($tipos[$mime]) || !getimagesize($arq['tmp_name'])) return null;
    if (!is_dir($pasta)) mkdir($pasta, 0775, true);
    $nome = bin2hex(random_bytes(10)) . '.' . $tipos[$mime];
    return move_uploaded_file($arq['tmp_name'], "$pasta/$nome") ? "uploads/destaques/$nome" : null;
}

function apagar_foto(string $caminho): void
{
    $arquivo = __DIR__ . '/../' . $caminho;
    if (str_starts_with($caminho, 'uploads/destaques/') && is_file($arquivo)) @unlink($arquivo);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $id = (int)($_POST['id'] ?? 0);
    $acao = $_POST['acao'] ?? 'novo';

    if ($acao === 'alternar') {
        $pdo->prepare('UPDATE destaques SET ativo = 1 - ativo WHERE id=?')->execute([$id]);
    } elseif ($acao === 'excluir') {
        $st = $pdo->prepare('SELECT foto_antes, foto_depois FROM destaques WHERE id=?');
        $st->execute([$id]);
        if ($d = $st->fetch()) {
            $pdo->prepare('DELETE FROM destaques WHERE id=?')->execute([$id]);
            apagar_foto($d['foto_antes']);
            apagar_foto($d['foto_depois']);
            $_SESSION['flash'] = 'Foto excluída.';
        }
    } elseif ($id) {
        // Editar: troca só as fotos que foram escolhidas; as outras continuam
        $st = $pdo->prepare('SELECT * FROM destaques WHERE id=?');
        $st->execute([$id]);
        if ($atual = $st->fetch()) {
            $erro = false;
            $novas = [];
            foreach (['antes', 'depois'] as $k) {
                if (($_FILES[$k]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                $novas[$k] = salvar_foto($_FILES[$k], $pasta);
                if (!$novas[$k]) $erro = true;
            }
            if ($erro) {
                foreach ($novas as $n) if ($n) apagar_foto($n);
                $_SESSION['flash'] = 'Foto inválida. Use JPG, PNG ou WEBP com até 8 MB.';
                header('Location: destaques.php?editar=' . $id);
                exit;
            }
            $barbeiro = (int)($_POST['barbeiro'] ?? 0) ?: null;
            $pdo->prepare('UPDATE destaques SET barbeiro_id=?, titulo=?, foto_antes=?, foto_depois=? WHERE id=?')->execute([
                $barbeiro, mb_substr(trim($_POST['titulo'] ?? ''), 0, 120),
                $novas['antes'] ?? $atual['foto_antes'], $novas['depois'] ?? $atual['foto_depois'], $id,
            ]);
            if (isset($novas['antes'])) apagar_foto($atual['foto_antes']);
            if (isset($novas['depois'])) apagar_foto($atual['foto_depois']);
            $_SESSION['flash'] = 'Destaque atualizado.';
        }
    } else {
        $antes = salvar_foto($_FILES['antes'] ?? [], $pasta);
        $depois = salvar_foto($_FILES['depois'] ?? [], $pasta);
        if (!$antes || !$depois) {
            if ($antes) apagar_foto($antes);
            if ($depois) apagar_foto($depois);
            $_SESSION['flash'] = 'Envie as duas fotos (antes e depois) em JPG, PNG ou WEBP, com até 8 MB cada.';
        } else {
            $barbeiro = (int)($_POST['barbeiro'] ?? 0) ?: null;
            $pdo->prepare('INSERT INTO destaques (barbeiro_id, titulo, foto_antes, foto_depois) VALUES (?,?,?,?)')
                ->execute([$barbeiro, mb_substr(trim($_POST['titulo'] ?? ''), 0, 120), $antes, $depois]);
            $_SESSION['flash'] = 'Antes e depois publicado no site!';
        }
    }
    header('Location: destaques.php');
    exit;
}

$lista = $pdo->query('SELECT d.*, b.nome barbeiro_nome FROM destaques d LEFT JOIN barbeiros b ON b.id=d.barbeiro_id
    ORDER BY d.ativo DESC, d.criado_em DESC')->fetchAll();
$barbeiros = $pdo->query('SELECT id, nome FROM barbeiros WHERE ativo=1 ORDER BY nome')->fetchAll();
$editar = null;
if (isset($_GET['editar'])) {
    $st = $pdo->prepare('SELECT * FROM destaques WHERE id=?');
    $st->execute([(int)$_GET['editar']]);
    $editar = $st->fetch() ?: null;
}
$campo = 'bg-fundo border border-white/10 rounded-lg px-3 py-2 w-full';
$titulo = 'Destaques';
$pagina = 'destaques';
require __DIR__ . '/_topo.php';
?>
<div class="grid gap-8 lg:grid-cols-3">
    <form method="post" enctype="multipart/form-data" id="formDestaque" class="bg-card border border-white/5 rounded-xl p-4 space-y-3 h-fit">
        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)($editar['id'] ?? 0) ?>">
        <h2 class="font-semibold text-white"><?= $editar ? 'Editar antes e depois' : 'Novo antes e depois' ?></h2>
        <p class="text-xs text-neutral-500">
            <?= $editar ? 'Toque numa foto para trocar. A que você não trocar continua igual.'
                : 'Aparece no carrossel da página inicial e na aba <b class="text-neutral-300">Destaques</b>. Use fotos do mesmo ângulo para o efeito ficar bonito.' ?>
        </p>
        <div class="grid grid-cols-2 gap-2">
            <?php foreach (['antes' => 'Antes', 'depois' => 'Depois'] as $k => $rotulo): $atual = $editar['foto_' . $k] ?? ''; ?>
                <label class="block cursor-pointer">
                    <span class="text-xs text-neutral-500"><?= $rotulo ?></span>
                    <span class="relative mt-1 aspect-[4/5] rounded-lg border border-dashed border-white/20 hover:border-ouro flex items-center justify-center overflow-hidden bg-fundo">
                        <img id="prev-<?= $k ?>" src="<?= $atual ? e(foto_url($atual, '../')) : '' ?>" class="<?= $atual ? '' : 'hidden' ?> w-full h-full object-cover" alt="">
                        <span id="txt-<?= $k ?>" class="<?= $atual ? 'hidden' : '' ?> text-xs text-neutral-500 text-center px-2">📷<br>Escolher foto</span>
                        <?php if ($atual): ?><span class="absolute bottom-1 inset-x-1 text-[10px] text-center bg-black/70 text-white rounded py-0.5">Trocar foto</span><?php endif; ?>
                    </span>
                    <input type="file" name="<?= $k ?>" accept="image/jpeg,image/png,image/webp" <?= $editar ? '' : 'required' ?> class="sr-only foto-input" data-alvo="<?= $k ?>">
                </label>
            <?php endforeach; ?>
        </div>
        <input name="titulo" maxlength="120" placeholder="Descrição (ex: Degradê navalhado + barba)" value="<?= e($editar['titulo'] ?? '') ?>" class="<?= $campo ?>">
        <select name="barbeiro" class="<?= $campo ?>">
            <option value="">Feito por… (opcional)</option>
            <?php foreach ($barbeiros as $b): ?>
                <option value="<?= $b['id'] ?>" <?= (int)($editar['barbeiro_id'] ?? 0) === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['nome']) ?></option>
            <?php endforeach; ?>
        </select>
        <button id="btnEnviar" class="w-full bg-ouro text-black font-semibold py-2 rounded-lg disabled:opacity-50"><?= $editar ? 'Salvar alterações' : 'Publicar' ?></button>
        <?php if ($editar): ?><a href="destaques.php" class="block text-center text-sm text-neutral-500">Cancelar edição</a><?php endif; ?>
    </form>

    <div class="lg:col-span-2 grid gap-3 sm:grid-cols-2 h-fit">
        <?php if (!$lista): ?><p class="text-neutral-500 text-sm">Nenhuma foto ainda. Envie o primeiro antes e depois ao lado.</p><?php endif; ?>
        <?php foreach ($lista as $d): ?>
            <div class="bg-card border border-white/5 rounded-xl p-3 <?= $d['ativo'] ? '' : 'opacity-50' ?>">
                <div class="grid grid-cols-2 gap-1 rounded-lg overflow-hidden">
                    <img src="<?= e(foto_url($d['foto_antes'], '../')) ?>" alt="Antes" class="aspect-[4/5] w-full object-cover" loading="lazy">
                    <img src="<?= e(foto_url($d['foto_depois'], '../')) ?>" alt="Depois" class="aspect-[4/5] w-full object-cover" loading="lazy">
                </div>
                <p class="mt-2 font-semibold text-white text-sm"><?= e($d['titulo'] ?: 'Sem descrição') ?></p>
                <p class="text-xs text-neutral-500"><?= $d['barbeiro_nome'] ? 'por ' . e($d['barbeiro_nome']) . ' · ' : '' ?><?= data_br($d['criado_em'], false) ?><?= $d['ativo'] ? '' : ' · oculto no site' ?></p>
                <?php if (preg_match('#^https?://#', $d['foto_antes'] . $d['foto_depois'])): ?>
                    <p class="mt-1 text-xs text-yellow-300">Foto de exemplo: troque pelas fotos reais em "Editar".</p>
                <?php endif; ?>
                <form method="post" class="flex flex-wrap gap-2 mt-3 text-sm">
                    <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $d['id'] ?>">
                    <a href="?editar=<?= $d['id'] ?>" class="px-3 py-1.5 border border-white/10 rounded-lg hover:border-ouro">Editar / trocar fotos</a>
                    <button name="acao" value="alternar" class="px-3 py-1.5 border border-white/10 rounded-lg"><?= $d['ativo'] ? 'Ocultar' : 'Mostrar' ?></button>
                    <button name="acao" value="excluir" onclick="return confirm('Excluir este antes e depois? As fotos serão apagadas.')"
                        class="px-3 py-1.5 border border-red-500/30 text-red-400 rounded-lg hover:border-red-400">Excluir</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
// Reduz as fotos no próprio celular/computador antes de enviar (fica leve e rápido no site)
const MAX = 1600;
function reduzir(arquivo) {
    return new Promise(resolve => {
        const img = new Image();
        img.onload = () => {
            const escala = Math.min(1, MAX / Math.max(img.width, img.height));
            const c = document.createElement('canvas');
            c.width = Math.round(img.width * escala);
            c.height = Math.round(img.height * escala);
            c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
            c.toBlob(b => resolve(b ? new File([b], 'foto.jpg', { type: 'image/jpeg' }) : arquivo), 'image/jpeg', 0.85);
            URL.revokeObjectURL(img.src);
        };
        img.onerror = () => resolve(arquivo);
        img.src = URL.createObjectURL(arquivo);
    });
}
document.querySelectorAll('.foto-input').forEach(input => {
    input.addEventListener('change', async () => {
        const f = input.files[0];
        if (!f) return;
        const menor = await reduzir(f);
        const dt = new DataTransfer();
        dt.items.add(menor);
        input.files = dt.files;
        const prev = document.getElementById('prev-' + input.dataset.alvo);
        prev.src = URL.createObjectURL(menor);
        prev.classList.remove('hidden');
        document.getElementById('txt-' + input.dataset.alvo).classList.add('hidden');
    });
});
document.getElementById('formDestaque').addEventListener('submit', () => {
    const b = document.getElementById('btnEnviar');
    b.disabled = true;
    b.textContent = 'Enviando…';
});
</script>
<?php require __DIR__ . '/_rodape.php'; ?>
