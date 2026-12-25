# Rencana penyelesaian: tahap 2, tahap 3, dan persiapan rilis

> Instruksi engineer (25 Des 2026): "bereskan semuanya sampai selesai", boleh paralel dengan agen lain, ditinjau di akhir.

**Rancangan:** `docs/superpowers/specs/2026-12-25-portal-dinamis-design.md` (disetujui). Keputusan di sana berlaku; tidak diulang di sini.

## Aturan semua agen

- Patuhi `CLAUDE.md` seluruhnya, terutama §5, §7, §8.
- Tes dulu (gagal), baru implementasi.
- Hanya sentuh berkas milik sendiri (tabel di bawah). Butuh berkas lain: laporkan, jangan sunting.
- Dilarang: `git commit`/`push`, `npm run build`, Playwright, `db:seed`/`migrate` pada database pengembang (`tiara_local`), `config:cache`, paket baru, mengubah `prototype/`, `.env`, `CLAUDE.md`.
- Uji PHP memakai database sendiri: `DB_CONNECTION=mariadb DB_DATABASE=<db agen> php artisan test --parallel --recreate-databases --filter=<Nama>`.
- Laporan akhir: berkas yang diubah, perintah uji beserta angkanya, penyimpangan, dan apa yang belum terbukti.

## Gelombang

| Gel. | Agen | Isi | Berkas milik | Database |
|---|---|---|---|---|
| 1 | data | Rancangan §6: tabel `pages`, `albums`, `staff`, `staff_units`, `achievements`, `events`, `downloads`; kolom `units`, `facilities.slug`, `content_blocks.link_url/link_label`; model, factory, Policy, morph, koleksi media, naikkan `content_version` | `database/`, `app/Domain/Content/{Models,Media,Enums,Concerns}`, `app/Domain/Access`, `app/Models`, `app/Policies`, `app/Providers/AppServiceProvider.php`, `docs/04-DATABASE.md`, `tests/Feature/{Schema,Content}` | `tiara_agent_data` |
| 1 | berita | T-028 + FR-004: `/berita`, `/berita/{slug}` di portal dan subdomain, paginasi dan saringan unit sebagai segmen, `SafeHtml`, meta + `NewsArticle`, sitemap; pencarian menuju halaman detail | `app/Http/Controllers/Site`, `app/Domain/Content/Services/{PageDataService,MetaBuilder}.php`, `routes/site.php`, `resources/js/site`, `resources/views/site.blade.php`, `tests/Feature/Site/News*`, `tests/Feature/Security/XssTest.php` | `tiara_agent_news` |
| 1 | operasional | T-032, T-033, T-034 (bagian kode dan berkas), T-036 | `app/Console/Commands`, `config/backup.php`, `routes/console.php`, `deploy/`, `public/.htaccess`, `.github/workflows/deploy.yml`, `tests/Feature/Ops` | `tiara_agent_ops` |
| 2 | admin | Resource Filament untuk jenis baru, field unit baru, jenis blok `section`/`partner`/`curriculum`/`video`; menu 05 §3 | `app/Filament`, `tests/Feature/Filament`, `docs/05-ROUTES-ADMIN.md` §3, `docs/06-AUTHORIZATION.md` | `tiara_agent_admin` |
| 2 | publik | Halaman rancangan §5.2, seksi beranda §5.1, tambahan halaman jenjang §5.3, pencarian, sitemap, SEO | milik agen berita | `tiara_agent_publik` |
| 2 | impor | T-031 + rancangan §9: impor REST API WordPress (idempoten), seeder konten lama, redirect 301 | `app/Console/Commands/ImportWordpress.php`, `app/Domain/Content/Services/Wordpress*`, `database/seeders/Legacy*`, `tests/Feature/Content/Wordpress*` | `tiara_agent_impor` |
| 3 | (sesi utama) | Gabungkan, suite penuh di database kosong, build, Playwright + axe, pemeriksaan visual, dokumen, commit per bagian | semua | `tiara_ci_verify` |

## Sisa tahap 1 (dikerjakan di gelombang 2)

Tiap butir dibuktikan dulu lewat tes sebelum diperbaiki; bila ternyata sudah benar, cukup dilaporkan.

| Butir | Agen |
|---|---|
| Simpan langsung oleh penerbit tidak menaikkan `lock_version` | admin |
| Perubahan pilihan unit saja tidak menaikkan `content_version` (BR-010) | admin |
| Validasi redirect tidak menolak rantai | admin |
| Perubahan status SPMB per unit tidak masuk audit | admin |
| Pratinjau menampilkan data contoh, bukan isi revisi | publik |

Tambahan dari laporan gelombang 1:

| Butir | Agen |
|---|---|
| Berita `published` berwaktu terbit di masa depan tidak menaikkan `content_version` saat waktunya tiba | admin |
| `FaqPolicy`, `FacilityPolicy`, `TestimonialPolicy`, `PostPolicy` mengizinkan hapus tanpa hak terbit (cek 06 §4) | admin |
| Mengganti slug halaman, album, atau fasilitas belum membuat redirect 301 | admin |
| Seeder blok `section` serta data seed hero/ribbon belum dibuat | publik |
| Seeder konten lama tidak boleh lewat `WithoutModelEvents`; gambar isi berita ber-URL relatif `/storage/` | impor |

## Konten yang masih tertanam di kode (gelombang 2, agen publik)

Diperiksa 25 Des 2026. Semuanya harus dibaca dari database, dengan seeder **terbit** berisi teks dan gambar yang sekarang tampil, supaya T-037 bisa diisi seluruhnya dari admin.

- `Portal.tsx`: `LEADERS`, `RIBBON` (jenis blok `ribbon` sudah ada di admin tetapi belum dibaca situs), `AMBULANCE_TERMS` dan paragraf ambulans, `PTN_LOGOS`, `INDUSTRI_LOGOS`, `STRATEGIS_LOGOS`, `VIDEOS`, `KURIKULUM_PROGRAM`, teks seksi Tentang dan sambutan ketua, judul dan paragraf pembuka tiap seksi.
- `/privasi`: label admin menyebut Markdown, tetapi `site/privacy.blade.php` menampilkan teks polos, sehingga tautan kebijakan SPMB (T-029) tidak bisa diklik. Render Markdown dengan HTML dibuang dan tautan tidak aman ditolak.

## Di luar jangkauan agen

T-029 (teks privasi resmi), T-037 (konten dan foto final), T-038 (UAT), T-039 (go-live), dan semua pembuktian yang butuh staging (beban, restore backup, SSL Labs, pemasangan PWA di HP sungguhan).

## Data pribadi

NUPTK serta tempat dan tanggal lahir staf **tidak** diimpor dan tidak punya kolom.
