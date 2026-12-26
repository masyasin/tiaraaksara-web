# TASKS — TIARA-WEB v2.0

Format setiap task: pelaksana (**Agent** = Claude Code dengan review engineer, **Manusia** = engineer/yayasan), estimasi, dependensi, rujukan ID dokumen, file yang disentuh, langkah, kriteria terima Given/When/Then. Task selesai hanya bila kriteria terbukti oleh uji otomatis atau bukti tertulis, CI hijau, dan Status Progres di `Implementasi_Plan.md` diperbarui.

**Total: 39 task · 165 jam** (pengembangan/Agent 141 jam, Manusia 24 jam).

## Ringkasan

| Task | Judul | Pelaksana | Jam | Bergantung |
|---|---|---|---|---|
| T-001 | Konfirmasi hosting, DNS, dan aplikasi SPMB | Manusia | 4 | — |
| T-002 | Inisialisasi Laravel 13 + PHP 8.5 + Filament 5 + situs React/Vite | Agent | 5 | T-001 |
| T-003 | CI: lint, statis, test MariaDB, audit, gitleaks | Agent | 3 | T-002 |
| T-004 | Baseline keamanan HTTP & CSP dua profil | Agent | 5 | T-002 |
| T-005 | Routing per host & domain panel | Agent | 3 | T-002 |
| T-006 | Migrasi inti: framework, unit, pengguna, akses, audit | Agent | 3 | T-002 |
| T-007 | Autentikasi panel: MFA wajib, kebijakan password, throttle | Agent | 5 | T-006 |
| T-008 | RBAC, scope unit, Policy & navigasi | Agent | 6 | T-006 |
| T-009 | Audit log & logging keamanan | Agent | 3 | T-006 |
| T-010 | Exit gate Fase 0 | Agent | 1 | T-003, T-004, T-005, T-007, T-008, T-009 |
| T-011 | Migrasi konten, statistik klik, media library | Agent | 4 | T-010 |
| T-012 | Mesin revisi: ajukan, setujui, tolak, rollback | Agent | 7 | T-011 |
| T-013 | Media: koleksi, konversi WebP, alt wajib, validasi unggah | Agent | 4 | T-011 |
| T-014 | Seeder konten & foto prototipe | Agent | 4 | T-013 |
| T-015 | UnitResource (halaman unit) | Agent | 6 | T-012, T-013 |
| T-016 | PortalBlockResource (halaman utama) | Agent | 3 | T-012, T-013 |
| T-017 | FAQ, fasilitas, testimoni | Agent | 4 | T-012, T-013 |
| T-018 | Berita: rich editor, jadwal terbit, slug, sanitasi | Agent | 5 | T-012, T-013 |
| T-019 | Persetujuan: antrean, diff, pratinjau | Agent | 5 | T-012 |
| T-020 | Pengaturan situs, SPMB, dan redirect | Agent | 4 | T-011 |
| T-021 | Pengguna, peran, sesi, log aktivitas | Agent | 5 | T-008, T-009 |
| T-022 | Dashboard admin | Agent | 2 | T-019, T-020 |
| T-023 | Exit gate Fase 1 | Agent | 2 | T-014, T-015, T-016, T-017, T-018, T-019, T-020, T-021, T-022 |
| T-024 | Port prototipe v5.1 + token + tema gelap + tombol Daftar | Agent | 7 | T-023 |
| T-025 | Render halaman publik, data halaman, cache penuh | Agent | 6 | T-024 |
| T-026 | SEO meta, JSON-LD, sitemap, robots, error, privasi | Agent | 4 | T-025 |
| T-027 | Endpoint /daftar & middleware redirect | Agent | 3 | T-020, T-025 |
| T-028 | Berita publik + SafeHtml | Agent | 3 | T-025 |
| T-029 | Teks halaman privasi | Manusia | 2 | T-001 |
| T-030 | Exit gate Fase 2 | Agent | 2 | T-024, T-025, T-026, T-027, T-028, T-029 |
| T-031 | Impor WordPress & peta redirect | Agent | 4 | T-030 |
| T-032 | Backup terenkripsi & uji restore | Agent | 3 | T-030 |
| T-033 | Integritas file, health check, retensi | Agent | 4 | T-030 |
| T-034 | Hardening, CSP enforce, checklist rilis, playbook | Agent | 4 | T-033 |
| T-035 | E2E, aksesibilitas, visual, performa, beban | Agent | 5 | T-030 |
| T-036 | Panduan cPanel, pipeline deploy, staging | Agent | 4 | T-032, T-033 |
| T-037 | Konten final, foto, kontak resmi | Manusia | 10 | T-023 |
| T-038 | UAT, pelatihan, manual pengguna | Manusia | 8 | T-035, T-036, T-037 |
| T-039 | Go-live & pemantauan 2 minggu | Agent | 3 | T-034, T-038 |

## Fase 0 — Fondasi (Minggu 1) — 38 jam

### T-001 — Konfirmasi hosting, DNS, dan aplikasi SPMB

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Manusia | 4 jam | — | Q-01, Q-02, Q-03, 03 §8.1 |

**File:** `docs/12-OPEN-QUESTIONS.md`, `Implementasi_Plan.md`

**Langkah:**

1. Engineer mengumpulkan spesifikasi hosting (PHP 8.5 + path CLI, MariaDB, SSH, cron, ekstensi, disk).
2. Pastikan akses cPanel/DNS untuk 9 nama host + AutoSSL.
3. Dapatkan URL produksi/staging aplikasi SPMB dan format parameter unit.
4. Perbarui status Q-01…Q-03 dan log keputusan.

**Kriteria terima:**

- **Given** spesifikasi hosting, **When** dibandingkan dengan 03 §8.1, **Then** setiap item ditandai memenuhi/tidak beserta tindakan.
- **Given** informasi aplikasi SPMB, **When** dicatat, **Then** `spmb.base_url` dan contoh URL per unit tertulis di 12 §1.

