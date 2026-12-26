# 05 — Kontrak Rute Publik & Struktur Admin Filament

## 1. Konvensi

| Aspek | Ketentuan |
|---|---|
| Nama rute | `site.*` (publik); rute Filament mengikuti penamaan Filament (`filament.admin.*`) |
| ID di URL admin | `public_id` untuk `users` & `posts`; lainnya ID numerik dengan Policy + `UnitScope` (data di luar scope → 404, SEC-011) |
| Validasi | Aturan validasi pada komponen form Filament **dan** pada Action domain (sumber kebenaran: Action) |
| CSRF | Bawaan Laravel/Livewire; tanpa pengecualian kecuali `POST /csp-report` (tanpa sesi, rate limit) |
| Waktu | Disimpan UTC, ditampilkan WIB (`->timezone('Asia/Jakarta')` di kolom/field) |
| Bahasa | Locale `id` untuk Laravel & Filament |
| Request ID | Header `X-Request-Id` (ULID) di semua respons |

## 2. Rute Publik (domain utama)

`{jenjang}` = alamat jenjang (`tkq`, `tk`, `sd`, `smp`, `smk`, `daarel-allaamah`; 03 §5, ADR-009). Subdomain jenjang lama dialihkan 301 ke alamat ini.

| Method | Path | Nama | Halaman React (`page`) | Data utama | FR |
|---|---|---|---|---|---|
| GET | `/` | `site.home` | `Portal` | `site` (§2.1) dan `units` | FR-002 |
| GET | `/{jenjang}` | `unit.home` | `UnitPage` | `site`, `units`, dan `page.view = 'unit'` (sambutan kepala, visi, misi, profil lulusan, mata pelajaran, ekstrakurikuler, guru, prestasi, galeri) | FR-003 |
| GET | `/profil` · `/kurikulum` · `/ambulans` (apex saja) | `site.profile` · `site.curriculum` · `site.ambulance` | `ContentPage` | `page.view = 'profile'` (profil, dengan `staff[]`) atau `'text'`: `title`, `lead`, `html`, `image` | — |
| GET | `/halaman/{slug}` (apex saja) | `site.pages.show` | `ContentPage` | `page.view = 'text'`; `profil`, `kurikulum`, `ambulans` dialihkan 301 ke alamat pendeknya | — |
| GET | `/fasilitas` · `/fasilitas/{slug}` (apex saja) | `site.facilities` · `site.facilities.show` | `ContentPage` | `'facilities'`: `items[]` · `'facility'`: satu fasilitas + `gallery[]` | — |
| GET | `/prestasi` (apex saja) | `site.achievements` | `ContentPage` | `'achievements'`: `items[]` | — |
| GET | `/galeri` · `/galeri/{slug}` (apex saja) | `site.albums` · `site.albums.show` | `ContentPage` | `'albums'`: `items[]` dengan `cover`, `count` · `'album'`: `photos[]` | — |
| GET | `/agenda` (apex saja) | `site.events` | `ContentPage` | `'events'`: `upcoming[]`, `past[]` (maks. 50) | — |
| GET | `/unduhan` (apex saja) | `site.downloads` | `ContentPage` | `'downloads'`: `items[]` | — |
| GET | `/berita` · `/{jenjang}/berita` | `site.news.index` · `unit.news.index` | `NewsIndex` | `posts[]`, `meta`, `filter.unit` | FR-004 |
| GET | `/berita/halaman/{n}` · `/{jenjang}/berita/halaman/{n}` | `site.news.page` · `unit.news.page` | `NewsIndex` | sama; `halaman/1` dialihkan 301 ke alamat tanpa nomor | FR-004 |
| GET | `/berita/unit/{jenjang}[/halaman/{n}]` (apex saja) | `site.news.unit` · `site.news.unit.page` | `NewsIndex` | disaring per jenjang | FR-004 |
| GET | `/berita/{slug}` · `/{jenjang}/berita/{slug}` | `site.news.show` · `unit.news.show` | `NewsShow` | `post` (HTML tersanitasi), `related[3]`, `latest[5]` (tanpa berita ini dan `related`); canonical ke domain utama | FR-004 |
| GET | `/privasi` | `site.privacy` | Blade | teks pengaturan sebagai Markdown; HTML mentah dibuang, tautan tidak aman ditolak | FR-009 |
| GET | `/spmb` (apex saja) | `site.spmb` | `SpmbPage` (dipilih dari alamat) | data halaman yang sama dengan beranda portal; hanya informasi, tanpa formulir | FR-011 |
| GET | `/daftar` | `site.daftar` | — (302) | — | FR-011 |
| GET | `/pratinjau/{token}` | `site.preview` | sesuai entitas | data situs seandainya revisi disetujui (`preview: true`; diterapkan dalam transaksi lalu di-rollback); `X-Robots-Tag: noindex`, tanpa cache | FR-023 |
| GET | `/sitemap.xml` | `site.sitemap` | XML | — | FR-006 |
| GET | `/robots.txt` | `site.robots` | teks | — | FR-006 |
| GET | `/manifest.webmanifest` | `site.manifest` | JSON (`application/manifest+json`) | nama dan warna yayasan | ADR-008, ADR-009 |
| GET | `/luring` | `site.offline` | Blade berdiri sendiri, `noindex` | alamat, telepon, WhatsApp dari pengaturan | ADR-008 |
| GET | `/up` | — | teks | Health check bawaan + cek DB | FR-034 |
| POST | `/csp-report` | `site.csp-report` | — | Laporan CSP (204) | SEC-023 |

