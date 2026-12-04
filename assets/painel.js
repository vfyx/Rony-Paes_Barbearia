// Painel: menu "Mais" do celular e aviso de agendamento novo (som + mensagem + contador).
(() => {
    // ---------- Menu "Mais" (celular) ----------
    const mais = document.getElementById('menuMais');
    const botaoMais = document.querySelector('[data-abrir-mais]');
    const abrirMais = (abrir) => {
        mais?.classList.toggle('hidden', !abrir);
        botaoMais?.setAttribute('aria-expanded', abrir ? 'true' : 'false');
    };
    botaoMais?.addEventListener('click', () => abrirMais(mais.classList.contains('hidden')));
    document.querySelectorAll('[data-fechar-mais]').forEach(el => el.addEventListener('click', () => abrirMais(false)));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') abrirMais(false); });

    // ---------- Aviso de agendamento novo ----------
    const painel = document.querySelector('[data-painel]');
    if (!painel) return;
    let ultimo = Number(painel.dataset.ultimoAgendamento || 0);
    const tituloOriginal = document.title.replace(/^\(\d+\)\s*/, '');

    // Som: o navegador só deixa tocar depois do primeiro toque/clique na página
    let audio = null;
    const liberarSom = () => { try { audio = audio || new (window.AudioContext || window.webkitAudioContext)(); audio.resume(); } catch {} };
    document.addEventListener('pointerdown', liberarSom, { once: true });
    document.addEventListener('keydown', liberarSom, { once: true });
    function tocar() {
        if (!audio || audio.state !== 'running') return;
        [[880, 0], [1320, 0.18]].forEach(([freq, atraso]) => {
            const o = audio.createOscillator(), g = audio.createGain();
            o.type = 'sine'; o.frequency.value = freq;
            const t = audio.currentTime + atraso;
            g.gain.setValueAtTime(0.0001, t);
            g.gain.exponentialRampToValueAtTime(0.25, t + 0.02);
            g.gain.exponentialRampToValueAtTime(0.0001, t + 0.35);
            o.connect(g).connect(audio.destination);
            o.start(t); o.stop(t + 0.4);
        });
    }

    function atualizarContador(n) {
        document.querySelectorAll('[data-badge-pendentes]').forEach(b => {
            b.textContent = n;
            b.classList.toggle('hidden', !n);
        });
        document.title = (n ? `(${n}) ` : '') + tituloOriginal;
    }

    function mostrarAviso(a) {
        const box = document.getElementById('avisos');
        const el = document.createElement('a');
        el.href = 'index.php#pendentes';
        el.className = 'pointer-events-auto flex gap-3 items-start bg-card border border-ouro/50 shadow-2xl rounded-xl p-4 transition duration-300 opacity-0 translate-y-[-8px]';
        el.innerHTML = `<span class="text-2xl">💈</span><span class="flex-1 text-sm">
            <b class="block text-ouro">Novo agendamento!</b>
            <span class="text-white"></span><span class="block text-neutral-400"></span>
            <span class="block text-xs text-neutral-500 mt-1">Toque para confirmar</span></span>`;
        el.querySelector('.text-white').textContent = a.cliente;
        el.querySelector('.text-neutral-400').textContent = `${a.servico} · ${a.barbeiro} · ${a.quando}`;
        box.prepend(el);
        requestAnimationFrame(() => el.classList.remove('opacity-0', 'translate-y-[-8px]'));
        setTimeout(() => { el.classList.add('opacity-0'); setTimeout(() => el.remove(), 400); }, 15000);

        // Notificação do sistema, se a pessoa ativou em "Minha conta" e o painel estiver em segundo plano
        if (document.hidden && 'Notification' in window && Notification.permission === 'granted') {
            try { new Notification('Novo agendamento', { body: `${a.cliente} · ${a.servico} · ${a.quando}`, icon: '../assets/favicon.png' }); } catch {}
        }
    }

    async function verificar() {
        try {
            const r = await fetch(`novidades.php?desde=${ultimo}`, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!r.ok) return;
            const d = await r.json();
            if (d.novos?.length) {
                d.novos.slice(-3).forEach(mostrarAviso);
                tocar();
            }
            ultimo = Math.max(ultimo, d.ultimo || 0);
            atualizarContador(d.pendentes || 0);
        } catch {}
    }
    setInterval(verificar, 30000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) verificar(); });
    window.painelVerificarAgora = verificar; // usado no teste do aviso em "Minha conta"
})();
