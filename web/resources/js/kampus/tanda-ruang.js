import { BUKA, TUTUP, jam } from './waktu';
import { kini, tiapMenit } from './waktu-nyata';

function akhirPemakaian(terisi, sejak) {
    return terisi.reduce((akhir, [mulai, selesai]) => (mulai <= akhir ? Math.max(akhir, selesai) : akhir), sejak);
}

export function keadaanRuang({ tutup, terisi }, mulai, selesai = mulai + 1) {
    if (tutup || mulai < BUKA || selesai > TUTUP) return { status: 'Tutup', batas: '' };

    const pemakaian = terisi.find(([awal, akhir]) => awal < selesai && akhir > mulai);
    if (!pemakaian) {
        const berikutnya = terisi.find(([awal]) => awal >= selesai)?.[0] ?? TUTUP;
        return { status: 'Kosong', batas: `sampai ${jam(berikutnya)}` };
    }

    const [awal, akhir] = pemakaian;
    return { status: 'Terisi', batas: awal > mulai ? `mulai ${jam(awal)}` : `sampai ${jam(akhirPemakaian(terisi, akhir))}` };
}

export function isiTanda(tanda, { status = '', batas = '' } = {}) {
    tanda.dataset.status = status;
    tanda.querySelector('b').textContent = status;
    tanda.querySelector('small').textContent = batas;
}

export function pasangTandaKini() {
    tiapMenit(() => {
        const { tanggal, menit } = kini();

        document.querySelectorAll('[data-tanda-kini]').forEach((tanda) => {
            const pemakaian = JSON.parse(tanda.dataset.tandaKini);
            isiTanda(tanda, pemakaian.tanggal === tanggal ? keadaanRuang(pemakaian, menit) : {});
        });
    });
}
