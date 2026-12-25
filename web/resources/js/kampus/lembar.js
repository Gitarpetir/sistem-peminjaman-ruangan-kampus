import { kabari } from './kabar';

export function pasangLembar() {
    document.addEventListener('click', ({ target }) => {
        if (target.matches('dialog[data-lembar]')) return target.close();
        if (target.closest('[data-tutup]')) return target.closest('dialog').close();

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
}
