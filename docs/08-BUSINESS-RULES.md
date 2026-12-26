# 08 — Aturan Bisnis

Setiap aturan diimplementasikan di **Action/Service domain** (bukan di Resource Filament atau React) dan punya uji bernama sama (mis. `BR001SpmbLinkTest`). Nilai yang menunggu keputusan ditandai **[Q-xx]** dan diambil dari pengaturan.

## 1. Pendaftaran (Tautan ke Aplikasi SPMB)

**BR-001 — URL SPMB & pencatatan klik.** `SpmbLinkBuilder` membentuk tujuan:
1. Bila `units.spmb_url` terisi → pakai URL itu.
2. Bila tidak → `spmb.base_url` (global) + `?unit={slug}`; tanpa unit → `spmb.base_url` saja. [Q-03 format parameter]
3. Parameter UTM yang lolos validasi (05 §2.2) diteruskan; bila tidak ada, ditambah `utm_source=website&utm_medium={src}`.
4. Host tujuan harus ada di `spmb.allowed_hosts` dan skema `https`; gagal → alihkan ke portal + log `security.spmb_url_rejected` (SEC-012).
Klik dicatat sebagai agregat harian (`spmb_clicks`) per unit, posisi tombol, dan `utm_source`; bot (UA berisi `bot|crawl|spider|preview`) tidak dihitung. Tidak ada data pribadi yang disimpan.

**BR-002 — Status SPMB per unit.** `units.spmb_status`: `open` / `soon` / `closed` + `spmb_period_label`. Status global portal = `open` bila minimal satu unit `open`, `soon` bila tidak ada `open` tetapi ada `soon`, selain itu `closed`. Perilaku tombol: 07 §4. Saat `closed` dan `spmb.closed_behavior = whatsapp`, `/daftar` mengarah ke WhatsApp panitia unit (fallback kontak global).

## 2. Konten & Persetujuan

**BR-003 — Persetujuan & revisi (ADR-005).**
- Tabel konten selalu = versi terbit. Pemegang `content.publish` dalam scope menyimpan langsung (revisi `approved`, `submitted_by = reviewed_by`).
- Lainnya: setiap simpan/hapus menjadi revisi `submitted`. Satu pengguna punya paling banyak satu revisi `submitted` per entitas (simpan ulang memperbarui revisi itu).
- Setuju → snapshot diterapkan (04 §7); revisi `submitted` lain untuk entitas sama menjadi `superseded` dan pengajunya diberi tahu.
- Tolak → wajib alasan 5–500 karakter.
- Rollback = membuat revisi baru dari snapshot lama lalu langsung disetujui oleh penerbit.
- `content.four_eyes` (default `false`): bila `true`, peninjau harus berbeda dari pengaju dan dari pengubah terakhir.
- Pratinjau revisi lewat token acak 32 byte (hash disimpan di cache), berlaku 30 menit, `noindex`, tanpa cache halaman.

**BR-004 — Izin testimoni.** Testimoni hanya terbit bila `consent_on_file = 1` (aplikasi + CHECK constraint). Tidak memuat nama atau foto anak; yang ditampilkan orang tua/alumni dewasa.

**BR-005 — Alt text wajib.** Revisi/simpan yang membuat konten terbit ditolak bila ada foto tanpa `alt` (custom property), kecuali ditandai "Gambar dekoratif" (`alt = ""`, `decorative = true`). Alt 5–150 karakter, tidak boleh sama dengan nama file.

**BR-006 — Optimistic lock.** Form membawa `lock_version`; simpan langsung atau persetujuan revisi gagal bila `lock_version` konten ≠ yang dibawa / `base_lock_version` revisi. Pesan konflik 07 §8.3; tidak ada perubahan data.

**BR-007 — Unit nonaktif.** `units.is_active = 0` → alamat jenjang 301 ke portal; unit hilang dari navigasi, sitemap, pemilih jenjang, dan `/daftar` (→ tanpa unit). Data tetap ada.

**BR-008 — Redirect.** `from_path` dinormalkan: huruf kecil, diawali & diakhiri `/`, tanpa query & fragmen. Tujuan hanya path internal (`/…`) atau `https://` dengan host `*.TIARA_DOMAIN` atau `spmb.allowed_hosts` (SEC-012). Rantai redirect ditolak (tujuan tidak boleh `from_path` lain). Pemeriksaan redirect berjalan sebelum 404. Impor WordPress membuat redirect dari URL lama ke berita baru dan dari halaman unit lama ke alamat jenjang (`/sd`, ADR-009).

**BR-009 — Berita terjadwal.** `status = scheduled` + `published_at` masa depan; `tiara:publish-scheduled` (tiap 5 menit) mengubah ke `published` bila `published_at ≤ sekarang` dan menaikkan `content_version`. Keterlambatan maksimal 5 menit + jeda cron.

**BR-010 — Invalidasi cache halaman.** Setiap konten/pengaturan/redirect berubah di situs (terbit, tarik, rollback, terjadwal terbit, perubahan status SPMB) menaikkan `content_version` (kunci cache) sehingga semua halaman tersaji ulang pada request berikutnya. Perubahan yang hanya menyentuh revisi `submitted` tidak menyentuh cache.

