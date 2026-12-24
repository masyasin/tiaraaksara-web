# Rancangan — Portal dinamis dan pemindahan konten situs lama

Tanggal: 25 Desember 2026 · Status: **disetujui engineer (25 Desember 2026)**

Tanda **[usulan]** = keputusan yang diisi penulis, belum pernah diucapkan engineer. Silakan dikoreksi.

## 1. Niat

Situs baru akan menggantikan situs WordPress `tiaraaksara.sch.id`. Permintaan engineer:

- halaman publik utama harus dinamis semua, termasuk nomor kontak dan alamat tombol Daftar;
- layout dan desain diatur agar semua konten situs lama bisa masuk ke situs baru;
- tampilan lebih mewah, modern, punya ciri khas, elegan, enak dilihat, dan performanya mantap;
- memakai Framer Motion dan animasi agar situs terasa hidup.

## 2. Tujuan, bukan tujuan, anti-tujuan

**Tujuan**

- Semua isi di situs publik (teks, judul seksi, foto, logo, video, angka) diubah dari admin, tanpa developer. **[usulan]** Label antarmuka (teks tombol umum, label aksesibilitas) tetap di kode.
- Tiap jenis konten situs lama punya tempat di situs baru.
- Beranda tetap ringkas; isi lengkap ada di halaman tersendiri.

**Bukan tujuan**

- Formulir apa pun di situs (pendaftaran, kontak, buletin, kiriman karya "Ruang Karya"). PRD §5.2 melarang penyimpanan data pengunjung.
- Halaman demo situs lama (toko, keranjang, kursus berbahasa Inggris, halaman contoh).
- Page builder: urutan dan bentuk seksi ditentukan desain.
- Admin mengubah warna tema portal dan susunan menu bebas. **[usulan]** Warna dijaga agar kontras tetap lolos; menu mengikuti halaman yang berisi konten.

**Anti-tujuan (dianggap gagal walau berjalan)**

- Admin harus mengisi hal yang sama di dua tempat.
- Seksi kosong atau isi contoh tampil ke publik.
- Data pribadi staf (NUPTK, tempat/tanggal lahir) masuk ke database.
- Beranda lambat: melewati target §5.5.

## 3. Batasan

- Shared hosting cPanel; tanpa Node di server.
- Stack terkunci, dengan satu perubahan atas permintaan engineer: pustaka animasi `motion` ditambahkan lewat ADR-007 (§5.6).
- CSP situs: gambar dan font hanya dari domain sendiri; `frame-src` hanya Google Maps. Video tetap berupa gambar mini yang membuka YouTube di tab baru.
- Semua simpan konten lewat mesin revisi (ADR-005); query admin memakai `UnitScope`.
- BR-004: testimoni hanya terbit dengan izin tertulis, dan tidak memuat nama atau foto anak.
- BR-005: setiap foto yang terbit wajib punya alt 5–150 karakter.
- Cache halaman tidak memperhitungkan query string (05 §2.3), jadi paginasi dan saringan berupa segmen alamat.
- Portal: header dan menu ponsel berisi **satu** tautan "Informasi SPMB" (keputusan engineer, 07 §4).
- Tanpa permission atau role baru; matriks 06 §4 tidak berubah.

## 4. Pendekatan

| | Cara | Untung | Rugi |
|---|---|---|---|
| A | Semua ditampung `content_blocks` dengan jenis baru | Paling cepat | Tidak muat untuk guru, album foto, halaman panjang |
| **B (dipilih engineer)** | Jenis konten sendiri untuk konten terstruktur; butir kecil tetap di `content_blocks`; desain tetap | Rapi; admin tinggal mengisi | Perubahan database lebih banyak |
| C | Page builder | Paling luwes | Tampilan mudah rusak (masalah M5 di PRD) |

## 5. Layout dan desain

### 5.1 Beranda

Urutan tetap. Tiap seksi bisa disembunyikan dari admin, dan otomatis hilang bila tidak ada isinya.

