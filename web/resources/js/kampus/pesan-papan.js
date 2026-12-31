import { BUKA, jam, jamIsian, MENIT_SKS, rentangJam, TUTUP } from './waktu';
import { mulaiPalingAwal } from './waktu-nyata';

const KELIPATAN_MULAI = 30;
const SISA_MINIMAL = 10;
const GAYA = 'pointer-events-none absolute z-2 grid place-items-center rounded-13 bg-white text-kecil font-semibold whitespace-nowrap text-biru tabular-nums inset-ring-2 inset-ring-biru';

const persen = (menit) => `${(menit / (TUTUP - BUKA)) * 100}%`;

function menitDi({ clientX, clientY }, papan) {
    const { left, top, width, height } = papan.getBoundingClientRect();
    const bagian = 'tegak' in papan.dataset ? (clientY - top) / height : (clientX - left) / width;

    return BUKA + Math.min(Math.max(bagian, 0), 1) * (TUTUP - BUKA);
}

function cariCelah(kejadian) {
    const papan = kejadian.target.closest?.('[data-celah]');
    if (!papan || kejadian.target.closest('[data-kegiatan]')) return null;

    const { alamat, mulai: mulaiPapan, terisi } = JSON.parse(papan.dataset.celah);
    const palingAwal = Math.max(mulaiPapan, mulaiPalingAwal(new URL(alamat, location.href).searchParams.get('tanggal')));
    const menit = menitDi(kejadian, papan);
    const sedangTerisi = terisi.some(([mulai, selesai]) => mulai <= menit && menit < selesai);
    if (menit < palingAwal || sedangTerisi) return null;

    const kelipatan = Math.floor(menit / KELIPATAN_MULAI) * KELIPATAN_MULAI;
    const akhirSebelumnya = terisi.map(([, selesai]) => selesai).filter((selesai) => selesai <= menit);
    const mulai = Math.max(kelipatan, palingAwal, ...akhirSebelumnya);
    const batas = Math.min(TUTUP, ...terisi.map(([awal]) => awal).filter((awal) => awal >= mulai));
    if (batas - mulai < SISA_MINIMAL) return null;

    return { papan, alamat, mulai, batas, selesai: Math.min(mulai + MENIT_SKS, batas) };
}

function panjangkan(celah, kejadian) {
    const banyak = Math.max(1, Math.ceil((menitDi(kejadian, celah.papan) - celah.mulai) / MENIT_SKS));
    celah.selesai = Math.min(celah.mulai + banyak * MENIT_SKS, celah.batas);
}

const bisaMenggulir = ({ papan }, { pointerType }) => 'tegak' in papan.dataset && pointerType !== 'mouse';

function ajukan({ alamat, mulai, selesai }) {
    const tujuan = new URL(alamat, location.href);
    tujuan.searchParams.set('jam_mulai', jamIsian(mulai));
    tujuan.searchParams.set('jam_selesai', jamIsian(selesai));
    location.assign(tujuan);
}

export function pasangPesanPapan() {
    if (!document.querySelector('[data-celah]')) return;

    const bayangan = document.createElement('span');
    let tarikan = null;

    function gambar(celah) {
        if (!celah) return bayangan.remove();

        const { papan, mulai, selesai } = celah;
        const tegak = 'tegak' in papan.dataset;
        const [awal, panjang] = [persen(mulai - BUKA), persen(selesai - mulai)];

        bayangan.className = `${GAYA} ${tegak ? 'inset-x-1.25' : 'inset-y-1.25'}`;
        bayangan.style.cssText = tegak ? `top:${awal};height:${panjang}` : `left:${awal};width:${panjang}`;
        bayangan.textContent = tegak || selesai - mulai > MENIT_SKS ? rentangJam(mulai, selesai) : jam(mulai);
        if (bayangan.parentElement !== papan) papan.append(bayangan);
    }

    function lepaskan() {
        tarikan = null;
        gambar(null);
    }

    document.addEventListener('pointerdown', (kejadian) => {
        if (!kejadian.isPrimary || kejadian.button !== 0) return;
        tarikan = cariCelah(kejadian);
        if (!tarikan) return;
        tarikan.papan.setPointerCapture(kejadian.pointerId);
        if (!bisaMenggulir(tarikan, kejadian)) gambar(tarikan);
    });
    document.addEventListener('pointermove', (kejadian) => {
        if (!tarikan) return gambar(kejadian.pointerType === 'mouse' && !kejadian.buttons ? cariCelah(kejadian) : null);
        if (bisaMenggulir(tarikan, kejadian)) return;
        panjangkan(tarikan, kejadian);
        gambar(tarikan);
    });
    document.addEventListener('pointerup', () => {
        if (tarikan) ajukan(tarikan);
        tarikan = null;
    });
    document.addEventListener('pointercancel', lepaskan);
    document.addEventListener('keydown', ({ key }) => key === 'Escape' && lepaskan());
    document.documentElement.addEventListener('pointerleave', () => !tarikan && gambar(null));
    addEventListener('pageshow', ({ persisted }) => persisted && lepaskan());
}
