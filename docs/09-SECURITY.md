# 09 — Keamanan, Privasi & Operasi Aman

## 1. Aset & Klasifikasi Data

| Kelas | Contoh | Perlakuan |
|---|---|---|
| **Rahasia** | `APP_KEY`, `AUDIT_HASH_KEY`, kredensial DB/SMTP/S3, secret MFA, kata sandi arsip backup | Hanya di `.env` (chmod 600) & password manager yayasan; tidak di repo, log, tiket, atau prompt AI |
| **Data akun admin** | Nama, email, hash password, secret MFA, IP sesi | Akses `user.*`; secret MFA terenkripsi (Filament) |
| **Internal** | Revisi belum terbit, audit log, statistik klik | Hanya admin ber-scope |
| **Publik** | Konten terbit, foto terbit | Boleh di-cache |

Situs **tidak** mengumpulkan data pendaftar maupun data pribadi pengunjung (tanpa formulir publik). Kewajiban pelindungan data pendaftar (UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi) berada di aplikasi SPMB; halaman privasi situs menautkannya (FR-009). Rujukan pasal tidak ditetapkan di dokumen ini.

## 2. Threat Model (STRIDE)

| Ancaman | Contoh | Kontrol |
|---|---|---|
| **S**poofing | Pencurian password admin, credential stuffing, phishing OTP | SEC-004, SEC-005, SEC-006 |
| **T**ampering | Defacement lewat akun editor, web shell via unggahan atau file hosting, mengubah konten unit lain | SEC-008, SEC-010, SEC-011, SEC-018, SEC-019 |
| **R**epudiation | Admin menyangkal menerbitkan konten | SEC-013 |
| **I**nformation disclosure | Halaman debug, `.env` terbaca, pratinjau draf terindeks | SEC-016, SEC-019, SEC-026 |
| **D**enial of service | Banjir request saat SPMB dibuka, unggahan besar | Cache halaman (BR-010), SEC-006, NFR-004 |
| **E**levation of privilege | Editor memberi dirinya role; mass assignment `all_units` | SEC-008, SEC-011, 06 §7 |
| Phishing via situs | Tombol "Daftar" dimanipulasi ke situs palsu, open redirect | SEC-012 |

Risiko khusus shared hosting: akun cPanel tunggal adalah titik kegagalan tunggal; tetangga di server yang sama; tanpa WAF sendiri. Mitigasi: SEC-017, SEC-018, SEC-019, SEC-020.

## 3. Rate Limit

| Limiter | Kunci | Batas | Dipakai |
|---|---|---|---|
| Login Filament | email + IP | 5/menit (bawaan Filament) + kunci 15 menit setelah 10 gagal/jam (custom) | `/login` |
| MFA | sesi login | 5/menit | tantangan MFA |
| Reset password | email + IP | 3/jam | lupa password |
| `spmb-redirect` | IP | 60/menit (melewati batas: tetap dialihkan, tidak dicatat) | `/daftar` |
| `csp-report` | IP | 30/menit | `/csp-report` |
| `admin` | user | 300/menit | panel |
| `upload` | user | 30/menit | unggah foto |

## 4. Kontrol Keamanan

