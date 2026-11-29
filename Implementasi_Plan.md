# Implementasi Plan — TIARA-WEB v2.0

Portal & situs unit Sekolah Islam Tiara Aksara · PHP 8.5 · Laravel 13 · Filament 5 · React 19 · MariaDB · shared hosting cPanel

## 1. Ringkasan

| Item | Nilai |
|---|---|
| Durasi | 6 minggu kerja (4 fase) + 1 minggu cadangan |
| Estimasi | ±165 jam: pengembangan 141 jam (Agent + review engineer), pihak yayasan/engineer 24 jam (39 task, rincian di `TASKS.md`) |
| Tim | 1 engineer Sintech (penanggung jawab & review), Claude Code untuk task **Agent**, perwakilan yayasan untuk task **Manusia** |
| Mulai | Senin setelah Q-01 & Q-02 terjawab (target 7 Des 2026) |
| Lingkungan | Lokal (Herd/Valet + MariaDB 10.11), staging Hetzner Sintech, produksi shared hosting yayasan |
| Di luar scope | Aplikasi SPMB (terpisah); situs hanya menautkan (FR-011) |

## 2. Fase & Exit Gate

| Fase | Minggu | Tujuan | Task | Exit gate |
|---|---|---|---|---|
| 0 — Fondasi | 1 | Proyek, CI, keamanan dasar, routing host, auth + MFA, RBAC + scope, audit | T-001…T-010 | T-010: CI hijau, login + MFA, uji otorisasi dasar & header lulus |
| 1 — Admin CMS | 2–3 | Skema konten, mesin revisi, media, seluruh Resource Filament, pengaturan, pengguna, dashboard | T-011…T-023 | T-023: uji 06 §8 + BR admin hijau, demo per role ke humas |
| 2 — Situs publik | 4 | Port prototipe, tema gelap, render + cache, SEO, `/daftar`, berita | T-024…T-030 | T-030: visual ≤ 0,2%, Lighthouse & axe sesuai 10 §3 |
| 3 — Go-live | 5–6 | Impor WordPress, backup, integritas, hardening, E2E, deploy cPanel, konten final, UAT | T-031…T-039 | T-039: UAT ditandatangani, checklist 09 §9 lengkap |

Exit gate tidak terpenuhi → fase berikutnya tidak dimulai; penyebab dicatat di §6.

## 3. Jadwal

```mermaid
gantt
  title TIARA-WEB v2.0
  dateFormat YYYY-MM-DD
  axisFormat %d %b
  excludes weekends

  section Fase 0 Fondasi
  Setup dan keamanan T-001 sampai T-005 :f0a, 2026-12-07, 3d
  Auth RBAC audit T-006 sampai T-009    :f0b, after f0a, 2d
  Gate T-010                            :milestone, g0, after f0b, 0d

  section Fase 1 Admin CMS
  Skema revisi media T-011 sampai T-014 :f1a, after f0b, 3d
  Resource Filament T-015 sampai T-022  :f1b, after f1a, 6d
  Gate T-023                            :milestone, g1, after f1b, 0d

  section Fase 2 Situs publik
  Port dan render T-024 sampai T-029 :f2, after f1b, 4d
  Gate T-030                         :milestone, g2, after f2, 0d

  section Fase 3 Go-live
  Integrasi hardening T-031 sampai T-036 :f3a, after f2, 5d
  Konten dan UAT T-037 dan T-038         :f3b, after f3a, 3d
  Go-live T-039                          :milestone, g3, after f3b, 0d
```

Catatan: libur 25 Des & 1 Jan dan cuti bersama dapat menggeser ±3 hari (diserap minggu cadangan). Konten final (T-037) dikerjakan yayasan paralel sejak akhir Fase 1. Go-live idealnya ≥ 2 minggu sebelum SPMB dibuka (Q-13).

## 4. Jalur Kritis

T-001 → T-002 → T-006 → T-008 → T-011 → T-012 → T-015 → T-023 → T-024 → T-025 → T-027 → T-030 → T-036 → T-038 → T-039.

## 5. Risiko

| Risiko | Peluang | Dampak | Mitigasi | Pemilik |
|---|---|---|---|---|
| Hosting belum menyediakan PHP 8.5 / MariaDB ≥ 10.11 | Sedang | Tinggi | Cek Q-01 di T-001; PHP 8.4 sebagai batas bawah; minta upgrade paket | Engineer |
| Komponen Filament belum kompatibel mode CSP-safe | **Terjadi** | Sedang | Terbukti pada Filament 5.12.1 (T-004); fallback `'unsafe-eval'` hanya di host admin (Q-11), dievaluasi ulang saat upstream mendukung | Engineer |
| Plugin/paket belum mendukung PHP 8.5 | Rendah | Sedang | Verifikasi T-002; ganti paket sebelum kode fitur | Agent + Engineer |
| Alur revisi membingungkan editor | Sedang | Sedang | Label jelas (07 §8.3), notifikasi, manual & pelatihan T-038 | Engineer + Humas |
| URL/parameter aplikasi SPMB belum final | Sedang | Sedang | URL di pengaturan (tanpa ubah kode); stub di staging | Pengelola SPMB |
| Konten & foto final terlambat | Tinggi | Sedang | Seeder prototipe sebagai default; T-037 mulai lebih awal | Humas |
| Lonjakan kunjungan saat SPMB dibuka | Sedang | Rendah | Cache halaman penuh, aset immutable, uji beban | Engineer |
| Defacement lewat akun admin | Rendah | Tinggi | MFA wajib, revisi + audit, integritas file, backup | Engineer + Yayasan |

## 6. Status Progres

Diperbarui agent setiap task selesai (`CLAUDE.md` §4). Format: `- [x] T-xxx — judul (YYYY-MM-DD, catatan singkat)`.

| Fase | Status | Gate | Catatan |
|---|---|---|---|
| 0 — Fondasi | **Selesai — T-002…T-010 (29 Nov 2026)** | **Lulus (agent) setelah verifikasi ulang:** CI hijau di SQLite **dan** MariaDB, `migrate:fresh --seed` bersih, login + MFA, uji otorisasi & header lulus — menunggu tanda tangan engineer untuk membuka Fase 1 | Scaffold lokal (XAMPP, MariaDB 11.8.9 port 3307); routing per host, baseline keamanan, skema inti, autentikasi panel (MFA wajib), RBAC + scope unit, audit log + log keamanan, dan uji exit gate `tests/Feature/Gate` aktif; Q-01/Q-02 belum terjawab (hosting & SPMB) tetapi tidak memblokir Fase 1 |
| 1 — Admin CMS | **Berjalan — T-017 selesai (29 Nov 2026)** | — | 13 tabel konten 04 §5.2 + `spmb_clicks` + `media`; `SchemaParityTest` membandingkan langsung dengan DDL dokumen; mesin revisi (ajukan/setujui/tolak/rollback) dengan superseded, four-eyes, dan deteksi konflik; media: validasi isi, re-encode tanpa EXIF, konversi WebP + LQIP, alt wajib, koleksi `pending`, proteksi `.htaccess` |
| 2 — Situs publik | Belum mulai | — | — |
| 3 — Go-live | Belum mulai | — | — |