```
NAVBAR   logo | Profil | Jenjang | Fasilitas | Kegiatan | Berita | [Informasi SPMB]

 1  Hero slider
 2  Pita berjalan
 3  Angka (1.039 siswa, dst.)
 4  Jenjang (6 kartu)
 5  Kepala sekolah
 6  Tentang + sambutan ketua              -> /profil
 7  Mengapa kami (10 alasan)
 8  Kurikulum & program                   -> /kurikulum
 9  Fasilitas (geser)                     -> /fasilitas
10  Prestasi terbaru (3)                  -> /prestasi
11  Kegiatan + galeri (8 foto)            -> /galeri
12  Video
13  Testimoni
14  Berita (3) + agenda terdekat (3)      -> /berita, /agenda
15  Logo: alumni PTN, mitra industri, mitra strategis
16  Tanya jawab
17  Ambulans gratis (kartu ringkas)       -> /ambulans
18  Panel SPMB                            -> /spmb, /unduhan
FOOTER
```

Di ponsel semua seksi satu kolom; menu menjadi laci seperti sekarang.

### 5.2 Halaman baru

| Alamat (domain utama) | Isi |
|---|---|
| `/profil` | Visi, misi, motto, nilai, sejarah, sambutan ketua lengkap, guru dan staf yayasan |
| `/kurikulum`, `/ambulans` | Halaman teks (ambulans memuat syaratnya) |
| `/halaman/{slug}` | Halaman teks tambahan buatan admin |
| `/fasilitas`, `/fasilitas/{slug}` | Daftar fasilitas; galeri foto tiap fasilitas |
| `/prestasi` | Prestasi |
| `/galeri`, `/galeri/{slug}` | Album foto per kegiatan |
| `/agenda` | Agenda mendatang dan yang sudah lewat |
| `/berita`, `/berita/{slug}` | FR-004; paginasi `/berita/halaman/{n}`, saring `/berita/unit/{slug}` |
| `/unduhan` | Brosur per jenjang |

`/berita` dan `/berita/{slug}` juga ada di tiap subdomain jenjang dan hanya memuat berita jenjang itu (T-028). **[usulan]** Canonical detail berita menunjuk domain utama.

### 5.3 Halaman jenjang (subdomain)

Tetap satu halaman per jenjang. Tambahan seksi: sambutan kepala sekolah, visi dan misi, profil lulusan, mata pelajaran, ekstrakurikuler (wajib/pilihan), guru, prestasi, galeri (8 foto, tautan ke album di domain utama), berita jenjang (3). Seksi kosong tidak tampil.

### 5.4 Arah visual

Palet teal, font Lora + Nunito (keduanya pilihan engineer), tanpa emas. Di atasnya, **[usulan]**:

| Unsur | Penerapan |
|---|---|
| Ciri khas: **lengkung dan bintang delapan** | Lengkung gerbang menjadi bingkai foto utama di semua halaman; bintang khatam (sudah ada di ornamen situs) menjadi penanda judul dan pemisah seksi. Satu aksen per seksi |
| Irama terang dan gelap | Sebagian besar putih; dua atau tiga bidang teal tua berpola geometris samar (angka, video, SPMB) sebagai jeda |
| Ruang lega | Jarak antarseksi diperbesar di desktop; teks maksimal 3 kalimat per blok |
| Tipografi | Judul Lora lebih besar dan rapat; label kecil tanpa huruf kapital semua |
| Foto | Rasio seragam per seksi, tanpa bingkai atau bayangan berlebih |

Kesan mewah paling ditentukan mutu foto. Foto situs lama tidak seragam, jadi sekolah perlu memilih atau memotret ulang foto hero, kepala sekolah, dan sampul fasilitas (T-037).

Contoh tampilan beranda diperiksa engineer sebelum tahap 2 dibangun.

### 5.5 Target performa

Diukur di beranda hasil build, ponsel, sebelum sebuah tahap dinyatakan selesai.

| Ukuran | Target |
|---|---|
| LCP / INP / CLS | ≤ 2,5 s / ≤ 200 ms / ≤ 0,1 (NFR-003) |
| JavaScript publik | ≤ 160 KB gzip (NFR-003); hasil build 25 Des 2026: 104,3 KB |
| Foto hero | ≤ 250 KB per foto (NFR-003) |
| Lighthouse performa, ponsel | ≥ 90 **[usulan]** |

Caranya: WebP responsif dengan placeholder LQIP, foto di bawah lipatan dimuat belakangan, kode per halaman dipisah.

