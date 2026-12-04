<?php
/** Card de um agendamento com ações. Espera $a (linha de agendamentos com joins). */
$cores = [
    'agendado'  => 'bg-blue-500/15 text-blue-300',
    'concluido' => 'bg-green-500/15 text-green-300',
    'cancelado' => 'bg-neutral-500/15 text-neutral-400',
    'falta'     => 'bg-red-500/15 text-red-300',
];
$voltar = e($_SERVER['REQUEST_URI']);
?>
<div class="bg-card border border-white/5 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center gap-3">
    <div class="sm:w-20 shrink-0">
        <p class="text-2xl font-bold text-white"><?= substr($a['inicio'], 11, 5) ?></p>
        <p class="text-xs text-neutral-500">até <?= substr($a['fim'], 11, 5) ?></p>
    </div>
    <div class="flex-1 min-w-0">
        <p class="font-semibold text-white truncate"><?= e($a['cliente_nome']) ?>
            <span class="ml-2 text-xs px-2 py-0.5 rounded-full <?= $cores[$a['status']] ?? '' ?>"><?= e($a['status']) ?></span>
            <?php if ($a['status'] === 'agendado'): ?>
                <?= !empty($a['confirmado'])
                    ? '<span class="ml-1 text-xs px-2 py-0.5 rounded-full bg-green-500/15 text-green-300">confirmado ✓</span>'
                    : '<span class="ml-1 text-xs px-2 py-0.5 rounded-full bg-yellow-500/15 text-yellow-300">aguardando confirmação</span>' ?>
            <?php endif; ?>
        </p>
        <p class="text-sm text-neutral-400"><?= e($a['servico_nome']) ?> · <?= e($a['barbeiro_nome']) ?> · <?= dinheiro($a['preco']) ?>
            <?= $a['pagamento'] ? ' · ' . e(strtoupper($a['pagamento'])) : '' ?></p>
        <a href="<?= e(link_whatsapp($a['telefone'])) ?>" target="_blank" class="text-xs text-neutral-500 hover:text-ouro"><?= e(formatar_telefone($a['telefone'])) ?></a>
    </div>
    <div class="flex flex-wrap gap-2 text-sm">
        <?php if ($a['status'] === 'agendado'): ?>
            <?php if (empty($a['confirmado'])): ?>
                <form method="post" action="acao.php">
                    <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><input type="hidden" name="voltar" value="<?= $voltar ?>">
                    <button name="acao" value="confirmar" class="bg-ouro text-black font-semibold px-3 py-2 rounded-lg">Confirmar</button>
                </form>
            <?php endif; ?>
            <form method="post" action="acao.php" class="flex gap-1">
                <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><input type="hidden" name="voltar" value="<?= $voltar ?>">
                <input type="hidden" name="acao" value="concluir">
                <select name="pagamento" class="bg-fundo border border-white/10 rounded-lg px-2">
                    <option value="pix">Pix</option><option value="cartao">Cartão</option><option value="dinheiro">Dinheiro</option>
                </select>
                <button class="bg-green-600 hover:bg-green-500 text-white px-3 py-2 rounded-lg">Concluir</button>
            </form>
            <a href="acao.php?acao=lembrete&id=<?= $a['id'] ?>&csrf=<?= csrf_token() ?>" target="_blank"
               class="px-3 py-2 rounded-lg border border-white/10 hover:border-[#25D366] <?= $a['lembrete_enviado'] ? 'text-neutral-500' : '' ?>"
               title="Enviar lembrete no WhatsApp">💬<?= $a['lembrete_enviado'] ? ' ✓' : '' ?></a>
            <form method="post" action="acao.php">
                <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><input type="hidden" name="voltar" value="<?= $voltar ?>">
                <button name="acao" value="falta" class="px-3 py-2 rounded-lg border border-white/10 hover:border-red-400" title="Cliente faltou">Faltou</button>
                <button name="acao" value="cancelar" class="px-3 py-2 rounded-lg border border-white/10 hover:border-red-400" title="Cancelar">✕</button>
            </form>
        <?php else: ?>
            <form method="post" action="acao.php">
                <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><input type="hidden" name="voltar" value="<?= $voltar ?>">
                <button name="acao" value="reabrir" class="px-3 py-2 rounded-lg border border-white/10 hover:border-ouro text-neutral-400">Reabrir</button>
            </form>
        <?php endif; ?>
    </div>
</div>
