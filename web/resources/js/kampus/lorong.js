import { bukaDaftar } from './daftar';
import { pindah } from './gulir';
import { bukaKalender } from './kalender';
import { BUKA, MENIT_SKS, TUTUP, hariMinggu, jam, jamIsian, menitDari, namaHari, rentangJam, sebutHari, tambahHari, tanggalSingkat } from './waktu';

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

    const { hariIni, jamKini, akhirSemester, alamat, tanggal } = pencari.dataset;
    const dibukaPada = performance.now();
    const cari = { tanggal, mulai: 780, durasi: 2 * MENIT_SKS, orang: 0 };
    const denah = new Map([[tanggal, JSON.parse(pencari.dataset.denah)]]);
    const cariBagian = (nama) => pencari.querySelector(`[data-teks=${nama}]`);
    const geser = pencari.querySelector('[data-penggeser]');

    const menitKini = () => menitDari(jamKini) + Math.floor((performance.now() - dibukaPada) / 60000);
    const awalHari = (hari) => {
        if (hari !== hariIni) return BUKA;
        return Math.max(BUKA, Math.ceil((menitKini() + 1) / LANGKAH_GESER) * LANGKAH_GESER);
    };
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
        if (cari.orang && ruang.kapasitas < cari.orang) return `Muat ${ruang.kapasitas}`;
        if (ruang.tutup || cari.mulai < awalHari(cari.tanggal)) return 'Tutup';
        const terpakai = ruang.terisi.some(([mulai, akhir]) => mulai < selesai() && akhir > cari.mulai);
        return terpakai ? 'Terisi' : 'Kosong';
    }

    function gambarPintu(ruangan) {
        let kosong = 0;
        ruangan.forEach((ruang) => {
            const pintu = pencari.querySelector(`[data-pintu="${ruang.id}"]`);
            if (!pintu) return;
            const teks = keadaan(ruang);
            pintu.dataset.terbuka = teks === 'Kosong';
            pintu.toggleAttribute('data-kecil', teks.startsWith('Muat'));
            pintu.ariaLabel = `${ruang.nama}, ${teks}`;
            pintu.querySelector('small').textContent = teks;
            kosong += teks === 'Kosong';
        });
        return kosong;
    }

    function judul(kosong) {
        if (kosong) return `${kosong} ruangan kosong`;
        if (hariMinggu(cari.tanggal)) return 'Minggu tutup';
        return cari.orang ? 'Tidak ada yang cocok' : 'Ruangan penuh';
    }

    function gambarPenggeser() {
        const letak = (menit) => `calc(17px + (100% - 34px) * ${(menit - BUKA) / (TUTUP - BUKA)})`;
        geser.value = cari.mulai;
        geser.setAttribute('aria-valuetext', rentangJam(cari.mulai, selesai()));
        geser.style.setProperty('--lewat', letak(Math.min(TUTUP, awalHari(cari.tanggal))));
        geser.style.setProperty('--awal', letak(cari.mulai));
        geser.style.setProperty('--akhir', letak(selesai()));
    }

    function gambar() {
        const dekat = cari.tanggal <= tambahHari(hariIni, 1);
        cari.mulai = Math.min(Math.max(cari.mulai, awalHari(cari.tanggal)), TUTUP - cari.durasi);

        cariBagian('judul').textContent = judul(gambarPintu(denah.get(cari.tanggal)));
        cariBagian('jam').textContent = rentangJam(cari.mulai, selesai());
        cariBagian('tanggal').textContent = `${dekat ? sebutHari(cari.tanggal, hariIni) : namaHari(cari.tanggal)}, ${tanggalSingkat(cari.tanggal)}`;
        cariBagian('sks').textContent = `${cari.durasi / MENIT_SKS} SKS`;
        cariBagian('durasi').textContent = `${cari.durasi} menit`;
        cariBagian('orang').textContent = PILIHAN_ORANG.find(({ nilai }) => nilai === cari.orang).teks;
        pencari.querySelector('[data-hari="-1"]').disabled = cari.tanggal <= hariIni;
        pencari.querySelector('[data-hari="1"]').disabled = Boolean(akhirSemester) && cari.tanggal >= akhirSemester;
        pencari.querySelector('[data-durasi="-1"]').disabled = cari.durasi <= MENIT_SKS;
        pencari.querySelector('[data-durasi="1"]').disabled = cari.durasi >= SKS_TERBANYAK * MENIT_SKS;
        gambarPenggeser();
    }

    async function pindahKe(hari) {
        try {
            await ambilDenah(hari);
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
        let posisi = awalHari(cari.tanggal);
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
        isi('hari').textContent = `${ruang.tutup ? 'Tutup' : 'Kosong'} ${sebutHari(cari.tanggal, hariIni).replace(/^(Hari ini|Besok)$/, (kata) => kata.toLowerCase())}`;
        isi('kosong').hidden = sela.length > 0;
        isi('kosong').textContent = ruang.tutup ? alasanTutup : 'Tidak ada jam kosong yang cukup.';
        isi('sela').replaceChildren(...sela.map(([mulai, akhir]) => {
            const chip = document.createElement(lembar.dataset.ajukan ? 'a' : 'span');
            chip.className = lembar.dataset.ajukan ? GAYA_SELA.tautan : GAYA_SELA.teks;
            chip.textContent = `${jam(mulai)}–${jam(akhir)}`;
            if (lembar.dataset.ajukan) {
                const awal = cari.mulai >= mulai && selesai() <= akhir ? cari.mulai : mulai;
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
            cari.durasi += Number(durasi) * MENIT_SKS;
            gambar();
        }
        if (pintu) bukaRuang(Number(pintu));
        if (atur === 'tanggal') {
            bukaKalender(tombol, { kini: cari.tanggal, hariIni, min: hariIni, maks: akhirSemester, pakai: pindahKe });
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
    geser.addEventListener('input', () => {
        cari.mulai = Number(geser.value);
        gambar();
    });

    cari.mulai = Math.max(cari.mulai, awalHari(tanggal));
    requestAnimationFrame(gambar);
}
