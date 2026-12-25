import { bukaDaftar } from './daftar';
import { bukaKalender } from './kalender';
import { BUKA, jam, menitDari, namaHari, tanggalLengkap, tanggalSingkat, TUTUP } from './waktu';

const LANGKAH = 10;
const POLA_JAM = /^\d{1,2}([.:]\d{2})?$/;

const bacaJam = (teks) => POLA_JAM.test(teks.trim()) ? menitDari(teks.includes('.') || teks.includes(':') ? teks : `${teks}.00`) : null;

function pilihTanggal(tombol) {
    const masukan = tombol.parentElement.querySelector('input[type=hidden]');
    const { hariIni, min, maks } = tombol.dataset;
    const semuaHari = 'semuaHari' in tombol.dataset;

    bukaKalender(tombol, {
        kini: masukan.value,
        hariIni,
        min,
        semuaHari,
        maks,
        pakai(tanggal) {
            masukan.value = tanggal;
            tombol.querySelector('[data-teks]').textContent = semuaHari
                ? tanggalLengkap(tanggal)
                : `${namaHari(tanggal)}, ${tanggalSingkat(tanggal)}`;
            masukan.dispatchEvent(new Event('change', { bubbles: true }));
        },
    });
}

function pilihJam(tombol) {
    const masukan = tombol.parentElement.querySelector('input');
    const mulai = bacaJam(tombol.form.elements.jam_mulai.value) ?? BUKA;
    const awal = masukan.name === 'jam_selesai' ? mulai + LANGKAH : BUKA;
    const akhir = masukan.name === 'jam_selesai' ? TUTUP : TUTUP - LANGKAH;
    const banyak = Math.max(0, Math.floor((akhir - awal) / LANGKAH) + 1);

    bukaDaftar(tombol, {
        label: tombol.ariaLabel,
        pilihan: Array.from({ length: banyak }, (_, urutan) => jam(awal + urutan * LANGKAH)).map((teks) => ({ nilai: teks, teks })),
        kini: masukan.value,
        pakai(nilai) {
            masukan.value = nilai;
            masukan.dispatchEvent(new Event('change', { bubbles: true }));
        },
    });
}

function pasangDurasi(form) {
    const { jam_mulai: mulai, jam_selesai: selesai } = form.elements;
    const hitung = () => bacaJam(selesai.value) - bacaJam(mulai.value);
    let durasi = hitung();

    form.addEventListener('change', ({ target }) => {
        if (target !== mulai && target !== selesai) return;

        const menit = bacaJam(target.value);
        if (menit === null) return;

        target.value = jam(menit);
        if (target === mulai && durasi > 0 && menit < TUTUP) selesai.value = jam(Math.min(TUTUP, menit + durasi));
        else durasi = hitung();
    });
}

export function pasangIsianWaktu() {
    document.querySelectorAll('form[data-isian-waktu]').forEach(pasangDurasi);
    document.addEventListener('click', ({ target }) => {
        const tanggal = target.closest('[data-pilih-tanggal]');
        if (tanggal) return pilihTanggal(tanggal);

        const tombolJam = target.closest('[data-pilih-jam]');
        if (tombolJam) pilihJam(tombolJam);
    });
}
