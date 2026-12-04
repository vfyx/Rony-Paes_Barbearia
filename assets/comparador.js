// Controle "arraste para comparar" dos cartões de antes e depois
document.querySelectorAll('.comparador').forEach(box => {
    const range = box.querySelector('input[type=range]');
    const mover = () => box.style.setProperty('--pos', range.value + '%');
    range.addEventListener('input', mover);
    mover();
});