### T-002 — Inisialisasi Laravel 13 + PHP 8.5 + Filament 5 + situs React/Vite

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 5 jam | T-001 | 03 §4, 03 §9, ADR-006, NFR-011, NFR-014, Q-10 |

**File:** `composer.json`, `package.json`, `vite.config.ts`, `tailwind.config.js`, `tsconfig.json`, `app/Providers/Filament/AdminPanelProvider.php`, `resources/js/site/main.tsx`, `resources/views/site.blade.php`, `config/tiara.php`, `.env.example`, `lang/id/*`, `docs/12-OPEN-QUESTIONS.md`

**Langkah:**

1. `composer create-project laravel/laravel` ^13 dengan PHP 8.5; `composer require filament/filament:"^5.0"` + `php artisan filament:install --panels`.
2. Pasang spatie/laravel-permission ^8, spatie/laravel-medialibrary ^11 + plugin Filament ^5, spatie/laravel-backup ^10, symfony/html-sanitizer.
3. Entry Vite `site`: React 19, TypeScript strict, Tailwind 3.4, shadcn Accordion, lucide-react, @fontsource.
4. Verifikasi: panel Filament berjalan tanpa Tailwind di build aplikasi (ADR-006); semua paket kompatibel PHP 8.5 + Laravel 13; catat di log keputusan.
5. Locale `id`, `APP_TIMEZONE=UTC`, `HASH_DRIVER=argon2id`, driver session/queue `database`, cache `file`.

**Kriteria terima:**

- **Given** repo baru, **When** `composer install && npm ci && npm run build && php artisan filament:assets`, **Then** sukses tanpa error dan `public/build/manifest.json` berisi entry `site`.
- **Given** `admin.tiara.test`, **When** dibuka, **Then** halaman login Filament berbahasa Indonesia tampil dengan warna yayasan.
- **Given** daftar paket 03 §4, **When** diverifikasi, **Then** tabel kompatibilitas tercatat; paket gagal diganti dengan persetujuan engineer.

### T-003 — CI: lint, statis, test MariaDB, audit, gitleaks

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 3 jam | T-002 | SEC-014, SEC-015, NFR-011, 10 §1 |

**File:** `.github/workflows/ci.yml`, `phpstan.neon`, `pint.json`, `.eslintrc.cjs`, `.gitleaks.toml`

**Langkah:**

1. Job PHP 8.5 + service MariaDB 10.11: Pint, Larastan level 6, Pest paralel.
2. Job Node: tsc, ESLint (`react/no-danger`), Vitest, build.
3. Job keamanan: `composer audit`, `npm audit --omit=dev --audit-level=high`, gitleaks.

**Kriteria terima:**

- **Given** PR berisi kunci rahasia, **When** CI berjalan, **Then** gitleaks gagal.
- **Given** kode bersih, **When** CI berjalan, **Then** semua job hijau < 10 menit.

### T-004 — Baseline keamanan HTTP & CSP dua profil

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 5 jam | T-002 | SEC-001, SEC-002, SEC-007, SEC-016, SEC-023, Q-11, 09 §8 |

**File:** `app/Http/Middleware/SecurityHeaders.php`, `app/Http/Middleware/AssignRequestId.php`, `bootstrap/app.php`, `config/livewire.php`, `app/Logging/RedactSecrets.php`, `routes/site.php`, `tests/Feature/Security/SecurityHeadersTest.php`, `tests/Feature/Security/ProductionConfigTest.php`

**Langkah:**

1. Header umum + CSP situs ber-nonce (`Vite::useCspNonce()`) + CSP admin; mode report-only lewat `CSP_ENFORCE`.
2. Uji mode CSP-safe Livewire 4 (`csp_safe`) pada komponen Filament yang dipakai; putuskan profil admin & catat (Q-11).
3. Endpoint `/csp-report` (204, rate limit, simpan 7 hari).
4. Processor log menyamarkan rahasia; halaman error dasar.

**Kriteria terima:**

- **Given** request ke host situs, **When** respons dikirim, **Then** CSP tanpa `unsafe-inline`/`unsafe-eval` untuk script dan `X-Request-Id` ada.
- **Given** panel admin dengan mode CSP terpilih, **When** login dan membuka form, **Then** tidak ada pelanggaran CSP di konsol.
- **Given** `APP_DEBUG=false`, **When** exception, **Then** respons 500 generik tanpa stack trace.

### T-005 — Routing per host & domain panel

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 3 jam | T-002 | FR-001, FR-014, BR-007, 03 §5 |

**File:** `routes/site.php`, `bootstrap/app.php`, `app/Http/Middleware/ResolveSiteContext.php`, `app/Domain/Content/SiteContext.php`, `app/Providers/Filament/AdminPanelProvider.php`, `tests/Feature/Site/HostResolutionTest.php`

**Langkah:**

1. `Route::domain()` untuk apex & `{unit}`; panel `->domain('admin.'.domain)->path('')`.
2. `TrustHosts` hanya `*.TIARA_DOMAIN`; `www` → 301 apex; slug tidak dikenal/nonaktif → 301 portal.

**Kriteria terima:**

- **Given** host `sdit.tiara.test`, **When** GET `/`, **Then** konteks unit SDIT. *(Diganti ADR-009, 26 Des 2026: GET `/sd` di apex memberi konteks SDIT; `sdit.` mengalihkan 301 ke sana.)*
- **Given** host `abc.tiara.test`, **When** GET `/x`, **Then** 301 ke portal.
- **Given** host `admin.tiara.test`, **When** GET `/`, **Then** panel Filament (redirect ke login).

### T-006 — Migrasi inti: framework, unit, pengguna, akses, audit

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 3 jam | T-002 | 04 §5.1, 04 §5.4 |

**File:** `database/migrations/*_create_units_table.php`, `database/migrations/*_create_users_table.php`, `database/migrations/*_create_user_units_table.php`, `database/migrations/*_create_permission_tables.php`, `database/migrations/*_create_audit_logs_table.php`, `database/migrations/*_create_notifications_table.php`

**Langkah:**

