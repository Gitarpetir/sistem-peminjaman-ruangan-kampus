const KUNCI = 'posisi-gulir';

const simpan = () => sessionStorage.setItem(KUNCI, JSON.stringify({ alamat: location.pathname, posisi: scrollY }));

export function pindah(url) {
    simpan();
    location.assign(url);
}

export function pasangGulir() {
    const { alamat, posisi } = JSON.parse(sessionStorage.getItem(KUNCI) ?? '{}');
    sessionStorage.removeItem(KUNCI);
    if (alamat === location.pathname) scrollTo({ top: posisi, behavior: 'instant' });

    const sorotan = document.querySelector('[data-sorot]');
    const letak = sorotan?.getBoundingClientRect().top;
    if (letak < 0 || letak > innerHeight * .75) sorotan.scrollIntoView({ behavior: 'instant' });

    document.addEventListener('click', (kejadian) => {
        const biasa = !kejadian.ctrlKey && !kejadian.metaKey && !kejadian.shiftKey;
        if (biasa && kejadian.target.closest('a[data-tetap]')) simpan();
    });
}
