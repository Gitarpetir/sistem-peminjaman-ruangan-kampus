import { ikon } from './ikon';
import { bukaMunculan, tutupMunculan } from './munculan';

const GAYA_PILIHAN = [
    'group grid min-h-11 grid-cols-[minmax(0,1fr)_auto_21px] items-center gap-3.25 rounded-13 px-3.25 py-2 text-left leading-[1.35] transition-colors duration-150',
    'hover:bg-kabut focus-visible:bg-kabut focus-visible:outline-0 aria-selected:bg-kabut-tua aria-selected:font-semibold aria-selected:text-biru-tua',
].join(' ');

function buatPilihan({ nilai, teks, keterangan }, terpilih) {
    const tombol = document.createElement('button');
    const label = document.createElement('span');

    tombol.type = 'button';
    tombol.role = 'option';
    tombol.dataset.nilai = nilai;
    tombol.ariaSelected = String(terpilih);
    tombol.className = GAYA_PILIHAN;
    label.textContent = teks;
    tombol.append(label);
    if (keterangan) {
        const kecil = document.createElement('small');
        kecil.className = 'col-start-2 text-kecil font-normal whitespace-nowrap text-redup';
        kecil.textContent = keterangan;
        tombol.append(kecil);
    }
    tombol.insertAdjacentHTML('beforeend', ikon('centang', 'invisible col-start-3 size-5.25 group-aria-selected:visible'));

    return tombol;
}

function buatPencarian(daftar) {
    const masukan = document.createElement('input');
    masukan.type = 'search';
    masukan.placeholder = 'Cari';
    masukan.ariaLabel = `Cari ${daftar.ariaLabel.toLowerCase()}`;
    masukan.className = 'min-h-11 w-full appearance-none rounded-13 bg-kabut px-3.25 focus:outline-2 focus:outline-biru';
    masukan.addEventListener('input', () => {
        const kata = masukan.value.trim().toLowerCase();
        [...daftar.children].forEach((tombol) => {
            tombol.hidden = ![...tombol.children].some((bagian) => bagian.textContent.toLowerCase().includes(kata));
        });
    });
    masukan.addEventListener('keydown', (kejadian) => {
        const pertama = [...daftar.children].find((tombol) => !tombol.hidden);
        if (!['Enter', 'ArrowDown'].includes(kejadian.key)) return;
        kejadian.preventDefault();
        if (kejadian.key === 'Enter') pertama?.click();
        else pertama?.focus();
    });

    return masukan;
}

export function bukaDaftar(pemicu, { label, pilihan, kini, pakai, bisaCari = false }) {
    const daftar = document.createElement('div');
    daftar.className = 'relative grid max-h-[min(442px,60vh)] gap-0.5 overflow-y-auto overscroll-contain scrollbar-thin';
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
        let tujuan = document.activeElement[tetangga];
        while (tujuan?.hidden) tujuan = tujuan[tetangga];
        tujuan?.focus();
    });

    if (!bisaCari) return bukaMunculan(pemicu, daftar);

    const wadah = document.createElement('div');
    const pencarian = buatPencarian(daftar);
    wadah.className = 'grid gap-2';
    wadah.append(pencarian, daftar);
    bukaMunculan(pemicu, wadah);
    if (matchMedia('(hover: hover)').matches) pencarian.focus({ preventScroll: true });
}