1. Migrasi sesuai DDL 04 (DATETIME, CHECK, index, FK) termasuk kolom MFA Filament.
2. Migrasi Spatie permission tanpa teams; tabel framework Laravel 13.

**Kriteria terima:**

- **Given** MariaDB 10.11 kosong, **When** `migrate` lalu `migrate:rollback`, **Then** keduanya bersih.
- **Given** tabel `users`, **When** `SHOW CREATE TABLE`, **Then** sama dengan 04 §5.1.

### T-007 — Autentikasi panel: MFA wajib, kebijakan password, throttle

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 5 jam | T-006 | FR-028, SEC-003, SEC-004, SEC-005, SEC-006, Q-07 |

**File:** `app/Providers/Filament/AdminPanelProvider.php`, `app/Domain/Access/Models/User.php`, `app/Http/Middleware/EnsurePasswordChanged.php`, `app/Http/Middleware/EnsureUserActive.php`, `app/Filament/Pages/Auth/*.php`, `tests/Feature/Auth/*Test.php`

**Langkah:**

1. `->login()->passwordReset()->profile()`; MFA `AppAuthentication::make()->recoverable()` + `EmailAuthentication`, `isRequired: true`.
2. Model `User` implement antarmuka MFA Filament; aturan password SEC-004; wajib ganti password pertama.
3. Kunci akun 15 menit setelah 10 gagal/jam; pengguna `suspended` ditolak; sesi diregenerasi.

**Kriteria terima:**

- **Given** pengguna baru tanpa MFA, **When** login, **Then** diminta memasang MFA sebelum dashboard.
- **Given** kode pemulihan, **When** dipakai sekali, **Then** berhasil dan kode itu tidak bisa dipakai lagi.
- **Given** 10 login gagal dalam 1 jam, **When** mencoba lagi, **Then** ditolak selama 15 menit dan alert terkirim.

### T-008 — RBAC, scope unit, Policy & navigasi

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 6 jam | T-006 | FR-029, SEC-008, SEC-011, BR-014, 06 §1–§5, 06 §7, 06 §8 |

**File:** `app/Domain/Access/Enums/Permission.php`, `app/Domain/Access/Enums/Role.php`, `app/Domain/Access/Scopes/UnitScope.php`, `app/Domain/Access/Concerns/HasUnitScope.php`, `app/Policies/*.php`, `database/seeders/AccessSeeder.php`, `tests/Authorization/PanelCoverageTest.php`, `tests/Authorization/MatrixTest.php`, `tests/Authorization/DelegationTest.php`

**Langkah:**

1. Enum 15 permission & 4 role; `AccessSeeder` data-driven dari 06 §4 (idempoten).
2. `User::inScope()`, `scopeUnitIds()`, aturan multi-unit BR-014; `UnitScope` di query Resource.
3. Policy per model; rekaman di luar scope → 404; Action `AssignRoles` dengan aturan 06 §7.

**Kriteria terima:**

- **Given** matriks 06 §4, **When** `MatrixTest`, **Then** 4×15 kombinasi sesuai.
- **Given** Resource tanpa Policy, **When** `PanelCoverageTest`, **Then** gagal menyebut nama Resource.
- **Given** admin_unit SDIT, **When** memberi role admin_yayasan, **Then** ditolak.

### T-009 — Audit log & logging keamanan

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 3 jam | T-006 | FR-030, SEC-013, SEC-022, 09 §6 |

**File:** `app/Domain/Audit/Models/AuditLog.php`, `app/Domain/Audit/Services/Audit.php`, `app/Domain/Audit/Listeners/AuthEventSubscriber.php`, `config/logging.php`, `tests/Feature/Audit/AuditImmutabilityTest.php`

**Langkah:**

1. `Audit::record()` dengan request id, IP hash (`AUDIT_HASH_KEY`), UA; subscriber event auth & MFA.
2. Model append-only; kanal log `security` 90 hari + email alert ambang SEC-022.

**Kriteria terima:**

- **Given** login gagal, **When** terjadi, **Then** `auth.login_failed` tercatat tanpa password.
- **Given** `AuditLog::first()->delete()`, **When** dipanggil, **Then** exception.

### T-010 — Exit gate Fase 0

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 1 jam | T-003, T-004, T-005, T-007, T-008, T-009 | 10 §3 |

**File:** `Implementasi_Plan.md`

**Langkah:**

1. Jalankan CI; demo login + MFA di staging; perbarui Status Progres.

**Kriteria terima:**

- **Given** semua task Fase 0 selesai, **When** gate 10 §3 diperiksa, **Then** lulus dan engineer menyetujui.

## Fase 1 — Admin CMS Filament (Minggu 2–3) — 55 jam

### T-011 — Migrasi konten, statistik klik, media library

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 4 jam | T-010 | 04 §5.2, 04 §5.3, 04 §5.4 |

**File:** `database/migrations/*_create_unit_programs_table.php … *_create_spmb_clicks_table.php`, `database/migrations/*_create_media_table.php`, `tests/Feature/Database/SchemaParityTest.php`

**Langkah:**

1. Migrasi 13 tabel konten + `spmb_clicks` + `media` (paket).
2. `SchemaParityTest`: `SHOW CREATE TABLE` dibandingkan snapshot DDL 04.

**Kriteria terima:**

- **Given** skema hasil migrasi, **When** `SchemaParityTest`, **Then** tidak ada selisih dengan 04.
- **Given** dua pengaturan global kunci sama, **When** insert, **Then** ditolak `uq_settings_scope_key`.

### T-012 — Mesin revisi: ajukan, setujui, tolak, rollback

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 7 jam | T-011 | FR-022, BR-003, BR-006, ADR-005, 04 §7 |

**File:** `app/Domain/Content/Models/ContentRevision.php`, `app/Domain/Content/Concerns/Revisionable.php`, `app/Domain/Content/Actions/SubmitRevision.php`, `app/Domain/Content/Actions/ApproveRevision.php`, `app/Domain/Content/Actions/RejectRevision.php`, `app/Domain/Content/Actions/RollbackRevision.php`, `app/Domain/Content/Notifications/*.php`, `tests/Feature/Content/RevisionFlowTest.php`, `tests/Unit/Content/SnapshotTest.php`

