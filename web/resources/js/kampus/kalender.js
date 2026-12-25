import { ikon } from './ikon';
import { bukaMunculan, tutupMunculan } from './munculan';
import { hariMinggu, keTanggal, keTeks, namaBulan, tambahHari, tanggalPanjang } from './waktu';

const NAMA_HARI = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const GAYA_BULAT = 'grid size-11 place-items-center rounded-full bg-kabut-tua transition-colors duration-200 hover:bg-kabut-pekat disabled:cursor-not-allowed disabled:opacity-40';
const GAYA_HARI = [
    'h-11 rounded-13 font-medium transition-colors duration-150 enabled:hover:bg-kabut-tua focus-visible:-outline-offset-3 disabled:cursor-not-allowed disabled:font-normal disabled:text-[#aaa5ba]',
    'data-hari-ini:inset-ring-2 data-hari-ini:inset-ring-lila aria-selected:bg-biru! aria-selected:text-white aria-selected:inset-ring-0',
].join(' ');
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
        tombolHari.push(`<button type="button" class="${GAYA_HARI}" data-tanggal="${hari}"
            ${hari === awal ? `style="grid-column-start:${kolomAwal}"` : ''}
            ${hari === hariIni ? 'data-hari-ini' : ''}
            aria-label="${tanggalPanjang(hari)}" aria-selected="${hari === kini}"
            ${bisaDipilih(hari) ? '' : 'disabled'}>${keTanggal(hari).getDate()}</button>`);
    }

    return `<div class="flex items-center justify-between">
            <button type="button" class="${GAYA_BULAT}" data-bulan="${awalBulan(acuan, -1)}" aria-label="Bulan sebelumnya" ${min && awal <= min ? 'disabled' : ''}>${ikon('kiri')}</button>
            <b class="font-judul text-sub leading-[1.2] font-semibold" aria-live="polite">${namaBulan(awal)}</b>
            <button type="button" class="${GAYA_BULAT}" data-bulan="${berikutnya}" aria-label="Bulan berikutnya" ${maks && berikutnya > maks ? 'disabled' : ''}>${ikon('kanan')}</button>
        </div>
        <div class="grid grid-cols-7 text-center tabular-nums">${NAMA_HARI.map((hari) => `<span class="pb-1.25 text-kecil text-redup">${hari}</span>`).join('')}${tombolHari.join('')}</div>
        ${semuaHari ? '' : '<p class="text-kecil text-redup">Sabtu hanya laboratorium. Minggu tutup.</p>'}`;
}

export function bukaKalender(pemicu, { kini, hariIni, min = '', maks = '', semuaHari = false, pakai }) {
    const kalender = document.createElement('div');
    const bisaDipilih = (hari) => (semuaHari || !hariMinggu(hari)) && (!min || hari >= min) && (!maks || hari <= maks);
    const gambar = (acuan) => {
        kalender.innerHTML = isiBulan(acuan, { kini, hariIni, bisaDipilih, semuaHari, min, maks });
    };

    kalender.className = 'grid w-[min(324px,100vw-34px)] gap-3.25 p-2';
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
