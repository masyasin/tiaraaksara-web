# 03 — Arsitektur, Tech Stack & Deployment

## 1. Ringkasan

Satu aplikasi **Laravel 13 (PHP 8.5)** di **shared hosting cPanel** dengan dua wajah:

1. **Situs publik** (domain utama; tiap jenjang punya alamat path sendiri, ADR-009): Laravel menyiapkan data konten terbit, Blade menulis HTML awal berisi meta SEO + data JSON, **React 19** (komponen prototipe v5.1) merender halaman. Respons HTML **di-cache penuh** dan dibuang saat ada konten terbit (BR-010).
2. **Admin CMS** (`admin.`): **Filament 5** (Livewire 4) untuk seluruh pengelolaan konten, persetujuan, pengguna, dan pengaturan.

Data di **MariaDB**. Tugas latar (antrean email, berita terjadwal, backup, integritas, retensi) lewat **cron `schedule:run`** dengan driver antrean `database`. Tanpa Redis, Docker, Node di server, atau proses yang berjalan terus. Pendaftaran siswa ditangani **aplikasi SPMB terpisah**; situs hanya mengarahkan (FR-011).

## 2. C4 — Context

```mermaid
flowchart LR
  OT(["Orang tua / calon santri"])
  AD(["Humas, admin unit, editor"])
  SYS["TIARA-WEB<br/>(Laravel 13 + Filament 5, shared hosting cPanel)"]
  SPMB["Aplikasi SPMB terpisah"]
  SMTP["SMTP email domain sekolah"]
  WA["WhatsApp (tautan wa.me)"]
  WP["WordPress lama<br/>(impor sekali)"]
  OFF["Penyimpanan backup<br/>di luar hosting"]
  UP["Uptime monitor Sintech"]

  OT -->|"HTTPS: baca situs"| SYS
  OT -->|"klik Daftar (302 via /daftar)"| SPMB
  OT -.->|"klik tombol"| WA
  AD -->|"HTTPS: admin.tiaraaksara.sch.id"| SYS
  SYS -->|"reset password, OTP, alert"| SMTP
  SYS -->|"REST API (T-031)"| WP
  SYS -->|"backup terenkripsi"| OFF
  UP -->|"cek /up tiap 1 menit"| SYS
```

## 3. C4 — Container

```mermaid
flowchart TB
  subgraph Host["Shared hosting cPanel"]
    AP["Apache + PHP 8.5 (PHP-FPM/LSAPI)<br/>document root = tiara/public"]
    subgraph App["Aplikasi Laravel 13"]
      RT["Router per domain"]
      SITE["Modul Site<br/>controller + cache halaman"]
      FIL["Panel Filament 5<br/>Resources, Pages, Widgets"]
      DOM["Modul domain<br/>Content, Media, Access, Audit, Ops"]
    end
    DB[("MariaDB ≥ 10.11 LTS")]
    FS[/"storage/app<br/>media publik WebP, cache, backup sementara"/]
    CR["cron tiap menit<br/>php artisan schedule:run"]
  end
  BR(["Browser: React 19 bundle site"])
  AP --> RT
  RT --> SITE
  RT --> FIL
  SITE --> DOM
  FIL --> DOM
  DOM --> DB
  DOM --> FS
  CR -->|"antrean, terbit terjadwal, backup, integritas, retensi"| DOM
  SITE -->|"HTML + JSON halaman"| BR
```

## 4. Tech Stack & Versi

Versi mayor dikunci di `composer.json`/`package.json`; versi persis di lock file. **Kompatibilitas setiap paket dengan PHP 8.5 + Laravel 13 diverifikasi di T-002** sebelum kode fitur; paket yang gagal diganti dan dicatat di log keputusan (12 §2). Versi "terbaru" di bawah adalah per 25 Nov 2026.

