const LAMA_TERBANG = 260;

export function pasangTumpukan() {
    const tumpukan = document.querySelector('[data-tumpukan]');
    if (!tumpukan) return;

    const terbangkan = (arah, selesai) => {
        const kartu = tumpukan.lastElementChild;
        if (kartu.dataset.arah) return;
        kartu.dataset.arah = arah;
        setTimeout(() => selesai(kartu), LAMA_TERBANG);
    };

    tumpukan.addEventListener('click', ({ target }) => {
        if (!target.closest('[data-lewati]')) return;
        terbangkan('lewat', (kartu) => {
            delete kartu.dataset.arah;
            tumpukan.prepend(kartu);
            tumpukan.lastElementChild.querySelector('[data-lewati]').focus();
        });
    });
    tumpukan.addEventListener('submit', (kejadian) => {
        kejadian.preventDefault();
        terbangkan('setuju', () => kejadian.target.submit());
    });
}
