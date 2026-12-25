import { hapusGalat, tampilkanGalat } from './formulir';

const PANJANG_MINIMAL = 8;

export function pasangKataSandi() {
    const form = document.querySelector('[data-kata-sandi]');
    if (!form) return;

    const { current_password: lama, password: baru, password_confirmation: ulangan } = form.elements;
    const syarat = form.querySelector('[data-syarat]');
    const cukupPanjang = () => baru.value.length >= PANJANG_MINIMAL;

    const cariSalah = () => {
        if (lama && !lama.value) return [lama, 'Isi kata sandi sekarang dulu.'];
        if (!cukupPanjang()) return [baru, 'Kata sandi baru minimal 8 karakter.'];
        if (lama?.value === baru.value) return [baru, 'Kata sandi baru harus berbeda dari yang sekarang.'];
        if (baru.value !== ulangan.value) return [ulangan, 'Ulangan kata sandinya belum sama.'];

        return null;
    };

    form.addEventListener('input', () => {
        syarat.toggleAttribute('data-lulus', cukupPanjang());
        hapusGalat(form);
    });

    form.addEventListener('submit', (kejadian) => {
        const salah = cariSalah();

        if (salah) {
            kejadian.preventDefault();
            tampilkanGalat(form, ...salah);
        } else {
            form.querySelector('[data-kirim]').disabled = true;
        }
    });
}
