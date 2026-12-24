# Rencana Kerja — Portal Dinamis Tahap 1 (sambungkan yang sudah ada)

> **For agentic workers:** dikerjakan paralel oleh beberapa subagent atas permintaan engineer. Setiap agen mengerjakan **satu** task dan hanya menyentuh file milik task itu. Langkah memakai TDD (superpowers:test-driven-development).

**Goal:** Isi yang sudah punya tempat di database dan admin benar-benar tampil di situs, tombol Daftar berfungsi, dan penyimpanan blok portal tidak bisa melewati persetujuan.

**Architecture:** `PageDataService` menjadi satu-satunya sumber data halaman, termasuk foto media library sebagai `ResponsiveImage`. React membaca data itu; fixture di `resources/js/site/data/` hanya cadangan untuk uji. Tanpa migrasi dan tanpa paket baru.

**Tech Stack:** PHP 8.5, Laravel 13, Filament 5, Pest 4, React 19 + TypeScript strict, Vitest.

**Spec:** `docs/superpowers/specs/2026-12-25-portal-dinamis-design.md`

## Global Constraints

- Baca `CLAUDE.md` seluruhnya sebelum mulai; §7 dan §8 mengikat.
- Tanpa migrasi, tanpa paket baru, tanpa mengubah `prototype/`.
- API Filament/Laravel yang tidak pasti dibaca di `vendor/`, bukan ditebak.
- Teks UI Bahasa Indonesia, sentence case. TypeScript tanpa `any`.
- Beberapa agen bekerja di **working tree yang sama**:
  - sentuh hanya file di daftar task Anda; bila perlu file lain, jangan diubah, laporkan;
  - **jangan** menjalankan `git add`, `commit`, `stash`, `checkout`, `reset`, atau `restore`;
  - **jangan** menjalankan migrasi atau seeder ke database lokal; uji Pest memakai SQLite di memori dan aman dijalankan bersamaan;
  - jalankan hanya uji milik task Anda, `./vendor/bin/pint` dan `./vendor/bin/phpstan analyse --memory-limit=1G --no-progress` atas file Anda saja. Kegagalan dari file agen lain dilaporkan, bukan diperbaiki;
  - hanya Task 5 yang menjalankan perintah npm; tidak ada yang menjalankan `npm run build`.
- Uji ter-skip atau tanpa asersi bukan lulus. Lihat tiap uji baru **gagal dulu** dengan alasan yang benar.

## Review Focus

1. Mengganti **hanya foto** pada konten terbit harus memperbarui halaman yang di-cache (Task 4).
2. URL foto harus relatif akar (`/storage/...`); di subdomain unit, URL absolut ke host lain diblokir CSP (Task 4).
3. Data kosong (tanpa foto, tanpa fasilitas unggulan, tanpa berita, semua jenjang tutup) tidak boleh membuat halaman rusak atau menampilkan seksi kosong (Task 4, 5).
4. `/daftar` dengan unit tak dikenal/nonaktif atau UTM sampah tetap aman dan tidak pernah keluar dari allowlist (Task 2).
5. `editor_konten` ber-`all_units` tidak bisa mengubah situs lewat buat, ubah, hapus, atau urut-tarik (Task 1).

## Kontrak data (dipakai Task 4, 5, 6)

```ts
export type ResponsiveImage = { src: string; srcset: string; width: number; height: number; alt: string; lqip: string | null };

// tambahan pada SiteData
heroSlides: { title: string; body: string; image: ResponsiveImage | null }[];  // blok `hero` terbit, urut sort_order
programs: { t: string; items: string[]; image: ResponsiveImage | null }[];     // blok `activity`
facilities: { name: string; image: ResponsiveImage | null }[];                 // terbit dan is_featured, urut sort_order
news: { unit: UnitId | null; t: string; d: string; image: ResponsiveImage | null }[]; // maks 3; null = berita yayasan
spmbSteps: string[];
ambulance: { enabled: boolean; phone: string; phoneLabel: string; text: string };
// tambahan pada Contact
appUrl: string;
// tambahan pada Unit
images: { model: ResponsiveImage | null; hero2: ResponsiveImage | null; hero3: ResponsiveImage | null };
```

