export function goyang(form) {
    form.classList.remove('goyang');
    form.getBoundingClientRect();
    form.classList.add('goyang');
}

export function tampilkanGalat(form, kolom, teks) {
    form.querySelector('[data-galat]').textContent = teks;
    kolom.setAttribute('aria-invalid', 'true');
    kolom.focus();
    goyang(form);
}

export function hapusGalat(form) {
    form.querySelector('[data-galat]').textContent = '';
    form.querySelectorAll('[aria-invalid]').forEach((kolom) => kolom.removeAttribute('aria-invalid'));
}