### 2.1 Data Bersama Setiap Halaman

```ts
type SiteShared = {
  page: 'Portal' | 'Unit' | 'NewsIndex' | 'NewsShow' | 'Privacy' | 'Error';
  site: { context: 'portal' | 'unit'; unitSlug: string | null; domain: string };
  units: Array<{ slug: string; shortName: string; name: string; ageLabel: string; theme: Theme; url: string;
                 modelImage: ResponsiveImage | null }>;
  contact: { phone: string; whatsapp: string; email: string; address: string; mapsUrl: string;
             socials: Record<string, string>; appUrl: string; appIosUrl: string;   // Google Play, App Store
             ambulance: { enabled: boolean; phone: string; phoneLabel: string; text: string } };
  spmb: { global: SpmbState; units: Record<string, SpmbState> };
};
type SpmbState = { status: 'open' | 'soon' | 'closed'; periodLabel: string | null; href: string }; // href = /daftar?unit=…
type ResponsiveImage = { src: string; srcset: string; width: number; height: number; alt: string; lqip: string | null };
```

Data halaman publik juga memuat `heroSlides[]` (dengan `image`, `imageMobile`, dan `link`), `programs[]`, `facilities[]`, `news[]` (9 terbaru; `unit: null` = berita yayasan; di halaman jenjang hanya berita unit itu), `spmbSteps[]`, serta `images`, `whatsapp`, dan `whatsappLabel` per unit (kosong = nomor di `contact`); tiap foto berupa `ResponsiveImage | null` dari media library.

Isi yang dapat disunting admin (rancangan portal dinamis §5): `sections` (judul, paragraf, foto, `hidden` per kunci seksi; juga `units[].sections`), `ribbon[]`, `curriculum[]`, `videos[]`, `partners` (`ptn`, `industri`, `strategis`), `leaders[]`, `chairman`, `sambutanPhotos[0..2]` (foto tambahan seksi "Tentang"), `achievements[3]`, `gallery[8]`, `events[3]`, `downloads[]`, `pages[]` (slug dan judul halaman terbit), dan `nav` (`profil`, `fasilitas`, `galeri`: menu yang tujuannya berisi).

Halaman selain beranda dan berita menambah `page` (bentuknya di tabel §2, tipe `SubPage` di `resources/js/site/types/page-data.ts`). Alamat halaman domain utama yang berisi konten masuk sitemap; meta dan canonical halaman teks mengikuti judul, lead, sampul, dan isian SEO halaman itu.

Halaman berita menambah `newsPage`: daftar `{ view: 'index', posts, meta: { page, lastPage, total }, filter: { unit } }` atau detail `{ view: 'show', post, related, latest }`. Paginasi dan saringan berupa segmen alamat karena kunci cache halaman mengabaikan query string.

Data dikirim di `<script type="application/json" id="page-data" nonce="…">` (ADR-002). Seluruh string sudah di-escape oleh `Js::from()`/`json_encode` dengan `JSON_HEX_TAG`.

### 2.2 GET `/daftar` — Pengalihan ke Aplikasi SPMB (BR-001)

| Parameter | Aturan |
|---|---|
| `unit` | opsional; slug unit aktif, selain itu diabaikan (→ `semua`) |
| `src` | opsional; ∈ `nav|hero|panel|unit-card|footer|other`, default `other` |
| `utm_source`, `utm_medium`, `utm_campaign` | opsional; diteruskan bila cocok `^[A-Za-z0-9_\-]{1,60}$` |

Proses: catat klik (upsert `spmb_clicks`, di-skip untuk user agent bot umum) → bangun URL dengan `SpmbLinkBuilder` → `302 Location` + `Cache-Control: no-store`. Bila status unit `closed` dan pengaturan `spmb.closed_behavior = whatsapp`, alihkan ke `wa.me` panitia unit dengan pesan templat. Host tujuan wajib ada di allowlist `spmb.allowed_hosts` (SEC-012). Rate limit `spmb-redirect` 60/menit/IP (tetap mengalihkan saat terlampaui, hanya tidak mencatat).