`src` = konversi terlebar; `srcset` = semua lebar `widthsFor()` model; `lqip` = `custom_properties.lqip`; `width`/`height` = `custom_properties`. Media tanpa alt valid (BR-005) tidak dikirim, kecuali ditandai dekoratif (`alt: ''`).

---

## Gelombang 1 (paralel)

### Task 1: Blok portal lewat mesin revisi

**Files:**
- Modify: `app/Filament/Resources/PortalBlocks/**`, `app/Policies/ContentBlockPolicy.php`
- Modify bila uji membuktikan celah urut-tarik ada: `app/Policies/{Faq,Facility,Testimonial}Policy.php`, tabel Filament ketiganya
- Test: `tests/Feature/Filament/PortalBlockResourceTest.php`

**Interfaces:**
- Consumes: `App\Filament\Resources\Concerns\EditContentRecord`, pola paksa-draf di `Faqs/Pages/CreateFaq.php`
- Produces: `ContentBlockPolicy::publish(User $user, ContentBlock $block): bool` (`content.publish` dan `all_units` dan `unit_id` NULL)

- [ ] Tulis uji gagal, semua dengan `editor_konten` ber-`all_units`:
  - `editor mengajukan revisi dan blok terbit tidak berubah`: simpan form → `title` di tabel tetap; ada `ContentRevision` `submitted`, `revisable_type` `content_block`.
  - `blok baru buatan editor selalu draf`: buat dengan `status=published` → tersimpan `draft`.
  - `editor tidak bisa menghapus blok terbit`: aksi hapus tidak tersedia; blok tetap ada dan tetap `published`.
  - `editor tidak bisa mengubah urutan`: panggil `reorderTable` → `sort_order` tidak berubah. Uji yang sama untuk tabel FAQ, fasilitas, testimoni; baca `vendor/filament` untuk cara Filament mengotorisasi reorder.
  - `yayasan tetap menyimpan langsung`: super admin → tabel berubah dan ada revisi `approved`.
- [ ] Jalankan `php artisan test --filter=PortalBlockResourceTest`; pastikan gagal karena alasan di atas.
- [ ] Implementasi: `EditPortalBlock extends EditContentRecord`; tambah `publish` di policy (tanpa itu admin pun hanya bisa mengajukan); `CreatePortalBlock` memaksa draf bagi non-penerbit; hapus hanya untuk penerbit (penghapusan lewat revisi tidak dibangun di task ini, laporkan); `reorder` di policy.
- [ ] Jalankan uji lagi sampai hijau, juga `php artisan test --testsuite=Authorization`.

### Task 2: `/daftar` dan pengalihan URL (T-027)

**Files:**
- Create: `app/Http/Controllers/Site/SpmbRedirectController.php`, `app/Http/Middleware/HandleRedirects.php`, `app/Domain/Content/Services/RedirectResolver.php`
- Modify: `routes/site.php`, `bootstrap/app.php`, `app/Providers/AppServiceProvider.php` (hanya limiter `spmb-redirect`)
- Test: `tests/Feature/Site/SpmbRedirectTest.php`, `tests/Feature/Security/RedirectAllowlistTest.php`

**Interfaces:**
- Consumes: `SpmbLinkBuilder::build(?Unit $unit, string $src, array $utm): ?string`, model `SpmbClick`, `Redirect`, `RedirectDestinationValidator`
- Produces: rute `site.daftar` dan `unit.daftar` pada `GET /daftar`

Aturan lengkap: 05 §2.2, BR-001, BR-002, BR-007, BR-008, SEC-012.

- [ ] Tulis uji gagal:
  - `/daftar?unit=sdit&src=hero` (status `open`) → 302 ke URL SPMB berisi `unit=sdit`, `Cache-Control` berisi `no-store`, `spmb_clicks` +1 pada (hari WIB, `sdit`, `hero`).
  - dua klik pada ember yang sama → satu baris, `clicks` = 2.
  - UA `Googlebot` → 302 tanpa menambah klik.
  - `unit=tidakada` dan unit `is_active=0` → diperlakukan tanpa unit, dicatat `semua`.
  - `src=<script>` → dicatat `other`; `utm_source` yang tak cocok `^[A-Za-z0-9_\-]{1,60}$` tidak diteruskan.
  - `spmb_url` unit di luar allowlist → 302 ke beranda portal, bukan ke host itu.
  - unit `closed` + `spmb.closed_behavior=whatsapp` → 302 ke `https://wa.me/{nomor unit, atau global}`.
  - melewati 60 permintaan/menit → tetap 302, klik berhenti bertambah.
  - `/daftar` di subdomain `sdit` berfungsi.
  - redirect: `/SDIT-Tiara-Aksara` yang terdaftar sebagai `/sdit-tiara-aksara/` → status sesuai baris, `hits` +1; path tak terdaftar tetap 404; halaman yang ada tidak dialihkan; `status_code=410` → 410; tujuan di luar allowlist di database tidak diikuti.
