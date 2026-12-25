import { ikon } from './ikon';
import { bukaMunculan, tutupMunculan } from './munculan';

const GAYA_PILIHAN = [
    'group grid min-h-11 grid-cols-[minmax(0,1fr)_auto_21px] items-center gap-3.25 rounded-13 px-3.25 py-2 text-left leading-[1.35]',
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

export function bukaDaftar(pemicu, { label, pilihan, kini, pakai }) {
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
        document.activeElement[tetangga]?.focus();
    });

    bukaMunculan(pemicu, daftar);
}
