// Fotos do painel: reduz no próprio celular/computador antes de enviar (fica leve e rápido no site)
// e mostra a prévia. Uso: <input type="file" class="foto-input" data-alvo="X"> + <img id="prev-X"> + <span id="txt-X">.
// Um formulário com data-enviando mostra "Enviando…" no botão [data-botao-envio] ao enviar.
(() => {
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
            if (prev) { prev.src = URL.createObjectURL(menor); prev.classList.remove('hidden'); }
            document.getElementById('txt-' + input.dataset.alvo)?.classList.add('hidden');
        });
    });
    document.querySelectorAll('form[data-enviando]').forEach(form => {
        form.addEventListener('submit', () => {
            const b = form.querySelector('[data-botao-envio]');
            if (b) { b.disabled = true; b.textContent = 'Enviando…'; }
        });
    });
})();
