export function pasangFasilitasBaru() {
    const wadah = document.querySelector('[data-fasilitas]');
    if (!wadah) return;

    const masukan = wadah.querySelector('[data-fasilitas-nama]');
    const daftar = wadah.querySelector('[data-fasilitas-daftar]');
    const cetakan = wadah.querySelector('template').content;
    const cari = (nama) => [...daftar.querySelectorAll('label')]
        .find((label) => label.textContent.trim().toLowerCase() === nama.toLowerCase());

    function tambah() {
        const nama = masukan.value.trim();
        if (!nama) return masukan.focus();

        const sudahAda = cari(nama);
        if (sudahAda) {
            sudahAda.querySelector('input').checked = true;
        } else {
            const butir = cetakan.cloneNode(true);
            butir.querySelector('input').value = nama;
            butir.querySelector('span').textContent = nama;
            daftar.append(butir);
        }
        masukan.value = '';
        masukan.focus();
    }

    wadah.querySelector('[data-fasilitas-tambah]').addEventListener('click', tambah);
    masukan.addEventListener('keydown', (kejadian) => {
        if (kejadian.key !== 'Enter') return;
        kejadian.preventDefault();
        tambah();
    });
    masukan.form.addEventListener('submit', tambah);
}
