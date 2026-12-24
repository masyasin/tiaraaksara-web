# Tampilan publik baru (tahap 2a) — rencana kerja

**Goal:** beranda dan bingkai situs publik (navbar, footer, panel SPMB) tampil seperti contoh yang disetujui engineer ("ok gas dulu deh halaman publiknya", 25 Des 2026), lalu bisa dipasang sebagai PWA.

**Architecture:** tanpa migrasi; data tetap dari `PageDataService`. Komponen React yang ada dirombak, bukan diganti kerangkanya. Isi di atas lipatan dianimasikan CSS agar terlihat tanpa menunggu pustaka; `motion` (dimuat belakangan) dipakai untuk kemunculan berurutan dan sorotan kartu.

**Spec:** `docs/superpowers/specs/2026-12-25-portal-dinamis-design.md` §5. Acuan visual: contoh beranda (di luar repo).

**Pelaksanaan:** dikerjakan satu agen secara berurutan; `layout.tsx` dan `site.css` dipakai semua task.

## Global Constraints

- Animasi hanya `transform`, `opacity`, `clip-path`; hormati `prefers-reduced-motion`; tanpa `backdrop-filter` di elemen menempel.
- Warna lewat token; tanpa hex lepas di komponen; tema terang dan gelap.
- Konten tidak boleh tersembunyi bila JS atau pustaka animasi gagal dimuat.
- JavaScript publik ≤ 160 KB gzip; CLS ≤ 0,1.
- Lebar 320, 360, 375, 390, 430, 768, 1024, 1366, 1920 px dan 844×390: tanpa gulir mendatar, tanpa elemen menimpa.
- Semua seksi yang sekarang tampil tetap ada.

## Review Focus

1. Berkas fitur `motion` gagal dimuat → semua isi tetap terlihat.
2. Foto unit, hero, atau berita belum diunggah → bingkai pengganti, bukan gambar rusak.
3. Angka, berita, atau fasilitas kosong → seksi dan menunya hilang.
4. Layar 320 px → header satu baris, tombol SPMB dan menu tetap bisa dipakai, tema tetap bisa diganti.
5. Gerak dikurangi → tidak ada yang bergerak atau bergeser sendiri.

## Task

| # | Isi | Uji |
|---|---|---|
| 1 | `motion` + ADR-007; `MotionRoot` (LazyMotion, MotionConfig, nonce, fallback gagal muat); `Stagger`/`Rise` | `motion-root.test.tsx` |
| 2 | Navbar: transparan di atas hero gelap, tinggi tetap, tanpa blur, menu Profil/Jenjang/Fasilitas/Kegiatan/Berita, tombol SPMB selalu tampil, pengalih tema pindah ke menu di layar sempit | `layout.test.tsx` |
| 3 | Hero "gerbang lengkung": tombol utama "Informasi SPMB" (menggantikan "Daftar sekarang") | `HeroSlider.test.tsx` |
| 4 | Seksi Angka terpisah; Jenjang enam pintu; urutan seksi sesuai rancangan §5.1 | `Portal.test.tsx` |
| 5 | Tentang, kepala sekolah, rel fasilitas (geser tetikus), berita utama + dua, panel SPMB kubah, footer malam | `Portal.test.tsx` |
| 6 | Ukur 10 layar, gulir 4× lambat, tema gelap, gerak dikurangi; perbarui 07 dan 03 | skrip di luar repo |
| 7 | PWA: manifest per host, `public/sw.js`, halaman luring, ikon, petunjuk iOS; ADR-008 | Pest + Vitest |