**Langkah:**

1. Trait `Revisionable`: snapshot atribut + relasi pivot + id media; terapkan snapshot.
2. Action sesuai 04 §7 dengan kunci baris & optimistic lock; superseded; four-eyes.
3. Notifikasi database Filament ke peninjau & pengaju; audit tiap transisi.

**Kriteria terima:**

- **Given** editor mengubah FAQ SDIT, **When** disimpan, **Then** revisi `submitted` dibuat dan FAQ di situs tidak berubah.
- **Given** dua revisi untuk entitas sama, **When** satu disetujui, **Then** yang lain `superseded`.
- **Given** konten berubah setelah revisi dibuat, **When** disetujui, **Then** gagal konflik tanpa perubahan data.

### T-013 — Media: koleksi, konversi WebP, alt wajib, validasi unggah

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 4 jam | T-011 | FR-021, BR-005, BR-012, SEC-010, NFR-004, 05 §3.3 |

**File:** `config/media-library.php`, `app/Domain/Content/Media/*.php`, `app/Filament/Forms/Components/PhotoUpload.php`, `storage/app/public/.htaccess`, `tests/Feature/Media/UploadTest.php`

**Langkah:**

1. Koleksi & konversi 05 §3.3 (480/960/1600 + LQIP); re-encode tanpa EXIF; deteksi alfa.
2. Komponen form `PhotoUpload` (SpatieMediaLibraryFileUpload + alt + dekoratif), koleksi `pending` untuk revisi.
3. Validasi MIME dari isi, ukuran, megapiksel; tolak SVG; koleksi `model` wajib alfa.

**Kriteria terima:**

- **Given** JPEG 6 MB ber-GPS, **When** diunggah, **Then** varian WebP tanpa EXIF tersedia.
- **Given** file PHP berekstensi `.jpg`, **When** diunggah, **Then** ditolak.
- **Given** JPEG ke koleksi `model`, **When** disimpan, **Then** ditolak dengan pesan butuh latar transparan.

### T-014 — Seeder konten & foto prototipe

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 4 jam | T-013 | 04 §8, 07 §2.3, Q-05 |

**File:** `database/seeders/UnitSeeder.php`, `database/seeders/PrototypeContentSeeder.php`, `database/seeders/PrototypeMediaSeeder.php`, `database/seeders/SettingsSeeder.php`, `database/seeders/data/prototype.json`, `database/seeders/data/photos/*.webp`, `database/seeders/DemoSeeder.php`

**Langkah:**

1. Ekstrak `prototype/src/data/*.ts` ke `prototype.json` (skrip di `database/seeders/tools/`).
2. Seed 6 unit + tema + fakta/pilar/jadwal; konten terbit kecuali testimoni (draft); 39 foto ke koleksi.
3. `DemoSeeder` hanya `local`/`staging`.

**Kriteria terima:**

- **Given** `db:seed` dua kali, **When** dijalankan, **Then** tidak ada duplikat.
- **Given** `APP_ENV=production`, **When** `DemoSeeder`, **Then** menolak berjalan.

### T-015 — UnitResource (halaman unit)

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 6 jam | T-012, T-013 | FR-015, FR-012, 05 §3.2, 07 §8.2 |

**File:** `app/Filament/Resources/Units/UnitResource.php`, `app/Filament/Resources/Units/Pages/*.php`, `app/Filament/Resources/Units/Schemas/UnitForm.php`, `app/Filament/Forms/Components/ThemeColorPicker.php`, `tests/Filament/UnitResourceTest.php`

**Langkah:**

1. Form bertab 05 §3.2 (Repeater JSON fakta/pilar/jadwal, Repeater relasi program + foto, foto model/hero, SPMB & kontak, SEO).
2. Pemilih warna dengan uji kontras; simpan lewat `Revisionable` (langsung vs ajukan).

**Kriteria terima:**

- **Given** admin SMKIT, **When** mengubah program & menyimpan, **Then** langsung tampil dan revisi `approved` tercatat.
- **Given** editor SDIT, **When** menyimpan, **Then** tombol berlabel "Ajukan perubahan" dan revisi `submitted`.
- **Given** warna brand dengan kontras < 4,5:1, **When** dipilih, **Then** peringatan tampil.

### T-016 — PortalBlockResource (halaman utama)

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 3 jam | T-012, T-013 | FR-016 |

**File:** `app/Filament/Resources/PortalBlocks/*.php`, `tests/Filament/PortalBlockResourceTest.php`

**Langkah:**

1. Daftar per tipe blok, urut drag, form sesuai tipe; hanya `all_units`.

**Kriteria terima:**

- **Given** admin_unit, **When** membuka URL resource, **Then** 403/menu tidak tampil.
- **Given** urutan alasan diubah penerbit, **When** disimpan, **Then** urutan di portal ikut berubah.

### T-017 — FAQ, fasilitas, testimoni

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 4 jam | T-012, T-013 | FR-017, FR-018, FR-019, BR-004, BR-014 |

**File:** `app/Filament/Resources/Faqs/*.php`, `app/Filament/Resources/Facilities/*.php`, `app/Filament/Resources/Testimonials/*.php`, `tests/Filament/FaqFacilityTestimonialTest.php`

**Langkah:**

1. Resource dengan relasi unit (multi), urut drag, filter unit/status; testimoni dengan centang izin.

**Kriteria terima:**

- **Given** testimoni tanpa izin, **When** diterbitkan, **Then** ditolak.
- **Given** fasilitas milik SDIT+TKIT, **When** admin SDIT membukanya, **Then** hanya bisa dilihat.

### T-018 — Berita: rich editor, jadwal terbit, slug, sanitasi

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 5 jam | T-012, T-013 | FR-020, BR-009, BR-011, SEC-009 |