| ID | Kontrol | Implementasi | Uji/Bukti |
|---|---|---|---|
| SEC-001 | HTTPS & HSTS | AutoSSL semua host (apex, `www`, `admin`); `.htaccess` paksa HTTPS; `Strict-Transport-Security: max-age=31536000; includeSubDomains` (preload setelah 1 bulan stabil) | Uji header, SSL Labs ≥ A |
| SEC-002 | Header & CSP | Middleware `SecurityHeaders` dua profil (§8): **situs** CSP ketat ber-nonce; **admin** CSP untuk Livewire/Alpine — **Q-11 diputuskan T-004:** Filament 5.12.1 belum berjalan di mode CSP-safe Livewire 4, jadi `csp_safe=false` dan fallback `'unsafe-eval'` dipakai **hanya** di host admin; bila `csp_safe` aktif, `'unsafe-eval'` otomatis hilang | `SecurityHeadersTest` |
| SEC-003 | Sesi | `SESSION_DRIVER=database`, `secure`, `http_only`, `SameSite=Lax`, host-only, umur 120 menit, regenerasi saat login, invalidasi saat logout/ganti password | `SessionTest` |
| SEC-004 | Password | Min 12 karakter, `Password::min(12)->letters()->numbers()->uncompromised()` (lewati cek HIBP bila outbound diblokir, dengan log), Argon2id, wajib ganti saat login pertama | `PasswordPolicyTest` |
| SEC-005 | MFA wajib | Filament MFA TOTP + 8 kode pemulihan, email OTP cadangan, `isRequired: true` | `MfaRequiredTest` |
| SEC-006 | Brute force & pesan seragam | §3; pesan gagal login bawaan Filament (tidak membedakan email/password); reset password selalu pesan sama | `LoginThrottleTest` |
| SEC-007 | CSRF | Bawaan Laravel/Livewire; pengecualian hanya `/csp-report` | `CsrfTest` |
| SEC-008 | Validasi & mass assignment | Aturan di Action domain; `$fillable` eksplisit; `Model::shouldBeStrict()` non-produksi; `all_units`, `is_vendor`, `status`, role hanya lewat Action berotorisasi | `MassAssignmentTest` |
| SEC-009 | XSS | React escape default; HTML berita disanitasi `symfony/html-sanitizer` (allowlist tag/atribut, link `rel="noopener nofollow"` untuk eksternal) saat simpan **dan** saat render; `dangerouslySetInnerHTML` hanya di `SafeHtml`; data halaman di-JSON dengan `JSON_HEX_TAG` | `XssTest`, ESLint `react/no-danger` |
| SEC-010 | Unggahan | MIME dari isi, ekstensi allowlist, ukuran/megapiksel (BR-012), re-encode (buang EXIF/payload), nama file acak, `.htaccess` storage publik melarang eksekusi PHP; SVG ditolak | `UploadTest` (polyglot, PHP-in-JPEG, SVG) |
| SEC-011 | Otorisasi | Policy + `UnitScope` + 404 di luar scope (06) | `ScopeTest`, `PanelCoverageTest` |
| SEC-012 | Anti open redirect & tautan palsu | `/daftar` hanya ke host `spmb.allowed_hosts` via https; redirect hanya path internal/host allowlist (BR-001, BR-008); `redirect()->intended()` hanya host admin | `RedirectAllowlistTest` |
| SEC-013 | Audit append-only | Model `AuditLog` melempar exception saat update/delete; GRANT INSERT/SELECT bila hosting mengizinkan; event §6 | `AuditImmutabilityTest` |
| SEC-014 | Rahasia & repo | `.env` di `.gitignore`; `.env.example` tanpa nilai; gitleaks di CI & pre-commit | CI |
| SEC-015 | Audit dependensi | `composer audit`, `npm audit --omit=dev` (high/critical gagal), Dependabot mingguan; patch Filament/Livewire keamanan ≤ 7 hari | CI |
| SEC-016 | Debug mati & log bersih | `APP_DEBUG=false`; halaman error kustom; processor Monolog menyamarkan `password`, `token`, `secret`, `code` | `ProductionConfigTest`, `LogRedactionTest` |
| SEC-017 | Backup | `spatie/laravel-backup` arsip terenkripsi ke S3-kompatibel di luar hosting (kredensial *write-only* bila didukung); backup cPanel lapis kedua; uji restore bulanan | Log uji restore |
| SEC-018 | Integritas file | `tiara:integrity-check` membandingkan hash `app/`, `bootstrap/`, `config/`, `routes/`, `vendor/`, `public/` dengan manifest rilis; file PHP baru di `public/`/`storage/` → alert. Isi `bootstrap/cache` dibandingkan dengan segel deploy (`tiara:build-manifest --cache`); `public/hot` atau `public/storage` yang bukan tautan → alert. Batas: pemeriksa dan manifest ada di server yang sama, jadi sidik manifest di log deploy menjadi pembanding luar | `IntegrityCheckTest` |
| SEC-019 | Hardening shared hosting | §7 | Checklist T-034 |
| SEC-020 | Akses vendor | Akun Sintech per orang (`is_vendor`), MFA, dapat dinonaktifkan massal; akses cPanel/SSH vendor lewat sub-akun/kunci yang bisa dicabut | Checklist serah terima |
| SEC-021 | Privasi pengunjung | Tanpa cookie pelacak; cookie hanya `tiara_theme` (preferensi) di situs; analitik hanya opsi tanpa cookie [Q-08]; statistik klik agregat tanpa IP | Review §5 |
| SEC-022 | Logging keamanan & alert | Kanal `security` (90 hari); alert email: 10 login gagal/jam per akun, reset MFA, perubahan role, integritas, backup gagal, URL SPMB ditolak | `SecurityLogTest` |
| SEC-023 | CSP bertahap | 2 minggu `Content-Security-Policy-Report-Only` + `/csp-report` → enforce | Log laporan |
| SEC-024 | Pencabutan sesi | Daftar sesi aktif; ganti password/nonaktifkan user → hapus semua sesinya; perintah darurat `tiara:revoke-sessions --all` | `SessionRevokeTest` |
| SEC-025 | Penanganan insiden | Playbook §10 | Tabletop sebelum go-live |
| SEC-026 | Pratinjau & staging tidak terindeks | Token pratinjau sekali-buat 30 menit, `X-Robots-Tag: noindex`; staging `robots.txt Disallow: /` + header `noindex` + basic auth | `PreviewTest` |

