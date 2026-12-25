import { hapusGalat, tampilkanGalat } from './formulir';

const PANJANG_MINIMAL = 8;

export function pasangAktivasi() {
    const form = document.querySelector('[data-aktivasi]');
    if (!form) return;

    const { password: sandi, password_confirmation: ulangan } = form.elements;
    const syarat = form.querySelector('[data-syarat]');
    const cukupPanjang = () => sandi.value.length >= PANJANG_MINIMAL;

    form.addEventListener('input', () => {
        syarat.toggleAttribute('data-lulus', cukupPanjang());
        hapusGalat(form);
    });

    form.addEventListener('submit', (kejadian) => {
        if (!cukupPanjang()) {
            kejadian.preventDefault();
            tampilkanGalat(form, sandi, 'Kata sandi baru minimal 8 karakter.');
        } else if (sandi.value !== ulangan.value) {
            kejadian.preventDefault();
            tampilkanGalat(form, ulangan, 'Ulangan kata sandinya belum sama.');
        } else {
            form.querySelector('[data-kirim]').disabled = true;
        }
    });
}