- [ ] Lihat gagal, implementasi, jalankan `php artisan test --filter="SpmbRedirectTest|RedirectAllowlistTest"` sampai hijau.

### Task 3: Field admin yang belum ada

**Files:**
- Modify: `app/Filament/Pages/SiteSettings.php`, `app/Filament/Pages/SpmbSettings.php`, `app/Domain/Content/Models/SiteSetting.php`, view Blade kedua halaman bila perlu
- Test: `tests/Feature/Filament/SettingsTest.php`

**Interfaces:**
- Produces: `SiteSetting::CONTACT_APP_URL = 'contact.app_url'`; kunci tersimpan `contact.yayasan`, `contact.hours`, `contact.brochure`, `contact.app_url` (string), `spmb.steps` (array 1–6 string)

- [ ] Tulis uji gagal: simpan Pengaturan Situs mengisi empat kunci kontak; `contact.brochure` dan `contact.app_url` menolak non-`https`; simpan Pengaturan SPMB mengisi `spmb.steps` sesuai urutan; 0 atau 7 langkah ditolak; `admin_unit` tidak bisa mengubah `spmb.steps`.
- [ ] Lihat gagal, implementasi mengikuti pola field yang ada (termasuk audit), jalankan `php artisan test --filter=SettingsTest` sampai hijau.

### Task 4: Data halaman dari database

**Files:**
- Modify: `app/Domain/Content/Services/PageDataService.php`, `app/Domain/Content/Concerns/BumpsPageCache*.php` bila perlu, `database/seeders/{PrototypeContentSeeder,PrototypeMediaSeeder,PrototypeData,SettingsSeeder}.php`, `database/seeders/data/prototype.json` bila perlu
- Create: `app/Domain/Content/Media/ResponsiveImageData.php`
- Test: `tests/Feature/Site/PageDataTest.php`, `tests/Feature/Database/SeederTest.php`

**Interfaces:**
- Consumes: kontrak data di atas; `UsesPhotoCollections::widthsFor()`, `altOf()`, `isDecorative()`; konstanta kunci `contact.app_url` (string literal bila Task 3 belum selesai, lalu ganti konstanta)
- Produces: `ResponsiveImageData::from(?\Spatie\MediaLibrary\MediaCollections\Models\Media $media, array $widths): ?array`; `PageDataService::build(): array` sesuai kontrak

- [ ] Tulis uji gagal:
  - tiap kunci kontrak ada di payload, dengan nilai dari baris yang dibuat uji; blok/fasilitas/berita draf tidak muncul.
  - `src` dan tiap entri `srcset` diawali `/storage/`, juga saat halaman diminta di `sdit.`.
  - media tanpa alt tidak dikirim; konten tanpa foto → `image: null`.
  - berita tanpa unit muncul dengan `unit: null`; 3 berita terbaru dipilih setelah penyaringan, bukan sebelumnya.
  - `spmb.steps` dan `ambulance.*` terbawa; `ambulance.enabled=false` → `enabled: false`.
  - mengganti hanya foto pada fasilitas terbit menaikkan `content_version`.
- [ ] Lihat gagal, implementasi. Hindari query N+1 (`with('media')`).
- [ ] Seeder disamakan dengan yang tampil sekarang: judul/isi slide 1 dari `resources/js/site/data/hero.ts`; `spmb.steps` = 4 langkah di `data/spmb.ts`; sembilan fasilitas di `FACS` (`pages/Portal.tsx:290-300`) `is_featured`; foto `fac-uks` dan `fac-gazebo`. Seeder tetap idempoten (uji seed dua kali: jumlah baris sama).
- [ ] Jalankan `php artisan test --filter="PageDataTest|SeederTest|PageCacheTest|SocialLinksTest|PortalThemeTest|PagesTest"` sampai hijau.

