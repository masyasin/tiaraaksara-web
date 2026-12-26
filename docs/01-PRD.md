# 01 — Product Requirements Document (PRD)

## 1. Latar Belakang

Situs `tiaraaksara.sch.id` saat ini (WordPress + Elementor) memuat lima unit dalam satu situs. Temuan analisis 24 November 2026:

| ID | Masalah | Dampak |
|---|---|---|
| M1 | Tampilan template, kurang mencerminkan kesan premium sekolah | Kesan pertama orang tua lemah |
| M2 | Tidak ada halaman khusus per unit | Informasi jenjang sulit ditemukan |
| M3 | Konten berulang, bagian kosong, kontak tidak konsisten (dua nomor berbeda, email placeholder) | Kepercayaan turun |
| M4 | Unit baru **Pesantren** belum punya halaman | Calon santri tidak menemukan informasi |
| M5 | Perubahan konten bergantung page builder | Lambat, rawan merusak tata letak |
| M6 | Jalan menuju pendaftaran tidak jelas per unit dan tidak terukur | Konversi tidak diketahui |

Penerimaan murid baru (SPMB) dikelola **aplikasi SPMB terpisah** milik yayasan. Situs ini bertugas meyakinkan orang tua dan mengantar mereka ke formulir unit yang tepat.

## 2. Tujuan & KPI

**Tujuan:** situs yang terasa premium dan tepercaya, mudah dikelola per unit tanpa developer, dan mengantar pengunjung ke aplikasi SPMB unit yang tepat.

| KPI | Target 3 bulan setelah go-live | Cara ukur |
|---|---|---|
| Klik "Daftar" per unit | Tercatat 100%, tren naik saat SPMB buka | Tabel `spmb_clicks` (FR-011) |
| LCP halaman publik (p75, mobile) | ≤ 2,5 detik | Lighthouse CI / PageSpeed |
| Konten diubah tanpa developer | 100% konten editorial | Survei admin |
| Waktu dari draf ke terbit | ≤ 1 hari kerja (median) | `content_revisions` |
| Halaman terindeks Google (portal, 6 unit, berita) | 100% dalam 4 minggu | Search Console |
| URL lama WordPress yang 404 | 0 dari 50 URL teratas | Log redirect |

## 3. Persona

| Persona | Kebutuhan | Perangkat |
|---|---|---|
| **Ibu Rina** — orang tua calon siswa TKIT | Melihat suasana sekolah, program, biaya & cara daftar | HP Android, sinyal sering lemah |
| **Pak Hendra** — wali calon santri | Info pesantren: asrama, keseharian, sekolah formal | HP & laptop |
| **Pak Ali** — admin unit SMKIT | Memperbarui program kompetensi, foto, berita unit | Laptop |
| **Staf Humas Yayasan** | Mengelola portal, menyetujui konten, akun pengguna, status SPMB | Laptop |
| **Editor (guru/staf)** | Menulis berita kegiatan untuk disetujui | Laptop/HP |
| **Tim Sintech** | Operasional teknis | — |

## 4. User Stories

| ID | Sebagai | Saya ingin | Agar | FR terkait |
|---|---|---|---|---|
| US-001 | Orang tua | membuka situs jenjang anak saya di alamatnya sendiri | informasi relevan | FR-001, FR-003 |
| US-002 | Orang tua | melihat foto, program, dan keseharian sekolah | yakin memilih sekolah | FR-002, FR-003 |
| US-003 | Orang tua | menekan "Daftar" dan langsung sampai di formulir unit yang saya lihat | tidak bingung memilih | FR-011, FR-012 |
| US-004 | Orang tua | menghubungi sekolah lewat WhatsApp dan melihat lokasi | bisa bertanya | FR-013 |
| US-005 | Pengunjung | memilih tema terang atau gelap | nyaman membaca | FR-008 |
| US-006 | Orang tua | membaca berita kegiatan sekolah | melihat sekolah aktif | FR-004 |
| US-007 | Admin unit | mengubah teks, foto, program, FAQ unit saya tanpa developer | situs selalu terbaru | FR-015, FR-017…FR-019, FR-021 |
| US-008 | Editor | menulis berita lalu mengajukannya | dicek sebelum tampil | FR-020, FR-022 |
| US-009 | Humas yayasan | meninjau, melihat pratinjau, menerbitkan, atau mengembalikan versi lama | kualitas terjaga | FR-022, FR-023 |
| US-010 | Humas yayasan | mengatur kontak, status pendaftaran, dan tautan SPMB per unit | informasi selalu benar | FR-012, FR-024 |
| US-011 | Humas yayasan | mengelola akun dan hak akses per unit | tiap unit hanya mengubah miliknya | FR-028…FR-031 |
| US-012 | Yayasan | URL lama tetap berfungsi | peringkat Google tidak hilang | FR-007, FR-025, FR-026 |
| US-013 | Yayasan | situs aman dan bisa dipulihkan | layanan tidak terganggu | FR-032…FR-035 |
| US-014 | Humas yayasan | melihat jumlah klik "Daftar" per unit | menilai efektivitas promosi | FR-011, FR-027 |

## 5. Ruang Lingkup

### 5.1 Termasuk (Rilis 1.0)

Situs publik portal + 6 unit + berita + privasi; halaman profil, kurikulum, ambulans, dan halaman teks lain, fasilitas, prestasi, galeri, agenda, serta unduhan (semua isinya dikelola dari admin); SEO & redirect URL lama; tema terang/gelap; tombol Daftar ke aplikasi SPMB dengan pencatatan klik; banner status SPMB per unit; admin Filament (konten, foto, persetujuan & revisi, pratinjau, pengaturan, redirect, pengguna/role/scope, MFA, audit log, sesi); impor berita WordPress; backup terenkripsi; monitoring integritas file. Rincian di `02-SRS.md`.

### 5.2 Tidak Termasuk (Out of Scope)

| Item | Alasan | Rencana |
|---|---|---|
| Formulir pendaftaran, data pendaftar, seleksi, pembayaran | Ditangani aplikasi SPMB terpisah | Integrasi lewat tautan (FR-011) |
| Formulir kontak/pesan di situs | Tidak menyimpan data pengunjung; cukup WhatsApp & email | Evaluasi setelah 3 bulan |
| Portal siswa/wali, akademik | Di luar situs profil | Platform sekolah terpisah |
| SSR React / proses Node di server | Tidak tersedia di shared hosting | HTML awal + meta dari Blade (ADR-002) |
| Multi-bahasa | Audiens lokal | — |
| Chatbot | Belum ada kebutuhan | — |

## 6. Peluang Reuse

| Aset | Yang dipakai ulang |
|---|---|
| Prototipe v5.1 (proyek ini) | Seluruh komponen visual React, foto, konten awal |
| Pola audit log & CMS RUKUN (Sintech) | Struktur `audit_logs`, pola persetujuan konten |
| Filament 5 | Panel admin, auth, MFA, tabel, form, dark mode |

## 7. Kriteria Rilis 1.0

1. Seluruh FR Done dan lulus uji `10-TEST-PLAN.md`.
2. Checklist keamanan rilis (`09-SECURITY.md` §9) tercentang.
3. UAT bertanda tangan untuk peran admin yayasan, admin unit, editor.
4. Backup & uji restore berhasil.
5. Tombol Daftar di 7 halaman diuji sampai formulir unit yang benar di aplikasi SPMB.
6. Tidak ada teks contoh tersisa di halaman publik.
