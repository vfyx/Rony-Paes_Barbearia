<?php
require __DIR__ . '/../includes/functions.php';
exigir_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $pdo->prepare('UPDATE clientes SET observacoes=? WHERE id=?')->execute([trim($_POST['observacoes'] ?? ''), (int)$_POST['id']]);
    $_SESSION['flash'] = 'Observação salva.';
    $voltar = (string)($_POST['voltar'] ?? '');
    header('Location: ' . (preg_match('#^/(?![/\\\\])[^\s]*$#', $voltar) ? $voltar : 'clientes.php'));
    exit;
}

$busca = trim($_GET['q'] ?? '');
$sumidos = isset($_GET['sumidos']);
$dias = (int)config('dias_cliente_sumido');

$sql = "SELECT c.*,
        (SELECT COUNT(*) FROM agendamentos a WHERE a.cliente_id=c.id AND a.status='concluido') visitas,
        (SELECT COALESCE(SUM(preco),0) FROM agendamentos a WHERE a.cliente_id=c.id AND a.status='concluido') gasto,
        (SELECT MAX(inicio) FROM agendamentos a WHERE a.cliente_id=c.id AND a.status='concluido') ultima,
        (SELECT COUNT(*) FROM agendamentos a WHERE a.cliente_id=c.id AND a.status='falta') faltas,
        (SELECT COUNT(*) FROM agendamentos a WHERE a.cliente_id=c.id AND a.status='agendado' AND a.inicio >= NOW()) futuros
    FROM clientes c WHERE 1=1";
$p = [];
if ($busca !== '') {
    $digitos = so_digitos($busca);
    $sql .= $digitos !== '' ? ' AND (c.nome LIKE ? OR c.telefone LIKE ?)' : ' AND c.nome LIKE ?';
    $p[] = "%$busca%";
    if ($digitos !== '') $p[] = "%$digitos%";
}
$sql = "SELECT * FROM ($sql) t";
if ($sumidos) { $sql .= " WHERE ultima IS NOT NULL AND ultima < NOW() - INTERVAL $dias DAY AND futuros = 0"; }
$sql .= ' ORDER BY ' . ($sumidos ? 'ultima ASC' : 'ultima IS NULL, ultima DESC') . ' LIMIT 200';
$st = $pdo->prepare($sql);
$st->execute($p);
$lista = $st->fetchAll();