### Task selesai

- [x] T-017 — FAQ, fasilitas, testimoni (2026-11-29, `FaqResource`/`FacilityResource`/`TestimonialResource` dengan Policy masing-masing + `NavigationGroup` Konten; `MultiUnitScope` + `HasMultiUnitScope` membatasi query konten pivot ke unit scope, `MultiUnitScopeGuard` menegakkan aturan 06 §1.5 "semua unit relasi dalam scope" untuk ubah/hapus/terbit (BR-014); `Testimonial` menolak status terbit tanpa `consent_on_file` di model selain CHECK `ck_testimonials_publish` (BR-004); `EditContentRecord` menyatukan jalur simpan langsung (revisi `approved`) dan "Ajukan perubahan" (`submitted`) termasuk snapshot pivot unit; form membatasi pilihan unit ke scope dan menolak unit di luar scope; tabel memakai filter unit/status/unggulan dan drag `sort_order`. **Uji `FaqFacilityTestimonialTest` 4 lulus; MariaDB Pest 416 lulus / 1018 asersi**, Pint & Larastan level 6 bersih. Penyimpangan: file uji di `tests/Feature/Filament/` mengikuti konvensi repo (TASKS menulis `tests/Filament/`); Resource belum punya aksi hapus karena revisi `delete` (04 §7) belum diimplementasikan — menunggu task persetujuan agar hapus oleh non-penerbit tidak melewati ADR-005)
- [x] T-012 — Mesin revisi: ajukan, setujui, tolak, rollback (2026-11-29, trait `Revisionable` + `RevisionableModel`, Action `SubmitRevision`/`ApproveRevision`/`RejectRevision`/`RollbackRevision`/`ApplyRevisionSnapshot` mengikuti 04 §7; superseded otomatis, four-eyes BR-003, deteksi konflik BR-006 tanpa perubahan data, notifikasi database Filament ke peninjau & pengaju, audit `content.*`; model konten 04 §5.2 + `FaqFactory`; 19 uji baru — `RevisionFlowTest` 13, `SnapshotTest` 6. **CI hijau MariaDB: 392 lulus / 865 asersi**, SQLite lokal 105 lulus + 287 skip khusus-MariaDB; Pint & Larastan level 6 bersih)
- [x] T-016 — PortalBlockResource (halaman utama) (2026-11-29, `ContentBlockPolicy` mensyaratkan `all_units` sehingga admin unit 403/menu tersembunyi, tabel blok portal `unit_id NULL` dengan drag `sort_order`, form menyesuaikan tipe blok + foto; memperbaiki `UnitScope` agar pemegang `all_units` tanpa unit terpasang tetap melihat konten yayasan; 3 uji `PortalBlockResourceTest`)
- [x] T-015 — UnitResource (halaman unit) (2026-11-29, Resource edit-only 7 tab 05 §3.2, `ThemeColorPicker` dengan rasio kontras WCAG, repeater fakta/pilar/jadwal/program, `PhotoUpload` model/hero2/hero3 dengan alt, `Unit` kini `Revisionable`; penerbit simpan langsung + revisi `approved`, editor `SubmitRevision` tanpa mengubah konten; 4 uji `UnitResourceTest`)
- [x] T-014 — Seeder konten & foto prototipe (2026-11-29, `tools/extract-prototype.mjs` menghasilkan `data/prototype.json` (6 unit, 39 foto, 13 fasilitas, 6 testimoni); `UnitSeeder`, `SettingsSeeder`, `PrototypeContentSeeder`, `PrototypeMediaSeeder` (39 foto lewat jalur unggah produksi), `DemoSeeder` local/staging dengan 5 akun + revisi contoh + 180 baris klik; `db:seed` dua kali identik; 4 uji `SeederTest`)
- [x] T-013 — Media: koleksi, konversi WebP, alt wajib, validasi unggah (2026-11-29, `MediaCollection`/`MediaInfo`/`MediaValidator`/`ImageSanitizer`/`PhotoConversions`/`UsesPhotoCollections`, komponen `PhotoUpload` dengan alt + dekoratif, `config/media-library.php` allowlist ekstensi, `storage/app/public/.htaccess`; 9 uji `UploadTest` — EXIF/GPS hilang, konversi WebP, PHP-in-JPEG ditolak, alfa `model` ditegakkan)
- [x] T-011 — Migrasi tabel konten + media + statistik klik & uji paritas skema (2026-11-29, 13 tabel 04 §5.2 + `spmb_clicks` 04 §5.3 + `media` stub resmi; `SchemaParityTest` membandingkan nama/tipe/nullability kolom, index, FK, dan CHECK terhadap DDL dokumen; migrate → rollback → migrate bersih di MariaDB; Pest MariaDB 373 lulus / 802 asersi, SQLite 86 lulus + 287 skip khusus-MariaDB)
- [x] T-002 — Inisialisasi Laravel 13 + PHP 8.5 + Filament 5 + situs React/Vite (2026-11-29, lokal XAMPP/MariaDB 11.8.9; detail penyimpangan di bawah)
- [x] T-003 — CI: Pint, Larastan 6, Pest 4 + MariaDB, ESLint, Vitest, audit, gitleaks (2026-11-29, GitHub Actions hijau di 3 job, ±1,5 menit)
- [x] T-004 — Baseline keamanan HTTP & CSP dua profil (2026-11-29, header + CSP situs ber-nonce, CSP admin dengan `'unsafe-eval'` terbatas (Q-11), `/csp-report`, redaksi log, halaman 500, `X-Request-Id`; 16 uji hijau)
- [x] T-005 — Routing per host & domain panel (2026-11-29, apex/6 unit/admin via `config('tiara.domain')`, www & slug tak dikenal 301, `TrustHosts` hanya `*.TIARA_DOMAIN`, `SiteContext`; 22 uji hijau; vhost Apache + hosts lokal disiapkan)
- [x] T-006 — Migrasi inti: framework, unit, pengguna, akses, audit (2026-11-29, `units`, `users` lengkap + MFA, `user_units`, 5 tabel Spatie tanpa teams, `audit_logs`, `notifications`; `migrate` → `rollback` → `migrate` → `seed` bersih di MariaDB 11.8.9)
- [x] T-007 — Autentikasi panel: MFA wajib, kebijakan password, throttle (2026-11-29, TOTP + 8 kode pemulihan + email OTP, `isRequired`, password min 12 + HIBP, wajib ganti password pertama, kunci 15 menit setelah 10 gagal + alert; 12 uji baru, total 34 hijau)
- [x] T-008 — RBAC, scope unit, Policy & navigasi (2026-11-29, enum 15 permission + 4 role + matriks, `AccessSeeder` idempoten, `UnitScope`/`HasUnitScope`, `User::inScope()`/`scopeUnitIds()`, `UnitPolicy`/`UserPolicy`, Action `AssignRoles` aturan 06 §7, gate `dashboard.view`, grup menu baku; 23 uji baru, total 57 hijau)
- [x] T-009 — Audit log & logging keamanan (2026-11-29, `AuditLog` append-only, `Audit::record()` + HMAC IP, subscriber auth/password/MFA, `user.roles_changed`/`user.scope_changed` dari `AssignRoles`, kanal `security` 90 hari, email peringatan SEC-022; 10 uji baru, total 67 hijau)
- [x] T-010 — Exit gate Fase 0 (2026-11-29, uji gate `tests/Feature/Gate/Phase0GateTest.php` 16 uji: tamu → login, MFA wajib sebelum dashboard, dashboard terbuka untuk 4 role setelah MFA, pengguna tanpa role 403, header keamanan + CSP di 8 host; Pint bersih, Larastan level 6 tanpa error; `npm run typecheck`, `npm run lint`, `npm test` hijau. **Diverifikasi ulang 29 Nov 2026:** gate dijalankan pada baseline tanpa pekerjaan T-011 — SQLite 86 lulus / 478 asersi, **MariaDB 87 lulus / 481 asersi**, dan `migrate:fresh --seed` pada skema MariaDB kosong. Verifikasi ini menemukan **cacat pada `AccessSeeder`** (lihat di bawah) yang membuat gate sebelumnya lulus semu; sudah diperbaiki + uji regresi. Tanda tangan engineer di staging masih menyusul)