### 5.6 Animasi

Pustaka: `motion` (nama sekarang Framer Motion), diimpor dari `motion/react`. ADR-007 menggantikan ADR-004.

- Memakai `m` + `LazyMotion` dengan `domAnimation` yang dimuat belakangan. Menurut dokumentasi Motion: sekitar 5 KB di muatan awal dan 24 KB menyusul (komponen `motion` penuh sekitar 33 KB). `domMax` tidak dipakai; geser foto memakai scroll bawaan peramban.
- `MotionConfig` dengan `reducedMotion="user"` (bawaannya `"never"`) dan `nonce` CSP.
- Dipakai untuk: peralihan hero slider, munculnya seksi dan kartu secara berurutan, sorotan kartu, buka-tutup galeri dan menu.
- Animasi CSS yang sudah berjalan baik (pita, progres) tidak ditulis ulang.
- Isi slide hero pertama langsung terlihat tanpa menunggu pustaka; konten tidak boleh tersembunyi bila JS gagal (07 §6).

### 5.7 Responsif (wajib, permintaan engineer 25 Des 2026)

- Diperiksa pada lebar 320, 360, 375, 390, 430, 768, 1024, 1366, 1920 px dan HP rebah (844×390).
- Lulus bila: tidak ada gulir mendatar, tidak ada elemen saling menimpa, judul hero terlihat tanpa digulir.
- Di bawah 1001 px menu menjadi tombol (tertutup oleh Escape atau saat tautan dipilih). Tombol "Informasi SPMB" tetap terlihat; di bawah 375 px labelnya menjadi "SPMB".

### 5.8 Smooth (wajib, permintaan engineer 25 Des 2026)

- Animasi hanya `transform`, `opacity`, `clip-path` (CLAUDE §5), dapat disela di tengah jalan, dan menghormati `prefers-reduced-motion`. Tanpa `backdrop-filter` pada elemen yang menempel saat digulir.
- Ukuran lulus, gulir beranda di HP dengan prosesor diperlambat 4×: jeda bingkai p95 ≤ 20 ms **[usulan]**, CLS ≤ 0,1, tidak ada tugas panjang > 200 ms **[usulan]**.

### 5.9 PWA (wajib, permintaan engineer 25 Des 2026)

- Tiap host (portal dan 6 jenjang) dapat dipasang sendiri, karena peramban menganggap tiap subdomain aplikasi terpisah. **[usulan]** Nama dan warna mengikuti jenjang. Host admin tidak.
- Manifest lewat rute `/manifest.webmanifest` per host; service worker `public/sw.js` ditulis sendiri, tanpa paket baru (ADR-008).
- Aturan simpan: halaman HTML jaringan dulu, supaya suntingan admin langsung terlihat (BR-010); aset build dan font dari cache dulu (nama ber-hash); foto dari cache sambil diperbarui, dengan batas jumlah.
- Tidak pernah disimpan: `/daftar` (klik tetap terhitung), pratinjau, admin, permintaan selain GET, asal lain.
- Luring: halaman yang pernah dibuka tetap terbaca; selain itu tampil halaman berisi nama, alamat, telepon, dan WhatsApp.
- Ikon 192, 512, maskable, dan 180 px (iOS). Logo di proyek baru 360×339 px, jadi perlu berkas asli minimal 1024 px dari sekolah.
- iOS tidak menyediakan tombol pasang, jadi ditampilkan petunjuk "Bagikan, lalu Tambah ke Layar Utama".
- Notifikasi dorong tidak termasuk.

## 6. Model data

### 6.1 `content_blocks` (diperluas)

- `block_type` ditambah: `section`, `partner`, `curriculum`, `video`.
- Kolom baru: `link_url VARCHAR(255) NULL`, `link_label VARCHAR(40) NULL` (tombol hero, tautan logo).
- `section`: `label_small` = kunci seksi, `title` = judul, `body` = paragraf pembuka, foto opsional. Terbit = tampil, draf = disembunyikan. Seeder membuat semuanya. Dipakai juga untuk teks halaman jenjang, `/spmb`, footer, sambutan ketua ringkas (kunci `sambutan`), dan logo yayasan (foto pada kunci `identitas`). `unit_id` diisi bila teksnya khusus satu jenjang; yang menyunting tetap pengguna `all_units`.
- `partner`: `label_small` = `ptn` | `industri` | `strategis`.
- `video`: `label_small` = ID YouTube; gambar mini diunggah.
- `hero`, `ribbon` mulai dipakai situs; `activity` sudah dipakai teksnya, fotonya menyusul. Data seed disamakan dengan yang tampil sekarang.