### Task 5: Situs membaca data itu

**Files:**
- Modify: `resources/js/site/{types,data,components,pages}/**`
- Test: `resources/js/site/pages/Portal.test.tsx`, `components/HeroSlider.test.tsx`, uji baru di sebelah komponen

**Interfaces:**
- Consumes: kontrak data di atas
- Produces: `Photo` menerima `image?: ResponsiveImage | null` — bila prop diberikan, dipakai (`null` → placeholder bernama); bila tidak diberikan, perilaku lama lewat `k`

Fixture `data/site.ts` dan `data/units.ts` diperluas dengan field baru. Tetap statis sampai tahap 2 (jangan diubah): pita, kepala sekolah, logo mitra, video, kurikulum, teks dan foto "Tentang", foto panel SPMB, logo yayasan.

- [ ] Tulis uji gagal (Vitest), masing-masing mengubah `site`/`units` lalu memulihkan, seperti `Portal.test.tsx`:
  - hero merender slide dari `site.heroSlides` (jumlah mengikuti data: 1 slide → tanpa kontrol ganti; 0 slide → seksi hero tanpa carousel, halaman tidak crash). Target tombol kedua tetap per urutan: `jenjang`, `kehidupan`, `tentang`.
  - foto memakai `src`, `srcset`, `sizes`, `width`, `height`, `alt` dari data.
  - fasilitas merender `site.facilities`; kosong → seksi hilang. Berita kosong → seksi hilang; `unit: null` berlabel "Yayasan".
  - ambulans `enabled: false` → kartu hilang; telepon dan teks tombol dari data.
  - alur panel dan halaman SPMB dari `site.spmbSteps`.
  - status gabungan (BR-002): ada `open` → chip dan judul "… sudah dibuka"; tanpa `open` tetapi ada `soon` → "… segera dibuka"; semua `closed` → "Pendaftaran sedang ditutup", tanpa tulisan "sudah dibuka". Tahun dari `periodLabel`, tidak ditulis tetap.
  - usia yayasan dihitung dari 25 April 1997 (uji dengan tanggal palsu: 2026-12-25 → 29, 2027-04-25 → 30).
- [ ] Lihat gagal, implementasi.
- [ ] `npm run typecheck`, `npm run lint`, `npm test` hijau. Di Windows jalankan vitest lewat PowerShell.

---

## Gelombang 2 (setelah gelombang 1)

### Task 6: Pratinjau memakai data revisi

**Files:**
- Modify: `app/Http/Controllers/Site/PreviewController.php`, `app/Domain/Content/Services/PageDataService.php`
- Test: `tests/Feature/Site/PreviewTest.php`

**Interfaces:**
- Produces: `PageDataService::build(?ContentRevision $preview = null): array`

**Larangan:** jangan memanggil `applyRevisionSnapshot` + `save` atau `syncRevisionRelations` untuk pratinjau, sekalipun di dalam transaksi: penghapusan berkas media tidak bisa di-rollback. Tumpangkan atribut snapshot pada salinan model di memori.

- [ ] Uji gagal: pratinjau revisi blok/FAQ/fasilitas/testimoni/berita memuat isi revisi (termasuk bila barisnya masih draf); tabel dan berkas media tidak berubah sesudahnya; halaman publik tetap menampilkan versi terbit.
- [ ] Lihat gagal, implementasi, `php artisan test --filter=PreviewTest` hijau.

### Task 7: Integrasi (sesi utama)

- [ ] Tinjau diff per task; commit per task.
- [ ] `composer lint`, `composer stan`, `php artisan test --parallel --recreate-databases` pada MariaDB kosong, `npm run typecheck && npm run lint && npm test`, `npm run build`, `npx playwright test`; baseline visual yang berubah diperiksa satu per satu.
- [ ] Periksa di browser 390 dan 1440 px, tema terang dan gelap; klik tombol Daftar.
- [ ] Ukur JS gzip hasil build (batas 160 KB).
- [ ] Perbarui 05, 07, 08 §6, `TASKS.md`, `Implementasi_Plan.md` §6.