| Lapisan | Pilihan & versi | Alasan | Catatan |
|---|---|---|---|
| Runtime | **PHP 8.5** | Ditetapkan klien; tersedia di EasyApache 4 (`ea-php85`) | Minimum yang diterima bila hosting belum siap: 8.4 (syarat `spatie/laravel-backup` 10) |
| Framework | **Laravel 13.x** | Mendukung PHP 8.3–8.5; bug fix sampai Q3 2027, security sampai Q1 2028 | Laravel 12 berhenti security Feb 2027 → tidak dipakai |
| Admin | **Filament 5.x** (5.12 per 21 Nov 2026) + **Livewire 4** | Admin CMS, auth, MFA bawaan, tabel/form, dark mode, Bahasa Indonesia | Syarat Filament 5: PHP 8.2+, Laravel 11.28+; Tailwind 4.1+ hanya untuk tema kustom (ADR-006) |
| Hak akses | **spatie/laravel-permission 8.x** + Policy + scope unit sendiri | Standar Sintech `modul.aksi` | Filament Shield tidak dipakai (ADR-003) |
| Media | **spatie/laravel-medialibrary 11.x** + **filament/spatie-laravel-media-library-plugin 5.x** | Koleksi per model, konversi WebP responsif, custom property alt | Driver gambar GD (Imagick bila ada) |
| Sanitasi HTML | **symfony/html-sanitizer** (versi mengikuti komponen Symfony di Laravel 13) | Konten rich editor berita sebelum dirender | Alternatif: `mews/purifier` |
| Backup | **spatie/laravel-backup 10.x** (butuh PHP 8.4+) | Arsip terenkripsi via scheduler | Backup cPanel tetap aktif sebagai lapis kedua |
| Situs publik | **React 19 + TypeScript 5 strict + Vite** (versi mengikuti `laravel-vite-plugin` Laravel 13) | Ditetapkan klien; prototipe v5.1 | Entry Vite `site` |
| Styling situs | **Tailwind CSS 3.4** (`darkMode: 'class'`) | Ditetapkan klien; prototipe memakai v3 | Hanya untuk bundle situs (ADR-006) |
| Komponen situs | **shadcn/ui Accordion (Radix)** + **lucide-react** | Ditetapkan klien | Komponen lain dari prototipe |
| Animasi | **motion 15** (`motion/react`) + CSS (ADR-007) | Diminta engineer; `m` + `LazyMotion` menjaga muatan awal kecil | GSAP atau pustaka kedua hanya lewat ADR baru |
| Font | **@fontsource** (self-host): situs & admin Plus Jakarta Sans; Amiri untuk teks Arab | Tanpa request pihak ketiga | Admin: font lokal lewat konfigurasi font Filament (verifikasi T-002) |
| DB | **MariaDB ≥ 10.11 LTS** (10.11 / 11.4 / 11.8), InnoDB, `utf8mb4_unicode_ci` | Ditetapkan klien | MariaDB 10.6 sudah lewat akhir dukungan → minta upgrade hosting |
| Queue/Cache/Session | Driver **database** (cache halaman: **file**) | Tanpa Redis di shared hosting | Pindah ke Redis bila ke VPS (§8.4) |
| Test | **Pest 4** · **Larastan 3** · **Pint** · Vitest · Playwright · axe-core | Standar mutu | — |

## 5. Resolusi Domain & Alamat Jenjang

```mermaid
flowchart TD
  R(["Request"]) --> H{"Host"}
  H -->|"tiaraaksara.sch.id"| S{"Segmen pertama path alamat jenjang?"}
  H -->|"www atau subdomain lain"| W["301 → apex"]
  H -->|"admin.tiaraaksara.sch.id"| AD["Panel Filament"]
  H -->|"host lain"| D["Ditolak TrustHosts"]
  S -->|Tidak| P["Situs: portal"]
  S -->|Ya| U{"Unit aktif?"}
  U -->|Ya| UN["Situs: unit"]
  U -->|Tidak| X["301 → portal"]
  P & UN --> RD{"Path ada di redirects?"}
  RD -->|Ya| R301["301 ke tujuan"]
  RD -->|Tidak| PG["Halaman dari cache / render"]
```

| Jenjang (`slug` di database) | Alamat |
|---|---|
| `tkq` | `/tkq` |
| `tkit` | `/tk` |
| `sdit` | `/sd` |
| `smpit` | `/smp` |
| `smkit` | `/smk` |
| `pesantren` | `/daarel-allaamah` |

