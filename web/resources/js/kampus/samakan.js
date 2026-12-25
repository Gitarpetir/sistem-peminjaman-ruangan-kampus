const TETAP = 'form:not([method="post"]), [data-lorong]';

const sejenis = (lama, baru) => lama.nodeName === baru.nodeName && lama.id === baru.id;

function samakanAtribut(lama, baru) {
    [...lama.attributes].forEach(({ name }) => baru.hasAttribute(name) || lama.removeAttribute(name));
    [...baru.attributes].forEach(({ name, value }) => lama.getAttribute(name) === value || lama.setAttribute(name, value));
}

function samakanAnak(lama, baru) {
    const asal = [...lama.childNodes];
    const tujuan = [...baru.childNodes];

    while (asal.length && tujuan.length && asal[0].isEqualNode(tujuan[0])) {
        asal.shift();
        tujuan.shift();
    }
    let batas = null;
    while (asal.length && tujuan.length && asal.at(-1).isEqualNode(tujuan.at(-1))) {
        batas = asal.pop();
        tujuan.pop();
    }

    asal.splice(tujuan.length).forEach((sisa) => sisa.remove());
    tujuan.splice(asal.length).forEach((tambahan) => lama.insertBefore(tambahan, batas));
    asal.forEach((anak, urutan) => samakan(anak, tujuan[urutan]));
}

export function samakan(lama, baru) {
    if (lama.isEqualNode(baru)) return;
    if (!sejenis(lama, baru)) return lama.replaceWith(baru);
    if (lama.nodeType !== Node.ELEMENT_NODE) {
        lama.nodeValue = baru.nodeValue;
        return;
    }
    if (lama.matches(TETAP)) return;

    samakanAtribut(lama, baru);
    samakanAnak(lama, baru);
}
