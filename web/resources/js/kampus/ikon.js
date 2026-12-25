const JALUR = {
    kiri: '<path d="M14.5 6 8.5 12l6 6"/>',
    kanan: '<path d="m9.5 6 6 6-6 6"/>',
    bawah: '<path d="m6 9.5 6 6 6-6"/>',
    centang: '<path d="m5.5 12.5 4 4 9-9"/>',
    jadwal: '<path d="M4 6h16v14H4zM4 10h16M8 3v4M16 3v4"/>',
};

export const ikon = (nama, kelas = 'size-5.25 flex-none') =>
    `<svg class="${kelas}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${JALUR[nama]}</svg>`;
