// Carrossel dos destaques na página inicial.
// Anda pelas setas, pelas bolinhas e sozinho a cada 5 s (para quando a pessoa mexe).
// Arrastar em cima da foto continua comparando o antes e depois.
document.querySelectorAll('[data-carrossel]').forEach(box => {
    const secao = box.closest('section');
    const trilho = box.querySelector('[data-carrossel-trilho]');
    const cartoes = [...trilho.children];
    const ant = secao.querySelector('[data-carrossel-ant]');
    const prox = secao.querySelector('[data-carrossel-prox]');
    const pontos = secao.querySelector('[data-carrossel-pontos]');
    let pagina = 0, timer = null, parado = false;

    const porTela = () => Math.max(1, Math.round(box.clientWidth / cartoes[0].getBoundingClientRect().width));
    const totalPaginas = () => Math.max(1, cartoes.length - porTela() + 1);

    function ir(n) {
        pagina = Math.max(0, Math.min(n, totalPaginas() - 1));
        const passo = cartoes[1] ? cartoes[1].offsetLeft - cartoes[0].offsetLeft : 0;
        trilho.style.transform = `translateX(${-pagina * passo}px)`;
        ant.disabled = pagina === 0;
        prox.disabled = pagina >= totalPaginas() - 1;
        desenharPontos();
    }

    function desenharPontos() {
        const n = totalPaginas();
        if (pontos.children.length !== n) {
            pontos.innerHTML = '';
            for (let i = 0; i < n; i++) {
                const b = document.createElement('button');
                b.type = 'button';
                b.setAttribute('aria-label', `Ir para o destaque ${i + 1}`);
                b.addEventListener('click', () => { parar(); ir(i); });
                pontos.appendChild(b);
            }
        }
        [...pontos.children].forEach((b, i) => {
            b.className = 'h-2 rounded-full transition-all ' + (i === pagina ? 'w-6 bg-ouro' : 'w-2 bg-white/25 hover:bg-white/50');
        });
        const unica = n <= 1;
        pontos.classList.toggle('hidden', unica);
        ant.classList.toggle('hidden', unica);
        prox.classList.toggle('hidden', unica);
    }

    function parar() { parado = true; clearInterval(timer); }
    function iniciar() {
        clearInterval(timer);
        if (parado || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        timer = setInterval(() => ir(pagina >= totalPaginas() - 1 ? 0 : pagina + 1), 5000);
    }

    ant.addEventListener('click', () => { parar(); ir(pagina - 1); });
    prox.addEventListener('click', () => { parar(); ir(pagina + 1); });
    box.addEventListener('pointerdown', parar);         // mexeu no antes/depois: não troca sozinho
    box.addEventListener('mouseenter', () => clearInterval(timer));
    box.addEventListener('mouseleave', iniciar);
    window.addEventListener('resize', () => ir(pagina));

    ir(0);
    iniciar();
});