- Alamat jenjang didefinisikan sekali di `config('tiara.units.{slug}.path')`; `SiteContext::pathFor()` dan `slugForPath()` satu-satunya penerjemah. `slug` di database, izin, `UnitScope`, dan parameter `/daftar?unit=` tidak berubah.
- Subdomain jenjang lama dialihkan 301: `/` → `/{alamat}`, `/berita…` → `/{alamat}/berita…`, path lain apa adanya.
- Rute situs: `Route::domain()` berbasis `config('tiara.domain')` (env `TIARA_DOMAIN`) agar staging (`*.tiara.staging.sintechabadi.com`) & produksi memakai kode yang sama.
- Panel Filament: `->domain('admin.'.config('tiara.domain'))->path('')`.
- Cookie sesi **host-only** (`SESSION_DOMAIN=null`): sesi admin tidak terkirim ke subdomain publik.

## 6. Komponen

```text
app/
├── Domain/
│   ├── Content/   Models (Unit, ContentBlock, Faq, Facility, Testimonial, Post, ContentRevision, SiteSetting, Redirect),
│   │              Actions (SubmitRevision, ApproveRevision, RejectRevision, RollbackRevision, PublishScheduledPosts),
│   │              Services (PageDataService, SpmbLinkBuilder, PageCache, PreviewTokenService, WordpressImporter)
│   ├── Access/    Models (User), Enums (Permission, Role), Scopes (UnitScope), Policies/*
│   ├── Audit/     Models (AuditLog), Services (Audit), Listeners
│   └── Ops/       Commands (IntegrityCheck, BuildManifest, Retention), Health
├── Filament/
│   ├── Resources/ (Units, PortalBlocks, Faqs, Facilities, Testimonials, Posts, Redirects, Users, AuditLogs, Revisions)
│   ├── Pages/     (Dashboard, SiteSettings, SpmbSettings, RoleMatrix, MySessions)
│   └── Widgets/   (PendingRevisions, SpmbClicksChart, BackupStatus, LatestPosts)
├── Http/Controllers/Site/ (PortalController, UnitController, NewsController, SpmbRedirectController, SitemapController, PreviewController)
└── Http/Middleware/ (ResolveSiteContext, HandleRedirects, CachePublicPage, SecurityHeaders, AssignRequestId)
resources/
├── views/site.blade.php · views/errors/*
├── js/site/ (main.tsx, pages/, components/, motion/, lib/) · css/site.css · css/tokens.css
```

Aturan: Resource/Controller tipis → Action/Service → Model. Logika persetujuan hanya di `Content/Actions`, dipakai oleh Filament dan uji.

## 7. Architecture Decision Records

### ADR-001 — Laravel 13 + Filament 5 di shared hosting
- **Konteks:** produksi shared hosting cPanel (tanpa root/proses berjalan terus). SPMB dipindah ke aplikasi terpisah, sehingga situs ini = konten + admin CMS. Klien menetapkan PHP 8.5, MariaDB, Filament terbaru.
- **Opsi:** (a) Go — tidak jalan di shared hosting; (b) CodeIgniter 4 + admin buatan sendiri — ringan, tetapi auth/MFA/tabel/form dibangun manual (±+40 jam); (c) Laravel + admin React buatan sendiri; (d) **Laravel 13 + Filament 5**.
- **Keputusan:** (d).
- **Alasan:** admin CMS, MFA, dark mode, tabel/form tersedia; jalan di shared hosting (Livewire = request HTTP biasa); waktu pengembangan terkecil.
- **Konsekuensi:** admin memakai Livewire/PHP, situs publik memakai React (dua cara membuat UI); ketergantungan pada siklus rilis Filament (5.x mengikuti Livewire 4). Keamanan: CSP admin bergantung mode CSP-safe Livewire (SEC-002).