## 5. Privasi Situs

- Data yang diproses: log server (IP, user agent) oleh hosting; cookie `tiara_theme`; agregat klik tanpa identitas. Tidak ada formulir publik.
- Font, gambar, dan skrip disajikan dari domain sendiri (tanpa CDN pihak ketiga); peta Google hanya dimuat setelah pengguna menekan "Tampilkan peta" (iframe lazy) agar tidak mengirim data sebelum ada tindakan.
- Halaman `/privasi` memuat poin di atas + tautan kebijakan privasi aplikasi SPMB.

## 6. Event Audit

| Event | Data |
|---|---|
| `auth.login`, `auth.login_failed`, `auth.logout`, `auth.mfa_enabled`, `auth.mfa_disabled`, `auth.mfa_reset`, `auth.password_changed`, `auth.password_reset` | user, IP hash, UA |
| `user.created`, `user.updated`, `user.suspended`, `user.deleted`, `user.roles_changed`, `user.scope_changed`, `user.sessions_revoked` | before/after (tanpa password/secret) |
| `content.saved` (langsung), `content.submitted`, `content.approved`, `content.rejected`, `content.rolled_back`, `content.deleted` | tipe, id, unit, revisi |
| `media.uploaded`, `media.deleted` | model, koleksi, ukuran |
| `setting.updated`, `spmb.updated`, `redirect.created`, `redirect.updated`, `redirect.deleted` | before/after |
| `system.backup_succeeded`, `system.backup_failed`, `system.integrity_alert`, `system.retention_run`, `system.import_wordpress` | ringkasan |
| `security.spmb_url_rejected`, `security.rate_limited` (agregat per jam) | IP hash |

## 7. Hardening Shared Hosting

1. Document root semua host = `tiara/public`; kode, `.env`, `storage`, `vendor` di luar web root.
2. `.htaccess` publik: paksa HTTPS, tolak dotfile, `Options -Indexes`, cache aset `build/` & `filament/` 1 tahun `immutable`.
3. `storage/app/public/.htaccess`: matikan handler PHP dan tolak `*.php|phtml|phar`.
4. Izin: direktori 755, file 644, `.env` 600; hanya `storage/` & `bootstrap/cache/` yang dapat ditulis.
5. cPanel: password kuat + **2FA cPanel**, hanya SFTP/FTPS, hapus akun FTP tak terpakai, **hapus instalasi WordPress lama** setelah redirect & impor terverifikasi.
6. MultiPHP INI (PHP 8.5): `expose_php=Off`, `display_errors=Off`, `allow_url_include=Off`, `upload_max_filesize=12M`, `post_max_size=14M`, `memory_limit=256M`, `session.use_strict_mode=1`; opcache aktif (bawaan PHP 8.5).
7. Database: user runtime tanpa DDL (`SELECT, INSERT, UPDATE, DELETE`); user migrasi terpisah (bila hosting mengizinkan).
8. Email: SPF, DKIM, DMARC (`p=none` 2 minggu → `p=quarantine`).
9. Pantau dari luar: uptime 8 alamat, kedaluwarsa sertifikat, perubahan DNS.

## 8. Header & CSP