**File:** `app/Filament/Resources/Posts/*.php`, `app/Domain/Content/Services/HtmlSanitizer.php`, `app/Console/Commands/PublishScheduled.php`, `routes/console.php`, `tests/Filament/PostResourceTest.php`, `tests/Feature/Content/ScheduledPostTest.php`

**Langkah:**

1. RichEditor (toolbar terbatas), sampul, unit, SEO; sanitasi HTML saat simpan.
2. Slug otomatis + redirect bila slug terbit berubah; perintah terbit terjadwal tiap 5 menit.

**Kriteria terima:**

- **Given** berita terjadwal 10.00 WIB, **When** scheduler 10.05, **Then** `published` dan cache dibuang.
- **Given** isi berisi `<script>`/`onerror`, **When** disimpan, **Then** dibuang.
- **Given** slug terbit diubah, **When** disimpan, **Then** redirect 301 dari slug lama dibuat.

### T-019 — Persetujuan: antrean, diff, pratinjau

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 5 jam | T-012 | FR-022, FR-023, SEC-026, 07 §8.2 |

**File:** `app/Filament/Resources/Revisions/*.php`, `app/Domain/Content/Services/PreviewTokenService.php`, `app/Http/Controllers/Site/PreviewController.php`, `tests/Filament/RevisionResourceTest.php`, `tests/Feature/Site/PreviewTest.php`

**Langkah:**

1. Tab Menunggu/Disetujui/Ditolak sesuai scope; halaman tinjau dengan diff per bidang & foto berdampingan.
2. Aksi Setujui/Tolak (alasan)/Pulihkan; token pratinjau 30 menit, `noindex`, tanpa cache.

**Kriteria terima:**

- **Given** admin SDIT, **When** membuka antrean, **Then** hanya revisi SDIT.
- **Given** token pratinjau 31 menit, **When** dibuka, **Then** 404.
- **Given** four-eyes aktif, **When** admin menyetujui revisinya sendiri, **Then** aksi tidak tersedia.

### T-020 — Pengaturan situs, SPMB, dan redirect

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 4 jam | T-011 | FR-024, FR-025, FR-012, BR-002, Q-03, 08 §6 |

**File:** `app/Filament/Pages/SiteSettings.php`, `app/Filament/Pages/SpmbSettings.php`, `app/Filament/Resources/Redirects/*.php`, `app/Domain/Content/Services/SpmbLinkBuilder.php`, `tests/Filament/SettingsTest.php`

**Langkah:**

1. Halaman pengaturan kunci 08 §6 (global); halaman SPMB: URL global, allowlist, perilaku tutup, status/label per unit.
2. Resource redirect dengan normalisasi & validasi allowlist, aksi "Uji".

**Kriteria terima:**

- **Given** admin_unit, **When** mengubah status SPMB unitnya, **Then** berhasil; pengaturan global tidak bisa diubah.
- **Given** URL SPMB dengan host di luar allowlist, **When** disimpan, **Then** ditolak.

### T-021 — Pengguna, peran, sesi, log aktivitas

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 5 jam | T-008, T-009 | FR-029, FR-030, FR-031, SEC-020, SEC-024, Q-04 |

**File:** `app/Filament/Resources/Users/*.php`, `app/Filament/Pages/RoleMatrix.php`, `app/Filament/Pages/MySessions.php`, `app/Filament/Resources/AuditLogs/*.php`, `app/Console/Commands/RevokeSessions.php`, `tests/Filament/UserResourceTest.php`, `tests/Feature/Security/SessionRevokeTest.php`

**Langkah:**

1. CRUD pengguna + role + scope (aturan 06 §7), nonaktifkan, reset MFA (super_admin + konfirmasi password).
2. Matriks read-only; sesi aktif (DB session) sendiri & orang lain; perintah `tiara:revoke-sessions --all`.
3. Penampil audit berfilter sesuai scope 06 §4 catatan 6.

**Kriteria terima:**

- **Given** pengguna dinonaktifkan, **When** ia punya sesi, **Then** semua sesinya terhapus.
- **Given** super_admin non-vendor tinggal satu, **When** dinonaktifkan, **Then** ditolak.
- **Given** admin_unit SDIT, **When** membuka log, **Then** hanya event unit SDIT tanpa `auth.*` orang lain.

### T-022 — Dashboard admin

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 2 jam | T-019, T-020 | FR-027 |

**File:** `app/Filament/Pages/Dashboard.php`, `app/Filament/Widgets/*.php`, `tests/Filament/DashboardTest.php`

**Langkah:**

1. Widget revisi menunggu, klik Daftar 30 hari per unit (chart), berita terbaru, status backup terakhir.

**Kriteria terima:**

- **Given** data demo klik, **When** dashboard dibuka, **Then** total per unit sama dengan `SUM(clicks)` di DB.

### T-023 — Exit gate Fase 1

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 2 jam | T-014, T-015, T-016, T-017, T-018, T-019, T-020, T-021, T-022 | 10 §3, 06 §8 |

**File:** `Implementasi_Plan.md`

**Langkah:**

1. Uji 06 §8 & BR terkait; demo admin per role ke humas.

**Kriteria terima:**

- **Given** staging, **When** gate 10 §3 diperiksa, **Then** lulus dan engineer menyetujui.

## Fase 2 — Situs publik (Minggu 4) — 27 jam

### T-024 — Port prototipe v5.1 + token + tema gelap + tombol Daftar

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 7 jam | T-023 | FR-008, NFR-003, NFR-007, NFR-008, NFR-009, ADR-004, 07 §2, 07 §4, 07 §5, 07 §6 |

**File:** `resources/js/site/components/*.tsx`, `resources/js/site/motion/*.ts`, `resources/js/site/pages/*.tsx`, `resources/css/site.css`, `resources/css/tokens.css`, `resources/js/site/lib/theme.ts`, `resources/js/site/components/RegisterButton.tsx`, `tests/js/*.test.ts`

**Langkah:**