### Penyimpangan & keputusan selama eksekusi

- **T-012** Revisi menyimpan **snapshot keadaan saat diajukan**, bukan diff. Karena itu `SubmitRevision` dipanggil dengan model yang atributnya sudah diubah di memori dan **belum** disimpan (form Filament harus memakai jalur ini, bukan `->save()` biasa). `RollbackRevision` membuat revisi `action=rollback` baru yang langsung `approved` dari snapshot lama; riwayat asal tetap utuh (append-only).
- **T-012** Kunci konkurensi memakai `SELECT ... FOR UPDATE` pada baris konten **dan** baris revisi, lalu `lock_version` dibandingkan dengan `base_lock_version`. Bila berbeda → `RevisionException` dengan pesan `Konten sudah diubah orang lain`, tanpa menulis apa pun (BR-006).
- **T-012** `Superseded` diberikan kepada revisi `submitted` lain untuk entitas yang sama di dalam transaksi persetujuan; pengaju revisi yang kalah tetap mendapat notifikasi agar tidak mengira usulannya hilang.
- **T-012** Four-eyes dibaca **saat persetujuan**, bukan saat pengajuan, sehingga pengaturan `SiteSetting::FOUR_EYES` dapat dinyalakan tanpa mengubah revisi yang sudah antre. Default mati, sesuai BR-003 yang menggantungkan kewajiban pada pengaturan.
- **T-012** Notifikasi memakai kanal `database` (bukan mail) sesuai kriteria task; format `filament` diuji eksplisit di payload `data` agar muncul di lonceng panel. `RevisionConflict` disiapkan untuk kasus konflik yang perlu diberitahukan ke pengaju.
- **T-012** `PublishStatus` (konten umum) dan `PostStatus` (berita, punya `scheduled` BR-009 & `archived`) dipisah karena 04 §5.2 mendefinisikan dua domain status berbeda; menyatukannya akan memaksa kolom yang tidak ada di DDL.
- **T-012** **Cacat di berkas uji saya sendiri:** uji semula memakai properti `$this->unit`/`$this->editor` dari `beforeEach`, yang ditolak Larastan (di closure Pest, `$this` bertipe `TestCall`). Diganti helper `revisiActors()` yang dipanggil di tiap uji. Skrip tulis saya juga menghasilkan **CRLF** pada 6 berkas sehingga Pint gagal — diperbaiki dan diverifikasi ulang (pemindaian byte `13` di `app/`, `tests/`, `database/` bersih).
- **T-012** Uji `menolak menerapkan snapshot ke model tanpa kolom lock_version` semula gagal karena **fixture**, bukan kode: model anonim memakai `$fillable = ['title']` sehingga `MassAssignmentException` terjadi sebelum kode yang diuji berjalan. Fixture diubah ke `$guarded = []`; asersi tidak dilunakkan.
- **T-013** Berkas asli **ditulis ulang** lewat GD (`ImageSanitizer`) sebelum masuk media library, karena `FileAdder` menyimpan berkas apa adanya. Re-encode membuang EXIF/GPS, komentar, dan payload; orientasi EXIF diterapkan lebih dulu agar foto ponsel tidak miring. Format asli dipertahankan (JPEG tetap JPEG) dan konversi 240/480/960/1600 menjadi WebP.
- **T-013** LQIP berupa data URI WebP 32 px di `custom_properties.lqip` (dibuat `LqipGenerator`), bukan berkas konversi `lqip` terpisah — satu sumber placeholder untuk `srcset` T-025.
- **T-013** Deteksi alfa tidak berhenti di tipe warna PNG: GD menulis PNG opaque sebagai tipe 6, sehingga piksel disampel (±64×64) sebelum koleksi `model` menerima berkas. JPEG selalu ditolak untuk koleksi itu.
- **T-013** Alt & dekoratif dibaca dari closure form (`->alt(fn (Get $get) => ...)`, `->decorative(...)`) dan disimpan sebagai `custom_properties`; `PhotoUpload::assertAlt()` menolak simpan tanpa alt kecuali ditandai dekoratif (BR-005). Field teks/toggle-nya dipasang Resource T-015+.
- **T-013** Media hasil revisi memakai koleksi `pending` (default `PhotoUpload`); snapshot revisi kini ikut membawa id media per koleksi, dan pemulihan hanya memindahkan media milik model itu sendiri.
- **T-014** Data prototipe diekstrak dengan skrip Node (`typescript.transpileModule` + `vm`), bukan salinan manual; `prototype.json` (2,3 MB bersama 39 foto) ikut repo agar seeding tidak bergantung pada folder prototipe saat deploy.
- **T-014** Pesantren tidak punya foto cutout; foto utamanya masuk `hero2`, foto kedua `hero3`, dan foto ketiga menempel ke program pertama. Unit lain memakai `model`/`hero2`/`hero3`. Semua 39 foto tetap terpakai dan melewati `MediaValidator` (koleksi `model` hanya menerima berkas ber-alfa).
- **T-014** `settings` disimpan sebagai JSON skalar/array apa adanya; cast `array` pada `SiteSetting` tetap membaca balik skalar dengan benar, sehingga `content.four_eyes` dan kunci teks tidak perlu dibungkus.
- **T-014** `User::creating` kini mengisi `public_id` untuk akun non-factory (DemoSeeder/DatabaseSeeder), melengkapi catatan T-006.
- **T-016** Nama Resource mengikuti dokumen (`PortalBlockResource`) tetapi modelnya `ContentBlock` dengan `unit_id NULL`; daftar memakai query portal dan drag `sort_order`.
- **T-016** `UnitScope` diperbaiki: `all_units` tanpa unit terpasang kini hanya melihat baris `unit_id IS NULL`, bukan `1 = 0`. Tanpa perbaikan ini blok portal tidak bisa dibuka SuperAdmin.
- **T-015** `Unit` ditambahkan ke mesin revisi (`Revisionable`, alias `unit`, scope revisi = id unit) karena peta morph T-012 sudah mencantumkannya; snapshot unit menyertakan media model/hero2/hero3.
- **T-015** Jalur simpan mengikuti ADR-005 di halaman `EditUnit`: pemegang `content.publish` memakai `save()` bawaan lalu mencatat `ContentRevision` `approved`; pengguna lain hanya `SubmitRevision` (relasi program tidak disimpan) dan tombol berubah menjadi "Ajukan perubahan".
- **T-015** `ThemeColorPicker` hanya **memperingatkan** kontras < 4,5:1 lewat hint (tidak menolak), sesuai kriteria "peringatan tampil"; nilai acuan TKIT `#C54F35` lolos, `#D6563A` tidak.
- **T-015** Resource hanya menyediakan daftar & edit (create/delete dimatikan) sesuai 05 §3.2; tabel memakai scope `UnitPolicy` dan aksi edit hanya tampil untuk unit dalam scope.
- **T-014** `DatabaseSeeder` idempoten: akun `admin@tiara.test` memakai `firstOrCreate` dan role disinkronkan; `DemoSeeder` dipanggil hanya pada `local`/`staging` dan menolak produksi sebelum menulis. Media seeding memakai jalur unggah produksi sehingga konversi WebP/LQIP dibuat (seed pertama ±60–75 detik, seed kedua melewati koleksi yang sudah berisi).

