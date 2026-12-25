async function tandaiDibaca(wadah) {
    const baru = [...wadah.querySelectorAll('[data-belum-dibaca]')];
    if (!baru.length) return;

    const jawaban = await fetch(wadah.dataset.tandaiDibaca, {
        method: 'PATCH',
        keepalive: true,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify({ id: baru.map((butir) => butir.dataset.belumDibaca) }),
    }).catch(() => null);
    if (!jawaban?.ok) return;

    baru.forEach((butir) => butir.removeAttribute('data-belum-dibaca'));
    if ((await jawaban.json()).ada_baru) return;

    const lonceng = document.querySelector('[data-lonceng]');
    lonceng.querySelector('[data-tanda-baru]')?.remove();
    lonceng.setAttribute('aria-label', 'Notifikasi');
}

export function pasangNotifikasi() {
    if (!document.querySelector('[data-lonceng]')) return;

    const bacaHalaman = () => {
        const halaman = document.querySelector('main [data-tandai-dibaca]');
        if (halaman) tandaiDibaca(halaman);
    };

    document.addEventListener('click', ({ target }) => {
        const lonceng = target.closest('[data-lonceng]');
        if (lonceng) tandaiDibaca(document.getElementById(lonceng.dataset.buka));
    });
    document.addEventListener('data-berubah', bacaHalaman);
    bacaHalaman();
}