### 2.3 Cache Halaman

Middleware `CachePublicPage` untuk GET publik (kecuali `/daftar`, `/pratinjau/*`, `/up`, `/csp-report`): kunci = `skema + host + path + content_version`; permintaan dengan port tak lazim di header `Host` tidak di-cache, karena URL absolut di HTML mengikuti header itu (peracunan cache) (tanpa query string — keluaran halaman tidak bergantung padanya; menyertakannya membuka celah DoS kuota disk via variasi query tak terbatas); TTL 24 jam; header `Cache-Control: private, max-age=300` (bukan `public` — rute ini tetap melalui grup middleware `web` sehingga `Set-Cookie` sesi terpasang di setiap respons; `public` akan mengizinkan shared cache/CDN menyajikan ulang cookie sesi satu pengunjung ke pengunjung lain). `content_version` dinaikkan saat konten/pengaturan terbit (BR-010). Respons cache tetap menyisipkan nonce CSP baru (nonce diganti pada setiap penyajian).

## 3. Panel Admin Filament (`admin.`)

### 3.1 Konfigurasi Panel

| Item | Nilai |
|---|---|
| ID / domain / path | `admin` / `admin.{TIARA_DOMAIN}` / `''` |
| Auth | `->login()`, `->passwordReset()`, `->profile()` (ganti password, MFA, sesi) |
| MFA | `->multiFactorAuthentication([AppAuthentication::make()->recoverable(), EmailAuthentication::make()], isRequired: true)` (FR-028) |
| Warna | `primary` = `#0E7C84`, `gray` = Slate; warna status bawaan Filament (ADR-006, 07 §8.1) |
| Font | Plus Jakarta Sans lokal (tanpa CDN) |
| Dark mode | Aktif (bawaan) |
| Navigasi | Grup: Beranda · Konten · Persetujuan · Pengaturan · Sistem (06 §5) |
| Notifikasi | `->databaseNotifications()` (revisi diajukan/disetujui/ditolak) |
| Middleware tambahan | `EnsurePasswordChanged`, `EnsureUserActive`, `SecurityHeaders` (profil admin), `AssignRequestId` |
| SPA mode | Tidak (kompatibilitas CSP & sederhana) |

### 3.2 Resources & Pages