- **T-002** Skeleton Laravel 13.44.1 membawa `AGENTS.md`/`CLAUDE.md` sendiri; berkas skeletal tidak dipakai agar instruksi proyek tidak tertimpa.
- **T-002** Skeleton memakai Tailwind 4 + `@tailwindcss/vite`; diganti **Tailwind 3.4 + PostCSS** khusus bundle situs (ADR-006). Tidak ada Tailwind 4 di build aplikasi.
- **T-002** TypeScript di-pin **5.9** (npm default menyediakan 7.x) sesuai 03 §4 ("TypeScript 5 strict").
- **T-002** `public/build/manifest.json` memakai kunci path `resources/js/site/main.tsx` (perilaku `laravel-vite-plugin`), bukan kunci literal `site`; `site` adalah nama entry Vite. Blade memakai `@vite('resources/js/site/main.tsx')`. Aset keluar satu pasang: `main-*.js` + `main-*.css`.
- **T-002** `config/hashing.php` ditulis manual (skeleton Laravel 13 tidak menyertakannya) agar `HASH_DRIVER=argon2id` berlaku.
- **T-002** Lingkungan lokal Windows/XAMPP: MariaDB 11.8.9 di **port 3307**, database `tiara_local`, user `root` tanpa kata sandi. Hanya untuk `.env` lokal; `.env.example` tetap port 3306 dan user aplikasi.
- **T-002** PHP XAMPP **tanpa ekstensi `sodium`**; `argon2id` tetap tersedia lewat `password_algos()`. Hosting tetap wajib menyediakan `sodium` (03 §8.1) — diverifikasi di T-001.
- **T-002** `TIARA_DOMAIN=tiara.test` untuk lokal; routing per host baru dipasang di T-005 (route sementara tanpa `Route::domain()`).
- **T-003** ESLint dipin ke **9.x** (bukan 10.x): `eslint-plugin-react` 7.37 masih memblokir peer `eslint ^10` (ERESOLVE). Dicatat untuk dievaluasi ulang saat plugin mendukung ESLint 10.
- **T-003** Konfigurasi ESLint memakai **flat config `eslint.config.js`**, bukan `.eslintrc.cjs` yang tertulis di T-003 — ESLint 9 menjadikan flat config format utama.
- **T-003** Uji halaman situs memakai pembungkus publik `disableVite()` di `tests/TestCase.php`: job PHP tidak membangun aset, dan `withoutVite()` bersifat protected sehingga ditandai Larastan bila dipanggil langsung.
- **T-003** `.github/dependabot.yml` ditambahkan untuk kewajiban pembaruan mingguan (SEC-015).
- **T-003** Kriteria "gitleaks gagal saat PR berisi kunci" **belum diuji negatif** (tidak dibuat PR berisi rahasia palsu); yang terverifikasi baru konfigurasi aturan + job berjalan hijau.
- **T-004** Q-11: Filament 5.12.1 belum berjalan di `livewire.csp_safe` (Alpine CSP menolak ekspresi panel), jadi profil admin memakai `'unsafe-eval'` hanya di host `admin.` (09 §8). CSP situs tetap tanpa `unsafe-inline`/`unsafe-eval`. Kode sudah otomatis menghapus `'unsafe-eval'` bila `LIVEWIRE_CSP_SAFE=true` kelak.
- **T-004** `upgrade-insecure-requests` hanya ditambahkan saat request HTTPS agar aset `http://…*.test` saat pengembangan tidak dipaksa ke TLS; HSTS juga hanya dikirim pada HTTPS.
- **T-004** Redaksi log dipasang lewat `tap` (`RedactSecretsTap`) pada kanal `single`/`daily`, karena kunci `processors` di `config/logging.php` hanya berlaku untuk driver `monolog`.
- **T-004** Kunci `code` disamarkan hanya bila persis (`code`, `otp`, `recovery_code`), bukan akhiran `_code`, agar `status_code`/`error_code` tetap diagnostik.
- **T-004** Panel Filament membangun middleware sendiri; header tetap terpasang karena `SecurityHeaders` didaftarkan sebagai middleware global, dan nonce diteruskan ke aset Filament/Livewire lewat `Vite::useCspNonce()`.
- **T-005** Redirect `www` dan slug tak dikenal dilakukan `ResolveSiteContext` sebagai middleware global, bukan rute fallback: rute fallback akan menangkap host `admin.` sebelum rute panel Filament (yang didaftarkan setelah rute web). Rute situs tetap dibatasi `Route::domain()` apex/{unit}, dan host `admin.` dilewatkan ke panel.
- **T-005** `TrustHosts` memakai pola `^(.+\.)?TIARA_DOMAIN$`; `localhost`/`127.0.0.1` hanya ditambahkan pada `APP_ENV=local|testing` untuk `artisan serve`. Laravel melewati penegakan TrustHosts di local/testing, sehingga uji penolakan host dijalankan dengan env produksi simulasi (400).
- **T-005** Status unit “aktif” masih bersumber dari `config('tiara.units')`; pengecekan tabel `units` menyusul di T-006/T-015.
- **T-005** Vhost Apache lokal: `tiara.test` + `ServerAlias *.tiara.test` → `D:/program/tiaraaksara-web/public`, vhost `localhost` dipertahankan, entri hosts 9 host ditambahkan; cadangan `httpd-vhosts.conf.bak-tiara`.
- **T-006** Migrasi `users` bawaan skeleton dipecah: `0001_01_01_000000_create_framework_tables` (sessions & password reset) lalu `users` baru pada `0001_01_01_000004`; urutan mengikuti 04 §5 (framework → units → users → akses → audit). Database lokal di-`migrate:fresh --seed` karena nama migrasi lama berubah (data lokal hanya tabel skeleton).
- **T-006** MariaDB menyimpan kolom `json` sebagai `longtext` + `CHECK (json_valid(...))` otomatis; constraint slug dinamai `ck_units_slug` lewat `ALTER TABLE`, sesuai DDL 04 §5.1. `notifications` memakai bentuk bawaan Laravel 13 (termasuk `timestamp` framework).
- **T-006** Tabel Spatie permission memakai stub resmi 8.x dengan `teams=false` (dikonfirmasi `config('permission.teams')`), bukan migrasi yang dikarang. `users.public_id` NOT NULL diisi dari `Str::ulid()` di `UserFactory`; pembuatan otomatis untuk akun non-factory menyusul di T-007.
- **T-006** Verifikasi skema dilakukan pada DB terpisah `tiara_schema_test` (migrate → rollback → migrate → seed) agar `tiara_local` tidak terdampak sampai skema dinyatakan benar; `SHOW CREATE TABLE users` cocok dengan 04 §5.1 (perbedaan hanya format tampilan MariaDB).
- **T-007** MFA memakai provider resmi Filament 5 (`AppAuthentication::make()->recoverable()` + `EmailAuthentication::make()`, `isRequired: true`); `User` mengimplementasikan kontrak `FilamentUser`, `HasAppAuthentication`, `HasAppAuthenticationRecovery`, dan `HasEmailAuthentication` beserta trait resminya (secret/kode terenkripsi otomatis). Email OTP tetap cadangan meski TOTP wajib dipasang.
- **T-007** Kebijakan password dipasang global lewat `Password::defaults()` sehingga halaman reset password dan profil Filament memakai aturan yang sama: min 12, huruf, angka, `uncompromised()`. Bila HIBP tidak terjangkau, Laravel melaporkan exception lalu melewati cek (sesuai 09 §4); tidak ada password yang tersimpan di log.
- **T-007** Lockout 10 gagal/jam per email memakai limiter terpisah dari 5/menit Filament; pada ambang ke-10 akun dikunci 15 menit dan email alert dikirim ke pemilik akun. Pengiriman alert dibungkus try/catch agar SMTP yang belum aktif (Q-07) tidak menggagalkan login.
- **T-007** Akun suspended diputus sebelum otorisasi panel: `EnsureUserActive` menggantikan `Authenticate` Filament dan didaftarkan persistent agar request Livewire ikut diputus. `EnsurePasswordChanged` sengaja tidak persistent supaya penyimpanan form profil tidak ter-redirect ke dirinya sendiri.
- **T-007** `users.must_change_password` dibersihkan oleh event `updating` ketika kolom password berubah (profil maupun reset), sehingga kewajiban ganti password selesai tanpa Action khusus. Sesi lain diputus oleh `AuthenticateSession` bawaan panel.
- **T-007** Migrasi `units` melewati `ALTER TABLE ... CHECK` saat driver SQLite (uji lokal) karena SQLite tidak mendukungnya; CI memakai MariaDB sehingga constraint tetap diuji di sana dan paritas penuh menyusul di T-011.
- **T-008** Matriks 06 §4 hidup di `Role::permissions()` dan disinkronkan `AccessSeeder`; uji `MatrixTest` menyimpan salinan matriks yang dibaca dari dokumen sebagai pembanding, sehingga perubahan enum tanpa pembaruan dokumen langsung gagal. Tanda 🔸 tetap berarti permission diberikan — batasannya ditegakkan Policy.
- **T-008** `UnitScope` hanya aktif bila ada pengguna panel yang login; konsol, job, seeder, dan situs publik tetap membaca seluruh data. Konten yayasan (`unit_id IS NULL`) hanya ikut terlihat bila `all_units = 1` (06 §1.4), sedangkan pengguna tanpa unit & tanpa `all_units` tidak melihat apa pun.
- **T-008** `HasUnitScope` mengasumsikan kolom `unit_id` langsung pada tabel. Model multi-unit (fasilitas, testimoni, berita) memerlukan scope relasi masing-masing di T-017/T-018 — trait ini tidak dipakai apa adanya untuk mereka.
- **T-008** `UnitPolicy::create`/`delete` dibatasi `all_units` karena penambahan/penghapusan unit adalah keputusan yayasan dan tidak diatur eksplisit di 06 §4; dicatat agar dapat ditinjau di T-021.
- **T-008** `UserPolicy::update`/`delete` menolak target diri sendiri dan mewajibkan peringkat role aktor lebih tinggi (06 §7.1, §7.4). Penyuntingan profil sendiri tetap lewat halaman profil Filament, bukan `UserResource`.
- **T-008** Delegasi dikemas dalam Action `AssignRoles` (satu transaksi + `PermissionRegistrar::forgetCachedPermissions()`); peringatan 06 §7.3 (super_admin aktif non-vendor < 2) dicatat ke log, penolakan nonaktifkan super_admin terakhir menyusul di T-021.
- **T-008** `PanelCoverageTest` menganggap Page “terlindungi” bila `canAccess()` didefinisikan di luar `vendor/`; saat ini hanya `App\Filament\Pages\Dashboard` yang memenuhi, sehingga Resource T-015…T-021 wajib menambah Policy agar uji tetap hijau. Uji juga memverifikasi detektor benar-benar mengenali Page/Model tanpa otorisasi.
- **T-008** `tests/Authorization` ditambahkan sebagai test suite di `phpunit.xml`; tanpa itu Pest hanya menjalankan `tests/Feature` dan `tests/Unit`. `tests/Pest.php` ikut mendaftarkan direktori tersebut.
- **T-008** Model `Unit` + `UnitFactory` ditambahkan sebagai dasar Policy dan uji scope (data unit tetap dari seeder T-014). Grup menu 06 §5 didaftarkan pada panel sebagai `NavigationGroup`; pemetaan item per role diuji bertahap saat Resource tersedia.
- **T-009** Append-only ditegakkan lewat event model `updating`/`deleting`; `AuditLog::query()->where(...)->delete()` tetap bisa melewati event, sehingga GRANT `INSERT/SELECT` saja di hosting (09 §7.7) menjadi lapis kedua sesuai SEC-013. Model juga tidak punya `updated_at` (04 §5.1).
- **T-009** IP & identitas disimpan sebagai HMAC-SHA256 dengan `AUDIT_HASH_KEY`; bila kunci kosong dipakai turunan `APP_KEY` agar IP tidak pernah tersimpan mentah, dan `.env.example` mewajibkan kunci terpisah di produksi. Email pada login gagal disimpan sebagai hash (`email_hash`), bukan alamat mentah.
- **T-009** Filament 5.12 tidak mengirim event MFA, jadi `auth.mfa_enabled`/`auth.mfa_disabled`/`auth.mfa_reset` dideteksi dari perubahan kolom `app_authentication_secret`; reset oleh super_admin akan mencatat `auth.mfa_reset` eksplisit di T-021.
- **T-009** Kanal `security` memakai driver `daily` dengan `max_files` 90 (SEC-022) dan `RedactSecretsTap`; `replace_placeholders` dimatikan agar konteks audit tidak diinterpolasi. Penanda request HTTP memakai ada/tidaknya `REQUEST_METHOD`, sehingga perintah konsol tidak mencatat IP palsu.
- **T-009** Email peringatan dikirim ke `SECURITY_ALERT_EMAIL` (kosong = dimatikan) untuk `auth.mfa_reset`, `user.roles_changed`, `user.scope_changed`, `system.integrity_alert`, `system.backup_failed`, `security.spmb_url_rejected`; kegagalan SMTP dicatat tanpa menggagalkan permintaan (Q-07).
- **T-009** `security.rate_limited` dicatat agregat per jam per akun lewat cache bucket, bukan satu baris tiap percobaan. Event `content.*`, `media.*`, `setting.*`, `redirect.*`, `system.*` menyusul pada task pemiliknya (T-012…T-033).
- **T-004 (susulan)** Avatar bawaan Filament memakai `ui-avatars.com` dan diblokir CSP admin (`img-src 'self' data: blob:`). Panel kini memakai `InitialsAvatarProvider` yang membuat SVG inisial sebagai data URI lokal (warna `tiara.avatar.background`), sehingga tidak ada permintaan ke host luar dan nama pengguna tidak terkirim ke pihak ketiga (SEC-002, SEC-021).
- **T-011** Tabel konten dibuat dalam satu migrasi `0001_01_01_000009_create_content_tables`; `spmb_clicks` di `000011` dan `media` di `000010` mengikuti urutan 04 §5 (konten → media → spmb_clicks).
- **T-011** **Cacat ditemukan & diperbaiki:** unique key `uq_settings_scope_key` dan index `idx_revisions_queue` semula didefinisikan di dalam `Schema::create()`, padahal keduanya memakai generated column `scope_unit_id` yang baru ditambahkan lewat `ALTER TABLE` sesudahnya. Akibatnya `uq_settings_scope_key` tidak pernah terbentuk dan `idx_revisions_queue` terbentuk **tanpa** `scope_unit_id`. Keduanya kini dibuat pada tahap `DEPENDENT_INDEXES` setelah generated column ada. Uji `SchemaParityTest` menangkap cacat ini, bukan lolos diam-diam.
- **T-011** **Cacat kedua, ditemukan CI (bukan lokal):** `SchemaParityTest` membaca tabel hasil migrasi tetapi **lupa `use RefreshDatabase`**. Di lokal uji lulus karena `tiara_test` kebetulan sudah dimigrasi manual; di CI database kosong sehingga seluruh uji gagal `SQLSTATE[42S02] Table 'tiara_test.unit_programs' doesn't exist` (286 gagal). **Hijau lokal itu palsu.** Penyebab ditemukan hanya dengan membaca `gh run view <id> --log-failed`, bukan pesan error terpotong di layar — pesan pertama yang tampak (`ck_redirects_code` tidak ada) menyesatkan. Perbaikan: `uses(RefreshDatabase::class)`. Diverifikasi ulang dari database kosong + `pest --parallel`, lalu CI hijau (373 lulus, 0 skip).
- **T-011** **Pelajaran wajib untuk task berikutnya** (kini tertulis di `CLAUDE.md` §8): (1) jangan menebak — baca log sebenarnya; (2) reproduksi kondisi CI (database kosong) sebelum menyatakan lulus; (3) uji ter-skip atau tanpa asersi bukan lulus; (4) verifikasi keadaan sebenarnya; (5) jujur soal kesalahan sendiri; (6) pantau CI sampai hijau. Uji ber-`RefreshDatabase` tidak akan pernah menangkap lupa `RefreshDatabase` — hanya lingkungan kosong yang bisa.
- **T-011** `SchemaParityTest` membaca DDL `docs/04-DATABASE.md` apa adanya sebagai pembanding — tidak memakai salinan — sehingga perubahan dokumen tanpa migrasi (atau sebaliknya) langsung gagal. Uji dipecah per kolom agar satu selisih menunjuk tepat satu nama kolom.
- **T-011** Uji membandingkan **constraint** FK/CHECK lewat `information_schema.TABLE_CONSTRAINTS`, bukan `SHOW INDEX`: bila kolom FK sudah tercakup index biasa, MariaDB tidak membuat index tersendiri untuk FK sehingga nama `fk_*` memang tidak muncul di daftar index.
- **T-011** Kolom `PRIMARY KEY` diperlakukan NOT NULL walau DDL tidak menulis `NOT NULL` (mis. `id ... AUTO_INCREMENT PRIMARY KEY`), sesuai perilaku MariaDB.
- **T-011** `SchemaParityTest` di-`skip` di SQLite: generated column STORED, `information_schema`, dan CHECK tidak didukung, dan migrasi konten memang melewati fitur itu di driver selain mysql/mariadb. Paritas penuh ditegakkan job MariaDB di CI.
- **T-010** Uji gate dikumpulkan di `tests/Feature/Gate/Phase0GateTest.php` agar syarat 10 §3 dapat dijalankan ulang setiap rilis tanpa menyalin uji T-004/T-007/T-008. Uji memakai API Filament resmi (`getSetUpRequiredMultiFactorAuthenticationUrl()`, `saveAppAuthenticationSecret()`) — tidak ada helper internal yang dikarang.
- **T-010** "Login + MFA" diuji sebagai kondisi pasca-MFA (sesi terautentikasi dengan TOTP terpasang) karena tantangan TOTP memerlukan kode berbasis waktu; verifikasi kode/pemulihan sudah dicakup `MfaRequiredTest`. Alur login interaktif penuh tetap diuji manual di staging (langkah 2 T-010) sebelum engineer menandatangani gate.
- **T-010** Uji gate dijalankan pada SQLite di lokal; paritas skema MariaDB tetap dijaga job PHP CI (service MariaDB 11.8) dan akan ditutup `SchemaParityTest` di T-011.
- **T-010** **Cacat ditemukan saat verifikasi ulang gate.** `AccessSeeder` memanggil `PermissionRegistrar::forgetCachedPermissions()` sebelum baris permission ditulis, lalu `Role::findOrCreate()` mengisi ulang cache kosong itu, sehingga `syncPermissions()` melempar `PermissionDoesNotExist: dashboard.view` pada proses baru. Akibatnya `migrate:fresh --seed` **gagal di MariaDB**, sedangkan Pest tetap hijau karena cache sudah hangat oleh seeder di proses yang sama. Perbaikan: cache dilupakan **setelah** permission ditulis dan sebelum role disinkronkan. Uji regresi `MatrixTest > berhasil pada database kosong dengan cache permission kosong` diuji negatif — gagal tanpa perbaikan, lulus dengan perbaikan.
- **T-010** Pelajaran untuk gate berikutnya: `migrate:fresh --seed` wajib dijalankan pada MariaDB sebagai bagian gate, bukan hanya Pest, karena uji ber-`RefreshDatabase` tidak mereproduksi estado proses seeder yang bersih.
- **T-010** Kriteria "engineer menyetujui" bersifat Manusia: baris gate ditandai **lulus (agent)** dan Fase 1 baru boleh berjalan setelah engineer menandatangani demo staging.

