<?php
require __DIR__ . '/includes/functions.php';
$cfg = config();
$servicos = db()->query('SELECT id, nome, preco, duracao FROM servicos WHERE ativo = 1 ORDER BY ordem, nome')->fetchAll();
$barbeiros = db()->query('SELECT id, nome, especialidade, foto FROM barbeiros WHERE ativo = 1 ORDER BY ordem, nome')->fetchAll();
$titulo = 'Agendar horário | ' . $cfg['nome'];
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/nav.php';
?>
<main class="max-w-2xl mx-auto px-4 pt-24 pb-10">
    <?= titulo_secao('Agendamento', 'Agende seu horário', 'h1') ?>

    <!-- Progresso -->
    <ol id="progresso" class="mt-6 grid grid-cols-4 gap-2 text-[11px] uppercase tracking-wider text-neutral-500">
        <li data-p="1" class="border-t-4 border-white/10 pt-2">Serviço</li>
        <li data-p="2" class="border-t-4 border-white/10 pt-2">Barbeiro</li>
        <li data-p="3" class="border-t-4 border-white/10 pt-2">Horário</li>
        <li data-p="4" class="border-t-4 border-white/10 pt-2">Seus dados</li>
    </ol>

    <!-- Passo 1: serviço -->
    <section data-passo="1" class="mt-8">
        <h2 class="text-lg font-semibold text-white mb-4">Qual serviço?</h2>
        <div class="grid gap-3" id="listaServicos">
            <?php foreach ($servicos as $s): ?>
                <button type="button" data-servico="<?= $s['id'] ?>"
                    class="opcao text-left bg-card border border-white/5 rounded-xl p-4 flex justify-between items-center hover:border-ouro/60 transition">
                    <span>
                        <span class="block font-semibold text-white"><?= e($s['nome']) ?></span>
                        <span class="text-sm text-neutral-500"><?= (int)$s['duracao'] ?> min</span>
                    </span>
                    <span class="text-ouro font-bold"><?= dinheiro($s['preco']) ?></span>
                </button>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Passo 2: barbeiro -->
    <section data-passo="2" class="mt-8 hidden">
        <h2 class="text-lg font-semibold text-white mb-4">Com quem?</h2>
        <div class="grid gap-3 sm:grid-cols-2">
            <?php foreach ($barbeiros as $b): ?>
                <button type="button" data-barbeiro="<?= $b['id'] ?>"
                    class="opcao text-left bg-card border border-white/5 rounded-xl p-4 flex items-center gap-3 hover:border-ouro/60 transition">
                    <?php if ($b['foto']): ?>
                        <img src="<?= e($b['foto']) ?>" alt="" class="w-12 h-12 rounded-full object-cover">
                    <?php else: ?>
                        <span class="w-12 h-12 rounded-full border border-ouro text-white flex items-center justify-center font-script text-2xl"><?= e(mb_substr($b['nome'], 0, 1)) ?></span>
                    <?php endif; ?>
                    <span><span class="block font-semibold text-white"><?= e($b['nome']) ?></span><span class="text-sm text-neutral-500"><?= e($b['especialidade']) ?></span></span>
                </button>
            <?php endforeach; ?>
        </div>
        <button type="button" class="voltar mt-6 text-sm text-neutral-400 hover:text-white">← Voltar</button>
    </section>

    <!-- Passo 3: data e hora -->
    <section data-passo="3" class="mt-8 hidden">
        <h2 class="text-lg font-semibold text-white mb-4">Escolha o dia</h2>
        <div id="dias" class="flex gap-2 overflow-x-auto pb-2 -mx-4 px-4 snap-x"></div>
        <h2 class="text-lg font-semibold text-white mt-6 mb-4">Horários disponíveis</h2>
        <div id="horas" class="grid grid-cols-4 sm:grid-cols-5 gap-2"></div>
        <p id="semHoras" class="hidden text-neutral-400 text-sm">Nenhum horário livre nesse dia. Tente outra data 😉</p>
        <button type="button" class="voltar mt-6 text-sm text-neutral-400 hover:text-white">← Voltar</button>
    </section>

    <!-- Passo 4: dados -->
    <section data-passo="4" class="mt-8 hidden">
        <div id="resumo" class="bg-card border border-ouro/30 rounded-xl p-4 text-sm space-y-1"></div>
        <form id="formDados" class="mt-6 space-y-4">
            <div>
                <label class="block text-sm mb-1" for="nome">Seu nome</label>
                <input id="nome" required maxlength="80" autocomplete="name"
                    class="w-full bg-card border border-white/10 rounded-xl px-4 py-3 focus:outline-none focus:border-ouro">
            </div>
            <div>
                <label class="block text-sm mb-1" for="telefone">WhatsApp</label>
                <input id="telefone" required inputmode="tel" autocomplete="tel" placeholder="(00) 00000-0000"
                    class="w-full bg-card border border-white/10 rounded-xl px-4 py-3 focus:outline-none focus:border-ouro">
                <p class="text-xs text-neutral-500 mt-1">Usamos só para confirmar e lembrar do seu horário.</p>
            </div>
            <p id="erro" class="hidden text-red-400 text-sm"></p>
            <button id="btnConfirmar" class="w-full bg-ouro text-black font-semibold py-4 rounded-full hover:brightness-110 transition disabled:opacity-50">
                Confirmar agendamento
            </button>
        </form>
        <button type="button" class="voltar mt-6 text-sm text-neutral-400 hover:text-white">← Voltar</button>
    </section>

    <!-- Sucesso -->
    <section data-passo="5" class="mt-8 hidden text-center">
        <div class="w-20 h-20 mx-auto rounded-full bg-ouro/15 text-ouro flex items-center justify-center text-4xl">✓</div>
        <h2 class="font-script text-5xl text-white mt-4">Tá marcado!</h2>
        <div id="confirmacao" class="mt-4 bg-card border border-white/5 rounded-xl p-5 text-left text-sm space-y-1"></div>
        <div class="mt-6 grid gap-3">
            <a id="linkAgenda" target="_blank" class="border border-white/20 py-3 rounded-full hover:border-ouro">📅 Adicionar ao Google Agenda</a>
            <a id="linkCancelar" class="text-sm text-neutral-400 hover:text-white">Precisa desmarcar? Clique aqui</a>
        </div>
    </section>
</main>

<script>
    window.APP = {
        csrf: <?= json_encode(csrf_token()) ?>,
        servicos: <?= json_encode($servicos, JSON_UNESCAPED_UNICODE) ?>,
        barbeiros: <?= json_encode($barbeiros, JSON_UNESCAPED_UNICODE) ?>,
        diasAntecedencia: <?= (int)$cfg['dias_antecedencia'] ?>,
        nomeBarbearia: <?= json_encode($cfg['nome'], JSON_UNESCAPED_UNICODE) ?>,
        endereco: <?= json_encode($cfg['endereco'], JSON_UNESCAPED_UNICODE) ?>,
        servicoInicial: <?= (int)($_GET['servico'] ?? 0) ?>,
    };
</script>
<script src="assets/agendar.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
