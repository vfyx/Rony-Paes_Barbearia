// Fluxo de agendamento em 4 passos (JS puro)
(() => {
    const A = window.APP;
    const estado = { passo: 1, servico: null, barbeiro: null, data: null, hora: null };
    const $ = (s, el = document) => el.querySelector(s);
    const $$ = (s, el = document) => [...el.querySelectorAll(s)];
    const SEL = ['border-ouro', 'bg-ouro/10'];

    const nomeServico = () => A.servicos.find(s => s.id == estado.servico);
    const nomeBarbeiro = () => estado.barbeiro == 0 ? 'Qualquer barbeiro' : (A.barbeiros.find(b => b.id == estado.barbeiro) || {}).nome;
    const moeda = v => Number(v).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
    const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

    function irPara(n) {
        estado.passo = n;
        $$('[data-passo]').forEach(s => s.classList.toggle('hidden', +s.dataset.passo !== n));
        $$('#progresso li').forEach(li => {
            const ativo = +li.dataset.p <= n;
            li.classList.toggle('border-ouro', ativo);
            li.classList.toggle('text-ouro', ativo);
            li.classList.toggle('border-white/10', !ativo);
        });
        $('#progresso').classList.toggle('hidden', n === 5);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function marcar(lista, btn) {
        lista.forEach(b => b.classList.remove(...SEL));
        btn.classList.add(...SEL);
    }

    // Passo 1
    const btnsServ = $$('[data-servico]');
    btnsServ.forEach(btn => btn.addEventListener('click', () => {
        estado.servico = +btn.dataset.servico;
        marcar(btnsServ, btn);
        irPara(2);
    }));

    // Passo 2
    const btnsBarb = $$('[data-barbeiro]');
    btnsBarb.forEach(btn => btn.addEventListener('click', () => {
        estado.barbeiro = +btn.dataset.barbeiro;
        marcar(btnsBarb, btn);
        montarDias();
        irPara(3);
    }));

    // Passo 3: dias
    function montarDias() {
        const box = $('#dias');
        box.innerHTML = '';
        const semana = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
        const hoje = new Date();
        for (let i = 0; i <= A.diasAntecedencia; i++) {
            const d = new Date(hoje.getFullYear(), hoje.getMonth(), hoje.getDate() + i);
            const b = document.createElement('button');
            b.type = 'button';
            b.dataset.data = iso(d);
            b.className = 'dia snap-start shrink-0 w-16 bg-card border border-white/5 rounded-xl py-3 text-center hover:border-ouro/60 transition';
            b.innerHTML = `<span class="block text-xs text-neutral-500">${i === 0 ? 'Hoje' : semana[d.getDay()]}</span>
                           <span class="block text-xl font-semibold text-white">${d.getDate()}</span>
                           <span class="block text-[10px] text-neutral-500">${d.toLocaleString('pt-BR', { month: 'short' }).replace('.', '')}</span>`;
            b.addEventListener('click', () => { marcar($$('.dia'), b); estado.data = b.dataset.data; carregarHoras(); });
            box.appendChild(b);
        }
        // seleciona o primeiro dia automaticamente
        box.firstElementChild.click();
    }

    async function carregarHoras() {
        const box = $('#horas');
        box.innerHTML = '<p class="col-span-full text-neutral-500 text-sm">Carregando…</p>';
        $('#semHoras').classList.add('hidden');
        const url = `api/horarios.php?servico=${estado.servico}&barbeiro=${estado.barbeiro}&data=${estado.data}`;
        try {
            const r = await fetch(url);
            const { horarios = [] } = await r.json();
            box.innerHTML = '';
            if (!horarios.some(h => !h.ocupado)) { box.innerHTML = ''; $('#semHoras').classList.remove('hidden'); return; }
            horarios.forEach(h => {
                const b = document.createElement('button');
                b.type = 'button';
                if (h.ocupado) {
                    // Já reservado: aparece em vermelho e não pode ser clicado
                    b.disabled = true;
                    b.title = 'Horário já reservado';
                    b.className = 'bg-red-500/10 border border-red-500/30 rounded-lg py-2 font-semibold text-red-400/80 cursor-not-allowed leading-tight';
                    b.innerHTML = `<span class="line-through">${h.hora}</span><span class="block text-[10px] font-normal uppercase tracking-wide">Reservado</span>`;
                    box.appendChild(b);
                    return;
                }
                b.className = 'hora bg-card border border-white/5 rounded-lg py-3 font-semibold text-white hover:border-ouro/60 transition';
                b.textContent = h.hora;
                b.addEventListener('click', () => {
                    marcar($$('.hora'), b);
                    estado.hora = h.hora;
                    montarResumo();
                    irPara(4);
                });
                box.appendChild(b);
            });
        } catch {
            box.innerHTML = '<p class="col-span-full text-red-400 text-sm">Erro ao carregar horários. Verifique sua conexão.</p>';
        }
    }

    // Passo 4
    function montarResumo() {
        const s = nomeServico();
        const [y, m, d] = estado.data.split('-');
        $('#resumo').innerHTML = `
            <p><span class="text-neutral-500">Serviço:</span> <b class="text-white">${s.nome}</b> · ${moeda(s.preco)}</p>
            <p><span class="text-neutral-500">Barbeiro:</span> <b class="text-white">${nomeBarbeiro()}</b></p>
            <p><span class="text-neutral-500">Quando:</span> <b class="text-white">${d}/${m}/${y} às ${estado.hora}</b></p>`;
        // Preenche dados salvos de agendamentos anteriores neste aparelho
        try {
            const salvo = JSON.parse(localStorage.getItem('cliente') || '{}');
            if (salvo.nome && !$('#nome').value) $('#nome').value = salvo.nome;
            if (salvo.telefone && !$('#telefone').value) $('#telefone').value = salvo.telefone;
        } catch {}
    }

    // Máscara de telefone
    $('#telefone').addEventListener('input', e => {
        let v = e.target.value.replace(/\D/g, '').slice(0, 11);
        if (v.length > 6) v = `(${v.slice(0, 2)}) ${v.slice(2, v.length - 4)}-${v.slice(-4)}`;
        else if (v.length > 2) v = `(${v.slice(0, 2)}) ${v.slice(2)}`;
        e.target.value = v;
    });

    $('#formDados').addEventListener('submit', async e => {
        e.preventDefault();
        const erro = $('#erro');
        erro.classList.add('hidden');
        const btn = $('#btnConfirmar');
        btn.disabled = true;
        btn.textContent = 'Confirmando…';
        const corpo = {
            csrf: A.csrf, servico: estado.servico, barbeiro: estado.barbeiro,
            data: estado.data, hora: estado.hora,
            nome: $('#nome').value.trim(), telefone: $('#telefone').value,
        };
        try {
            const r = await fetch('api/agendar.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(corpo) });
            const j = await r.json();
            if (!r.ok) throw new Error(j.erro || 'Erro ao agendar.');
            try { localStorage.setItem('cliente', JSON.stringify({ nome: corpo.nome, telefone: corpo.telefone })); } catch {}
            sucesso(j);
        } catch (ex) {
            erro.textContent = ex.message;
            erro.classList.remove('hidden');
            if (/ocupado/.test(ex.message)) setTimeout(() => { irPara(3); carregarHoras(); }, 1500);
        } finally {
            btn.disabled = false;
            btn.textContent = 'Confirmar agendamento';
        }
    });

    function sucesso(j) {
        $('#confirmacao').innerHTML = `
            <p><span class="text-neutral-500">Serviço:</span> <b class="text-white">${j.servico}</b> · ${j.preco}</p>
            <p><span class="text-neutral-500">Barbeiro:</span> <b class="text-white">${j.barbeiro}</b></p>
            <p><span class="text-neutral-500">Quando:</span> <b class="text-white">${j.quando}</b></p>
            <p class="pt-2 text-neutral-400">Você vai receber um lembrete no WhatsApp antes do horário.</p>`;
        const gcal = new URL('https://calendar.google.com/calendar/render');
        gcal.searchParams.set('action', 'TEMPLATE');
        gcal.searchParams.set('text', `${j.servico} - ${A.nomeBarbearia}`);
        gcal.searchParams.set('dates', `${j.inicio_iso}/${j.fim_iso}`);
        gcal.searchParams.set('location', A.endereco);
        $('#linkAgenda').href = gcal.toString();
        $('#linkCancelar').href = `cancelar.php?t=${j.token}`;
        irPara(5);
    }

    $$('.voltar').forEach(b => b.addEventListener('click', () => irPara(estado.passo - 1)));

    // Começa já no passo 2 se veio de um link de serviço
    irPara(1);
    if (A.servicoInicial) {
        const b = $(`[data-servico="${A.servicoInicial}"]`);
        if (b) b.click();
    }
})();