Header umum (semua host): `Strict-Transport-Security`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()`, `X-Frame-Options: DENY`, `Cross-Origin-Opener-Policy: same-origin`.

**Situs publik:**

```text
Content-Security-Policy:
  default-src 'self'; script-src 'self' 'nonce-{NONCE}'; style-src 'self' 'nonce-{NONCE}';
  img-src 'self' data:; font-src 'self'; connect-src 'self';
  frame-src https://www.google.com/maps/; frame-ancestors 'none'; base-uri 'self';
  form-action 'self'; object-src 'none'; upgrade-insecure-requests; report-uri /csp-report
```

**Admin (`admin.`):**

```text
Content-Security-Policy:
  default-src 'self'; script-src 'self' 'nonce-{NONCE}' [+ 'unsafe-eval' hanya bila mode CSP-safe tidak memungkinkan];
  worker-src 'self' blob:;
  style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self'; connect-src 'self';
  frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'; report-uri /csp-report
```

`worker-src 'self' blob:` hanya di admin (disetujui engineer, 26 Des 2026): pratinjau foto FilePond diproses di worker dari URL blob, dan tanpa ini kotaknya abu-abu. `script-src` tidak diubah, jadi halaman tetap tidak boleh memuat skrip dari blob.

`style-src 'unsafe-inline'` di admin diperlukan karena komponen Filament/Alpine menulis atribut `style`; risiko diterima karena host admin terpisah, wajib login + MFA, dan skrip tetap dibatasi.

## 9. Checklist Rilis (gate T-034 & T-039)

- [ ] `APP_DEBUG=false`, `APP_ENV=production`, kunci unik produksi tersimpan di password manager yayasan
- [ ] Uji `tests/Authorization` & `tests/Feature/Security` hijau; Larastan, `composer/npm audit`, gitleaks bersih
- [ ] Header & CSP sesuai §8 di apex, `www`, dan `admin`; SSL Labs ≥ A
- [ ] Semua akun admin sudah MFA; tidak ada akun demo di produksi
- [ ] Backup terenkripsi berjalan, salinan di luar hosting, **uji restore sukses** dicatat
- [ ] Manifest integritas terpasang; alert diuji (sisipkan file uji lalu hapus)
- [ ] Unggah `test.php` ke storage publik tidak dieksekusi
- [ ] `spmb.allowed_hosts` hanya berisi host aplikasi SPMB resmi; 7 tombol Daftar diuji sampai formulir unit yang benar
- [ ] WordPress lama dinonaktifkan & 50 URL teratas teralihkan
- [ ] Kontak insiden terisi di runbook; tabletop SEC-025 dilakukan
- [ ] Akses vendor terdokumentasi & dapat dicabut

## 10. Playbook Insiden

| Fase | Langkah |
|---|---|
| Deteksi | Alert integritas/backup/login, laporan pengunjung (defacement), uptime, temuan audit |
| Triase (≤ 1 jam) | Engineer jaga menilai: defacement? akun terkompromi? masih berlangsung? Catat di log insiden |
| Penahanan | `php artisan down --secret`; ganti password cPanel & DB; `tiara:revoke-sessions --all`; nonaktifkan akun terkompromi; reset MFA; putar `APP_KEY` (dengan `APP_PREVIOUS_KEYS`) bila terekspos |
| Pemberantasan | Bandingkan dengan manifest; deploy ulang dari artefak bersih; tambal |
| Pemulihan | Restore DB/media bila dirusak; `tiara:clear-page-cache`; `php artisan up`; pantau 72 jam |
| Komunikasi | Ketua yayasan memutuskan pengumuman; bila insiden menyentuh aplikasi SPMB, koordinasi dengan pengelolanya |
| Pasca-insiden (≤ 5 hari kerja) | Laporan akar masalah, task perbaikan, pembaruan dokumen ini |

## 11. Aturan untuk AI Agent

- Tidak menerima/menyimpan kredensial produksi, `.env` produksi, atau dump DB produksi; pakai seeder.
- Tidak menonaktifkan validasi, Policy, scope, CSRF, rate limit, CSP, sanitasi, audit, atau uji agar lulus.
- Tidak menambah paket/plugin Filament di luar 03 §4 tanpa persetujuan engineer.
- Tidak menulis nomor pasal regulasi dari ingatan.
