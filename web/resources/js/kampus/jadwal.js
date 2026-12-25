import { pindah } from './gulir';
import { bukaKalender } from './kalender';

function bukaKegiatan({ judul, jenis, rincian, tautan, kembalikan }) {
    const lembar = document.getElementById('lembar-kegiatan');
    const cetakan = lembar.querySelector('[data-butir]').content;

    lembar.querySelector('header span').textContent = jenis;
    lembar.querySelector('h2').textContent = judul;
    lembar.querySelector('[data-rincian]').replaceChildren(...Object.entries(rincian).map(([label, isi]) => {
        const butir = cetakan.cloneNode(true);
        butir.querySelector('dt').textContent = label;
        butir.querySelector('dd').textContent = isi;
        return butir;
    }));
    const tombol = lembar.querySelector('[data-tautan]');
    tombol.hidden = !tautan;
    tombol.textContent = tautan?.teks ?? '';
    tombol.href = tautan?.url ?? '';
    const formulir = lembar.querySelector('[data-kembalikan]');
    formulir.hidden = !kembalikan;
    formulir.action = kembalikan ?? '';
    lembar.showModal();
}

export function pasangJadwal() {
    document.addEventListener('click', ({ target }) => {
        const acara = target.closest('[data-kegiatan]');
        if (acara) bukaKegiatan(JSON.parse(acara.dataset.kegiatan));
    });

    document.querySelector('[data-jadwal]')?.addEventListener('click', ({ target }) => {
        const tombol = target.closest('[data-kalender]');
        if (!tombol) return;

        const { kini, hariIni, kalender } = tombol.dataset;
        bukaKalender(tombol, {
            kini,
            hariIni,
            pakai: (tanggal) => {
                const tujuan = new URL(kalender, location.href);
                tujuan.searchParams.set('tanggal', tanggal);
                pindah(tujuan);
            },
        });
    });
}
