import { pindah } from './gulir';
import { bukaKalender } from './kalender';

function bukaKegiatan({ judul, jenis, rincian, ubah }) {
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
    const tautan = lembar.querySelector('[data-ubah]');
    if (tautan) {
        tautan.hidden = !ubah;
        tautan.href = ubah ?? '';
    }
    lembar.showModal();
}

export function pasangJadwal() {
    document.querySelector('[data-jadwal]')?.addEventListener('click', ({ target }) => {
        const acara = target.closest('[data-kegiatan]');
        if (acara) return bukaKegiatan(JSON.parse(acara.dataset.kegiatan));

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