### 6.2 Tabel baru

Semua mengikuti konvensi 04 §2 (`status`, `sort_order`, `lock_version`, kolom audit), `Revisionable`, dan alias morph.

| Tabel | Kolom isi | Media |
|---|---|---|
| `pages` | `slug`, `title`, `lead`, `body_html` (disanitasi), `is_system`, SEO | `cover`, `inline` |
| `albums` | `unit_id`, `slug`, `title`, `description`, `category` (kbm, munaqosyah, ekskul, upacara, outing, siswa, guru, lainnya), `event_date` | `gallery` (banyak) |
| `staff` + `staff_units` | `name`, `position`, `is_leader`; jenjang lewat pivot seperti `testimonial_units`, sehingga guru yang merangkap cukup diisi sekali | `photo` |
| `achievements` | `unit_id`, `title`, `description`, `level`, `year` | `photo` |
| `events` | `unit_id`, `title`, `description`, `starts_on`, `ends_on`, `location` | `photo` |
| `downloads` | `unit_id`, `title`, `period_label`, `url` | — |

Tanpa unit = milik yayasan (hanya pengguna `all_units`). Untuk `staff` berlaku aturan konten multi-unit (BR-014).

`staff` sengaja **tidak** punya kolom NUPTK, tempat lahir, atau tanggal lahir.

`downloads.url` hanya tautan `https` ke Google Drive/Docs atau `*.tiaraaksara.sch.id`. **[usulan]** Unggah PDF tidak dibuka, supaya kontrol unggahan (SEC-010, BR-012) tidak berubah.

### 6.3 Kolom tambahan

- `units`: `head_greeting TEXT`, `vision TEXT`, `missions JSON`, `graduate_profile JSON`, `subjects JSON`, `extracurriculars JSON`. Semua boleh kosong. Nama dan foto kepala diambil dari `staff` (`is_leader`).
- `facilities`: `slug`; koleksi media `gallery`.

### 6.4 Satu isi, satu tempat

| Isi | Tempat |
|---|---|
| Brosur | `downloads`; `contact.brochure` dipensiunkan |
| Teks dan syarat ambulans | halaman `ambulans` |
| Kartu ambulans di beranda | seksi `ambulans`; nyala/mati dan nomor dari `ambulance.*` |
| Visi, misi, motto, nilai, sejarah, sambutan lengkap | halaman `profil` |
| Sambutan ringkas di beranda | seksi `sambutan` |

Field admin yang belum ada ditambahkan: `contact.yayasan`, `contact.hours`, `spmb.steps` (**[usulan]** 1–6 langkah; 08 §6 sekarang menyebut 3, situs menampilkan 4). Kunci baru: `contact.app_url` (aplikasi Tiara Aksara Mobile).

## 7. Tombol Daftar dan nomor kontak

Keduanya diatur dari admin.

- Tombol Daftar menuju `/daftar` (T-027, BR-001): alamat dari Pengaturan SPMB atau per jenjang; host harus ada di allowlist; klik dihitung.
- Alamat bawaan sekarang `https://spmb.tiaraaksara.sch.id/` dan wajib diisi. Alamat yang benar harus dipastikan sebelum go-live (Q-03). Selama aplikasinya belum hidup, status jenjang diset tutup sehingga tombol mengarah ke WhatsApp (BR-002).
- Telepon, WhatsApp, email, alamat: Pengaturan Situs.

## 8. Data halaman dan admin

- Tiap halaman hanya menerima datanya sendiri (`page` di payload, 05 §2.1). Kode halaman dimuat terpisah.
- Foto dikirim sebagai `ResponsiveImage` (05 §2.1) dari media library. Foto tertanam di `resources/js/site/assets/` berhenti dipakai situs.
- Semua model baru menaikkan `content_version` saat terbit (BR-010), punya meta SEO, dan masuk sitemap.
- Pratinjau revisi merender data revisi; sekarang merender data contoh.
- Admin, grup Konten, bertambah: Halaman, Galeri, Guru & staf, Prestasi, Agenda, Unduhan. Tiap Resource punya Policy dan scope unit.

