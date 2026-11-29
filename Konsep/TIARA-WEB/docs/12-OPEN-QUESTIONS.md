# 12 — Pertanyaan Terbuka & Log Keputusan

**Blocker** = harus dijawab sebelum task yang disebut dimulai. Default sementara dipakai agar pekerjaan tidak berhenti dan disimpan di konfigurasi/pengaturan sehingga mudah diganti.

## 1. Pertanyaan Terbuka

| ID | Pertanyaan | Untuk | Blocker untuk | Default sementara | Dampak bila berbeda |
|---|---|---|---|---|---|
| Q-01 | Spesifikasi hosting: **PHP 8.5** tersedia (path biner CLI untuk cron)? Versi MariaDB (≥ 10.11)? SSH, cron, GD+WebP, intl, sodium, `memory_limit`, disk? | IT yayasan / penyedia hosting | **T-002** | PHP 8.5, MariaDB 10.11, SSH ada | PHP 8.4 masih bisa (minimum paket backup); tanpa SSH → deploy FTPS + perintah lewat cron sekali jalan; MariaDB 10.6 → minta upgrade |
| Q-02 | Siapa memegang DNS & cPanel `tiaraaksara.sch.id`? Bisa tambah 8 subdomain + AutoSSL? | IT yayasan | **T-005**, T-036 | Ya, di cPanel yang sama | Perlu akses registrar/Cloudflare |
| Q-03 | Aplikasi SPMB: URL produksi & staging, format parameter unit (`?unit=sdit`?) dan jalur (SMKIT/Pesantren), siapa pengelolanya, URL kebijakan privasinya | Pengelola aplikasi SPMB | **T-020**, T-027 | `https://spmb.tiaraaksara.sch.id/?unit={slug}` | Ubah `spmb.base_url`/`units.spmb_url`; tidak ada perubahan kode |
| Q-04 | Siapa saja pengedit konten (humas, admin per unit, guru penulis)? Perlu four-eyes? | Humas / kepala unit | **T-021**, T-038 | Humas = admin_yayasan; 1 admin_unit per unit; editor opsional; four-eyes mati | Ubah akun & pengaturan |
| Q-05 | Kontak resmi: telepon, WhatsApp panitia **per unit**, email, alamat, media sosial | Humas | **T-014**, T-037 | WA `6281287814227` untuk semua unit | Isi pengaturan & kolom unit |
| Q-06 | Konten Pesantren: nama resmi, program, asrama, keseharian, foto | Pengurus pesantren | T-037 | Konten prototipe | Isi konten |
| Q-07 | Akun SMTP pengirim (`noreply@…`) untuk reset password, OTP email, alert + SPF/DKIM/DMARC | IT yayasan | T-007 | SMTP akun email cPanel | Bila diblokir: SMTP relay penyedia |
| Q-08 | Analitik: tanpa analitik, Plausible/Umami (self-host Sintech, tanpa cookie), atau GA4 (butuh banner persetujuan) | Humas | T-026 | Tanpa analitik; Search Console + klik Daftar | Tambah skrip & CSP |
| Q-09 | Lokasi backup di luar hosting (S3-kompatibel milik Sintech/yayasan) & penanggung biaya | Sintech / yayasan | T-032 | Bucket S3-kompatibel Sintech | Ubah `.env` |
| Q-10 | Apakah admin perlu tema visual kustom (bukan hanya warna)? | Humas | — | Tidak (tema bawaan Filament + warna yayasan) | Tambah pipeline Tailwind 4 khusus admin (ADR-006) |
| Q-11 | Mode CSP admin: apakah seluruh komponen Filament 5 yang dipakai berjalan dengan mode CSP-safe Livewire 4? | Sintech R&D | T-004 | Uji di T-004; fallback `'unsafe-eval'` hanya di host admin | Catat keputusan & risiko |
| Q-12 | Impor WordPress: semua berita atau hanya 2 tahun terakhir? Halaman lama mana yang dipetakan ke unit? | Humas | T-031 | Semua berita; halaman unit lama → subdomain | Filter impor |
| Q-13 | Target tanggal go-live (idealnya ≥ 2 minggu sebelum SPMB dibuka) | Yayasan | T-039 | Minggu ke-7 sejak mulai | Jadwal |

**Blocker utama: Q-01…Q-05.** Q-01 & Q-02 diperlukan sebelum T-002/T-005.

## 2. Log Keputusan

| Tanggal | Keputusan | Oleh | Rujukan |
|---|---|---|---|
| 24 Nov 2026 | Produksi di shared hosting cPanel (Go ditinggalkan) | Klien & Sintech | ADR-001 |
| 24 Nov 2026 | Desain mengikuti prototipe v5.1 "Galeri terang"; React; motion CSS | Klien | 07, ADR-004 |
| 24 Nov 2026 | Tema gelap wajib (standar Sintech) | Sintech | FR-008 |
| 25 Nov 2026 | **SPMB ditangani aplikasi terpisah**; situs hanya mengarahkan & mencatat klik | Klien | FR-011, 01 §5.2 |
| 25 Nov 2026 | **PHP 8.5, Laravel 13, Filament terbaru (5.x), MariaDB** | Klien | ADR-001, 03 §4 |
| 25 Nov 2026 | Situs publik tetap React 19 + Tailwind 3.4; admin tema bawaan Filament | Sintech (usulan) | ADR-006 |
| 25 Nov 2026 | Tanpa Filament Shield; permission `modul.aksi` dari seeder | Sintech (usulan) | ADR-003 |

Keputusan baru ditambahkan di sini dengan tanggal, pengambil keputusan, dan dokumen yang diperbarui.
