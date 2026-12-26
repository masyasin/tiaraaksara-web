# 12 — Pertanyaan Terbuka & Log Keputusan

**Blocker** = harus dijawab sebelum task yang disebut dimulai. Default sementara dipakai agar pekerjaan tidak berhenti dan disimpan di konfigurasi/pengaturan sehingga mudah diganti.

## 1. Pertanyaan Terbuka

| ID | Pertanyaan | Untuk | Blocker untuk | Default sementara | Dampak bila berbeda |
|---|---|---|---|---|---|
| Q-01 | Spesifikasi hosting: **PHP 8.5** tersedia (path biner CLI untuk cron)? Versi MariaDB (≥ 10.11)? SSH, cron, GD+WebP, intl, sodium, `memory_limit`, disk? | IT yayasan / penyedia hosting | **T-002** | PHP 8.5, MariaDB 10.11, SSH ada | PHP 8.4 masih bisa (minimum paket backup); tanpa SSH → deploy FTPS + perintah lewat cron sekali jalan; MariaDB 10.6 → minta upgrade |
| Q-02 | Siapa memegang DNS & cPanel `tiaraaksara.sch.id`? Bisa tambah subdomain `www` & `admin` + AutoSSL? (ADR-009: jenjang tidak lagi butuh subdomain) | IT yayasan | **T-005**, T-036 | Ya, di cPanel yang sama | Perlu akses registrar/Cloudflare |
| Q-03 | Aplikasi SPMB: URL produksi & staging, format parameter unit (`?unit=sdit`?) dan jalur (SMKIT/Pesantren), siapa pengelolanya, URL kebijakan privasinya | Pengelola aplikasi SPMB | **T-020**, T-027 | `https://spmb.tiaraaksara.sch.id/?unit={slug}` | Ubah `spmb.base_url`/`units.spmb_url`; tidak ada perubahan kode |
| Q-04 | Siapa saja pengedit konten (humas, admin per unit, guru penulis)? Perlu four-eyes? | Humas / kepala unit | **T-021**, T-038 | Humas = admin_yayasan; 1 admin_unit per unit; editor opsional; four-eyes mati | Ubah akun & pengaturan |
| Q-05 | Kontak resmi: telepon, WhatsApp panitia **per unit**, email, alamat, media sosial | Humas | **T-014**, T-037 | WA `6281287814227` untuk semua unit | Isi pengaturan & kolom unit |
| Q-06 | Konten Pesantren: nama resmi, program, asrama, keseharian, foto | Pengurus pesantren | T-037 | Konten prototipe | Isi konten |
| Q-07 | Akun SMTP pengirim (`noreply@…`) untuk reset password, OTP email, alert + SPF/DKIM/DMARC | IT yayasan | T-007 | SMTP akun email cPanel | Bila diblokir: SMTP relay penyedia |
| Q-08 | Analitik: tanpa analitik, Plausible/Umami (self-host Sintech, tanpa cookie), atau GA4 (butuh banner persetujuan) | Humas | T-026 | Tanpa analitik; Search Console + klik Daftar | Tambah skrip & CSP |
| Q-09 | Lokasi backup di luar hosting (S3-kompatibel milik Sintech/yayasan) & penanggung biaya | Sintech / yayasan | T-032 | Bucket S3-kompatibel Sintech | Ubah `.env` |
| Q-10 | Apakah admin perlu tema visual kustom (bukan hanya warna)? | Humas | — | Tidak (tema bawaan Filament + warna yayasan) | Tambah pipeline Tailwind 4 khusus admin (ADR-006) |
| Q-11 | Mode CSP admin: apakah seluruh komponen Filament 5 yang dipakai berjalan dengan mode CSP-safe Livewire 4? | Sintech R&D | T-004 | **Diputuskan 29 Nov 2026 (T-004):** belum kompatibel pada Filament 5.12.1 — `livewire.csp_safe=false`, `'unsafe-eval'` hanya di host admin; evaluasi ulang saat Filament mendukung | Bila kelak `csp_safe=true`, `'unsafe-eval'` otomatis hilang dari CSP admin (sudah dikodekan) |
| Q-12 | Impor WordPress: semua berita atau hanya 2 tahun terakhir? Halaman lama mana yang dipetakan ke unit? | Humas | T-031 | Semua berita; halaman unit lama → alamat jenjang | Filter impor |
| Q-13 | Target tanggal go-live (idealnya ≥ 2 minggu sebelum SPMB dibuka) | Yayasan | T-039 | Minggu ke-7 sejak mulai | Jadwal |
| Q-14 | Formulir berlangganan newsletter (ditemukan di beranda live `tiaraaksara.sch.id`, belum ada di TASKS.md/SRS): apakah tetap dibutuhkan di situs baru? Perlu migrasi `newsletter_subscribers`, route, controller, dan kebijakan privasi/consent — bukan tampilan semata | Humas / yayasan | — | Tidak dikerjakan di T-024 (di luar scope "tampilan"); ditahan sampai ada keputusan & task tersendiri | Bila "ya": tambah task baru (migrasi + endpoint + rate limit + consent), bukan bagian T-024 |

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
| 29 Nov 2026 | **T-002:** Laravel 13.44.1 · Filament 5.12.1 · Livewire 4.4.10 · spatie/permission 8.5.1 · medialibrary 11.23.14 (+ plugin 5.12.1) · backup 10.5.0 · symfony/html-sanitizer 8.2.0 terpasang tanpa konflik pada PHP 8.5.12 — tabel kompatibilitas: semua cocok | Agent (verifikasi T-002) | 03 §4 |
| 29 Nov 2026 | **T-002:** Tailwind 4 bawaan skeleton diganti Tailwind 3.4 + PostCSS untuk bundle situs; admin memakai aset Filament (tanpa Tailwind di build aplikasi) | Agent (verifikasi T-002) | ADR-006 |
| 29 Nov 2026 | **T-002:** TypeScript dipin 5.9 (bukan 7.x) sesuai 03 §4 | Agent (verifikasi T-002) | 03 §4 |
| 29 Nov 2026 | **T-002:** Entry Vite `site` berkunci path `resources/js/site/main.tsx` pada manifest (batasan `laravel-vite-plugin`); `@vite()` memakai path tersebut | Agent (verifikasi T-002) | 03 §9 |
| 29 Nov 2026 | **T-002:** Lokal memakai MariaDB XAMPP 11.8.9 port **3307**, DB `tiara_local`; `.env.example` tetap standar hosting (3306). PHP lokal tanpa `sodium` (argon2id tetap jalan); hosting wajib `sodium` | Agent (lingkungan lokal) | 03 §8.1 |
| 29 Nov 2026 | **T-004 / Q-11:** Panel Filament 5.12.1 **belum berjalan** di mode CSP-safe Livewire 4 (Alpine CSP menolak ekspresi Filament; dukungan masih dibahas upstream). Keputusan: `livewire.csp_safe=false` dan `'unsafe-eval'` **hanya** pada CSP host admin; CSP situs tetap tanpa `unsafe-inline`/`unsafe-eval`. Risiko diterima karena host admin terpisah, wajib login + MFA, dan skrip lain tetap dibatasi nonce | Agent (T-004) | 09 §8, SEC-002 |
| 29 Nov 2026 | **T-004:** CSP dua profil ber-nonce via `Vite::useCspNonce()`; mode `Content-Security-Policy-Report-Only` lewat `CSP_ENFORCE=false`; `/csp-report` (204, 30/menit per IP) menulis log `csp` 7 hari tanpa query string; `X-Request-Id` diteruskan/dibuat dan masuk konteks log; processor `RedactSecrets` dipasang lewat `tap` pada kanal single/daily | Agent (T-004) | SEC-001, SEC-002, SEC-007, SEC-016, SEC-023 |
| 29 Nov 2026 | **T-005:** Rute situs memakai `Route::domain()` dari `TIARA_DOMAIN` (apex portal, `{unit}` unit dikenal); panel tetap `admin.`; `www` dan slug tak dikenal → 301 apex dengan path/query; `TrustHosts` hanya `*.TIARA_DOMAIN` (localhost hanya local/testing); `SiteContext` mengikat portal/unit per request | Agent (T-005) | 03 §5, FR-001, FR-014, BR-007 |
| 29 Nov 2026 | **T-006:** Skema inti dibuat sesuai 04 §5.1 — `units` (SMALLINT, JSON+CHECK, `ck_units_slug`), `users` lengkap (public_id ULID, kolom MFA Filament, status/all_units/is_vendor/must_change_password, soft delete), `user_units` (FK cascade), 5 tabel Spatie permission tanpa teams, `audit_logs` append-only, `notifications` bawaan Laravel 13. Migrate → rollback → migrate → seed bersih di MariaDB 11.8.9 | Agent (T-006) | 04 §5.1, 04 §5.4 |
| 29 Nov 2026 | **T-007:** Panel memakai MFA Filament wajib (TOTP + 8 kode pemulihan, email OTP cadangan), password global min 12 + huruf + angka + HIBP, wajib ganti password pertama lewat profil, lockout 10 gagal/jam per email selama 15 menit + alert email, dan sesi suspended diputus sebelum otorisasi panel. 12 uji baru (total 34) hijau | Agent (T-007) | FR-028, SEC-003…SEC-006, Q-07 |
| 29 Nov 2026 | **T-011 skema konten:** 13 tabel 04 §5.2 + `spmb_clicks` (04 §5.3) + `media` (stub resmi medialibrary 11) dibuat. `SchemaParityTest` membandingkan DDL dokumen dengan `SHOW FULL COLUMNS`/`SHOW INDEX`/`information_schema` (nama, tipe, nullability, index, FK, CHECK). **Cacat ditemukan uji:** `uq_settings_scope_key` tidak terbentuk dan `idx_revisions_queue` tanpa `scope_unit_id` karena dibuat sebelum generated column ada; kini dibuat setelah kolom ada. Migrate → rollback → migrate bersih di MariaDB | Agent (T-011) | 04 §5.2, 04 §5.3, 04 §5.4 |
| 29 Nov 2026 | **T-010 exit gate Fase 0:** CI hijau (Pint, Larastan level 6, tsc, ESLint, Vitest); login tamu → panel login, MFA wajib sebelum dashboard, dashboard terbuka untuk 4 role setelah TOTP aktif, pengguna tanpa role 403; header keamanan + CSP terpasang di portal, 6 unit, dan admin. **Diverifikasi ulang:** Pest SQLite 86 uji/478 asersi lulus, **Pest MariaDB 87 uji/481 asersi lulus**, `migrate:fresh --seed` bersih di MariaDB. Gate dinyatakan **lulus oleh agent**; tanda tangan engineer atas demo login+MFA di staging masih diperlukan sebelum Fase 1 | Agent (T-010) | 10 §3 |
| 29 Nov 2026 | **T-010 cacat & perbaikan:** `AccessSeeder` melempar `PermissionDoesNotExist: dashboard.view` pada proses baru karena cache permission Spatie terisi setelah dilupakan sebelum baris ditulis. `migrate:fresh --seed` **gagal di MariaDB** padahal Pest hijau (cache hangat dalam satu proses). Cache kini dilupakan setelah permission ditulis; uji regresi `MatrixTest` (khusus MariaDB) diuji negatif. **Aturan baru: setiap exit gate wajib menjalankan `migrate:fresh --seed` pada MariaDB, bukan hanya Pest** | Agent (T-010) | SEC-008, 10 §3 |

Keputusan baru ditambahkan di sini dengan tanggal, pengambil keputusan, dan dokumen yang diperbarui.
