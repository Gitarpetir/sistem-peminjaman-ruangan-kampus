import { pindah } from './gulir';
import { kabari } from './kabar';
import { samakan } from './samakan';
import { samakanWaktu } from './waktu-nyata';

const JEDA = 5000;
const BATAS_DIAM = 10 * 60 * 1000;
const JEDA_PINDAH = 10 * 1000;
const SIBUK = 'dialog[open], :popover-open, [data-tumpukan] [data-arah]';
const JANGKAR = '[data-lorong], form[data-cari]';
const KOLOM_ISIAN = 'input:not([type=hidden]), textarea, [data-pemilih]';

const BAGIAN_MANDIRI = '[data-menu], [data-lonceng], #lembar-notifikasi, [data-segar]';

const pemilihBagian = ({ id, dataset }) => {
    if (id) return `#${id}`;
    if (dataset.segar) return `[data-segar="${dataset.segar}"]`;
    return 'menu' in dataset ? '[data-menu]' : '[data-lonceng]';
};
const sedangSibuk = () => document.querySelector(SIBUK) !== null;
const kabarBelumDibaca = () => [...document.querySelectorAll('#lembar-notifikasi [data-belum-dibaca]')];
const adaIsian = () => [...document.querySelectorAll('main form[method="post"]')]
    .some((form) => !form.closest('dialog') && form.querySelector(KOLOM_ISIAN));

function samakanLembar(halaman) {
    const lembarBaru = [...halaman.querySelectorAll('body > dialog[id]')];

    document.querySelectorAll('body > dialog[id]').forEach((lembar) => {
        if (!lembarBaru.some(({ id }) => id === lembar.id)) lembar.remove();
    });
    lembarBaru.forEach((lembar) => {
        const lama = document.getElementById(lembar.id);
        if (lama) samakan(lama, lembar);
        else document.body.append(lembar);
    });
}

function samakanIsi(halaman) {
    if (!adaIsian()) {
        samakan(document.querySelector('header'), halaman.querySelector('header'));
        samakan(document.querySelector('main'), halaman.querySelector('main'));
        return samakanLembar(halaman);
    }

    document.querySelectorAll(BAGIAN_MANDIRI).forEach((lama) => {
        const baru = halaman.querySelector(pemilihBagian(lama));
        if (baru) samakan(lama, baru);
    });
}

function terapkan(halaman) {
    const jangkar = [...document.querySelectorAll(JANGKAR)];
    const sudahAda = kabarBelumDibaca().map(({ dataset }) => dataset.belumDibaca);

    samakanIsi(halaman);

    const jangkarKini = [...document.querySelectorAll(JANGKAR)];
    if (jangkar.length !== jangkarKini.length || jangkar.some((bagian, urutan) => bagian !== jangkarKini[urutan])) {
        return pindah(location.href);
    }

    const kabarBaru = kabarBelumDibaca().find(({ dataset }) => !sudahAda.includes(dataset.belumDibaca));
    if (kabarBaru) kabari(kabarBaru.querySelector('b').textContent);
    document.dispatchEvent(new CustomEvent('data-berubah'));
}

async function segarkan() {
    const alamat = location.href;
    const jawaban = await fetch(alamat);

    if (!jawaban.ok || jawaban.redirected) {
        if (!adaIsian()) pindah(alamat);
        return true;
    }

    const halaman = new DOMParser().parseFromString(await jawaban.text(), 'text/html');
    if (sedangSibuk() || alamat !== location.href) return false;

    terapkan(halaman);
    return true;
}

export function pasangPembaruan() {
    const { pembaruan: alamat, versi: versiAwal } = document.body.dataset;
    if (!alamat) return;

    let versi = versiAwal;
    let terakhirAktif = Date.now();
    let tundaSampai = 0;
    let berjalan = false;

    const bolehPeriksa = () => !berjalan && !document.hidden && !sedangSibuk()
        && Date.now() >= tundaSampai && Date.now() - terakhirAktif < BATAS_DIAM;

    async function periksa() {
        if (!bolehPeriksa()) return;

        berjalan = true;
        try {
            const dikirimPada = Date.now();
            const jawaban = await fetch(alamat, { cache: 'no-store' });
            const diterimaPada = Date.now();
            if (!jawaban.ok) return;
            const { versi: terbaru, waktu } = await jawaban.json();
            samakanWaktu(waktu, (dikirimPada + diterimaPada) / 2);
            if (terbaru !== versi && Date.now() >= tundaSampai && await segarkan()) versi = terbaru;
        } catch {
            return;
        } finally {
            berjalan = false;
        }
    }

    function tandaiAktif() {
        const sempatDiam = Date.now() - terakhirAktif >= BATAS_DIAM;
        terakhirAktif = Date.now();
        if (sempatDiam) periksa();
    }

    ['pointerdown', 'pointermove', 'keydown', 'scroll'].forEach((nama) => addEventListener(nama, tandaiAktif, { passive: true }));
    addEventListener('beforeunload', () => { tundaSampai = Date.now() + JEDA_PINDAH; });
    addEventListener('pageshow', ({ persisted }) => { if (persisted) tundaSampai = 0; });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) return;
        terakhirAktif = Date.now();
        periksa();
    });
    setInterval(periksa, JEDA);
}