### ADR-002 — Rendering situs publik tanpa SSR dan tanpa Inertia
- **Konteks:** SSR butuh Node berjalan terus. Antar-unit berada di host berbeda sehingga navigasi SPA lintas halaman tidak bermanfaat besar.
- **Keputusan:** setiap halaman publik = `resources/views/site.blade.php` berisi meta SEO, JSON-LD, `<noscript>` ringkasan, dan data halaman di `<script type="application/json" id="page-data" nonce>`; React me-mount komponen halaman sesuai `page` di data itu. Respons disimpan utuh di cache file (`CachePublicPage`).
- **Alasan:** pratinjau tautan WhatsApp/Facebook & crawler membaca meta dari HTML; tanpa paket jembatan tambahan; TTFB cache sangat rendah.
- **Konsekuensi:** isi halaman dirender JS → mitigasi `<noscript>` + evaluasi Search Console minggu ke-4; opsi prerender statis di Rilis 2.

### ADR-003 — Permission Spatie + scope unit, tanpa Filament Shield
- **Konteks:** standar Sintech `modul.aksi` dan scope terpisah; matriks role tetap (4 role).
- **Keputusan:** permission didefinisikan di enum & seeder (06 §3–4), Filament otomatis memakai Policy Laravel; scope lewat `users.all_units` + `user_units` + `UnitScope` pada query Resource.
- **Alasan:** satu sumber kebenaran, tanpa format nama permission bawaan plugin, satu dependency lebih sedikit.
- **Konsekuensi:** tidak ada UI edit matriks bebas; halaman "Peran & hak akses" menampilkan matriks (read-only) — perubahan lewat seeder + review.

### ADR-004 — Motion CSS sebagai default (digantikan ADR-007)
- **Keputusan:** animasi situs memakai CSS + IntersectionObserver dari prototipe v5.1. Library animasi hanya lewat ADR baru, maksimal satu, dimuat lazy.

### ADR-005 — Model persetujuan: konten terbit di tabel, perubahan non-penerbit sebagai revisi
- **Konteks:** Filament menyimpan form langsung ke model; editor tidak boleh mengubah situs langsung.
- **Keputusan:** tabel konten selalu berisi versi **terbit**. Pengguna dengan `content.publish` menyimpan langsung (tercatat sebagai revisi `approved`). Pengguna tanpa itu: aksi simpan membuat `content_revisions` berstatus `submitted` berisi snapshot JSON form; peninjau menyetujui → snapshot diterapkan dalam transaksi. Item baru dari editor dibuat berstatus `draft` (tidak tampil) sampai disetujui.
- **Alasan:** situs publik cukup membaca tabel konten (sederhana, cepat, mudah di-cache); revisi sekaligus menjadi riwayat & rollback.
- **Konsekuensi:** relasi (fasilitas↔unit, foto) ikut di snapshot; foto yang diunggah editor disimpan di koleksi `pending` sampai disetujui. Konflik: revisi menyimpan `base_lock_version`; persetujuan ditolak bila konten sudah berubah (BR-006).

### ADR-006 — Tailwind: situs 3.4, admin tema bawaan Filament
- **Konteks:** klien menetapkan Tailwind 3; Filament 5 memakai Tailwind 4.1+ untuk tema kustom.
- **Keputusan:** bundle situs memakai Tailwind 3.4. Admin memakai tema bawaan Filament dengan warna yayasan diatur lewat `->colors()` (PHP), tanpa tema kustom pada Rilis 1.0.
- **Konsekuensi:** tidak ada dua versi Tailwind dalam satu build. Bila kelak admin butuh tema kustom: pipeline Vite terpisah dengan Tailwind 4 khusus admin, atau migrasi situs ke Tailwind 4 (ADR baru). Diverifikasi di T-002 bahwa panel berjalan tanpa Tailwind di build aplikasi.

### ADR-007 — Pustaka animasi `motion`
- **Konteks:** engineer meminta situs terasa hidup dan menunjuk Framer Motion (25 Des 2026). Pustaka itu kini bernama `motion` (MIT).
- **Keputusan:** dipakai untuk kemunculan berurutan saat digulir dan sorotan kartu. `m` + `LazyMotion`, fitur `domAnimation` dimuat belakangan; `domMax` tidak dipakai. `MotionConfig reducedMotion="user"` dengan nonce CSP.
- **Tetap CSS:** hero (harus terlihat tanpa menunggu pustaka), pita, bilah progres.
- **Konsekuensi:** bila berkas fitur gagal dimuat, `<html>` diberi kelas `motion-off` yang memaksa isi terlihat. Anggaran JavaScript tetap ≤ 160 KB gzip (NFR-003).