- **T-024 (susulan, permintaan engineer)** Panel admin diberi lapisan tema bergaya TailAdmin tanpa mengganti tema bawaan Filament: `resources/css/filament/admin/theme.css` dimuat lewat `PanelsRenderHook::STYLES_AFTER` (`->renderHook(...)` di `AdminPanelProvider`), bukan lewat `->theme()`/`->viteTheme()`. Alasan: mengganti tema berarti harus mengimpor ulang CSS Filament dan menambah **Tailwind 4** (ADR-006), sedangkan hook hanya menambah satu berkas CSS setelah tema bawaan sehingga Tailwind situs tetap 3.4 dan tidak ada paket baru. Konsekuensi: bila kelak panel butuh token Tailwind 4 penuh (bukan CSS token panel), jalur ADR-006 tetap perlu diambil dan ADR baru dicatat.
- **T-024 (susulan)** Tema admin memakai token panel Filament (`--primary-*`, `--gray-*`) dan variabel lokal `--tiara-*` untuk kanvas/surface/border; mode gelap mengikuti kelas `.dark` di `html.fi` sehingga tidak ada permukaan hitam pekat. Font admin menjadi **Plus Jakarta Sans** (sudah ada di dependensi `@fontsource`, lokal, tanpa CDN) lewat `@font-face` Vite + override `html.fi { --font-family }` karena Filament menulis variabel itu sebagai inline `:root`.
- **T-024 (susulan)** Tidak ada berkas `vendor/`, Resource, Table, Form, Action, maupun view Filament yang diubah:
  gaya hanya memakai kelas publik `.fi-*` (sidebar, topbar, tabel, toolbar, badge, empty state, section, modal, halaman auth). Lebar sidebar diset `->sidebarWidth('17rem')`. Verifikasi: `npm run build` (entry `resources/css/filament/admin/theme.css` → `theme-*.css`, 8,8 kB) dan halaman `/login` panel (Host `admin.tiara.test`) merender 200 dengan `<link>` tema + nonce CSP; PHPStan lolos. Tampilan belum diperiksa secara visual di peramban karena halaman panel butuh login + MFA.

