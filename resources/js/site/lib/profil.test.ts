import { describe, expect, it } from 'vitest';
import { bagiBagian } from './profil';

const panjang = 'Kalimat cerita yang panjang sekali. '.repeat(12);

describe('bagiBagian', () => {
    it('memecah di tiap h2 dan memberi alamat jangkar yang unik', () => {
        const { pembuka, bagian } = bagiBagian('<p>Salam</p><h2>Visi &amp; Misi</h2><p>a</p><h2>Visi &amp; Misi</h2><p>b</p>');

        expect(pembuka).toBe('<p>Salam</p>');
        expect(bagian.map((b) => [b.id, b.judul])).toEqual([['visi-misi', 'Visi & Misi'], ['visi-misi-2', 'Visi & Misi']]);
    });

    it('bentuk ditentukan isinya, bukan judulnya', () => {
        const { bagian } = bagiBagian(
            `<h2>Satu</h2><p>Pendek saja.</p>`
            + `<h2>Dua</h2><ul><li>a</li><li>b</li></ul>`
            + `<h2>Tiga</h2><p>${panjang}</p>`
            + `<h2>Empat</h2><p>a</p><p>b</p>`,
        );

        expect(bagian.map((b) => b.jenis)).toEqual(['pernyataan', 'daftar', 'teks', 'teks']);
    });

    it('subjudul h3 menjadi kartu, dengan paragraf sebelumnya sebagai pengantar', () => {
        const { bagian } = bagiBagian('<h2>Nilai</h2><p>Pengantar</p><h3>Mandiri</h3><p>a</p><p>b</p><h3>Santun</h3><p>c</p>');

        expect(bagian[0]).toEqual({
            jenis: 'kartu',
            id: 'nilai',
            judul: 'Nilai',
            pengantar: '<p>Pengantar</p>',
            kartu: [{ judul: 'Mandiri', isi: '<p>a</p><p>b</p>' }, { judul: 'Santun', isi: '<p>c</p>' }],
        });
    });

    it('teks lepas di luar elemen tidak hilang', () => {
        const { bagian } = bagiBagian('<h2>Satu</h2>Teks tanpa paragraf');

        expect(bagian[0]).toMatchObject({ jenis: 'teks', isi: 'Teks tanpa paragraf' });
    });
});
