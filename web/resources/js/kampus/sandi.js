function ubahTampilan(tombol) {
    const kolom = document.getElementById(tombol.getAttribute('aria-controls'));
    const terlihat = kolom.type === 'password';

    kolom.type = terlihat ? 'text' : 'password';
    tombol.toggleAttribute('data-terlihat', terlihat);
    tombol.title = terlihat ? 'Sembunyikan' : 'Tampilkan';
    tombol.ariaLabel = tombol.ariaLabel.replace(/^\S+/, tombol.title);
}

export function pasangIntipSandi() {
    document.querySelectorAll('[data-intip]').forEach((tombol) => {
        tombol.addEventListener('mousedown', (kejadian) => kejadian.preventDefault());
        tombol.addEventListener('click', () => ubahTampilan(tombol));
    });
}
