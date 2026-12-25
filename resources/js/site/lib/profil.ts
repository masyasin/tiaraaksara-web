/**
 * Memecah isi halaman profil (HTML dari admin, sudah disanitasi server) menjadi
 * bagian per `h2`. Bentuk tampilannya ditentukan isinya, bukan judulnya, jadi
 * admin bebas mengganti nama bagian.
 */
export type Bagian = { id: string; judul: string } & (
    | { jenis: 'teks' | 'pernyataan' | 'daftar'; isi: string }
    | { jenis: 'kartu'; pengantar: string; kartu: { judul: string; isi: string }[] }
);

/** Satu paragraf sependek ini diperlakukan sebagai pernyataan (visi, motto). */
const BATAS_PERNYATAAN = 320;

const html = (nodes: Node[]): string => {
    const wadah = document.createElement('div');
    wadah.append(...nodes.map((node) => node.cloneNode(true)));

    return wadah.innerHTML.trim();
};

const tag = (node: Node): string => (node instanceof Element ? node.tagName : '');

const slug = (teks: string): string => teks.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'bagian';

/** Isi sebelum tiap `pemisah` pertama, lalu tiap judul beserta isinya. */
function belah(nodes: Node[], pemisah: string): { awal: Node[]; potongan: { judul: string; isi: Node[] }[] } {
    const awal: Node[] = [];
    const potongan: { judul: string; isi: Node[] }[] = [];

    for (const node of nodes) {
        if (tag(node) === pemisah) potongan.push({ judul: node.textContent?.trim() ?? '', isi: [] });
        else (potongan.at(-1)?.isi ?? awal).push(node);
    }

    return { awal, potongan };
}

function bentuk(isi: Node[]) {
    const kartu = belah(isi, 'H3');
    if (kartu.potongan.length >= 2) {
        return { jenis: 'kartu' as const, pengantar: html(kartu.awal), kartu: kartu.potongan.map((k) => ({ judul: k.judul, isi: html(k.isi) })) };
    }

    const berarti = isi.filter((node) => node instanceof Element || (node.textContent ?? '').trim() !== '');
    if (berarti.length > 0 && berarti.every((node) => ['UL', 'OL'].includes(tag(node)))) return { jenis: 'daftar' as const, isi: html(isi) };

    const [satu] = berarti;
    const pernyataan = berarti.length === 1 && satu !== undefined && tag(satu) === 'P' && (satu.textContent?.length ?? 0) <= BATAS_PERNYATAAN;

    return { jenis: pernyataan ? ('pernyataan' as const) : ('teks' as const), isi: html(isi) };
}

export function bagiBagian(sumber: string): { pembuka: string; bagian: Bagian[] } {
    const { awal, potongan } = belah([...new DOMParser().parseFromString(sumber, 'text/html').body.childNodes], 'H2');
    // `guru` sudah dipakai seksi staf di halaman yang sama.
    const terpakai = new Set(['guru']);

    const bagian = potongan.map(({ judul, isi }): Bagian => {
        let id = slug(judul);
        for (let n = 2; terpakai.has(id); n++) id = `${slug(judul)}-${n}`;
        terpakai.add(id);

        return { id, judul, ...bentuk(isi) };
    });

    return { pembuka: html(awal), bagian };
}
