const BENTUK = {
    inisial: (isi) => isi.split(/\s+/).slice(0, 2).map(([huruf = '']) => huruf).join('').toUpperCase(),
};

function bacaIsian(nama) {
    const kolom = document.querySelector(`form [name="${nama}"]`);
    if (!kolom?.value) return '';

    return (kolom.parentElement.querySelector('[data-teks]')?.textContent ?? kolom.value).trim();
}

export function pasangCermin() {
    const cermin = document.querySelectorAll('[data-cermin]');
    if (!cermin.length) return;

    const samakan = () => cermin.forEach((teks) => {
        const isi = bacaIsian(teks.dataset.cermin);
        const ubah = BENTUK[teks.dataset.bentuk] ?? ((utuh) => utuh);
        teks.textContent = isi ? ubah(isi) : teks.dataset.kosong;
    });

    document.addEventListener('input', samakan);
    document.addEventListener('change', samakan);
    samakan();
}
