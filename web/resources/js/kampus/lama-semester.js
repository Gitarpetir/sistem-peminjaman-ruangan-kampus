const SEMINGGU = 7 * 24 * 60 * 60 * 1000;

export function pasangLamaSemester() {
    const lama = document.querySelector('[data-lama-semester]');
    if (!lama) return;

    const isi = (nama) => document.querySelector(`form [name="${nama}"]`).value;

    const hitung = () => {
        const jarak = Date.parse(isi('tanggal_selesai')) - Date.parse(isi('tanggal_mulai'));
        lama.textContent = jarak >= 0 ? `${Math.floor(jarak / SEMINGGU) + 1} minggu` : 'Pilih tanggal';
    };

    document.addEventListener('change', hitung);
    hitung();
}
