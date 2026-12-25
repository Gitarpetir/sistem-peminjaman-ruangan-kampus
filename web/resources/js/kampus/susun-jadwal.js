import { pasangPemeriksa } from './pemeriksa';
import { bukaPintu, gantiPintu } from './pintu-ruang';

const KETERANGAN = {
    kuliah: 'Jam selesai kuliah dihitung otomatis, 50 menit per SKS.',
    praktikum: 'Jam selesai praktikum diisi sendiri.',
};

export function pasangSusunJadwal() {
    const form = document.querySelector('form[data-susun-jadwal]');
    if (!form) return;

    const { jam_selesai: selesai } = form.elements;
    const pratinjau = document.querySelector('[data-pratinjau]');
    const papan = pratinjau.parentElement;
    const pemilihKelas = form.querySelector('[data-pilihan-kelas] [data-pemilih]');
    const wadahPraktikum = form.querySelector('[data-pilihan-praktikum]');
    const jenis = () => form.elements.jenis_kegiatan.value;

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

    form.addEventListener('change', ({ target }) => {
        if (target.name === 'kelas_id') gantiPraktikum();
        if (target.name === 'ruangan_id') gantiPintu(form, papan);
        sesuaikanIsian();
    });
    sesuaikanIsian();
    gantiPintu(form, papan);

    pasangPemeriksa(form, form.dataset.susunJadwal, {
        siap: () => form.elements.kelas_id.value !== '',
        terima(hasil) {
            pratinjau.innerHTML = hasil.isi;
            bukaPintu(papan, hasil.status[form.elements.ruangan_id.value] === 'Kosong');
            if (jenis() === 'kuliah') selesai.value = hasil.jam_selesai;
        },
        tolak(teks) {
            const pesan = document.createElement('p');
            pesan.className = 'text-redup';
            pesan.textContent = teks;
            pratinjau.replaceChildren(pesan);
            bukaPintu(papan, false);
        },
    });
}
