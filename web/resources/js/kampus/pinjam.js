import { pasangPemeriksa } from './pemeriksa';

export function pasangPinjam() {
    const form = document.querySelector('form[data-pinjam]');
    if (!form) return;

    const pratinjau = document.querySelector('[data-pratinjau-pintu]');
    const halangan = form.querySelector('[data-halangan]');
    const kirim = form.querySelector('button:not([type=button])');
    const tulis = (nama, teks) => { pratinjau.querySelector(`[data-${nama}]`).textContent = teks; };

    function gantiPintu() {
        const jenis = form.querySelector('[data-ruang]:has(:checked)')?.dataset.jenis ?? 'kelas';

        pratinjau.querySelectorAll('[data-pintu-jenis]').forEach((pintu) => {
            pintu.hidden = pintu.dataset.pintuJenis !== jenis;
            pintu.dataset.terbuka = false;
        });
    }

    function tampilkan({ boleh, pesan, waktu = '', catatan = '' }, bermasalah = !boleh) {
        pratinjau.dataset.nilai = boleh ? 'baik' : bermasalah ? 'buruk' : '';
        pratinjau.querySelector('[data-pintu-jenis]:not([hidden])').dataset.terbuka = boleh;
        tulis('pesan', pesan);
        tulis('waktu', waktu);
        tulis('catatan', catatan);
        halangan.textContent = bermasalah ? pesan : '';
        kirim.disabled = bermasalah;
    }

    form.addEventListener('submit', () => { kirim.disabled = true; });
    addEventListener('pageshow', ({ persisted }) => { if (persisted) kirim.disabled = false; });
    form.addEventListener('change', ({ target }) => target.name === 'ruangan_id' && gantiPintu());
    gantiPintu();
    pasangPemeriksa(form, form.dataset.pinjam, {
        terima: (hasil) => tampilkan(hasil, !hasil.boleh && form.elements.ruangan_id.value !== ''),
        tolak: (pesan) => tampilkan({ boleh: false, pesan }),
    });
}
