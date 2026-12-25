import { describe, expect, it } from 'vitest';
import { judul } from './judul';

describe('judul', () => {
    it.each([
        ['Kabar sekolah', 'Kabar Sekolah'],
        ['Enam pintu, satu keluarga', 'Enam Pintu, Satu Keluarga'],
        ['Hari-hari yang penuh makna', 'Hari-Hari yang Penuh Makna'],
        ['Berawal dari sebuah TPA kecil di Kampung Gebang', 'Berawal dari Sebuah TPA Kecil di Kampung Gebang'],
        ['Ambulans gratis untuk keluarga dan warga sekitar', 'Ambulans Gratis untuk Keluarga dan Warga Sekitar'],
        ['Kurikulum & program pembelajaran', 'Kurikulum & Program Pembelajaran'],
    ])('%s → %s', (asal, hasil) => {
        expect(judul(asal)).toBe(hasil);
    });

    it('kata depan di awal tetap berhuruf kapital', () => {
        expect(judul('dari rumah ke sekolah')).toBe('Dari Rumah ke Sekolah');
        expect(judul('Karya siswa: dari kelas')).toBe('Karya Siswa: Dari Kelas');
    });

    it('tidak mengubah kata yang sudah punya huruf kapital', () => {
        expect(judul('nonton di YouTube dan iPhone SMKIT')).toBe('Nonton di YouTube dan iPhone SMKIT');
    });

    it('menghuruf-kapitalkan huruf pertama di balik tanda petik atau kurung', () => {
        expect(judul('“sehari di sekolah” (bagian satu)')).toBe('“Sehari di Sekolah” (Bagian Satu)');
    });

    it('bilangan tingkat tetap kecil, teks kosong tetap kosong', () => {
        expect(judul('keterampilan abad ke-21')).toBe('Keterampilan Abad ke-21');
        expect(judul('')).toBe('');
    });
});
