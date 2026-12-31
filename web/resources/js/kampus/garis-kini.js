import { BUKA, TUTUP, jam } from './waktu';
import { kini, tiapMenit } from './waktu-nyata';

const JARAK_LABEL = 6.25;

export function pasangGarisKini() {
    tiapMenit(() => {
        const { tanggal, menit } = kini();
        const letak = ((menit - BUKA) / (TUTUP - BUKA)) * 100;

        document.querySelectorAll('[data-garis-kini]').forEach((garis) => {
            garis.hidden = garis.dataset.garisKini !== tanggal || letak < 0 || letak > 100;
            garis.style.setProperty('tegak' in garis.dataset ? 'top' : 'left', `${letak}%`);
            if ('jam' in garis.dataset) garis.textContent = jam(menit);
        });
        document.querySelectorAll('[data-label-jam]').forEach((label) => {
            label.hidden = label.dataset.hari === tanggal && Math.abs(Number(label.dataset.labelJam) - letak) <= JARAK_LABEL;
        });
    });
}