### ADR-008 — Situs bisa dipasang (PWA), service worker tulisan tangan
- **Diubah ADR-009:** satu PWA untuk seluruh situs publik, bukan satu per jenjang.
- **Konteks:** engineer meminta situs responsif dan berfitur PWA (25 Des 2026). Hosting cPanel: tanpa Node di server, tanpa paket di luar §4.
- **Keputusan:** `public/sw.js` ditulis tangan. Manifest dan halaman luring dilayani Laravel per host, jadi tiap jenjang dipasang dengan nama dan warnanya sendiri; host admin tidak bisa dipasang. Halaman: jaringan dulu (maks. 20 salinan), lalu `/luring`. Aset `/build/assets/`: cache dulu (80). Foto `/storage/`: cache lalu perbarui di latar (60). Tidak disentuh: `/daftar`, `/pratinjau/*`, `/csp-report`, selain GET, origin lain, respons `no-store`. Tanpa notifikasi dorong.
- **Konsekuensi:** pengunjung luring bisa melihat harga atau status SPMB lama pada salinan halaman; begitu tersambung, jaringan selalu menang. Aturan cache berubah → naikkan `VERSION` di `sw.js`. Service worker hanya berjalan di HTTPS.
- **Mematikan:** rilis `sw.js` yang memanggil `self.registration.unregister()` dan menghapus cache `tiara-*`. Jangan sekadar menghapus berkasnya.

### ADR-009 — Jenjang beralamat path di domain utama, bukan subdomain
- **Konteks:** engineer mengonfirmasi ke pihak yayasan (26 Des 2026) bahwa `tiaraaksara.sch.id/sd` lebih sederhana untuk dibagikan dan lebih baik untuk SEO daripada `sdit.tiaraaksara.sch.id`.
- **Keputusan:** semua halaman publik berada di domain utama; alamat jenjang adalah segmen pertama path (§5). Subdomain jenjang lama hanya mengalihkan 301. Admin tetap di `admin.`.
- **Alasan:** satu domain mengumpulkan sinyal pencarian, satu sertifikat dan satu konfigurasi hosting, pengunjung tidak berpindah origin antar jenjang.
- **Konsekuensi:** satu PWA, satu manifest, satu halaman luring, satu `sitemap.xml` dan `robots.txt` untuk seluruh situs (mengubah ADR-008: jenjang tidak lagi dipasang sendiri-sendiri). Penyimpanan peramban dan service worker dipakai bersama seluruh halaman publik. Alamat jenjang menjadi kata terpakai: halaman baru di domain utama tidak boleh memakai `tkq`, `tk`, `sd`, `smp`, `smk`, atau `daarel-allaamah`.

## 8. Deployment di Shared Hosting cPanel

### 8.1 Prasyarat Hosting (diverifikasi di T-001)

| Item | Minimum |
|---|---|
| PHP | 8.5 dengan ekstensi: bcmath, ctype, curl, dom, exif, fileinfo, gd (WebP), intl, mbstring, openssl, pdo_mysql, sodium, tokenizer, xml, zip |
| `memory_limit` / `max_execution_time` | ≥ 256M / ≥ 60 detik |
| Database | MariaDB ≥ 10.11; 1 database, 2 user (migrasi & runtime) |
| Akses | SSH (jailshell), Cron Jobs, MultiPHP INI Editor |
| Disk | ≥ 5 GB |
| Domain | Kelola subdomain `www` & `admin` serta AutoSSL di cPanel |
| Email | Akun `noreply@tiaraaksara.sch.id` (SMTP) dengan SPF/DKIM/DMARC |

### 8.2 Tata Letak Berkas

