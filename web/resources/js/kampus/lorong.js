import { bukaDaftar } from './daftar';
import { pindah } from './gulir';
import { bukaKalender } from './kalender';
import { isiTanda, keadaanRuang } from './tanda-ruang';
import { BUKA, MENIT_SKS, TUTUP, hariMinggu, jam, jamIsian, namaHari, rentangJam, sebutHari, tambahHari, tanggalSingkat } from './waktu';
import { kini, mulaiPalingAwal, tulisJam } from './waktu-nyata';

const LANGKAH_GESER = 10;
const SKS_TERBANYAK = 6;
const PILIHAN_ORANG = [
    { nilai: 0, teks: 'Sampai 40' },
    { nilai: 41, teks: '41 sampai 50' },
    { nilai: 51, teks: 'Lebih dari 50' },
];

const GAYA_SELA = {
    tautan: 'inline-grid min-h-11 items-center rounded-full bg-kuning px-3.25 font-semibold transition-colors duration-200 hover:bg-kuning-cerah',
    teks: 'rounded-full bg-kabut px-3.25 py-2 font-semibold',
};

export function pasangLorong() {
    const pencari = document.querySelector('[data-lorong]');
    if (!pencari) return;

    const { akhirSemester, alamat, tanggal } = pencari.dataset;
    const { tanggal: hariIni, menit: menitDibuka } = kini();
    const cari = { langsung: tanggal === hariIni && menitDibuka < TUTUP, tanggal, mulai: 780, durasi: 2 * MENIT_SKS, orang: 0 };
    const denah = new Map([[tanggal, JSON.parse(pencari.dataset.denah)]]);
    const cariBagian = (nama) => pencari.querySelector(`[data-teks=${nama}]`);
    const geser = pencari.querySelector('[data-penggeser]');

    const selesai = () => cari.mulai + cari.durasi;

    async function ambilDenah(hari) {
        if (!denah.has(hari)) {
            const respons = await fetch(`${alamat}?tanggal=${hari}`, { headers: { Accept: 'application/json' } });
            if (!respons.ok) throw new Error(`Respons ${respons.status}`);
            denah.set(hari, await respons.json());
        }
        return denah.get(hari);
    }

    function keadaan(ruang) {
        if (cari.orang && ruang.kapasitas < cari.orang) return { status: `Muat ${ruang.kapasitas}`, batas: '' };
        if (cari.langsung) return keadaanRuang(ruang, kini().menit);
        if (cari.mulai < mulaiPalingAwal(cari.tanggal)) return { status: 'Tutup', batas: '' };
        return keadaanRuang(ruang, cari.mulai, selesai());
    }

    function gambarPintu(ruangan) {
        return ruangan.map((ruang) => {
            const hasil = keadaan(ruang);
            const pintu = pencari.querySelector(`[data-pintu="${ruang.id}"]`);
            if (pintu) {
                pintu.dataset.terbuka = hasil.status === 'Kosong';
                pintu.dataset.status = hasil.status;
                pintu.toggleAttribute('data-kecil', hasil.status.startsWith('Muat'));
                pintu.ariaLabel = `${ruang.nama}, ${hasil.status} ${hasil.batas}`.trim();
                isiTanda(pintu.querySelector('[data-tanda]'), hasil);
            }
            return hasil.status;
        });
    }

    function judul(status) {
        const kosong = status.filter((nama) => nama === 'Kosong').length;
        if (kosong) return `${kosong} ruangan kosong`;
        if (hariMinggu(cari.tanggal)) return 'Minggu tutup';
        if (status.every((nama) => nama === 'Tutup')) return cari.langsung && kini().menit < BUKA ? 'Ruangan belum buka' : 'Ruangan sudah tutup';
        return cari.orang ? 'Tidak ada yang cocok' : 'Semua ruangan terisi';
    }

    function gambarPenggeser() {
        const letak = (menit) => `calc(17px + (100% - 34px) * ${(menit - BUKA) / (TUTUP - BUKA)})`;
        const menit = Math.min(Math.max(kini().menit, BUKA), TUTUP);
        const [lewat, awal, akhir] = cari.langsung
            ? [menit, menit, menit]
            : [Math.min(TUTUP, mulaiPalingAwal(cari.tanggal)), cari.mulai, selesai()];

        geser.step = cari.langsung ? 1 : LANGKAH_GESER;
        geser.value = awal;
        geser.setAttribute('aria-valuetext', cari.langsung ? `Sekarang, ${jam(menit)}` : rentangJam(awal, akhir));
        geser.style.setProperty('--lewat', letak(lewat));
        geser.style.setProperty('--awal', letak(awal));
        geser.style.setProperty('--akhir', letak(akhir));
    }

    function gambarWaktu() {
        const teksJam = cariBagian('jam');
        const tombol = pencari.querySelector('[data-atur=sekarang]');

        teksJam.toggleAttribute('data-jam-berjalan', cari.langsung);
        if (cari.langsung) tulisJam();
        else teksJam.textContent = rentangJam(cari.mulai, selesai());
        cariBagian('zona').hidden = !cari.langsung;
        cariBagian('petunjuk').textContent = cari.langsung
            ? 'Pintu terbuka dan tertutup sendiri mengikuti jam.'
            : 'Geser jamnya, lalu pilih pintu yang terbuka.';
        tombol.hidden = hariMinggu(hariIni);
        tombol.ariaPressed = cari.langsung;
    }

    function gambar() {
        const dekat = cari.tanggal <= tambahHari(hariIni, 1);
        cari.mulai = Math.min(Math.max(cari.mulai, mulaiPalingAwal(cari.tanggal)), TUTUP - cari.durasi);

        const teksJudul = judul(gambarPintu(denah.get(cari.tanggal)));
        if (cariBagian('judul').textContent !== teksJudul) cariBagian('judul').textContent = teksJudul;
        gambarWaktu();
        cariBagian('tanggal').textContent = `${dekat ? sebutHari(cari.tanggal, hariIni) : namaHari(cari.tanggal)}, ${tanggalSingkat(cari.tanggal)}`;
        cariBagian('sks').textContent = cari.langsung ? '' : `${cari.durasi / MENIT_SKS} SKS`;
        cariBagian('durasi').textContent = cari.langsung ? 'Saat ini' : `${cari.durasi} menit`;
        cariBagian('orang').textContent = PILIHAN_ORANG.find(({ nilai }) => nilai === cari.orang).teks;
        pencari.querySelector('[data-hari="-1"]').disabled = cari.tanggal <= hariIni;
        pencari.querySelector('[data-hari="1"]').disabled = Boolean(akhirSemester) && cari.tanggal >= akhirSemester;
        pencari.querySelector('[data-durasi="-1"]').disabled = cari.langsung || cari.durasi <= MENIT_SKS;
        pencari.querySelector('[data-durasi="1"]').disabled = !cari.langsung && cari.durasi >= SKS_TERBANYAK * MENIT_SKS;
        gambarPenggeser();
    }

    function mulaiMemilih() {
        cari.langsung = false;
        cari.mulai = mulaiPalingAwal(hariIni);
    }

    async function pindahKe(hari, langsung = false) {
        try {
            await ambilDenah(hari);
            if (cari.langsung && !langsung) mulaiMemilih();
            cari.langsung = langsung;
            cari.tanggal = hari;
            gambar();
        } catch {
            location.assign(`${location.pathname}?tanggal=${hari}`);
        }
    }

    async function perbarui() {
        const daftarRuang = () => denah.get(cari.tanggal).map(({ id }) => id).join();
        const semula = daftarRuang();
        const lama = new Map(denah);

        denah.clear();
        try {
            await ambilDenah(cari.tanggal);
        } catch {
            lama.forEach((ruangan, hari) => denah.set(hari, ruangan));
            return;
        }
        if (daftarRuang() !== semula) return pindah(location.href);
        gambar();
    }

    function selaKosong(ruang) {
        if (ruang.tutup) return [];
        const sela = [];
        let posisi = mulaiPalingAwal(cari.tanggal);
        [...ruang.terisi, [TUTUP, TUTUP]].forEach(([mulai, akhir]) => {
            if (mulai - posisi >= MENIT_SKS) sela.push([posisi, mulai]);
            posisi = Math.max(posisi, akhir);
        });
        return sela;
    }

    function bukaRuang(id) {
        const ruang = denah.get(cari.tanggal).find((butir) => butir.id === id);
        const lembar = document.getElementById('lembar-ruang');
        const isi = (nama) => lembar.querySelector(`[data-ruang=${nama}]`);
        const sela = selaKosong(ruang);
        const alasanTutup = hariMinggu(cari.tanggal) ? 'Semua ruangan tutup hari Minggu.' : 'Sabtu hanya laboratorium yang buka.';

        lembar.querySelector('h2').textContent = ruang.nama;
        isi('kapasitas').textContent = `${ruang.kapasitas} orang`;
        isi('fasilitas').textContent = ruang.fasilitas || 'Belum dicatat';
        isiTanda(isi('tanda'), keadaan(ruang));
        isi('hari').textContent = `${ruang.tutup ? 'Tutup' : 'Kosong'} ${sebutHari(cari.tanggal, hariIni).replace(/^(Hari ini|Besok)$/, (kata) => kata.toLowerCase())}`;
        isi('kosong').hidden = sela.length > 0;
        isi('kosong').textContent = ruang.tutup ? alasanTutup : 'Tidak ada jam kosong yang cukup.';
        isi('sela').replaceChildren(...sela.map(([mulai, akhir]) => {
            const chip = document.createElement(lembar.dataset.ajukan ? 'a' : 'span');
            chip.className = lembar.dataset.ajukan ? GAYA_SELA.tautan : GAYA_SELA.teks;
            chip.textContent = `${jam(mulai)}–${jam(akhir)}`;
            if (lembar.dataset.ajukan) {
                const awal = !cari.langsung && cari.mulai >= mulai && selesai() <= akhir ? cari.mulai : mulai;
                const isian = { ruangan_id: ruang.id, tanggal: cari.tanggal, jam_mulai: jamIsian(awal), jam_selesai: jamIsian(Math.min(akhir, awal + cari.durasi)) };
                chip.href = `${lembar.dataset.ajukan}?${new URLSearchParams(isian)}`;
            }
            return chip;
        }));
        isi('rincian').href = ruang.url;
        isi('jadwal').href = `${lembar.dataset.jadwal}?${new URLSearchParams({ view: 'mingguan', tanggal: cari.tanggal, ruangan_id: ruang.id })}`;
        lembar.showModal();
    }

    pencari.addEventListener('click', ({ target }) => {
        const tombol = target.closest('button');
        if (!tombol) return;
        const { hari, durasi, pintu, atur } = tombol.dataset;

        if (hari) pindahKe(tambahHari(cari.tanggal, Number(hari)));
        if (durasi) {
            if (cari.langsung) mulaiMemilih();
            else cari.durasi += Number(durasi) * MENIT_SKS;
            gambar();
        }
        if (pintu) bukaRuang(Number(pintu));
        if (atur === 'sekarang') pindahKe(hariIni, true);
        if (atur === 'tanggal') {
            bukaKalender(tombol, { kini: cari.tanggal, hariIni, min: hariIni, maks: akhirSemester, pakai: (hari) => pindahKe(hari) });
        }
        if (atur === 'orang') {
            const jumlahRuang = (minimal) => denah.get(cari.tanggal).filter(({ kapasitas }) => kapasitas >= minimal).length;
            bukaDaftar(tombol, {
                label: 'Jumlah orang',
                pilihan: PILIHAN_ORANG.map((butir) => ({ ...butir, keterangan: `${jumlahRuang(butir.nilai)} ruangan` })),
                kini: cari.orang,
                pakai(nilai) {
                    cari.orang = Number(nilai);
                    gambar();
                },
            });
        }
    });
    document.addEventListener('data-berubah', perbarui);
    document.addEventListener('menit-berganti', () => {
        if (kini().tanggal !== hariIni) return pindah(location.pathname);
        gambar();
    });
    geser.addEventListener('input', () => {
        cari.langsung = false;
        cari.mulai = Math.round(Number(geser.value) / LANGKAH_GESER) * LANGKAH_GESER;
        gambar();
    });

    requestAnimationFrame(gambar);
}
