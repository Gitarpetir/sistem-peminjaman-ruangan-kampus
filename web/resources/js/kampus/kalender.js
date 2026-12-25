import { ikon } from './ikon';
import { bukaMunculan, tutupMunculan } from './munculan';
import { hariMinggu, keTanggal, keTeks, namaBulan, tambahHari, tanggalPanjang } from './waktu';

const NAMA_HARI = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const LANGKAH = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };

const awalBulan = (teks, geser = 0) => {
    const tanggal = keTanggal(teks);
    return keTeks(new Date(tanggal.getFullYear(), tanggal.getMonth() + geser, 1));
};

function isiBulan(acuan, { kini, hariIni, bisaDipilih, semuaHari, min, maks }) {
    const awal = awalBulan(acuan);
    const berikutnya = awalBulan(acuan, 1);
    const kolomAwal = ((keTanggal(awal).getDay() + 6) % 7) + 1;
    const tombolHari = [];

    for (let hari = awal; hari < berikutnya; hari = tambahHari(hari, 1)) {
        tombolHari.push(`<button type="button" data-tanggal="${hari}"
            ${hari === awal ? `style="grid-column-start:${kolomAwal}"` : ''}
            ${hari === hariIni ? 'class="ini"' : ''}
            aria-label="${tanggalPanjang(hari)}" aria-selected="${hari === kini}"
            ${bisaDipilih(hari) ? '' : 'disabled'}>${keTanggal(hari).getDate()}</button>`);
    }

    return `<div class="kepala-kalender">
            <button type="button" class="bulat" data-bulan="${awalBulan(acuan, -1)}" aria-label="Bulan sebelumnya" ${min && awal <= min ? 'disabled' : ''}>${ikon('kiri')}</button>
            <b aria-live="polite">${namaBulan(awal)}</b>
            <button type="button" class="bulat" data-bulan="${berikutnya}" aria-label="Bulan berikutnya" ${maks && berikutnya > maks ? 'disabled' : ''}>${ikon('kanan')}</button>
        </div>
        <div class="kisi-kalender angka">${NAMA_HARI.map((hari) => `<span>${hari}</span>`).join('')}${tombolHari.join('')}</div>
        ${semuaHari ? '' : '<p class="redup kecil">Sabtu hanya laboratorium. Minggu tutup.</p>'}`;
}

export function bukaKalender(pemicu, { kini, hariIni, min = '', maks = '', semuaHari = false, pakai }) {
    const kalender = document.createElement('div');
    const bisaDipilih = (hari) => (semuaHari || !hariMinggu(hari)) && (!min || hari >= min) && (!maks || hari <= maks);
    const gambar = (acuan) => {
        kalender.innerHTML = isiBulan(acuan, { kini, hariIni, bisaDipilih, semuaHari, min, maks });
    };

    kalender.className = 'kalender';
    kalender.role = 'dialog';
    kalender.ariaLabel = 'Pilih tanggal';
    gambar(kini || hariIni);

    kalender.addEventListener('click', (kejadian) => {
        const tombol = kejadian.target.closest('button');
        if (!tombol) return;
        if (tombol.dataset.bulan) {
            kejadian.stopPropagation();
            const arah = tombol.ariaLabel;
            gambar(tombol.dataset.bulan);
            kalender.querySelector(`[aria-label="${arah}"]`).focus();
            return;
        }
        tutupMunculan();
        pakai(tombol.dataset.tanggal);
    });
    kalender.addEventListener('keydown', (kejadian) => {
        const langkah = LANGKAH[kejadian.key];
        const asal = document.activeElement.dataset.tanggal;
        if (!langkah || !asal) return;
        kejadian.preventDefault();

        let tujuan = tambahHari(asal, langkah);
        if (!semuaHari && hariMinggu(tujuan)) tujuan = tambahHari(tujuan, Math.sign(langkah));
        if (!bisaDipilih(tujuan)) return;
        if (tujuan.slice(0, 7) !== asal.slice(0, 7)) gambar(tujuan);
        kalender.querySelector(`[data-tanggal="${tujuan}"]`).focus();
    });

    bukaMunculan(pemicu, kalender);
}