**BR-011 — Slug berita.** Dibuat dari judul (huruf kecil, `-`, tanpa diakritik), maks 160; bentrok → akhiran `-2`, `-3`, …; slug terbit yang diubah otomatis membuat redirect 301 dari slug lama.

**BR-012 — Foto & konversi.** Tipe jpeg/png/webp; ≤ 10 MB; ≤ 25 megapiksel; MIME diperiksa dari isi; disimpan ulang (re-encode) tanpa EXIF/GPS; konversi WebP sesuai 05 §3.3 dibuat **sinkron** saat unggah kecil (< 4 MB) dan lewat antrean untuk yang lebih besar (placeholder LQIP sampai selesai). Koleksi `model` mewajibkan PNG/WebP dengan kanal alfa (cutout).

## 3. Akses & Data

**BR-013 — Retensi.**

| Data | Perlakuan |
|---|---|
| `audit_logs` | 2 tahun, lalu diekspor terenkripsi ke penyimpanan backup dan dihapus |
| `spmb_clicks` | Agregat harian disimpan 3 tahun |
| `content_revisions` `rejected`/`superseded` | 1 tahun; `approved` disimpan selama konten ada (riwayat & rollback), maksimal 50 revisi terakhir per entitas |
| Media koleksi `pending` tanpa revisi aktif | Dihapus setelah 7 hari |
| `sessions` | Umur 120 menit |
| Log aplikasi | 30 hari (`daily`) |
| Laporan CSP | 7 hari |

**BR-014 — Scope konten.** Konten ber-unit tunggal mengikuti `unit_id`; konten multi-unit (fasilitas, testimoni, berita) dapat diubah bila semua unit relasinya dalam scope pengguna; tanpa unit = konten yayasan (`all_units`). Editor/admin unit yang membuat konten multi-unit hanya bisa memilih unit dalam scope-nya.

**BR-015 — Pengumuman (popup & teks berjalan).**
- `unit_id` kosong = tampil di semua situs (hanya `all_units`); berunit = hanya di situs unit itu. Portal hanya menampilkan yang semua situs.
- Tampil bila terbit, saklar **Aktif** menyala, tidak dihapus, dan tanggal WIB di antara `starts_on` dan `ends_on` (kosong = tanpa batas).
- Satu situs menampilkan **satu** popup: yang tanggal mulainya paling baru (tanpa tanggal mulai: tanggal dibuat); sama → yang paling akhir dibuat.
- Bila dua popup aktif bertumpuk waktunya di situs yang sama, panel admin memberi peringatan di form dan di daftar, menyebut popup mana yang muncul. Popup yang kalah di semua situsnya berlabel **Tertimpa**.
- Teks berjalan menampilkan semua yang berlaku, mengikuti urutan.
- Hapus bersifat soft delete (histori tetap ada). Persetujuan dan riwayat mengikuti BR-003.

## 4. Status Konten di Situs

| Entitas | Tampil di situs bila |
|---|---|
| Unit | `is_active = 1` |
| Blok, FAQ, fasilitas, testimoni | `status = published` |
| Berita | `status = published` dan `published_at ≤ sekarang`, tidak terhapus |
| Halaman, album, guru & staf, prestasi, agenda, unduhan | `status = published`; yang berunit hanya bila unitnya aktif. Album tanpa foto tidak didaftar |
| Pengumuman | BR-015 |

## 5. Konstanta

| Konstanta | Nilai | Lokasi |
|---|---|---|
| Masa berlaku token pratinjau | 30 menit | `config/tiara.php` |
| TTL cache halaman | 24 jam (dibuang lebih awal oleh BR-010) | `config/tiara.php` |
| Revisi approved disimpan per entitas | 50 | `config/tiara.php` |
| Berita per halaman | 12 | `config/tiara.php` |

## 6. Kunci Pengaturan Situs (`site_settings.setting_key`)

| Kunci | Lingkup | Nilai |
|---|---|---|
| `contact.yayasan`, `contact.phone`, `contact.whatsapp`, `contact.email`, `contact.address`, `contact.maps_url`, `contact.hours`, `contact.brochure`, `contact.app_url` (Google Play), `contact.app_ios_url` (App Store) | global / unit | string |
| `contact.socials` | global | `{instagram, facebook, youtube, tiktok}` |
| `seo.default_title`, `seo.default_description` | global | string (gambar OG: media pada pengaturan) |
| `ambulance.enabled`, `ambulance.phone`, `ambulance.text` | global | bool / string |
| `spmb.base_url` | global | URL https aplikasi SPMB [Q-03] |
| `spmb.allowed_hosts` | global | array host |
| `spmb.closed_behavior` | global | `whatsapp` \| `spmb` |
| `spmb.steps` | global | array 1–6 string, maks 80 karakter per langkah (panel SPMB) |
| `privacy.body`, `privacy.updated_at` | global | teks Markdown sederhana / tanggal |
| `content.four_eyes` | global | bool (BR-003) |
| `analytics.provider`, `analytics.site_id` | global | string [Q-08] |
| `legacy.imported` | global | catatan internal impor situs lama (agar impor ulang tidak menimpa suntingan); tidak disunting lewat admin |

Status, label periode, URL SPMB, dan WhatsApp **per unit** disimpan di kolom `units` (04 §5.1), bukan di `site_settings`.
