import { ikon } from './ikon';
import { bukaMunculan, tutupMunculan } from './munculan';

function buatPilihan({ nilai, teks, keterangan }, terpilih) {
    const tombol = document.createElement('button');
    const label = document.createElement('span');

    tombol.type = 'button';
    tombol.role = 'option';
    tombol.dataset.nilai = nilai;
    tombol.ariaSelected = String(terpilih);
    label.textContent = teks;
    tombol.append(label);
    if (keterangan) {
        const kecil = document.createElement('small');
        kecil.textContent = keterangan;
        tombol.append(kecil);
    }
    tombol.insertAdjacentHTML('beforeend', ikon('centang'));

    return tombol;
}

export function bukaDaftar(pemicu, { label, pilihan, kini, pakai }) {
    const daftar = document.createElement('div');
    daftar.className = 'daftar-pilih';
    daftar.role = 'listbox';
    daftar.ariaLabel = label;
    daftar.append(...pilihan.map((butir) => buatPilihan(butir, String(butir.nilai) === String(kini))));

    daftar.addEventListener('click', ({ target }) => {
        const tombol = target.closest('[data-nilai]');
        if (!tombol) return;
        tutupMunculan();
        pakai(tombol.dataset.nilai);
    });
    daftar.addEventListener('keydown', (kejadian) => {
        const tetangga = { ArrowDown: 'nextElementSibling', ArrowUp: 'previousElementSibling' }[kejadian.key];
        if (!tetangga) return;
        kejadian.preventDefault();
        document.activeElement[tetangga]?.focus();
    });

    bukaMunculan(pemicu, daftar);
}