- **T-024 (susulan, pemeriksaan peramban)** Panel diperiksa langsung (login `admin@tiara.test` + TOTP, host `admin.tiara.test`) pada 1440 px dan 390 px, tema terang & gelap. Perbaikan dari temuan: (1) ring input hilang karena `box-shadow` pada `.fi-input-wrp` menimpa ring bawaan Filament — kini hanya `--tw-ring-color` yang diganti; (2) baris tabel 85 px karena padding ganda (`.fi-ta-cell` + `.fi-ta-text`) — padding sel dihapus; (3) kartu/login/modal/dropdown gelap masih memakai gray-900 (palet Stone) sehingga tampak cokelat — permukaannya disamakan ke token `--tiara-surface`; (4) header tabel gelap lebih gelap dari kartu — `--tiara-surface-muted` gelap dinaikkan; (5) sidebar belum bisa dilipat — `->sidebarCollapsibleOnDesktop()` (tombol “Persempit menu” di topbar) dan lebar 18rem; (6) halaman login tanpa jarak tepi di 390 px — `padding-inline` pada `.fi-simple-layout`; (7) empty state tabel diberi ikon/judul/deskripsi lewat API Table (`emptyStateIcon/Heading/Description`) pada Resource Units dan PortalBlocks. Perubahan `stackedOnMobile()` sempat dicoba lalu dibatalkan karena baris menjadi ±515 px di 390 px.
- **T-024 (susulan, data lokal)** Tabel `units` lokal kosong, sehingga `php artisan db:seed --class=UnitSeeder` dijalankan agar tabel bisa diperiksa dengan 6 baris. Tidak ada perubahan skema; data hanya di database pengembangan lokal.
- **T-024 (susulan, temuan terbuka)** `Color::hex('#0D3A2D')` di Filament 5 **bukan** warna pasti: `Color::generatePalette()` hanya mengambil hue lalu memakai chroma/lightness baku per tingkat, sehingga `--primary-600` menjadi teal terang `oklch(0.598 0.169 169.85)` dan tombol primer putih-di-atas-teal hanya ±2:1 (di bawah WCAG AA). Bila engineer ingin warna yayasan benar-benar dipakai, palet harus ditulis eksplisit per tingkat (50–950) di `AdminPanelProvider`, dan ADR/07 §2.3 perlu diperbarui.