1. Pindahkan komponen prototipe tanpa ubah tampilan; data dari `page-data`.
2. Hapus dialog `Registration.tsx`; `RegisterButton` jadi tautan `/daftar?unit=&src=`; pemilih jenjang di header portal.
3. Token 07 §2 + kelas `dark`; toggle 3 keadaan; skrip anti-kedip ber-nonce; reduced motion 07 §6.
4. TKIT memakai `#C54F35` untuk teks kecil/tombol.

**Kriteria terima:**

- **Given** prototipe & hasil port, **When** dibandingkan visual, **Then** selisih ≤ 0,2% di hero 7 host (tema terang).
- **Given** tema gelap dipilih, **When** muat ulang dari cache, **Then** tidak ada kedip tema terang.
- **Given** `prefers-reduced-motion`, **When** dibuka, **Then** tidak ada animasi transform dan konten terlihat.

### T-025 — Render halaman publik, data halaman, cache penuh

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 6 jam | T-024 | FR-002, FR-003, FR-013, BR-010, NFR-002, ADR-002, 05 §2 |

**File:** `app/Http/Controllers/Site/PortalController.php`, `app/Http/Controllers/Site/UnitController.php`, `app/Domain/Content/Services/PageDataService.php`, `app/Domain/Content/Services/PageCache.php`, `app/Http/Middleware/CachePublicPage.php`, `app/Console/Commands/ClearPageCache.php`, `resources/views/site.blade.php`, `tests/Feature/Site/PagesTest.php`, `tests/Feature/Site/PageCacheTest.php`

**Langkah:**

1. Data halaman 05 §2 (hanya konten terbit), responsive image dari media library.
2. Cache file per host+path+`content_version`; nonce diganti saat penyajian; `tiara:clear-page-cache`.

**Kriteria terima:**

- **Given** konten draf atau revisi `submitted`, **When** halaman dibuka, **Then** tidak tampil.
- **Given** cache hangat, **When** 100 request di staging, **Then** p95 TTFB < 200 ms.
- **Given** revisi disetujui, **When** halaman dibuka, **Then** isi baru langsung tampil.

### T-026 — SEO meta, JSON-LD, sitemap, robots, error, privasi

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 4 jam | T-025 | FR-005, FR-006, FR-009, FR-010, NFR-013, Q-08 |

**File:** `app/Domain/Content/Services/MetaBuilder.php`, `app/Http/Controllers/Site/SitemapController.php`, `resources/views/errors/*.blade.php`, `tests/Feature/Site/SeoTest.php`

**Langkah:**

1. Meta, canonical, OG, Twitter, JSON-LD, `<noscript>` ringkasan; sitemap & robots per host; staging `Disallow: /`.
2. Halaman 404/500 bermerek; halaman privasi dari pengaturan.

**Kriteria terima:**

- **Given** `curl` halaman SDIT tanpa JS, **When** dibaca, **Then** title, OG, canonical, JSON-LD `School` ada.
- **Given** host staging, **When** `/robots.txt`, **Then** `Disallow: /`.

### T-027 — Endpoint /daftar & middleware redirect

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 3 jam | T-020, T-025 | FR-007, FR-011, BR-001, BR-008, SEC-012 |

**File:** `app/Http/Controllers/Site/SpmbRedirectController.php`, `app/Http/Middleware/HandleRedirects.php`, `app/Domain/Content/Services/RedirectResolver.php`, `tests/Feature/Site/SpmbRedirectTest.php`, `tests/Feature/Security/RedirectAllowlistTest.php`

**Langkah:**

1. `/daftar`: validasi parameter, upsert klik (skip bot), bangun URL (`SpmbLinkBuilder`), 302 `no-store`.
2. Middleware redirect sebelum 404, hit counter.

**Kriteria terima:**

- **Given** `/daftar?unit=sdit&src=hero`, **When** diakses, **Then** 302 ke URL SPMB SDIT dan `spmb_clicks` bertambah 1.
- **Given** UA bot, **When** `/daftar`, **Then** dialihkan tanpa menambah klik.
- **Given** `/SDIT-Tiara-Aksara` ada di redirects, **When** diakses, **Then** 301 ke tujuan.

### T-028 — Berita publik + SafeHtml

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 3 jam | T-025 | FR-004, SEC-009 |

**File:** `app/Http/Controllers/Site/NewsController.php`, `resources/js/site/pages/NewsIndex.tsx`, `resources/js/site/pages/NewsShow.tsx`, `resources/js/site/components/SafeHtml.tsx`, `tests/Feature/Site/NewsTest.php`, `tests/Feature/Security/XssTest.php`

**Langkah:**

1. Daftar 12/halaman + filter unit; detail + 3 terkait; HTML disanitasi ulang saat render.

**Kriteria terima:**

- **Given** berita relasi SDIT, **When** `sdit.` `/berita`, **Then** tampil; berita TKIT tidak.
- **Given** HTML berbahaya di DB (dimasukkan langsung), **When** dirender, **Then** skrip tidak ada di output.

### T-029 — Teks halaman privasi

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Manusia | 2 jam | T-001 | FR-009, SEC-021, 09 §5 |

**File:** (pengaturan `privacy.body` di admin staging)

**Langkah:**

1. Engineer menyiapkan draf dari 09 §5; humas/yayasan menyetujui; tautan kebijakan aplikasi SPMB diisi.

**Kriteria terima:**

- **Given** draf privasi, **When** disetujui tertulis oleh yayasan, **Then** dimasukkan ke pengaturan dan tampil di `/privasi`.

### T-030 — Exit gate Fase 2

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 2 jam | T-024, T-025, T-026, T-027, T-028, T-029 | 10 §3 |

**File:** `Implementasi_Plan.md`

**Langkah:**

1. Visual, Lighthouse, axe dua tema, BR situs; demo staging ke yayasan.

**Kriteria terima:**

- **Given** staging, **When** gate 10 §3 diperiksa, **Then** lulus dan engineer menyetujui.

## Fase 3 — Integrasi, hardening & go-live (Minggu 5–6) — 45 jam

### T-031 — Impor WordPress & peta redirect

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 4 jam | T-030 | FR-026, BR-008, Q-12 |

