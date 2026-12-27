# 02 — Software Requirements Specification (SRS)

Setiap kebutuhan memiliki ID tetap; task di `TASKS.md` merujuk ID ini (traceability di akhir `TASKS.md`).

## 1. Kebutuhan Fungsional

### 1.1 Situs Publik (SITE)

| ID | Kebutuhan | Prioritas | Rujukan |
|---|---|---|---|
| FR-001 | Konteks ditentukan dari alamat di domain utama: `/` → portal; `/{alamat jenjang}` unit aktif → halaman unit, unit nonaktif → 301 portal; `admin.` → panel Filament; `www` dan subdomain lain → 301 ke domain utama (subdomain jenjang lama ke alamat jenjangnya) | P0 | BR-007, 03 §5, ADR-009 |
| FR-002 | Portal menampilkan: hero, pita keunggulan, galeri 5 jenjang dan panel lembaga terkait (Pesantren Daar el-'Allaamah, bernaung di yayasan lain; 07 §3.1), sejarah & statistik, kegiatan, alasan memilih, galeri fasilitas, testimoni, FAQ umum, berita terbaru, ambulans gratis, footer kontak. Panel SPMB di beranda dihapus atas permintaan engineer (25 Des 2026); informasi SPMB ada di `/spmb` | P0 | 07 §3.1 |
| FR-003 | Halaman unit menampilkan: hero bertema unit (Pesantren bertema malam), fakta, pilar, program/kompetensi, keseharian, testimoni unit, FAQ unit, panel SPMB unit, jenjang lain | P0 | 07 §3.2 |
| FR-004 | Daftar berita (12 per halaman, filter unit) dan detail berita di `/berita` dan `/berita/{slug}` | P1 | 05 §2 |
| FR-005 | Setiap halaman publik memiliki title, meta description, canonical, Open Graph, Twitter Card, JSON-LD (`EducationalOrganization`/`School`, `BreadcrumbList`, `NewsArticle`) yang dirender server | P0 | ADR-002 |
| FR-006 | Satu `sitemap.xml` (termasuk halaman jenjang aktif) dan `robots.txt` di domain utama | P0 | 05 §2, ADR-009 |
| FR-007 | URL lama WordPress dialihkan 301 sesuai tabel `redirects`; hit dicatat | P0 | BR-008 |
| FR-008 | Tema terang & gelap di situs publik: default ikut perangkat, toggle di header, pilihan diingat, diterapkan sebelum render (tanpa kedip) | P0 | 07 §5 |
| FR-009 | Halaman `/privasi` menjelaskan data yang diproses situs (log server, cookie tema) dan tautan ke kebijakan aplikasi SPMB | P0 | SEC-021 |
| FR-010 | Halaman 404 & 500 bermerek dengan tautan ke 6 unit, tanpa detail teknis | P1 | SEC-016 |
| FR-011 | Tombol "Daftar" mengarah ke `/daftar?unit={slug}` di situs, yang mencatat klik (agregat harian per unit & sumber) lalu 302 ke URL aplikasi SPMB unit beserta parameter `unit` dan UTM | P0 | BR-001 |
| FR-012 | Banner & panel status SPMB per unit (Dibuka / Segera dibuka / Ditutup + teks periode) diatur dari admin; tombol Daftar menyesuaikan | P0 | BR-002 |
| FR-013 | Kontak per unit & global (telepon, WhatsApp, email, alamat, peta, media sosial, ambulans) tampil konsisten di header/footer/panel | P0 | 08 §6 |
| FR-036 | Domain utama menampilkan `/profil`, `/kurikulum`, `/ambulans`, `/halaman/{slug}`, `/fasilitas`, `/prestasi`, `/galeri`, `/agenda`, dan `/unduhan` dari database; hanya konten terbit (08 §4) | P1 | 05 §2 |

### 1.2 Admin CMS (CMS)

| ID | Kebutuhan | Prioritas | Rujukan |
|---|---|---|---|
| FR-014 | Panel Filament di `admin.` (path `/`), Bahasa Indonesia, tema warna yayasan, dark mode, navigasi sesuai hak akses | P0 | 05 §3, 06 §5 |
| FR-015 | Editor unit: identitas, tema warna, SEO, fakta, pilar, program/kompetensi (dengan foto), keseharian, foto model & hero, WhatsApp/tautan SPMB unit | P0 | 05 §3.2 |
| FR-016 | Editor blok portal: hero, pita, statistik, tonggak sejarah, kegiatan, alasan, teks seksi, mitra, kurikulum, video (urut drag) | P0 | 05 §3.2 |
| FR-017 | Kelola FAQ (umum/per unit, urut) | P0 | — |
| FR-018 | Kelola fasilitas (relasi unit, unggulan portal, foto) | P0 | — |
| FR-019 | Kelola testimoni (relasi unit, foto, izin publikasi wajib) | P0 | BR-004 |
| FR-020 | Berita: rich editor, sampul, relasi unit, slug, SEO, status draf/terjadwal/terbit/arsip | P1 | BR-009, BR-011 |
| FR-021 | Foto: unggah lewat form konten, konversi WebP responsif, alt text wajib, deteksi transparansi untuk model cutout | P0 | BR-005, BR-012 |
| FR-022 | Alur persetujuan: perubahan oleh editor/admin unit disimpan sebagai **revisi diajukan**; peninjau menyetujui/menolak dengan catatan; riwayat revisi & rollback | P0 | BR-003, 06 §6 |
| FR-023 | Pratinjau revisi di situs (tautan bertoken 30 menit, `noindex`) | P0 | BR-003 |
| FR-024 | Pengaturan situs: kontak, SEO default, ambulans, status & URL SPMB (global/per unit), four-eyes | P0 | 08 §6 |
| FR-025 | Kelola redirect 301 (tujuan path internal atau host allowlist), lihat jumlah hit | P1 | BR-008 |
| FR-026 | Impor dari WordPress REST API: berita beserta gambar, foto album dan fasilitas, serta redirect otomatis; teks halaman lama ditanam sebagai draf; NUPTK serta tempat dan tanggal lahir tidak ikut disimpan | P1 | BR-008 |
| FR-027 | Dashboard: revisi menunggu persetujuan, berita terbaru, klik Daftar 30 hari per unit, status backup | P1 | — |
| FR-037 | Kelola halaman teks, album galeri, guru & staf, prestasi, agenda, dan unduhan (tautan), dengan persetujuan dan scope unit yang sama seperti konten lain | P1 | 05 §3, 06 §5 |

### 1.3 Akses & Akun (AUTH)

| ID | Kebutuhan | Prioritas | Rujukan |
|---|---|---|---|
| FR-028 | Login, logout, reset password via email, **MFA wajib** (TOTP + kode pemulihan; email OTP sebagai cadangan), ganti password saat login pertama | P0 | SEC-003…SEC-006 |
| FR-029 | Kelola pengguna, role, dan scope unit | P0 | 06 |
| FR-030 | Audit log otomatis + penampil berfilter | P0 | SEC-013 |
| FR-031 | Daftar sesi aktif & pencabutan (sendiri; pengguna lain untuk admin berwenang) | P1 | SEC-024 |

### 1.4 Operasional (OPS)

| ID | Kebutuhan | Prioritas | Rujukan |
|---|---|---|---|
| FR-032 | Backup database & media terenkripsi harian ke luar hosting, notifikasi gagal, uji restore | P0 | SEC-017 |
| FR-033 | Monitoring integritas file aplikasi (deteksi web shell/sisipan) dengan alert | P0 | SEC-018 |
| FR-034 | Health check `/up` + pemantauan uptime 8 alamat | P0 | NFR-012 |
| FR-035 | Retensi otomatis: audit log, statistik klik, log, file sementara | P1 | BR-013 |

## 2. Kebutuhan Non-Fungsional

| ID | Kategori | Target |
|---|---|---|
| NFR-001 | Kapasitas | ≤ 25 akun admin (≤ 8 bersamaan); proyeksi 3 tahun: DB < 300 MB, media < 3 GB |
| NFR-002 | Performa server | Halaman publik dari cache: p95 TTFB < 200 ms; cache dingin < 600 ms; halaman admin < 1 s |
| NFR-003 | Performa klien | LCP ≤ 2,5 s, INP ≤ 200 ms, CLS ≤ 0,1 (p75 mobile); JS publik ≤ 160 KB gzip; foto hero ≤ 250 KB |
| NFR-004 | Unggahan | Gambar ≤ 10 MB dan ≤ 25 megapiksel (batas memori GD) |
| NFR-005 | Ketersediaan | ≥ 99,5%/bulan (bergantung hosting); maintenance Minggu 22.00–24.00 WIB |
| NFR-006 | Backup & pemulihan | Harian 02.00 WIB, terenkripsi, di luar hosting, retensi 7 harian + 4 mingguan + 3 bulanan; RPO ≤ 24 jam, RTO ≤ 4 jam |
| NFR-007 | Aksesibilitas | WCAG 2.1 AA, target sentuh ≥ 44 px, fokus terlihat, kontras ≥ 4,5:1 di kedua tema |
| NFR-008 | Kompatibilitas | Chrome/Edge/Firefox/Safari 2 versi terakhir; Android 9+; iOS 15+; lebar 360–1920 px |
| NFR-009 | Motion | Sesuai 07 §6; `prefers-reduced-motion` tetap menampilkan fade, mematikan gerak besar |
| NFR-010 | Deploy | Panduan instalasi cPanel dapat dijalankan tim IT klien < 2 jam |
| NFR-011 | Maintainability | Larastan level 6 bersih, Pint bersih, TypeScript strict, coverage domain (revisi, scope, URL SPMB) ≥ 80% |
| NFR-012 | Monitoring | Uptime 8 alamat (domain utama, admin, 6 halaman jenjang) tiap 1 menit; alert: down > 2 menit, 5xx > 1%/5 menit, backup gagal, integritas berubah, sertifikat < 14 hari |
| NFR-013 | SEO | Lighthouse SEO ≥ 95; meta unik per halaman |
| NFR-014 | Bahasa | Seluruh antarmuka publik & admin Bahasa Indonesia |
