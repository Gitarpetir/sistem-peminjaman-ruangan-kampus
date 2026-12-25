export function bukaPintu(pratinjau, terbuka) {
    pratinjau.querySelector('[data-pintu-jenis]:not([hidden])').dataset.terbuka = terbuka;
}

export function gantiPintu(form, pratinjau) {
    const jenis = form.querySelector('[data-ruang]:has(:checked)')?.dataset.jenis ?? 'kelas';

    pratinjau.querySelectorAll('[data-pintu-jenis]').forEach((pintu) => {
        pintu.hidden = pintu.dataset.pintuJenis !== jenis;
        pintu.dataset.terbuka = false;
    });
}
