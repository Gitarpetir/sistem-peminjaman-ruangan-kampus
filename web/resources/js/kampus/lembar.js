import { kabari } from './kabar';

function bukaDariAlamat() {
    const alamat = new URL(location.href);
    if (!alamat.searchParams.has('buka')) return;

    document.querySelector('dialog[data-terbuka]')?.showModal();
    alamat.searchParams.delete('buka');
    history.replaceState(history.state, '', alamat);
}

export function pasangLembar() {
    document.addEventListener('click', ({ target }) => {
        if (target.matches('dialog[data-lembar]')) return target.close();
        if (target.closest('[data-tutup]')) return target.closest('dialog').close();

        const pengisi = target.closest('[data-isi]');
        if (pengisi) {
            const kolom = document.getElementById(pengisi.dataset.tujuan);
            kolom.value = pengisi.dataset.isi;
            return kolom.focus();
        }

        const pembuka = target.closest('[data-buka]');
        if (!pembuka) return;

        document.querySelector('dialog[data-lembar][open]')?.close();
        document.getElementById(pembuka.dataset.buka).showModal();
    });

    document.addEventListener('submit', ({ target }) => {
        if (!('unduh' in target.dataset)) return;
        target.closest('dialog')?.close();
        kabari(target.dataset.unduh);
    });

    bukaDariAlamat();
}
