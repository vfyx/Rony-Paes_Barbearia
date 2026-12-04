<?php
require __DIR__ . '/../includes/functions.php';
$pdo = db();
$hoje = date('Y-m-d');
$mes = preg_match('/^\d{4}-\d{2}$/', $_GET['mes'] ?? '') ? $_GET['mes'] : date('Y-m');

// Atendimentos de hoje
$st = $pdo->prepare("SELECT a.*, c.nome cliente_nome, c.telefone, s.nome servico_nome, b.nome barbeiro_nome
    FROM agendamentos a JOIN clientes c ON c.id=a.cliente_id JOIN servicos s ON s.id=a.servico_id JOIN barbeiros b ON b.id=a.barbeiro_id
    WHERE date(a.inicio) = ? AND a.status != 'cancelado' ORDER BY a.inicio");
$st->execute([$hoje]);
$hojeLista = $st->fetchAll();

$num = fn(string $sql, array $p = []) => (function () use ($pdo, $sql, $p) { $q = $pdo->prepare($sql); $q->execute($p); return (float)$q->fetchColumn(); })();

$fatHoje   = $num("SELECT COALESCE(SUM(preco),0) FROM agendamentos WHERE status='concluido' AND date(inicio)=?", [$hoje]);
$fatMes    = $num("SELECT COALESCE(SUM(preco),0) FROM agendamentos WHERE status='concluido' AND DATE_FORMAT(inicio,'%Y-%m')=?", [$mes]);
$atendMes  = $num("SELECT COUNT(*) FROM agendamentos WHERE status='concluido' AND DATE_FORMAT(inicio,'%Y-%m')=?", [$mes]);
$faltasMes = $num("SELECT COUNT(*) FROM agendamentos WHERE status='falta' AND DATE_FORMAT(inicio,'%Y-%m')=?", [$mes]);
$ticket    = $atendMes ? $fatMes / $atendMes : 0;

// Comissões por barbeiro
$st = $pdo->prepare("SELECT b.nome, b.comissao, COUNT(a.id) qtd, COALESCE(SUM(a.preco),0) total
    FROM barbeiros b LEFT JOIN agendamentos a ON a.barbeiro_id=b.id AND a.status='concluido' AND DATE_FORMAT(a.inicio,'%Y-%m')=?
    GROUP BY b.id ORDER BY total DESC");
$st->execute([$mes]);
$porBarbeiro = $st->fetchAll();

// Pagamentos
$st = $pdo->prepare("SELECT pagamento, SUM(preco) total FROM agendamentos WHERE status='concluido' AND DATE_FORMAT(inicio,'%Y-%m')=? GROUP BY pagamento");
$st->execute([$mes]);
$porPagamento = $st->fetchAll(PDO::FETCH_KEY_PAIR);

// Serviços mais vendidos
$st = $pdo->prepare("SELECT s.nome, COUNT(*) qtd FROM agendamentos a JOIN servicos s ON s.id=a.servico_id
    WHERE a.status='concluido' AND DATE_FORMAT(a.inicio,'%Y-%m')=? GROUP BY s.id ORDER BY qtd DESC LIMIT 5");
$st->execute([$mes]);
$topServicos = $st->fetchAll();

// Agendamentos do site esperando confirmação
$pendentes = $pdo->query("SELECT a.id, a.inicio, c.nome cliente_nome, c.telefone, s.nome servico_nome, b.nome barbeiro_nome
    FROM agendamentos a JOIN clientes c ON c.id=a.cliente_id JOIN servicos s ON s.id=a.servico_id JOIN barbeiros b ON b.id=a.barbeiro_id
    WHERE a.status='agendado' AND a.confirmado=0 AND a.inicio >= NOW() ORDER BY a.inicio")->fetchAll();

// Atendimentos que já passaram e ninguém marcou (concluído ou falta)
$semFechamento = $pdo->query("SELECT a.id, a.inicio, a.preco, c.nome cliente_nome, c.telefone, s.nome servico_nome, b.nome barbeiro_nome
    FROM agendamentos a JOIN clientes c ON c.id=a.cliente_id JOIN servicos s ON s.id=a.servico_id JOIN barbeiros b ON b.id=a.barbeiro_id
    WHERE a.status='agendado' AND a.fim < NOW() ORDER BY a.inicio")->fetchAll();

$titulo = 'Painel';
$pagina = 'index';
require __DIR__ . '/_topo.php';
?>
<?php if ($semFechamento): ?>
    <section id="fechamento" class="mb-6 bg-red-500/5 border border-red-500/40 rounded-2xl p-4">
        <h2 class="flex items-center gap-2 font-semibold text-white">
            <span class="w-2.5 h-2.5 rounded-full bg-red-500 animate-pulse"></span>
            <?= count($semFechamento) ?> atendimento<?= count($semFechamento) > 1 ? 's' : '' ?> sem fechamento
        </h2>
        <p class="text-xs text-neutral-400 mt-1">O horário já passou. Marque se o cliente veio e pagou (entra no caixa e nas comissões) ou se faltou.</p>
        <div class="mt-4 grid gap-2 md:grid-cols-2">
            <?php foreach ($semFechamento as $p): ?>
                <div class="bg-card border border-white/5 rounded-xl p-3 flex flex-wrap items-center gap-3">
                    <div class="text-center shrink-0 w-14">
                        <p class="text-xs text-neutral-500"><?= date('d/m', strtotime($p['inicio'])) ?></p>
                        <p class="text-lg font-bold text-white leading-tight"><?= substr($p['inicio'], 11, 5) ?></p>
                    </div>
                    <div class="flex-1 min-w-[140px]">
                        <p class="font-semibold text-white truncate"><?= e($p['cliente_nome']) ?></p>
                        <p class="text-xs text-neutral-400 truncate"><?= e($p['servico_nome']) ?> · <?= e($p['barbeiro_nome']) ?> · <?= dinheiro($p['preco']) ?></p>
                    </div>
                    <?php $voltarFech = 'index.php'; include __DIR__ . '/_fechamento.php'; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
<?php if ($pendentes): ?>
    <section id="pendentes" class="mb-8 bg-ouro/5 border border-ouro/40 rounded-2xl p-4">
        <h2 class="flex items-center gap-2 font-semibold text-white">
            <span class="w-2.5 h-2.5 rounded-full bg-ouro animate-pulse"></span>
            <?= count($pendentes) ?> agendamento<?= count($pendentes) > 1 ? 's' : '' ?> esperando confirmação
        </h2>
        <p class="text-xs text-neutral-400 mt-1">O horário já está reservado. Confirme, ou recuse para liberar o horário.</p>
        <div class="mt-4 grid gap-2 md:grid-cols-2">
            <?php foreach ($pendentes as $p): ?>
                <div class="bg-card border border-white/5 rounded-xl p-3 flex flex-wrap items-center gap-3">
                    <div class="text-center shrink-0 w-14">
                        <p class="text-xs text-neutral-500"><?= date('d/m', strtotime($p['inicio'])) ?></p>
                        <p class="text-lg font-bold text-white leading-tight"><?= substr($p['inicio'], 11, 5) ?></p>
                    </div>
                    <div class="flex-1 min-w-[140px]">
                        <p class="font-semibold text-white truncate"><?= e($p['cliente_nome']) ?></p>
                        <p class="text-xs text-neutral-400 truncate"><?= e($p['servico_nome']) ?> · <?= e($p['barbeiro_nome']) ?></p>
                        <a href="<?= e(link_whatsapp($p['telefone'])) ?>" target="_blank" class="text-xs text-neutral-500 hover:text-[#25D366]"><?= e(formatar_telefone($p['telefone'])) ?></a>
                    </div>
                    <form method="post" action="acao.php" class="flex gap-2 text-sm">
                        <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="voltar" value="index.php">
                        <button name="acao" value="confirmar" class="bg-ouro text-black font-semibold px-3 py-2 rounded-lg">Confirmar</button>
                        <button name="acao" value="recusar" onclick="return confirm('Recusar este horário? Ele volta a ficar livre para outros clientes.')"
                            class="px-3 py-2 rounded-lg border border-red-500/30 text-red-400 hover:border-red-400">Recusar</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <?php foreach ([
        ['Hoje', dinheiro($fatHoje)],
        ['No mês', dinheiro($fatMes)],
        ['Atendimentos no mês', (int)$atendMes],
        ['Ticket médio', dinheiro($ticket)],
    ] as [$r, $v]): ?>
        <div class="bg-card border border-white/5 rounded-xl p-4">
            <p class="text-xs text-neutral-500 uppercase tracking-wider"><?= $r ?></p>
            <p class="text-2xl font-bold text-white mt-1"><?= $v ?></p>
        </div>
    <?php endforeach; ?>
</div>

<div class="mt-8 grid gap-8 lg:grid-cols-5">
    <section class="lg:col-span-3">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-lg font-semibold text-white">Hoje · <?= date('d/m') ?></h2>
            <a href="agenda.php" class="text-sm text-ouro">Ver agenda →</a>
        </div>
        <div class="space-y-3">
            <?php if (!$hojeLista): ?>
                <p class="text-neutral-500 text-sm">Nenhum agendamento para hoje.</p>
            <?php endif; ?>
            <?php foreach ($hojeLista as $a) include __DIR__ . '/_agendamento.php'; ?>
        </div>
    </section>

    <section class="lg:col-span-2 space-y-6">
        <form class="flex items-center gap-2">
            <label class="text-sm text-neutral-400">Mês</label>
            <input type="month" name="mes" value="<?= e($mes) ?>" onchange="this.form.submit()"
                class="bg-card border border-white/10 rounded-lg px-3 py-2 text-sm">
        </form>

        <div class="bg-card border border-white/5 rounded-xl p-4">
            <h3 class="font-semibold text-white mb-3">Comissões</h3>
            <table class="w-full text-sm">
                <thead class="text-neutral-500 text-left"><tr><th class="pb-2">Barbeiro</th><th>Atend.</th><th>Produziu</th><th class="text-right">Comissão</th></tr></thead>
                <tbody>
                <?php foreach ($porBarbeiro as $b): ?>
                    <tr class="border-t border-white/5">
                        <td class="py-2"><?= e($b['nome']) ?> <span class="text-neutral-500">(<?= (float)$b['comissao'] ?>%)</span></td>
                        <td><?= (int)$b['qtd'] ?></td>
                        <td><?= dinheiro($b['total']) ?></td>
                        <td class="text-right text-ouro"><?= dinheiro($b['total'] * $b['comissao'] / 100) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="bg-card border border-white/5 rounded-xl p-4">
            <h3 class="font-semibold text-white mb-3">Formas de pagamento</h3>
            <?php foreach (['pix' => 'Pix', 'cartao' => 'Cartão', 'dinheiro' => 'Dinheiro'] as $k => $r):
                $v = (float)($porPagamento[$k] ?? 0); $pct = $fatMes ? $v / $fatMes * 100 : 0; ?>
                <div class="mb-3">
                    <div class="flex justify-between text-sm"><span><?= $r ?></span><span><?= dinheiro($v) ?></span></div>
                    <div class="h-2 bg-white/5 rounded-full mt-1"><div class="h-2 bg-ouro rounded-full" style="width: <?= round($pct) ?>%"></div></div>
                </div>
            <?php endforeach; ?>
            <p class="text-xs text-neutral-500 mt-2">Faltas no mês: <?= (int)$faltasMes ?></p>
        </div>

        <div class="bg-card border border-white/5 rounded-xl p-4">
            <h3 class="font-semibold text-white mb-3">Serviços mais feitos</h3>
            <?php if (!$topServicos): ?><p class="text-sm text-neutral-500">Sem dados ainda.</p><?php endif; ?>
            <ol class="text-sm space-y-1">
                <?php foreach ($topServicos as $i => $s): ?>
                    <li class="flex justify-between"><span><?= $i + 1 ?>. <?= e($s['nome']) ?></span><span class="text-neutral-400"><?= (int)$s['qtd'] ?>x</span></li>
                <?php endforeach; ?>
            </ol>
        </div>
    </section>
</div>
<?php require __DIR__ . '/_rodape.php'; ?>
