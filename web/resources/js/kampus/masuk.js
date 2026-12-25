import { hapusGalat, tampilkanGalat } from './formulir';

const LAMA_CAHAYA = 1150;
const AYUNAN_AWAL = 18;
const tunggu = (milidetik) => new Promise((lanjut) => setTimeout(lanjut, milidetik));

async function kirim(form) {
    const respons = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { Accept: 'application/json' },
        redirect: 'manual',
    });

    if (respons.type === 'opaqueredirect') return null;
    if (![422, 429].includes(respons.status)) throw new Error(`Respons ${respons.status}`);

    const { errors } = await respons.json();
    const [kolom, [pesan]] = Object.entries(errors)[0];

    return { kolom, pesan };
}

async function bukaGerbang(gerbang) {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const cahaya = document.querySelector('[data-cahaya]');
    const { left, top, width, height } = gerbang.querySelector('.kusen').getBoundingClientRect();

    cahaya.style.setProperty('--x', `${left + width / 2}px`);
    cahaya.style.setProperty('--y', `${top + height / 2}px`);
    cahaya.replaceChildren(document.getElementById('tanda-berhasil').content.cloneNode(true));
    gerbang.toggleAttribute('data-dilewati', true);
    cahaya.toggleAttribute('data-buka', true);

    await tunggu(LAMA_CAHAYA);
}

export function pasangMasuk() {
    const form = document.querySelector('[data-masuk]');
    if (!form) return;

    const { username, password } = form.elements;
    const tombol = form.querySelector('[data-kirim]');
    const gerbang = document.querySelector('[data-gerbang]');
    const labelTombol = tombol.textContent;

    const tandaiSibuk = (sibuk) => {
        tombol.disabled = sibuk;
        tombol.toggleAttribute('data-sibuk', sibuk);
        tombol.textContent = sibuk ? 'Membuka pintu' : labelTombol;
    };

    form.addEventListener('input', () => {
        const terisi = Math.min(12, username.value.length + password.value.length);
        gerbang.style.setProperty('--ayun', AYUNAN_AWAL + terisi * 3);
        hapusGalat(form);
    });

    form.addEventListener('submit', async (kejadian) => {
        kejadian.preventDefault();
        if (tombol.disabled) return;
        if (!username.value.trim()) return tampilkanGalat(form, username, 'Isi NIM atau NIP dulu.');
        if (!password.value) return tampilkanGalat(form, password, 'Isi kata sandi dulu.');

        tandaiSibuk(true);

        try {
            const galat = await kirim(form);
            if (galat) {
                tandaiSibuk(false);
                return tampilkanGalat(form, form.elements[galat.kolom] ?? password, galat.pesan);
            }
            await bukaGerbang(gerbang);
            location.assign(form.dataset.tujuan);
        } catch {
            form.submit();
        }
    });

    addEventListener('pageshow', ({ persisted }) => persisted && location.reload());
}
