const LAMA_TAMPIL = 3600;
let hitungan;

export function kabari(teks) {
    const kabar = document.querySelector('[data-kabar]');

    kabar.textContent = teks;
    kabar.classList.add('tampil');
    clearTimeout(hitungan);
    hitungan = setTimeout(() => kabar.classList.remove('tampil'), LAMA_TAMPIL);
}

export function tampilkanKabarAwal() {
    const teks = document.querySelector('[data-kabar]')?.textContent.trim();
    if (teks) kabari(teks);

    const sambutan = document.querySelector('[data-sambutan]');
    sambutan?.addEventListener('animationend', ({ target }) => target === sambutan && sambutan.remove());
}