// Horários em aberto de cada cliente: os futuros (confirmar/recusar) e os que já passaram sem fechamento (concluir/faltou)
$proximos = [];
if ($lista) {
    $ids = implode(',', array_map(fn($c) => (int)$c['id'], $lista));
    $rows = $pdo->query("SELECT a.id, a.cliente_id, a.inicio, a.fim, a.preco, a.confirmado, (a.inicio <= NOW()) ja_comecou,
            s.nome servico_nome, b.nome barbeiro_nome
        FROM agendamentos a JOIN servicos s ON s.id=a.servico_id JOIN barbeiros b ON b.id=a.barbeiro_id
        WHERE a.cliente_id IN ($ids) AND a.status='agendado' ORDER BY a.inicio")->fetchAll();
    foreach ($rows as $r) $proximos[$r['cliente_id']][] = $r;
}

$titulo = 'Clientes';
$pagina = 'clientes';
require __DIR__ . '/_topo.php';
?>
<form class="flex flex-wrap gap-2 mb-6">
    <input name="q" value="<?= e($busca) ?>" placeholder="Buscar por nome ou telefone" class="flex-1 min-w-[200px] bg-card border border-white/10 rounded-lg px-3 py-2">
    <label class="flex items-center gap-2 text-sm bg-card border border-white/10 rounded-lg px-3">
        <input type="checkbox" name="sumidos" <?= $sumidos ? 'checked' : '' ?> onchange="this.form.submit()" class="accent-ouro"> Sumidos há +<?= $dias ?> dias
    </label>
    <button class="bg-ouro text-black font-semibold px-4 rounded-lg">Buscar</button>
</form>

<?php if ($sumidos && $lista): ?>
    <p class="mb-4 text-sm text-neutral-400">💡 Clique em “Chamar de volta” para abrir o WhatsApp com uma mensagem pronta.</p>
<?php endif; ?>

<div class="grid gap-3 md:grid-cols-2">
    <?php if (!$lista): ?><p class="text-neutral-500 text-sm">Nenhum cliente encontrado.</p><?php endif; ?>
    <?php foreach ($lista as $c): ?>
        <div class="bg-card border border-white/5 rounded-xl p-4">
            <div class="flex justify-between gap-2">
                <div>
                    <p class="font-semibold text-white"><?= e($c['nome']) ?></p>
                    <p class="text-sm text-neutral-400"><?= e(formatar_telefone($c['telefone'])) ?></p>
                </div>
                <div class="text-right text-sm">
                    <p class="text-ouro font-semibold"><?= dinheiro($c['gasto']) ?></p>
                    <p class="text-neutral-500"><?= (int)$c['visitas'] ?> visita(s)<?= $c['faltas'] ? ' · ' . (int)$c['faltas'] . ' falta(s)' : '' ?></p>
                </div>
            </div>
            <p class="text-xs text-neutral-500 mt-2">Última visita: <?= $c['ultima'] ? data_br($c['ultima'], false) : '—' ?></p>
            <?php foreach ($proximos[$c['id']] ?? [] as $ag): $passou = (bool)$ag['ja_comecou']; ?>
                <div class="mt-3 flex flex-wrap items-center gap-2 bg-fundo border <?= $passou ? 'border-red-500/40' : ($ag['confirmado'] ? 'border-green-500/20' : 'border-yellow-500/30') ?> rounded-lg px-3 py-2 text-sm">
                    <div class="flex-1 min-w-[160px]">
                        <p class="text-white"><?= data_br($ag['inicio'], false) ?> às <?= substr($ag['inicio'], 11, 5) ?>
                            <?php if ($passou): ?><span class="ml-1 text-xs text-red-300">· <?= strtotime($ag['fim']) < time() ? 'sem fechamento' : 'em atendimento' ?></span><?php endif; ?>
                        </p>
                        <p class="text-xs text-neutral-500"><?= e($ag['servico_nome']) ?> · <?= e($ag['barbeiro_nome']) ?> · <?= dinheiro($ag['preco']) ?></p>
                    </div>
                    <?php if ($passou): ?>
                        <?php $p = $ag; $voltarFech = $_SERVER['REQUEST_URI']; include __DIR__ . '/_fechamento.php'; ?>
                    <?php elseif ($ag['confirmado']): ?>
                        <span class="text-xs px-2 py-1 rounded-full bg-green-500/15 text-green-300">Confirmado ✓</span>
                    <?php else: ?>
                        <form method="post" action="acao.php" class="flex gap-2">
                            <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $ag['id'] ?>"><input type="hidden" name="voltar" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                            <button name="acao" value="confirmar" class="bg-ouro text-black font-semibold px-3 py-1.5 rounded-lg">Confirmar</button>
                            <button name="acao" value="recusar" onclick="return confirm('Recusar este horário? Ele volta a ficar livre para outros clientes.')"
                                class="px-3 py-1.5 rounded-lg border border-red-500/30 text-red-400 hover:border-red-400">Recusar</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <form method="post" class="mt-3 flex gap-2">
                <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><input type="hidden" name="voltar" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                <input name="observacoes" value="<?= e($c['observacoes']) ?>" placeholder="Preferências (ex: máquina 2 nas laterais)"
                    class="flex-1 bg-fundo border border-white/10 rounded-lg px-3 py-2 text-sm">
                <button class="text-sm px-3 border border-white/10 rounded-lg hover:border-ouro">Salvar</button>
            </form>
            <div class="flex gap-2 mt-3 text-sm">
                <a href="<?= e(link_whatsapp($c['telefone'])) ?>" target="_blank" class="px-3 py-2 border border-white/10 rounded-lg hover:border-[#25D366]">WhatsApp</a>
                <?php if ($sumidos): ?>
                    <a href="<?= e(link_whatsapp($c['telefone'], mensagem_sumido($c))) ?>" target="_blank" class="px-3 py-2 bg-[#25D366] text-black font-semibold rounded-lg">Chamar de volta</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/_rodape.php'; ?>
