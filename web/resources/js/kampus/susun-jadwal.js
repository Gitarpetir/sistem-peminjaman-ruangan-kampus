const JEDA = 250;
const KETERANGAN = {
    kuliah: 'Jam selesai kuliah dihitung otomatis, 50 menit per SKS.',
    praktikum: 'Jam selesai praktikum diisi sendiri.',
};

export function pasangSusunJadwal() {
    const form = document.querySelector('form[data-susun-jadwal]');
    if (!form) return;

    const { jam_selesai: selesai } = form.elements;
    const pratinjau = document.querySelector('[data-pratinjau]');
    const pemilihKelas = form.querySelector('[data-pilihan-kelas] [data-pemilih]');
    const wadahPraktikum = form.querySelector('[data-pilihan-praktikum]');
    const jenis = () => form.elements.jenis_kegiatan.value;
    let jeda;
    let permintaan;

    function gantiPraktikum() {
        const kelas = JSON.parse(pemilihKelas.dataset.pemilih).find(({ nilai }) => String(nilai) === form.elements.kelas_id.value);
        const tombol = wadahPraktikum.querySelector('[data-pemilih]');
        const kosong = { nilai: '', teks: 'Pilih praktikum' };

        form.elements.mata_kuliah_id.value = '';
        tombol.dataset.pemilih = JSON.stringify([kosong, ...kelas?.praktikum ?? []]);
        tombol.dataset.kini = '';
        tombol.ariaLabel = `Praktikum: ${kosong.teks}`;
        tombol.querySelector('[data-teks]').textContent = kosong.teks;
    }

    function sesuaikanIsian() {
        const praktikum = jenis() === 'praktikum';

        selesai.readOnly = !praktikum;
        selesai.parentElement.querySelector('[data-pilih-jam]').hidden = !praktikum;
        form.querySelector('[data-keterangan-selesai]').textContent = KETERANGAN[jenis()];
        if (wadahPraktikum) {
            const pilihan = JSON.parse(wadahPraktikum.querySelector('[data-pemilih]').dataset.pemilih);
            wadahPraktikum.hidden = !praktikum || pilihan.length < 3;
        }
    }

    function tandaiRuang(status) {
        form.querySelectorAll('[data-ruang]').forEach((ruang) => {
            ruang.dataset.status = status[ruang.dataset.ruang] ?? '';
            ruang.querySelector('[data-status-ruang]').textContent = ruang.dataset.status;
        });
    }

    async function periksa() {
        permintaan?.abort();
        permintaan = new AbortController();
        if (!form.elements.kelas_id.value) return;

        const isian = new URLSearchParams([...new FormData(form)].filter(([nama]) => !nama.startsWith('_')));
        try {
            const jawaban = await fetch(`${form.dataset.susunJadwal}?${isian}`, {
                headers: { Accept: 'application/json' },
                signal: permintaan.signal,
            });
            const hasil = await jawaban.json();

            tandaiRuang(hasil.status ?? {});
            if (jawaban.ok) {
                pratinjau.innerHTML = hasil.isi;
                if (jenis() === 'kuliah') selesai.value = hasil.jam_selesai;
                return;
            }

            const pesan = document.createElement('p');
            pesan.className = 'text-redup';
            pesan.textContent = Object.values(hasil.errors ?? {}).flat()[0] ?? 'Pengecekan belum berhasil. Coba muat ulang halaman.';
            pratinjau.replaceChildren(pesan);
        } catch (galat) {
            if (galat.name !== 'AbortError') tandaiRuang({});
        }
    }

    form.addEventListener('input', () => {
        clearTimeout(jeda);
        jeda = setTimeout(periksa, JEDA);
    });
    form.addEventListener('change', ({ target }) => {
        if (target.name === 'kelas_id') gantiPraktikum();
        sesuaikanIsian();
        clearTimeout(jeda);
        jeda = setTimeout(periksa);
    });

    sesuaikanIsian();
    periksa();
}