**Perbaikan yang wajib ikut:** simpan, hapus, dan urut-tarik blok portal sekarang langsung ke tabel tanpa mesin revisi. Pengguna `editor_konten` dengan `all_units` bisa mengubah halaman utama tanpa persetujuan, melanggar 06 §4 catatan 1 dan BR-003.

## 9. Pemindahan konten lama

Sumber: REST API publik WordPress (138 berita, 91 halaman, 2.838 media per 25 Des 2026). Tidak perlu database atau file cPanel.

| Konten lama | Cara masuk |
|---|---|
| Berita + gambar unggulan | Perintah impor (T-031), terbit dengan tanggal asli (Q-12: semua berita). Jenjang dari kategori WordPress; TPQ → TKQ; "Yayasan" → tanpa jenjang |
| Yang sudah tampil di situs baru (FAQ, kepala sekolah, logo, video, syarat ambulans) | Seeder, **terbit**, supaya tidak ada yang hilang |
| Foto fasilitas dan kegiatan | Perintah impor dengan peta halaman → fasilitas/album, sebagai draf |
| Teks profil, kurikulum, agenda, ekskul, visi misi, tautan brosur, prestasi, guru | Seeder konten lama, draf; yang sudah ada dilewati |
| Testimoni (10) | Draf tanpa izin; yang berasal dari siswa tidak bisa terbit (BR-004) |
| Alamat lama | Redirect 301 (FR-007, BR-008) |

- Foto hasil impor mendapat alt otomatis "{nama album}, foto {n}" yang bisa diperbaiki. **[usulan]** Ratusan alt tidak realistis ditulis manual sebelum go-live.
- Hanya media yang dipakai galeri dan berita yang diunduh. Kuota disk cPanel dicek sebelum impor (NFR-001 memproyeksikan media < 3 GB).
- Disunting sekolah sebelum terbit: salah ketik, nama jurusan SMK yang tidak seragam, teks SMK yang menyebut SMPIT, penyebutan TKQ/TPQ.

**Disetujui engineer:** daftar guru, serta nama dan foto siswa di prestasi dan galeri, masuk sebagai draf dan baru tayang setelah sekolah menerbitkannya; tanpa kolom izin tambahan.

## 10. Tahapan

Tiap tahap bisa dipakai sendiri, punya rencana kerja sendiri, dan berakhir dengan semua uji hijau.

1. **Sambungkan yang sudah ada** (tanpa migrasi): perbaikan simpan blok portal; foto media library ke situs; `/daftar`; field admin yang hilang; teks dan foto hero, kegiatan, fasilitas, berita, testimoni, ambulans, dan alur SPMB dari database; judul panel SPMB mengikuti status jenjang; "29 tahun" dihitung; berita yayasan tidak lagi terbuang; pratinjau memakai data revisi.
2. **Tampilan baru, halaman, dan jenis konten:** migrasi, admin, arah visual (§5.4), animasi (§5.6), beranda lengkap, halaman baru, tambahan halaman jenjang, berita (T-028), PWA (§5.9), uji ukuran layar dan kelancaran (§5.7, §5.8). Didahului contoh tampilan.
3. **Pemindahan konten:** impor, seeder konten lama, redirect.

## 11. Dokumen yang ikut diubah

PRD §5.1 (lingkup bertambah: galeri, guru, prestasi, agenda, unduhan, halaman), SRS (FR baru), 03 §4, ADR-007 dan ADR-008, CLAUDE.md §2 (baris animasi), 04-DATABASE, 05-ROUTES-ADMIN, 06 §5 (menu), 07 §3 dan §6, 08 §6, TASKS.md, Implementasi_Plan §6.

## 12. Diserahkan ke pembangun

Bentuk komponen tiap seksi dan halaman, nama kelas dan struktur folder, urutan task di dalam tahap, ukuran konversi foto galeri, rincian waktu animasi, dan pola uji. Semuanya mengikuti konvensi yang sudah ada.
