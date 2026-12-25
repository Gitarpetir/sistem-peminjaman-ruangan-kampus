export function pasangLembar() {
    document.addEventListener('click', ({ target }) => {
        if (target.matches('dialog[data-lembar]')) return target.close();
        if (target.closest('[data-tutup]')) return target.closest('dialog').close();

        const pembuka = target.closest('[data-buka]');
        if (!pembuka) return;

        document.querySelector('dialog[data-lembar][open]')?.close();
        document.getElementById(pembuka.dataset.buka).showModal();
    });
}