| Komponen Filament | Model | Form utama | Tabel/filter | Permission | FR |
|---|---|---|---|---|---|
| `UnitResource` (edit saja, tanpa create/delete) | `Unit` | Tab: Identitas · Tema (color picker + uji kontras) · Fakta/Pilar/Keseharian (Repeater JSON) · Profil jenjang (sambutan kepala, visi, misi, profil lulusan, mata pelajaran, ekstrakurikuler) · Program (Repeater relasi `programs` + foto) · Foto (model cutout, hero 2, hero 3) · SPMB & kontak · SEO | Nama, status SPMB, terakhir diubah | `content.view` / `content.update` | FR-015, FR-012 |
| `PortalBlockResource` | `ContentBlock` (`unit_id` NULL, serta `section` ber-unit) | Tipe, judul, isi, angka, label, tautan, foto; per tipe: bagian halaman & jenjang (`section`), kelompok (`partner`), ID YouTube (`video`) | Grup per tipe, urut drag (`->reorderable('sort_order')`) | `content.*` + `all_units` | FR-016 |
| `PageResource` ("Halaman") | `Page` | Judul, slug, pembuka, isi (RichEditor), sampul, SEO; halaman bawaan: slug terkunci, tanpa hapus | Urut drag, filter status | `content.*` + `all_units` | — |
| `AlbumResource` ("Galeri") | `Album` | Judul, slug, unit, kategori, tanggal, deskripsi, galeri (banyak foto, alt per foto) | Filter unit, kategori, status; urut drag | `content.*` | — |
| `StaffResource` ("Guru & staf") | `Staff` | Nama, jabatan, unit (multi), pimpinan, foto | Filter unit, status; urut drag (`all_units`) | `content.*` | — |
| `AchievementResource` ("Prestasi") | `Achievement` | Judul, unit, tingkat, tahun, deskripsi, foto | Filter unit, status; urut drag | `content.*` | — |
| `EventResource` ("Agenda") | `Event` | Nama, unit, tempat, mulai, selesai (≥ mulai), deskripsi, foto | Filter unit, status; urut drag | `content.*` | — |
| `AnnouncementResource` ("Pengumuman") | `Announcement` | Jenis (popup / teks berjalan), unit (kosong = semua situs), judul/isi, isi singkat, gambar, tombol/tautan, mulai, sampai, saklar Aktif, status | Filter jenis, unit, status; kolom Keadaan (Draf, Nonaktif, Terjadwal, Tayang, Tertimpa, Berakhir); peringatan di form dan daftar bila dua popup aktif bersamaan; urut drag; hapus = soft delete | `content.*` | — |
| `DownloadResource` ("Unduhan") | `Download` | Judul, periode, unit, tautan `https` (Google Drive/Docs atau domain sendiri); tanpa unggah berkas | Filter unit, status; urut drag | `content.*` | — |
| `FaqResource` | `Faq` | Unit (atau Umum), pertanyaan, jawaban | Filter unit, status; urut drag | `content.*` | FR-017 |
| `FacilityResource` | `Facility` | Nama, slug, deskripsi, foto utama, galeri (alt per foto), unit (multi), unggulan | Filter unit, unggulan | `content.*` | FR-018 |
| `TestimonialResource` | `Testimonial` | Nama, peran, ringkasan, foto, unit (multi), **izin publikasi tersimpan** | Filter unit, status | `content.*` | FR-019 |
| `PostResource` | `Post` | Judul, slug, ringkasan, isi (RichEditor), sampul, unit (multi), jadwal terbit, SEO | Filter unit, status, tanggal; cari judul | `content.*` | FR-020 |
| `RevisionResource` ("Persetujuan") | `ContentRevision` | View: diff sebelum/sesudah, catatan, tombol Setujui / Tolak (alasan) / Pratinjau | Tab: Menunggu · Disetujui · Ditolak; filter unit, tipe, pengaju | `content.view` (lihat milik sendiri), `content.publish` (tinjau) | FR-022, FR-023 |
| `RedirectResource` | `Redirect` | Host, path asal, tujuan, kode | Cari path; kolom hit, terakhir dipakai; aksi "Uji" | `redirect.manage` | FR-025 |
| `UserResource` | `User` | Nama, email, role, scope unit / semua unit, status, vendor | Filter role, unit, status; aksi Nonaktifkan, Reset MFA, Cabut sesi | `user.*` | FR-029, FR-031 |
| `AuditLogResource` (read-only) | `AuditLog` | View before/after | Filter aktor, aksi, entitas, unit, tanggal | `audit.view` | FR-030 |
| Page `Dashboard` | — | Widget: revisi menunggu, klik Daftar 30 hari per unit, berita terbaru, status backup | — | `dashboard.view` | FR-027 |
| Page `SiteSettings` | `SiteSetting` | Kontak, media sosial, SEO default, ambulans, teks privasi, four-eyes | — | `setting.view` / `setting.update` | FR-024, FR-009 |
| Page `SpmbSettings` | `SiteSetting` + `Unit` | URL global, allowlist host, perilaku saat tutup, status & label periode per unit | — | `setting.update` (global), `content.update` (unit sendiri) | FR-012, FR-024 |
| Page `RoleMatrix` (read-only) | — | Matriks 06 §4 dari data Spatie | — | `role.view` | FR-029 |
| Page profil (`EditProfile` + `MySessions`) | `User` | Password, MFA, kode pemulihan, sesi aktif | — | semua pengguna | FR-028, FR-031 |
| Aksi CLI `tiara:import-wordpress` | `Post`, `Redirect` | — | — | CLI (engineer) | FR-026 |

### 3.3 Koleksi Media

| Model | Koleksi | Batas | Konversi (WebP) |
|---|---|---|---|
| `Unit` | `model` (cutout, butuh transparansi), `hero2`, `hero3` | 1 file per koleksi | 480, 960, 1600 + LQIP |
| `UnitProgram` | `photo` | 1 | 480, 960 |
| `ContentBlock` | `image` | 1 | 480, 960, 1600 |
| `ContentBlock` | `image_mobile` (slide hero, tegak, opsional) | 1 | 480, 960, 1600 |
| `Facility` | `photo` | 1 | 480, 960, 1600 |
| `Testimonial` | `photo` | 1 | 240, 480 |
| `Post` | `cover` (1), `inline` (gambar di isi berita) | — | 480, 960, 1600 |
| semua | `pending` | foto dari revisi yang belum disetujui (ADR-005) | sama dengan koleksi tujuan |

### 3.4 Perilaku Simpan di Admin (ADR-005)

- Pengguna **dengan** `content.publish` pada scope konten: tombol "Simpan & terbitkan" menyimpan langsung + revisi `approved`.
- Pengguna **tanpa** `content.publish`: tombol menjadi "Ajukan perubahan"; data form disimpan sebagai revisi `submitted`, konten di situs tidak berubah; notifikasi ke peninjau dalam scope.
- Saat membuka form, bila ada revisi `submitted` milik pengguna itu, form memuat isi revisi tersebut (lanjutkan suntingan) dengan banner "Menunggu persetujuan".
- Hapus oleh non-penerbit = revisi `delete`.
- Semua tombol aksi memakai label 07 §8.3.
