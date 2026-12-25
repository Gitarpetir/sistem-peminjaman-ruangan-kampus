const ukuran = (bita) => bita < 1048576
    ? `${Math.max(1, Math.round(bita / 1024))} KB`
    : `${(bita / 1048576).toFixed(1).replace('.', ',')} MB`;

function pasangKotak(kotak) {
    const masukan = kotak.querySelector('input');
    const nama = kotak.querySelector('[data-nama-berkas]');
    const keterangan = kotak.querySelector('[data-keterangan-berkas]');
    const awal = [nama.textContent, keterangan.textContent];

    masukan.addEventListener('change', () => {
        const [berkas] = masukan.files;
        [nama.textContent, keterangan.textContent] = berkas ? [berkas.name, `${ukuran(berkas.size)}, klik untuk mengganti`] : awal;
    });
    kotak.addEventListener('dragover', (kejadian) => {
        kejadian.preventDefault();
        kotak.dataset.diseret = '';
    });
    kotak.addEventListener('dragleave', () => delete kotak.dataset.diseret);
    kotak.addEventListener('drop', (kejadian) => {
        kejadian.preventDefault();
        delete kotak.dataset.diseret;
        if (!kejadian.dataTransfer.files.length) return;
        masukan.files = kejadian.dataTransfer.files;
        masukan.dispatchEvent(new Event('change', { bubbles: true }));
    });
}

export function pasangUnggah() {
    document.querySelectorAll('[data-unggah]').forEach(pasangKotak);
    document.querySelectorAll('a[data-ikut]').forEach((tautan) => {
        const nama = tautan.dataset.ikut;
        document.querySelector(`input[name="${nama}"]`)?.addEventListener('change', ({ target }) => {
            const alamat = new URL(tautan.href);
            alamat.searchParams.set(nama, target.value);
            tautan.href = alamat;
        });
    });
}
