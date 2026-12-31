import { BUKA } from './waktu';

const SELISIH_WITA = 8 * 60 * 60 * 1000;
const MENIT = 60 * 1000;
const TOLERANSI = 1000;
const LANGKAH_MULAI = 10;

let selisihPerangkat = 0;

const sekarang = () => Date.now() + selisihPerangkat;

export function kini() {
    const [tanggal, pukul] = new Date(sekarang() + SELISIH_WITA).toISOString().split('T');
    const [jamnya, menit] = pukul.split(':').map(Number);

    return { tanggal, menit: jamnya * 60 + menit, pukul: pukul.slice(0, 8).replaceAll(':', '.') };
}

export function mulaiPalingAwal(tanggal) {
    const { tanggal: hariIni, menit } = kini();
    if (tanggal !== hariIni) return BUKA;

    return Math.max(BUKA, Math.ceil((menit + 1) / LANGKAH_MULAI) * LANGKAH_MULAI);
}

export function samakanWaktu(waktuServer, diterimaPada = Date.now()) {
    const selisih = waktuServer - diterimaPada;
    if (Math.abs(selisih - selisihPerangkat) > TOLERANSI) selisihPerangkat = selisih;
}

export function tulisJam() {
    const { pukul } = kini();
    document.querySelectorAll('[data-jam-berjalan]').forEach((teks) => { teks.textContent = pukul; });
}

export function tiapMenit(jalankan) {
    document.addEventListener('menit-berganti', jalankan);
    document.addEventListener('data-berubah', jalankan);
    jalankan();
}

export function pasangWaktuNyata() {
    const { waktu } = document.body.dataset;
    const [muat] = performance.getEntriesByType('navigation');
    if (waktu && muat?.type !== 'back_forward') samakanWaktu(Number(waktu), performance.timeOrigin + (muat?.responseStart ?? 0));

    let menitTerakhir = Math.floor(sekarang() / MENIT);
    let jeda;

    function detak() {
        clearTimeout(jeda);
        tulisJam();

        const menitIni = Math.floor(sekarang() / MENIT);
        if (menitIni !== menitTerakhir) {
            menitTerakhir = menitIni;
            document.dispatchEvent(new CustomEvent('menit-berganti'));
        }
        jeda = setTimeout(detak, 1000 - (sekarang() % 1000));
    }

    document.addEventListener('data-berubah', tulisJam);
    document.addEventListener('visibilitychange', () => document.hidden || detak());
    addEventListener('pageshow', ({ persisted }) => persisted && detak());
    detak();
}
