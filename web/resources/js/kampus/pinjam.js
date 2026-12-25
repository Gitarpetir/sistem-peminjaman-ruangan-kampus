import { pasangPemeriksa } from './pemeriksa';
import { bukaPintu, gantiPintu } from './pintu-ruang';

export function pasangPinjam() {
    const form = document.querySelector('form[data-pinjam]');
    if (!form) return;

    const konfirmasi = document.querySelector('[data-konfirmasi]');

    const pratinjau = document.querySelector('[data-pratinjau-pintu]');
    const halangan = form.querySelector('[data-halangan]');
    const kirim = form.querySelector('button:not([type=button])');
    const tulis = (nama, teks) => { pratinjau.querySelector(`[data-${nama}]`).textContent = teks; };

    function tampilkan({ boleh, pesan, waktu = '', catatan = '', dialihkan = '' }, bermasalah = !boleh) {
        pratinjau.dataset.nilai = dialihkan ? 'awas' : boleh ? 'baik' : bermasalah ? 'buruk' : '';
        bukaPintu(pratinjau, boleh && !dialihkan);
        tulis('pesan', pesan);
        tulis('waktu', waktu);
        tulis('catatan', catatan);
        halangan.textContent = bermasalah ? pesan : '';
        kirim.disabled = bermasalah;
        if (konfirmasi) konfirmasi.value = dialihkan;
    }

    function terima(hasil) {
        if (form.elements.jam_selesai.readOnly) form.elements.jam_selesai.value = hasil.jam_selesai;
        tampilkan(hasil, !hasil.boleh && !hasil.belum_diubah && form.elements.ruangan_id.value !== '');
    }

    form.addEventListener('submit', (kejadian) => {
        if (konfirmasi?.value && kejadian.submitter !== konfirmasi) {
            kejadian.preventDefault();
            return konfirmasi.closest('dialog').showModal();
        }
        kirim.disabled = true;
    });
    addEventListener('pageshow', ({ persisted }) => { if (persisted) kirim.disabled = false; });
    form.addEventListener('change', ({ target }) => target.name === 'ruangan_id' && gantiPintu(form, pratinjau));
    gantiPintu(form, pratinjau);
    pasangPemeriksa(form, form.dataset.pinjam, {
        terima,
        tolak: (pesan) => tampilkan({ boleh: false, pesan }),
    });
}
