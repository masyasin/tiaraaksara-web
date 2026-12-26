# 10 — Rencana Pengujian

## 1. Lapisan Uji

| Lapisan | Alat | Cakupan | Kapan |
|---|---|---|---|
| Statis | Pint, Larastan level 6, ESLint, `tsc --noEmit`, gitleaks | Seluruh repo | Setiap push |
| Unit (PHP) | Pest 4 | Action/Service: revisi, scope, `SpmbLinkBuilder`, slug, redirect normalizer, cache version | Setiap push |
| Feature (PHP) | Pest 4 + `RefreshDatabase` di **MariaDB** (service CI) | Rute publik, `/daftar`, cache, keamanan, audit | Setiap push |
| Filament | Pest 4 + helper uji Livewire/Filament (`livewire()` pada Resource page) | Form, aksi, Policy, scope, alur persetujuan | Setiap push |
| Unit (TS) | Vitest + Testing Library | Tema, `RegisterButton`, komponen kunci | Setiap push |
| E2E | Playwright (Chromium + WebKit, 390 & 1440 px) | 7 halaman publik, tombol Daftar, tema gelap, reduced motion, alur admin utama, CSP tanpa pelanggaran | PR ke `main` & nightly staging |
| Aksesibilitas | `@axe-core/playwright` | beranda + 6 halaman jenjang kedua tema + 4 halaman admin | PR ke `main` |
| Visual | Screenshot Playwright (ambang 0,2%) | Hero tiap unit vs prototipe | PR ke `main` |
| Performa | Lighthouse CI mobile | Portal, SDIT, Pesantren, berita | Nightly staging |
| Beban | k6 di staging Hetzner | 50 request/detik ke halaman cache 2 menit | Sekali sebelum go-live |
| Keamanan | Uji SEC otomatis + OWASP ZAP baseline (staging) | SEC-001…SEC-026 | Sebelum go-live |
| Restore | Manual per runbook | NFR-006 | Bulanan & sebelum go-live |

## 2. Data Uji

- Seeder prototipe + `DemoSeeder`; akun uji per role: `super@tiara.test`, `yayasan@…`, `admin.sdit@…`, `admin.tkit@…`, `editor.sdit@…` (hanya `local`/`staging`).
- Aplikasi SPMB di uji lokal/staging diganti stub `https://spmb.tiara.test` (route lokal yang menampilkan parameter yang diterima).

## 3. Kriteria Lulus per Gate

| Gate | Syarat |
|---|---|
| T-010 (Fondasi) | CI hijau; login + MFA di panel; `PanelCoverageTest`, `MatrixTest` hijau; header terpasang |
| T-023 (Admin CMS) | `SchemaParityTest`, `ScopeTest`, `RevisionFlowTest`, `DelegationTest`, `NavigationTest` hijau; seluruh Resource dapat dipakai per role; BR-003…BR-006, BR-011, BR-012, BR-014 hijau |
| T-030 (Situs publik) | Visual vs prototipe ≤ 0,2%; Lighthouse mobile ≥ 90 performa / 100 aksesibilitas / ≥ 95 SEO; axe 0 pelanggaran serius; BR-001, BR-002, BR-007…BR-010 hijau |
| T-039 (Go-live) | UAT §4 ditandatangani; checklist 09 §9 lengkap; beban & restore lulus |

## 4. Skenario UAT

| ID | Skenario | Langkah | Hasil diharapkan | Rujukan |
|---|---|---|---|---|
| UAT-01 | Orang tua membuka portal di HP | Buka `tiaraaksara.sch.id` di Android 4G | Hero tampil < 3 detik, 6 jenjang terlihat, tanpa scroll horizontal | FR-002, NFR-003 |
| UAT-02 | Pindah ke halaman unit | Ketuk kartu SDIT | `tiaraaksara.sch.id/sd` bertema biru | FR-001, FR-003 |
| UAT-03 | Daftar dari halaman unit | Tekan "Daftar di SDIT Tiara Aksara" | Tiba di formulir SDIT aplikasi SPMB; klik tercatat di dashboard | FR-011 |
| UAT-04 | Daftar dari portal | Header "Daftar" → pilih SMKIT | Tiba di formulir SMKIT | FR-011 |
| UAT-05 | SPMB unit ditutup | Admin set TKQ "Ditutup", buka halaman TKQ | Tombol "Tanya panitia" ke WhatsApp TKQ | FR-012, BR-002 |
| UAT-06 | Pesantren | Buka `pesantren.` | Hero malam, konten pesantren, tombol daftar pesantren | FR-003 |
| UAT-07 | Tema gelap | Ubah toggle, muat ulang | Tema bertahan tanpa kedip, teks terbaca | FR-008 |
| UAT-08 | Reduced motion | Aktifkan "kurangi animasi" | Konten muncul dengan fade, tanpa gerak besar | NFR-009 |
| UAT-09 | URL lama | Buka 10 URL lama teratas | 301 ke halaman baru yang sesuai | FR-007 |
| UAT-10 | Login admin + MFA | Login pertama, ganti password, pasang TOTP, simpan kode pemulihan | Masuk dashboard; login berikutnya meminta kode | FR-028 |
| UAT-11 | Editor menulis berita | Editor SDIT buat berita + sampul + alt, "Ajukan perubahan" | Berita belum tampil; admin SDIT mendapat notifikasi | FR-020, FR-022 |
| UAT-12 | Pratinjau & setujui | Admin SDIT buka pratinjau, "Setujui & terbitkan" | Berita tampil di SDIT & portal ≤ 1 menit; editor diberi tahu | FR-022, FR-023 |
| UAT-13 | Tolak revisi | Admin tolak dengan alasan | Editor melihat alasan; situs tidak berubah | FR-022 |
| UAT-14 | Ubah halaman unit | Admin SMKIT ubah program & foto kompetensi | Langsung tampil; revisi tercatat | FR-015 |
| UAT-15 | Rollback | Pulihkan versi sebelumnya halaman SMKIT | Isi lama tampil | FR-022 |
| UAT-16 | Batas scope | Admin SDIT mencoba membuka unit TKIT lewat URL | Halaman tidak ditemukan | SEC-011 |
| UAT-17 | Foto model cutout | Admin unggah PNG transparan untuk model TKIT | Tampil di hero & kartu portal; JPEG ditolak untuk koleksi model | FR-021, BR-012 |
| UAT-18 | Pengaturan kontak & SPMB | Humas ubah WhatsApp & URL SPMB | Semua tombol memakai nilai baru | FR-013, FR-024 |
| UAT-19 | Kelola pengguna | Admin unit membuat editor unitnya | Berhasil; tidak bisa memilih unit lain/role admin | 06 §7 |
| UAT-20 | Sesi aktif | Login di dua perangkat, cabut satu | Perangkat itu keluar | FR-031 |
| UAT-21 | Log aktivitas | Humas filter log "content.approved" | Daftar persetujuan dengan aktor & waktu | FR-030 |
| UAT-22 | Backup & restore | Restore ke staging | Situs & admin utuh | FR-032 |

## 5. Pelaporan

Hasil CI di GitHub Actions; laporan Playwright & Lighthouse sebagai artefak; bug UAT dicatat dengan ID UAT, langkah, dan bukti layar.