```text
/home/<user>/
├── tiara/                      # aplikasi (di luar web root)
│   ├── app/ bootstrap/ config/ database/ resources/ routes/ storage/ vendor/
│   ├── .env                    # chmod 600
│   └── public/                 # document root semua host
│       ├── build/              # aset Vite situs (dari CI)
│       ├── css/filament/ js/filament/ fonts/filament/   # hasil filament:assets
│       ├── storage -> ../storage/app/public
│       └── .htaccess
└── public_html/                # dikosongkan (redirect ke apex)
```

cPanel → Domains: apex, `www`, dan `admin` **diarahkan ke `/home/<user>/tiara/public`**; AutoSSL untuk 3 nama. Subdomain jenjang lama (ADR-009) hanya perlu dibuat bila alamatnya pernah disebarkan: arahkan ke folder yang sama, aplikasi yang mengalihkannya.

### 8.3 Cron & Jadwal

```text
* * * * * /usr/local/bin/ea-php85 /home/<user>/tiara/artisan schedule:run >> /dev/null 2>&1
```

(path biner PHP 8.5 dicek di T-001; nama bisa berbeda per hosting)

| Jadwal | Perintah | Tujuan |
|---|---|---|
| Tiap menit | `queue:work --stop-when-empty --max-time=50 --tries=3` (withoutOverlapping) | Email OTP/reset/alert, konversi media berat |
| Tiap 5 menit | `tiara:publish-scheduled` | Berita terjadwal (BR-009) |
| Tiap 15 menit | `tiara:integrity-check` | Integritas file (FR-033) |
| Harian 01.00 WIB | `tiara:retention` | Retensi (BR-013) |
| Harian 02.00 WIB | `tiara:backup` (membungkus `backup:run` lalu `backup:clean`; menolak arsip tanpa sandi, teraudit) | Backup (FR-032) |
| Harian 03.00 WIB | `queue:prune-failed --hours=720`, `auth:clear-resets`, `media-library:clean --force` | Kebersihan |
| Harian 06.00 WIB | `backup:monitor` | Alert bila arsip basi atau tujuan tak terjangkau |

`media-library:clean` menghapus setiap folder di disk publik yang tidak dimiliki record media. Semua berkas unggahan wajib masuk lewat media library.

### 8.4 Alur Deploy

```mermaid
flowchart LR
  T(["Tag vX.Y.Z"]) --> CI["CI hijau: test, stan, audit"]
  CI --> B["Build: composer install --no-dev -o<br/>npm ci && npm run build<br/>php artisan filament:assets"]
  B --> A["Artefak + manifest hash"]
  A --> S["Staging Hetzner + smoke test"]
  S --> G{"Disetujui engineer?"}
  G -->|Tidak| F(["Perbaiki"])
  G -->|Ya| D["Produksi: artisan down --secret<br/>rsync SSH (fallback lftp FTPS)"]
  D --> M["migrate --force · storage:link · optimize · filament:optimize"]
  M --> U["artisan up · tiara:clear-page-cache · smoke /up"]
  U --> OK(["Selesai"])
  M -->|Gagal| RB["Pulihkan rilis sebelumnya<br/>+ restore DB bila perlu"]
```

`storage:link` wajib: foto situs publik dilayani dari `/storage/...`. Tanpa tautan itu permintaan jatuh ke rute disk privat Laravel dan dijawab 403.

Migrasi wajib *backward-compatible* satu versi. Pindah ke VPS kelak: ubah driver queue/cache/session ke Redis + Supervisor, tanpa ubah kode.

## 9. Struktur Repository

```text
tiara-web/
├── CLAUDE.md · AGENTS.md · Implementasi_Plan.md · TASKS.md
├── docs/ (00–12) · prototype/ (v5.1, read-only)
├── app/ (lihat §6) · bootstrap/ · config/ (tiara.php, filament.php, permission.php, media-library.php, backup.php)
├── database/ (migrations, seeders, seeders/data/prototype.json, seeders/data/photos/)
├── resources/ (views, js/site, css, lang/id)
├── routes/ (site.php, console.php, web.php)
├── tests/ (Feature, Unit, Authorization, Filament) · e2e/ (Playwright)
├── deploy/ (INSTALL-cPanel.md, htaccess/, runbook/, scripts/)
└── .github/workflows/ (ci.yml, deploy.yml)
```
