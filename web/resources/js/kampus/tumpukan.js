const LAMA_TERBANG = 260;

function terbangkan(tumpukan, arah, selesai) {
    const kartu = tumpukan.lastElementChild;
    if (kartu.dataset.arah) return;
    kartu.dataset.arah = arah;
    setTimeout(() => selesai(kartu), LAMA_TERBANG);
}

export function pasangTumpukan() {
    document.addEventListener('click', ({ target }) => {
        const tumpukan = target.closest('[data-lewati]')?.closest('[data-tumpukan]');
        if (!tumpukan) return;
        terbangkan(tumpukan, 'lewat', (kartu) => {
            delete kartu.dataset.arah;
            tumpukan.prepend(kartu);
            tumpukan.lastElementChild.querySelector('[data-lewati]').focus();
        });
    });
    document.addEventListener('submit', (kejadian) => {
        const tumpukan = kejadian.target.closest('[data-tumpukan]');
        if (!tumpukan) return;
        kejadian.preventDefault();
        terbangkan(tumpukan, 'setuju', () => kejadian.target.submit());
    });
}
