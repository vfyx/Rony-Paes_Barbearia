<?php
/** Botões de fechamento de um atendimento: forma de pagamento + Concluir, e Faltou.
 *  Espera $p (com 'id') e $voltarFech (página para voltar depois). */
?>
<form method="post" action="acao.php" class="flex flex-wrap gap-2 text-sm">
    <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="voltar" value="<?= e($voltarFech) ?>">
    <select name="pagamento" aria-label="Forma de pagamento" class="bg-fundo border border-white/10 rounded-lg px-2 py-2">
        <option value="pix">Pix</option><option value="cartao">Cartão</option><option value="dinheiro">Dinheiro</option>
    </select>
    <button name="acao" value="concluir" class="bg-green-600 hover:bg-green-500 text-white font-semibold px-3 py-2 rounded-lg">Concluir</button>
    <button name="acao" value="falta" onclick="return confirm('Marcar que o cliente faltou?')"
        class="px-3 py-2 rounded-lg border border-red-500/30 text-red-400 hover:border-red-400">Faltou</button>
</form>
