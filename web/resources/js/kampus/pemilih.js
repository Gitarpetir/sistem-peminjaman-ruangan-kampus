import { bukaDaftar } from './daftar';
import { pindah } from './gulir';

const BATAS_TANPA_CARI = 12;

export function pasangPemilih() {
    document.addEventListener('click', ({ target }) => {
        const tombol = target.closest('[data-pemilih]');
        if (!tombol) return;

        const pilihan = JSON.parse(tombol.dataset.pemilih);
        const { label, kini } = tombol.dataset;
        const masukan = tombol.parentElement.querySelector('input[type=hidden]');

        bukaDaftar(tombol, {
            label,
            pilihan,
            kini,
            bisaCari: pilihan.length > BATAS_TANPA_CARI,
            pakai: (nilai) => {
                if (nilai === kini) return;
                if (!masukan) return pindah(nilai);

                const { teks, singkat = teks } = pilihan.find((butir) => String(butir.nilai) === nilai);
                masukan.value = nilai;
                tombol.dataset.kini = nilai;
                tombol.ariaLabel = `${label}: ${teks}`;
                tombol.querySelector('[data-teks]').textContent = singkat;
                masukan.dispatchEvent(new Event('change', { bubbles: true }));
            },
        });
    });
}