- **T-024 (susulan, topbar ala TailAdmin)** Topbar disamakan strukturnya dengan referensi: kotak brand selebar sidebar (`--sidebar-width`) dengan pemisah vertikal, tombol lipat sidebar dan tombol tema berbentuk kotak ber-border (40×40), kolom pencarian 480 px di kiri setelah tombol, aksi pengguna di kanan. Saat sidebar terlipat, kotak brand melepas lebar tetapnya (`:has(.fi-sidebar:not(.fi-sidebar-open))`) agar pemisah tidak menggantung. Avatar pengguna menjadi 40 px `rounded-xl`.
- **T-024 (susulan, toggle tema)** `resources/views/filament/admin/topbar-tools.blade.php` menambahkan satu tombol tema di topbar lewat `PanelsRenderHook::GLOBAL_SEARCH_AFTER`. Tombol menulis `filament:theme:mode` (kunci yang sama dengan theme switcher Filament), men-toggle kelas `dark` pada `<html>`, lalu memancarkan `theme-changed` yang memang didengarkan bundel Filament (`filament/dist/index.js`). Tidak ada view vendor yang diubah; theme switcher bawaan di menu pengguna tetap ada.
- **T-024 (susulan, yang belum ada di topbar)** Lonceng notifikasi tidak ditambahkan karena panel belum mengaktifkan database notifications (tidak ada komponen yang boleh dipanggil). Nama pengguna + chevron di samping avatar juga tidak bisa ditambahkan lewat CSS karena trigger `x-filament-panels::user-menu` hanya merender avatar; perlu override view bila engineer menghendaki.
- **T-024 (susulan, halaman profil/form/tabel)** Mengacu pada halaman referensi `form-elements`, `profile`, `basic-tables`, `products-list`: (1) profil kini memakai layout panel penuh (`->profile(isSimple: false)`) dengan label di atas field, kartu form dua kolom, dan aksi di baris terpisah — sebelumnya kartu terpusat tanpa sidebar; (2) border field memakai token baru `--tiara-border-strong` (#d0d5dd / #364358) dan radius field 10 px; (3) header section 16 px semibold dengan padding 20/24 px; (4) toolbar tabel: pencarian 22 rem di kiri, tombol filter/kolom berbentuk kotak ber-border di kanan, badge angka filter disembunyikan karena menumpuk ikon (status filter aktif tetap terlihat dari chip filter), serta thumbnail kolom gambar diberi radius.
- **T-024 (belum bisa disamakan)** Referensi `basic-tables`/`products-list` memakai kolom centang untuk pilih baris dan paginasi bernomor halaman; panel ini belum punya bulk action dan Filament tidak menyediakan paginasi bernomor, jadi keduanya tidak ditambahkan (bukan diakali dengan CSS). Kolom gambar/badge produk juga belum ada di tabel panel sehingga hanya gaya dasarnya yang disiapkan.
- **T-024 (susulan, breadcrumb/tombol/tab)** Mengacu `breadcrumb`, `buttons`, `tabs`: (1) remah roti dipindah ke kanan judul dalam satu baris (≥ 40 rem) dengan ukuran 14 px, urutan DOM tetap sehingga pembaca layar tidak terpengaruh (hanya `order` CSS); di bawah 40 rem tetap bertumpuk seperti bawaan; (2) tombol ukuran `md` menjadi 40 px dengan padding horizontal 1 rem; (3) tab memakai gaya pill referensi — strip abu `--tiara-surface-muted` ber-radius 12 px, tab aktif putih ber-border + bayangan tipis, teks tab nonaktif muted.
- **T-024 (temuan terbuka, warna primer)** Tombol solid primer tetap memakai `--primary-600` hasil palet otomatis dari `Color::hex('#0D3A2D')`, yaitu teal terang (oklch 0.598) dengan teks putih ≈ 2,4:1 — belum AA. Memperbaikinya berarti mendefinisikan palet 50–950 eksplisit di `AdminPanelProvider` (didukung: `ColorManager::getColors()` menerima array shade), yang mengubah seluruh warna primer panel, jadi menunggu keputusan engineer.
- **T-024 (susulan, ikon lipat sidebar)** Tombol lipat/perluas sidebar memakai ikon menu `Heroicon::OutlinedBars3CenterLeft` (`o-bars-3-center-left`, tiga garis dengan garis tengah lebih pendek rata kiri) melalui `->icons([PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON, ::SIDEBAR_COLLAPSE_BUTTON_RTL, ::SIDEBAR_EXPAND_BUTTON, ::SIDEBAR_EXPAND_BUTTON_RTL, ::TOPBAR_OPEN_SIDEBAR_BUTTON])` di `AdminPanelProvider`; alias inilah yang dipakai view vendor, jadi tidak ada view yang ditimpa. Ikon sama dipakai saat sidebar terbuka maupun terlipat, seperti referensi. Tombol tutup drawer mobile tetap `x-mark` karena menutup panel overlay.
- **T-024 (susulan, toolbar tabel 390 px)** Toolbar tabel membungkus di bawah 48 rem (`flex-wrap`, pencarian `flex: 1 1 8rem`, `max-width` dilepas, `min-width: 0`) supaya tombol filter/toggle kolom tidak meluber keluar kartu — terlihat pada `/portal-blocks` 390 px.

## 7. Komunikasi

| Agenda | Frekuensi | Peserta |
|---|---|---|
| Demo progres staging | Mingguan (Jumat) | Engineer, humas |
| Review pertanyaan terbuka | Mingguan | Engineer, perwakilan yayasan |
| Laporan gate | Tiap akhir fase | Engineer → yayasan |