**File:** `app/Console/Commands/ImportWordpress.php`, `app/Domain/Content/Services/WordpressImporter.php`, `tests/Feature/Content/WordpressImportTest.php`

**Langkah:**

1. Tarik post + gambar unggulan via REST API (paginasi), sanitasi, `legacy_wp_id` idempoten; redirect URL lama; laporan CSV URL tanpa padanan.

**Kriteria terima:**

- **Given** impor dijalankan dua kali, **When** selesai, **Then** tidak ada berita ganda.
- **Given** 50 URL lama teratas, **When** diuji, **Then** semua 301 ke halaman relevan.

### T-032 — Backup terenkripsi & uji restore

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 3 jam | T-030 | FR-032, SEC-017, NFR-006, Q-09 |

**File:** `config/backup.php`, `routes/console.php`, `deploy/runbook/backup-restore.md`

**Langkah:**

1. DB + `storage/app/public` + media; arsip terenkripsi; S3 offsite; retensi 7/4/3; notifikasi gagal; runbook restore.

**Kriteria terima:**

- **Given** backup harian, **When** dijalankan, **Then** arsip terenkripsi ada di S3.
- **Given** restore ke staging kosong, **When** runbook diikuti, **Then** situs & admin berjalan ≤ 4 jam.

### T-033 — Integritas file, health check, retensi

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 4 jam | T-030 | FR-033, FR-034, FR-035, SEC-018, BR-013, NFR-012 |

**File:** `app/Console/Commands/IntegrityCheck.php`, `app/Console/Commands/BuildManifest.php`, `app/Console/Commands/Retention.php`, `routes/console.php`, `tests/Feature/Ops/*Test.php`

**Langkah:**

1. Manifest hash saat build; cek 15 menit + alert; `/up` cek DB; uptime monitor 8 host.
2. Retensi BR-013 dengan `--dry-run`.

**Kriteria terima:**

- **Given** file `public/x.php` disisipkan, **When** cek berjalan, **Then** alert ≤ 15 menit.
- **Given** revisi ditolak > 1 tahun, **When** retensi, **Then** terhapus; `--dry-run` tidak mengubah data.

### T-034 — Hardening, CSP enforce, checklist rilis, playbook

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 4 jam | T-033 | SEC-001, SEC-002, SEC-019, SEC-023, SEC-025, 09 §7, 09 §9, 09 §10 |

**File:** `public/.htaccess`, `storage/app/public/.htaccess`, `deploy/htaccess/*`, `deploy/runbook/incident.md`, `deploy/runbook/release-checklist.md`

**Langkah:**

1. Terapkan 09 §7 di staging & produksi; SSL Labs; ZAP baseline; tinjau laporan CSP → enforce; runbook & tabletop.

**Kriteria terima:**

- **Given** `test.php` di storage publik, **When** diakses, **Then** tidak dieksekusi.
- **Given** 9 host dengan CSP enforce, **When** E2E berjalan, **Then** 0 pelanggaran.
- **Given** checklist 09 §9, **When** diperiksa, **Then** semua butir ada buktinya.

### T-035 — E2E, aksesibilitas, visual, performa, beban

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 5 jam | T-030 | NFR-001, NFR-003, NFR-007, NFR-008, NFR-009, 10 §1, 10 §4 |

**File:** `e2e/*.spec.ts`, `playwright.config.ts`, `lighthouserc.json`, `tests/load/k6-public.js`

**Langkah:**

1. Otomasi UAT yang memungkinkan; axe dua tema; baseline visual; Lighthouse CI; k6 di staging.

**Kriteria terima:**

- **Given** suite E2E, **When** dijalankan di Chromium & WebKit, **Then** hijau.
- **Given** k6 50 rps 2 menit ke halaman cache, **When** dijalankan, **Then** 0 error dan p95 < 300 ms.

### T-036 — Panduan cPanel, pipeline deploy, staging

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 4 jam | T-032, T-033 | NFR-005, NFR-010, 03 §8 |

**File:** `deploy/INSTALL-cPanel.md`, `.github/workflows/deploy.yml`, `deploy/scripts/deploy.sh`, `deploy/runbook/maintenance.md`

**Langkah:**

1. Pipeline tag → build (+`filament:assets`) → staging → produksi manual (rsync SSH / lftp FTPS), `down --secret`, migrate, optimize, `up`, smoke test.
2. Panduan: subdomain → `tiara/public`, MultiPHP 8.5, INI, cron, `.env`, symlink storage.

**Kriteria terima:**

- **Given** panduan, **When** tim IT yayasan memasang di akun uji, **Then** berjalan < 2 jam.
- **Given** migrasi gagal saat deploy, **When** terjadi, **Then** rilis sebelumnya pulih.

### T-037 — Konten final, foto, kontak resmi

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Manusia | 10 jam | T-023 | Q-05, Q-06, FR-015…FR-020 |

**File:** (konten di admin staging)

**Langkah:**

1. Humas & tiap unit mengisi teks final, foto asli berizin, testimoni berizin, kontak & WhatsApp per unit, konten Pesantren.

**Kriteria terima:**

- **Given** checklist konten per unit, **When** diperiksa engineer & humas, **Then** tidak ada teks contoh dan semua foto ber-alt.

### T-038 — UAT, pelatihan, manual pengguna

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Manusia | 8 jam | T-035, T-036, T-037 | 10 §4, Q-04, NFR-014 |

**File:** `docs/manual/admin-yayasan.md`, `docs/manual/admin-unit.md`, `docs/manual/editor.md`

**Langkah:**

1. Engineer menyiapkan manual per role bergambar; yayasan menjalankan UAT-01…UAT-22; pelatihan 2 sesi.

**Kriteria terima:**

- **Given** UAT-01…UAT-22, **When** dijalankan perwakilan yayasan, **Then** lulus atau punya tindak lanjut disetujui, dan berita acara ditandatangani.

### T-039 — Go-live & pemantauan 2 minggu

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | 3 jam | T-034, T-038 | NFR-001, 09 §9, Q-13 |

