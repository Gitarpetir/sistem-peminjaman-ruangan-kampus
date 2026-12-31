import { isiTanda } from './tanda-ruang';
import { menitDari } from './waktu';
import { kini } from './waktu-nyata';

const JEDA = 250;
const PESAN_GAGAL = 'Pengecekan belum berhasil. Coba muat ulang halaman.';

export function tandaiRuang(form, status = {}) {
    form.querySelectorAll('[data-ruang]').forEach((ruang) => {
        isiTanda(ruang.querySelector('[data-tanda]'), { status: status[ruang.dataset.ruang] });
    });
}

function jamMulaiLewat(form) {
    const isian = new FormData(form);
    const { tanggal, menit } = kini();

    return isian.get('tanggal') === tanggal && menitDari(isian.get('jam_mulai') ?? '') < menit;
}

export function pasangPemeriksa(form, alamat, { siap = () => true, terima, tolak }) {
    let jeda;
    let permintaan;
    let sudahLewat = jamMulaiLewat(form);

    async function periksa() {
        sudahLewat = jamMulaiLewat(form);
        permintaan?.abort();
        permintaan = new AbortController();
        if (!siap()) return;

        const isian = new URLSearchParams([...new FormData(form)].filter(([nama]) => !nama.startsWith('_')));
        try {
            const jawaban = await fetch(`${alamat}?${isian}`, {
                headers: { Accept: 'application/json' },
                signal: permintaan.signal,
            });
            const hasil = await jawaban.json();

            tandaiRuang(form, hasil.status);
            if (jawaban.ok) terima(hasil);
            else tolak(Object.values(hasil.errors ?? {}).flat()[0] ?? PESAN_GAGAL);
        } catch (galat) {
            if (galat.name === 'AbortError') return;
            tandaiRuang(form);
            tolak(PESAN_GAGAL);
        }
    }

    const jadwalkan = (lama) => ({ target }) => {
        if ('tanpaPeriksa' in target.dataset) return;
        clearTimeout(jeda);
        jeda = setTimeout(periksa, lama);
    };

    form.addEventListener('input', jadwalkan(JEDA));
    form.addEventListener('change', jadwalkan(0));
    document.addEventListener('data-berubah', periksa);
    document.addEventListener('menit-berganti', () => {
        const semula = sudahLewat;
        sudahLewat = jamMulaiLewat(form);
        if (sudahLewat && !semula) periksa();
    });
    periksa();
}
