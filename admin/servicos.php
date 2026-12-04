<?php
require __DIR__ . '/../includes/functions.php';
exigir_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['acao'] ?? '') === 'alternar') {
        $pdo->prepare('UPDATE servicos SET ativo = 1 - ativo WHERE id = ?')->execute([$id]);
    } else {
        $dados = [
            trim($_POST['nome'] ?? ''), trim($_POST['descricao'] ?? ''),
            (float)str_replace(',', '.', $_POST['preco'] ?? 0), max(5, (int)($_POST['duracao'] ?? 30)), (int)($_POST['ordem'] ?? 0),
            isset(icones_servico()[$_POST['icone'] ?? '']) ? $_POST['icone'] : '',
        ];
        if ($dados[0] === '') { $_SESSION['flash'] = 'Informe o nome.'; header('Location: servicos.php'); exit; }
        if ($id) {
            $pdo->prepare('UPDATE servicos SET nome=?, descricao=?, preco=?, duracao=?, ordem=?, icone=? WHERE id=?')->execute([...$dados, $id]);
        } else {
            $pdo->prepare('INSERT INTO servicos (nome, descricao, preco, duracao, ordem, icone) VALUES (?,?,?,?,?,?)')->execute($dados);
        }
        $_SESSION['flash'] = 'Serviço salvo.';
    }
    header('Location: servicos.php');
    exit;
}

$lista = $pdo->query('SELECT * FROM servicos ORDER BY ativo DESC, ordem, nome')->fetchAll();
$editar = null;
if (isset($_GET['editar'])) {
    $st = $pdo->prepare('SELECT * FROM servicos WHERE id=?');
    $st->execute([(int)$_GET['editar']]);
    $editar = $st->fetch();
}
$campo = 'bg-fundo border border-white/10 rounded-lg px-3 py-2 w-full';
$titulo = 'Serviços';
$pagina = 'servicos';
require __DIR__ . '/_topo.php';
?>
<div class="grid gap-8 lg:grid-cols-3">
    <form method="post" class="bg-card border border-white/5 rounded-xl p-4 space-y-3 h-fit">
        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)($editar['id'] ?? 0) ?>">
        <h2 class="font-semibold text-white"><?= $editar ? 'Editar serviço' : 'Novo serviço' ?></h2>
        <input name="nome" placeholder="Nome" required value="<?= e($editar['nome'] ?? '') ?>" class="<?= $campo ?>">
        <textarea name="descricao" placeholder="Descrição curta" rows="2" class="<?= $campo ?>"><?= e($editar['descricao'] ?? '') ?></textarea>
        <div class="grid grid-cols-3 gap-2">
            <label class="text-xs text-neutral-500">Preço (R$)<input name="preco" inputmode="decimal" required value="<?= e($editar['preco'] ?? '') ?>" class="<?= $campo ?> mt-1"></label>
            <label class="text-xs text-neutral-500">Duração (min)<input name="duracao" type="number" min="5" step="5" required value="<?= e($editar['duracao'] ?? 30) ?>" class="<?= $campo ?> mt-1"></label>
            <label class="text-xs text-neutral-500">Ordem<input name="ordem" type="number" value="<?= e($editar['ordem'] ?? 0) ?>" class="<?= $campo ?> mt-1"></label>
        </div>
        <div>
            <p class="text-xs text-neutral-500 mb-1">Ícone no site</p>
            <?php $iconeAtual = $editar['icone'] ?? ''; ?>
            <div class="grid grid-cols-5 gap-2">
                <label title="Automático (escolhe pelo nome do serviço)" class="cursor-pointer">
                    <input type="radio" name="icone" value="" class="peer sr-only" <?= $iconeAtual === '' ? 'checked' : '' ?>>
                    <span class="h-11 rounded-lg border border-white/10 flex items-center justify-center text-[10px] text-neutral-400 peer-checked:border-ouro peer-checked:text-ouro peer-checked:bg-ouro/10">Auto</span>
                </label>
                <?php foreach (icones_servico() as $k => $rotulo): ?>
                    <label title="<?= e($rotulo) ?>" class="cursor-pointer">
                        <input type="radio" name="icone" value="<?= $k ?>" class="peer sr-only" <?= $iconeAtual === $k ? 'checked' : '' ?>>
                        <span class="h-11 rounded-lg border border-white/10 flex items-center justify-center text-neutral-400 peer-checked:border-ouro peer-checked:text-ouro peer-checked:bg-ouro/10 hover:text-white">
                            <?= icone_traco($k, 'h-5 w-5') ?>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
        <button class="w-full bg-ouro text-black font-semibold py-2 rounded-lg">Salvar</button>
        <?php if ($editar): ?><a href="servicos.php" class="block text-center text-sm text-neutral-500">Cancelar edição</a><?php endif; ?>
    </form>

    <div class="lg:col-span-2 space-y-2">
        <?php foreach ($lista as $s): ?>
            <div class="bg-card border border-white/5 rounded-xl p-4 flex items-center gap-3 <?= $s['ativo'] ? '' : 'opacity-50' ?>">
                <span class="w-10 h-10 shrink-0 rounded-full border border-ouro/50 text-ouro flex items-center justify-center"><?= icone_servico($s) ?></span>
                <div class="flex-1">
                    <p class="font-semibold text-white"><?= e($s['nome']) ?></p>
                    <p class="text-sm text-neutral-400"><?= dinheiro($s['preco']) ?> · <?= (int)$s['duracao'] ?> min</p>
                </div>
                <a href="?editar=<?= $s['id'] ?>" class="text-sm px-3 py-2 border border-white/10 rounded-lg hover:border-ouro">Editar</a>
                <form method="post"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= $s['id'] ?>">
                    <button name="acao" value="alternar" class="text-sm px-3 py-2 border border-white/10 rounded-lg"><?= $s['ativo'] ? 'Desativar' : 'Ativar' ?></button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php require __DIR__ . '/_rodape.php'; ?>
