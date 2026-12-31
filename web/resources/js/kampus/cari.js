const JEDA = 250;

export function pasangCari() {
    const form = document.querySelector('form[data-cari]');
    if (!form) return;

    let jeda;
    let permintaan;

    async function segarkan() {
        clearTimeout(jeda);
        permintaan?.abort();
        permintaan = new AbortController();

        const isian = [...new FormData(form)].filter(([, nilai]) => nilai.trim());
        const alamat = isian.length ? `${form.action}?${new URLSearchParams(isian)}` : form.action;

        try {
            const jawaban = await fetch(alamat, { signal: permintaan.signal });
            if (!jawaban.ok || jawaban.redirected) return location.assign(alamat);

            const halaman = new DOMParser().parseFromString(await jawaban.text(), 'text/html');
            document.querySelectorAll('[data-segar]').forEach((bagian) => {
                const baru = halaman.querySelector(`[data-segar="${bagian.dataset.segar}"]`);
                if (baru) bagian.replaceWith(baru);
            });
            history.replaceState(null, '', alamat);
            document.dispatchEvent(new CustomEvent('bagian-disegarkan'));
        } catch (galat) {
            if (galat.name !== 'AbortError') location.assign(alamat);
        }
    }

    form.addEventListener('input', () => {
        clearTimeout(jeda);
        jeda = setTimeout(segarkan, JEDA);
    });
    form.addEventListener('change', ({ target }) => target.type === 'hidden' && segarkan());
    form.addEventListener('submit', (kejadian) => {
        kejadian.preventDefault();
        segarkan();
    });
}
