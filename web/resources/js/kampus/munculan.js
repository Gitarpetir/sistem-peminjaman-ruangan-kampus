const JARAK = 8;
const munculan = document.querySelector('[data-munculan]');
let pemicu = null;
let baruDitutup = null;

function letakkan() {
    const jangkar = (pemicu.closest('.setel, .berikon') ?? pemicu).getBoundingClientRect();
    if (munculan.querySelector('[role=listbox]')) munculan.style.minWidth = `${jangkar.width}px`;

    const { offsetWidth: lebar, offsetHeight: tinggi } = munculan;
    const batasKanan = Math.max(document.querySelector('.wadah').getBoundingClientRect().right, jangkar.right);
    const dibawah = jangkar.bottom + JARAK;
    const diatas = jangkar.top - JARAK - tinggi;
    const muatDibawah = dibawah + tinggi <= innerHeight - JARAK;
    const atas = muatDibawah || diatas < JARAK
        ? Math.min(dibawah, Math.max(JARAK, innerHeight - tinggi - JARAK))
        : diatas;

    munculan.style.left = `${scrollX + Math.max(JARAK, Math.min(jangkar.left, batasKanan - lebar))}px`;
    munculan.style.top = `${scrollY + atas}px`;
}

export function bukaMunculan(tombol, isi) {
    if (baruDitutup === tombol) return;

    const rumah = tombol.closest('dialog') ?? document.body;
    pemicu = tombol;
    munculan.replaceChildren(isi);
    munculan.style.minWidth = '';
    if (munculan.parentNode !== rumah) rumah.append(munculan);
    if (!munculan.matches(':popover-open')) munculan.showPopover();
    tombol.setAttribute('aria-expanded', 'true');
    letakkan();

    const daftar = munculan.querySelector('[role=listbox]');
    const terpilih = munculan.querySelector('[aria-selected=true]') ?? munculan.querySelector('[role=option], [data-tanggal]:not(:disabled)');
    if (daftar && terpilih) {
        daftar.scrollTop = terpilih.offsetTop - daftar.clientHeight / 2 + terpilih.offsetHeight / 2;
    }
    terpilih?.focus({ preventScroll: true });
}

export function tutupMunculan() {
    if (munculan.matches(':popover-open')) munculan.hidePopover();
    pemicu?.focus({ preventScroll: true });
}

if (munculan) {
    munculan.addEventListener('toggle', ({ newState }) => {
        if (newState !== 'closed') return;
        document.querySelectorAll('[aria-expanded=true]').forEach((tombol) => tombol.setAttribute('aria-expanded', 'false'));
    });

    document.addEventListener('pointerdown', ({ target }) => {
        baruDitutup = munculan.matches(':popover-open') && pemicu?.contains(target) ? pemicu : null;
    }, true);

    let lebarLayar = innerWidth;
    addEventListener('resize', () => {
        if (innerWidth !== lebarLayar && munculan.matches(':popover-open')) munculan.hidePopover();
        lebarLayar = innerWidth;
    });
}