**File:** `Implementasi_Plan.md`, `deploy/runbook/go-live.md`

**Langkah:**

1. Checklist 09 §9; deploy produksi; akun awal; arahkan DNS & hapus WordPress lama setelah verifikasi; pantau 14 hari.

**Kriteria terima:**

- **Given** go-live, **When** 14 hari dipantau, **Then** tidak ada insiden P1, uptime ≥ 99,5%, dan klik Daftar tercatat untuk 6 unit.

## Tambahan — Portal dinamis (25 Des 2026)

### T-040 — Seluruh isi portal dikelola dari admin

| Pelaksana | Estimasi | Bergantung | Rujukan |
|---|---|---|---|
| Agent | — | T-028 | FR-036, FR-037, `docs/superpowers/specs/2026-12-25-portal-dinamis-design.md` |

Permintaan engineer di tengah proyek: konten situs lama masuk dan portal tidak memuat teks tertanam. Komitnya berlabel `T-028` dan `skema`.

**Kriteria terima:**

- **Given** konten diubah di admin dan disetujui, **When** halaman publik dibuka, **Then** perubahannya tampil tanpa mengubah kode.
- **Given** peninjau satu unit, **When** meninjau revisi yang menyangkut unit lain, **Then** ditolak.

## Traceability

### Kebutuhan fungsional → Task

| ID | Task |
|---|---|
| FR-001 | T-005 |
| FR-002 | T-025 |
| FR-003 | T-025 |
| FR-004 | T-028 |
| FR-005 | T-026 |
| FR-006 | T-026 |
| FR-007 | T-027 |
| FR-008 | T-024 |
| FR-009 | T-026, T-029 |
| FR-010 | T-026 |
| FR-011 | T-027 |
| FR-012 | T-015, T-020 |
| FR-013 | T-025 |
| FR-014 | T-005 |
| FR-015 | T-015, T-037 |
| FR-016 | T-016, T-037 |
| FR-017 | T-017, T-037 |
| FR-018 | T-017, T-037 |
| FR-019 | T-017, T-037 |
| FR-020 | T-018, T-037 |
| FR-021 | T-013 |
| FR-022 | T-012, T-019 |
| FR-023 | T-019 |
| FR-024 | T-020 |
| FR-025 | T-020 |
| FR-026 | T-031 |
| FR-027 | T-022 |
| FR-028 | T-007 |
| FR-029 | T-008, T-021 |
| FR-030 | T-009, T-021 |
| FR-031 | T-021 |
| FR-032 | T-032 |
| FR-033 | T-033 |
| FR-034 | T-033 |
| FR-035 | T-033 |
| FR-036 | T-040 |
| FR-037 | T-040 |

### Kebutuhan non-fungsional → Task

| ID | Task |
|---|---|
| NFR-001 | T-035, T-039 |
| NFR-002 | T-025 |
| NFR-003 | T-024, T-035 |
| NFR-004 | T-013 |
| NFR-005 | T-036 |
| NFR-006 | T-032 |
| NFR-007 | T-024, T-035 |
| NFR-008 | T-024, T-035 |
| NFR-009 | T-024, T-035 |
| NFR-010 | T-036 |
| NFR-011 | T-002, T-003 |
| NFR-012 | T-033 |
| NFR-013 | T-026 |
| NFR-014 | T-002, T-038 |

### Aturan bisnis → Task

| ID | Task |
|---|---|
| BR-001 | T-027 |
| BR-002 | T-020 |
| BR-003 | T-012 |
| BR-004 | T-017 |
| BR-005 | T-013 |
| BR-006 | T-012 |
| BR-007 | T-005 |
| BR-008 | T-027, T-031 |
| BR-009 | T-018 |
| BR-010 | T-025 |
| BR-011 | T-018 |
| BR-012 | T-013 |
| BR-013 | T-033 |
| BR-014 | T-008, T-017 |

### Kontrol keamanan → Task

| ID | Task |
|---|---|
| SEC-001 | T-004, T-034 |
| SEC-002 | T-004, T-034 |
| SEC-003 | T-007 |
| SEC-004 | T-007 |
| SEC-005 | T-007 |
| SEC-006 | T-007 |
| SEC-007 | T-004 |
| SEC-008 | T-008 |
| SEC-009 | T-018, T-028 |
| SEC-010 | T-013 |
| SEC-011 | T-008 |
| SEC-012 | T-027 |
| SEC-013 | T-009 |
| SEC-014 | T-003 |
| SEC-015 | T-003 |
| SEC-016 | T-004 |
| SEC-017 | T-032 |
| SEC-018 | T-033 |
| SEC-019 | T-034 |
| SEC-020 | T-021 |
| SEC-021 | T-029 |
| SEC-022 | T-009 |
| SEC-023 | T-004, T-034 |
| SEC-024 | T-021 |
| SEC-025 | T-034 |
| SEC-026 | T-019 |

### User story → FR → Task

| US | FR | Task |
|---|---|---|
| US-001 | FR-001, FR-003 | T-005, T-025 |
| US-002 | FR-002, FR-003 | T-025 |
| US-003 | FR-011, FR-012 | T-015, T-020, T-027 |
| US-004 | FR-013 | T-025 |
| US-005 | FR-008 | T-024 |
| US-006 | FR-004 | T-028 |
| US-007 | FR-015, FR-017, FR-018, FR-019, FR-021 | T-013, T-015, T-017, T-037 |
| US-008 | FR-020, FR-022 | T-012, T-018, T-019, T-037 |
| US-009 | FR-022, FR-023 | T-012, T-019 |
| US-010 | FR-012, FR-024 | T-015, T-020 |
| US-011 | FR-028, FR-029, FR-030, FR-031 | T-007, T-008, T-009, T-021 |
| US-012 | FR-007, FR-025, FR-026 | T-020, T-027, T-031 |
| US-013 | FR-032, FR-033, FR-034, FR-035 | T-032, T-033 |
| US-014 | FR-011, FR-027 | T-022, T-027 |

