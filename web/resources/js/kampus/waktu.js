export const BUKA = 360;
export const TUTUP = 1080;
export const MENIT_SKS = 50;

const dua = (angka) => String(angka).padStart(2, '0');
const format = (pilihan) => new Intl.DateTimeFormat('id-ID', pilihan);
const FORMAT_HARI = format({ weekday: 'long' });
const FORMAT_BULAN = format({ month: 'long', year: 'numeric' });
const FORMAT_PANJANG = format({ weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const FORMAT_LENGKAP = format({ day: 'numeric', month: 'short', year: 'numeric' });
const FORMAT_SINGKAT = format({ day: 'numeric', month: 'short' });

export const jam = (menit) => `${dua(Math.floor(menit / 60))}.${dua(menit % 60)}`;
export const rentangJam = (mulai, selesai) => `${jam(mulai)}–${jam(selesai)}`;
export const jamIsian = (menit) => jam(menit).replace('.', ':');
export const menitDari = (teks) => {
    const [jamnya, menit] = teks.split(/[.:]/).map(Number);
    return jamnya * 60 + menit;
};

export const keTanggal = (teks) => {
    const [tahun, bulan, hari] = teks.split('-').map(Number);
    return new Date(tahun, bulan - 1, hari);
};
export const keTeks = (tanggal) => `${tanggal.getFullYear()}-${dua(tanggal.getMonth() + 1)}-${dua(tanggal.getDate())}`;
export const tambahHari = (teks, jumlah) => {
    const tanggal = keTanggal(teks);
    tanggal.setDate(tanggal.getDate() + jumlah);
    return keTeks(tanggal);
};
export const hariMinggu = (teks) => keTanggal(teks).getDay() === 0;
export const namaHari = (teks) => FORMAT_HARI.format(keTanggal(teks));
export const namaBulan = (teks) => FORMAT_BULAN.format(keTanggal(teks));
export const tanggalPanjang = (teks) => FORMAT_PANJANG.format(keTanggal(teks));
export const tanggalLengkap = (teks) => FORMAT_LENGKAP.format(keTanggal(teks));
export const tanggalSingkat = (teks) => FORMAT_SINGKAT.format(keTanggal(teks));
export const sebutHari = (teks, hariIni) => {
    if (teks === hariIni) return 'Hari ini';
    return teks === tambahHari(hariIni, 1) ? 'Besok' : namaHari(teks);
};
