const LAMA_TAMPIL = 3600;
let hitungan;

export function kabari(teks) {
    const kabar = document.querySelector('[data-kabar]');

    kabar.textContent = teks;
    kabar.toggleAttribute('data-tampil', true);
    clearTimeout(hitungan);
    hitungan = setTimeout(() => kabar.removeAttribute('data-tampil'), LAMA_TAMPIL);
}

export function tampilkanKabarAwal() {
    const teks = document.querySelector('[data-kabar]')?.textContent.trim();
    if (teks) kabari(teks);

    const sambutan = document.querySelector('[data-sambutan]');
    sambutan?.addEventListener('animationend', ({ target }) => target === sambutan && sambutan.remove());
}
