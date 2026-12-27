# 07 — Spesifikasi UI/UX

Acuan visual: **prototipe v5.1 "Galeri terang"** (`prototype/`, read-only). Situs publik memindahkan komponen prototipe ke `resources/js/site/` tanpa mengubah tampilan, lalu menambah tema gelap, data dari server, dan **mengganti dialog pendaftaran dengan tautan ke aplikasi SPMB**. Admin memakai Filament 5 (§8).

## 1. Prinsip

1. **Foto nyata, sedikit garis.** Bentuk lengkung (arch/soft) dan potongan model (cutout) menggantikan kartu bergaris dan tabel.
2. **Teks ringkas.** Satu gagasan per blok; paragraf ≤ 3 kalimat.
3. **Satu identitas per unit.** Struktur sama, warna tema berbeda; Pesantren memakai hero malam.
4. **Satu tujuan jelas:** setiap halaman unit mengantar ke "Daftar" unit itu.
5. **Motion menjawab konten**, bukan hiasan (§6).
6. **Aksesibel di dua tema** (NFR-007), diuji otomatis di T-035.

## 2. Design Token

### 2.1 Tipografi

| Peran | Font | Ukuran (mobile → desktop) | Catatan |
|---|---|---|---|
| Display (H1 hero) | Plus Jakarta Sans 700 | 40 → 76 px, line-height 1.08, `-0.025em` | Per kata muncul berurutan (RevealWords) |
| Judul slide hero portal (bilah di bawah banner) | Plus Jakarta Sans 700 | 14–15 px, 1.35, maksimal 2 baris | §3.1.1; bannernya sudah memuat tulisan besar |
| H2 seksi | Plus Jakarta Sans 700 | 30 → 48 px, 1.14 | Di tengah dengan bintang delapan; kiri bila berbagi baris dengan kendali |
| H3 kartu | Plus Jakarta Sans 700 | 18 → 24 px | — |
| Angka statistik | Plus Jakarta Sans 700 | 38 → 68 px | Di tengah kolom |
| Body | Plus Jakarta Sans 400 | 16 → 17 px, 1.65 | Maks 68 karakter per baris |
| Kecil/label | Plus Jakarta Sans 500–600 | 13 → 14 px | Sentence case, tanpa huruf kapital semua |
| Arab | Amiri | 22 → 30 px | `lang="ar" dir="rtl"` |

Font situs di-self-host via `@fontsource`, `font-display: swap`. Satu keluarga untuk situs dan admin, atas keputusan engineer (25 Des 2026; menggantikan Lora + Nunito).

### 2.2 Variabel CSS

Semua warna diekspos sebagai triplet RGB agar bisa dipakai Tailwind `rgb(var(--brand) / <alpha-value>)`:

```css
:root {                      /* tema terang (default) */
  --paper: 255 255 255;  --ink: 18 41 64;  --muted: 83 102 123;  --line: 218 234 246;
  --surface: 242 248 254;  /* kartu/panel */
  --night: 10 58 92;       /* bidang gelap portal */
}
.dark {
  --paper: 11 21 33;     --ink: 230 238 247; --muted: 158 174 194; --line: 33 52 72;
  --surface: 18 31 47;
}
.theme-scope {               /* per unit, §2.3 */
  --brand: var(--brand-light); --soft: var(--soft-light);
  --tint: var(--tint-light);   /* teks sorot kecil */
  --glow: var(--soft-light);   /* sorotan & fokus di bidang gelap */
}
.dark .theme-scope { --brand: var(--brand-dark); --soft: var(--soft-dark); --tint: var(--tint-dark); }
```

`--tint-light/-dark` dihitung `ThemeScope`: sama dengan `brand`/`brandDark` bila sudah ≥ 4,5:1 di atas `soft`/`softDark`, selain itu digeser bertahap menuju `deep` (terang) atau putih (gelap). Kertas lebih kontras daripada `soft`, jadi satu nilai aman di keduanya (NFR-007).

`ThemeScope` menulis `--brand-light/-dark`, `--soft-light/-dark`, `--deep`, dan `--cta` (ujung terang tombol utama: `accentText` bila ada, selain itu `brand`) ke elemen pembungkus. Netralnya bernada biru. Token ini hanya untuk bundle situs; admin memakai tema Filament (§8).

### 2.3 Tema Unit

| Unit | brand | deep | accent | soft | brand-dark* | soft-dark* | Catatan |
|---|---|---|---|---|---|---|---|
| Portal | `#0764B0` | `#074B83` | `#2695F2` | `#E2F1FD` | `#6EBEFB` | `#102637` | Biru langit dari poster referensi pengguna (26 Des 2026); menggantikan teal |
| TKQ | `#0E6B63` | `#073E3A` | `#F2B84B` | `#ECF5F2` | `#51948F` | `#142725` | — |
| TKIT | `#D6563A` | `#7A2A1B` | `#F6C445` | `#FCEEE6` | `#D9644A` | `#2A1A15` | Kontras brand di putih 4,0:1 → teks kecil & tombol pakai `#C54F35` (4,6:1) |
| SDIT | `#1D5FA8` | `#0E2D56` | `#3EAE6A` | `#EAF1FA` | `#5C8CC0` | `#141E2B` | — |
| SMPIT | `#7B1E33` | `#3E0C19` | `#CDA856` | `#F8ECEE` | `#B07885` | `#24161A` | — |
| SMKIT | `#1A4A60` | `#0D202C` | `#26BEB2` | `#E9F1F4` | `#718F9C` | `#14212A` | — |
| Pesantren | `#164839` | `#071E18` | `#D4AF5F` | `#ECF2EE` | `#6F8E84` | `#14221D` | Hero malam (`night: true`) di kedua tema |

\* Nilai tema gelap dihitung agar kontras teks brand terhadap `--paper` gelap ≥ 5:1; diverifikasi ulang di T-024 dengan uji kontras otomatis.

**Warna emas tidak dipakai lagi** di situs publik (keputusan engineer, 25 Des 2026; menyimpang dari prototipe). Tombol utama: gradien `--cta` → `--deep` bertulisan putih; di bidang gelap (hero malam, panel SPMB, footer) tombolnya putih bertulisan `--deep`. Kolom `accent` di tabel ini tetap ada di data tema, tetapi tidak dipakai CSS situs.

Tema unit disimpan di `units.theme` (JSON hex) dan dikonversi ke triplet RGB di server.

### 2.4 Bentuk, Ruang, Bayangan

| Token | Nilai |
|---|---|
| Radius | `soft` 28 px (foto), `arch` 999px 999px 28px 28px (foto lengkung), tombol 999 px |
| Spasi seksi | 80 px desktop, 48 px mobile (atas dan bawah); grid 12 kolom, gutter 24 px, lebar konten maksimal 1240 px (jarak tepi 5% layar, 20–60 px) |
| Bayangan | Hanya pada dialog & menu mengambang: `0 24px 60px -20px rgb(var(--deep) / .35)` |
| Fokus | `outline: 3px solid rgb(var(--brand)); outline-offset: 3px` di semua elemen interaktif; di footer dan bidang gelap memakai `--glow` |

## 3. Halaman Publik

### 3.1 Portal (`site/Portal`)

```text
┌───────────────────────── Navbar (transparan → solid saat gulir) ──── [Tema ☾] [Informasi SPMB ↗] ┐
│ HERO slider banner di bidang malam (§3.1.1)                                               │
├── Pita keunggulan (diam, petak 4/2 kolom) ────────────────────────────────────────────────┤
│ ANGKA: 4 angka berhitung                                                                 │
│ TENTANG: cerita yayasan, 1 foto lebar + 2 foto, kutipan → /profil   (engineer, 26 Des)    │
│ JENJANG "Lima pintu": 5 lengkung tinggi bergradasi warna unit; di HP digeser              │
│ LEMBAGA TERKAIT: panel Pesantren Daar el-'Allaamah → situsnya (tab baru)                  │
│ BERITA: slider 9 terbaru → /berita · AGENDA (3) → /agenda   (engineer, 26 Des 2026)       │
│ SAMBUTAN KETUA (foto besar + sambutan) · PIMPINAN · 10 ALASAN · KURIKULUM                 │
│ FASILITAS: rel geser → /fasilitas · PRESTASI (3) → /prestasi                              │
│ KEHIDUPAN: mozaik + 8 foto → /galeri · VIDEO · TESTIMONI                                  │
│ LOGO PTN & mitra · FAQ umum · AMBULANS (kartu ringkas → /ambulans)                        │
└── Footer: kontak, peta, 5 jenjang + lembaga terkait, media sosial, tautan halaman ────────┘
```

**Lembaga terkait** (yayasan, 27 Des 2026). Pondok Pesantren Daar el-'Allaamah didirikan orang yang sama tetapi bernaung di Yayasan Daar el-'Allaamah, jadi tidak dihitung sebagai jenjang (`config tiara.units.pesantren.affiliated`). Ia tidak muncul di kartu jenjang, deretan kepala sekolah, status SPMB yayasan, hero, dan "Jenjang Lain"; di footer dan pencarian masuk kelompok "Lembaga Terkait". Panel beranda (blok `section` `lembaga-terkait`: judul, isi, tautan, teks tombol) tampil dengan redaksi bawaan selama bloknya belum dibuat; blok draf menyembunyikannya. Di halaman pesantren sendiri, footer dan bagian bawahnya menautkan kelima sekolah Tiara Aksara sebagai lembaga terkait.

**Kolom footer** tanpa garis pemisah tegak (keputusan engineer, 26 Des 2026; menyimpang dari prototipe); tautan "Buka di Google Maps" berikon pin warna asli Google Maps.

**Tombol aplikasi di footer** (portal dan unit; komponen `AppLinks`): di bawah ikon media sosial, "Unduh di Google Play" bila `contact.app_url` diisi dan "Unduh di App Store" bila `contact.app_ios_url` diisi; buka tab baru. Keduanya kosong: tidak ada tombol.

**Baris bawah footer** (portal dan unit): kiri "© {tahun} {nama yayasan}"; kanan "Dikembangkan oleh PT Sintech Berkah Abadi", nama perusahaan bertautan ke `https://sintechabadi.com/` (buka tab baru). Menggantikan tulisan alamat domain (keputusan engineer, 26 Des 2026; menyimpang dari prototipe). Teks ini tetap di kode, bukan pengaturan admin.

**Isi dari admin:** judul, paragraf, dan foto tiap seksi berasal dari blok `section`; blok draf menyembunyikan seksinya, dan seksi tanpa isi tidak dirender. Menu header, footer, dan pencarian hanya menautkan yang berisi. Label antarmuka (tombol, "Lihat semua …") tetap di kode.

**Cerita yayasan dan sambutan ketua** (permintaan engineer, 26 Des 2026). "Tentang" (blok `section` `sambutan`): foto utama mendatar 3:2 dengan sudut daun, di bawahnya paling banyak dua foto 4:3 (satu saja: selebar kolom, 2:1); foto tambahan berasal dari baris kedua dan ketiga berkunci sama. "Sambutan ketua" (blok `section` `sambutan-ketua`): judul, kalimat sambutan besar, nama dan jabatan ketua, tautan "Baca sambutan lengkap" → `/profil`, dan foto lengkung berbingkai (foto seksi, atau foto ketua bila kosong); di ponsel foto di atas. Tanpa teks sambutan seksinya tidak dirender dan nama ketua tampil di bawah cerita yayasan seperti semula.

**Angka:** tiap angka berupa kartu berlatar lembut dengan bintang delapan kecil dan warna sendiri, bergiliran: biru portal, lalu TKIT, SDIT, SMPIT (permintaan engineer, 25 Des 2026). Dua kolom di ponsel, empat mulai 1024 px.

**Butir alasan dan kurikulum** (permintaan engineer, 25 Des 2026): kartu rata dalam petak (ponsel 1 kolom, lalu 2; mulai 1024 px 3–5 kolom mengikuti jumlah butir). Ikon dipilih dari kata kunci judul (`lib/ikon.ts`) dan tidak berulang dalam satu daftar; judul tanpa kata kunci memakai ikon cadangan. Ikon tampil polos tanpa pembungkus. Warna kartu bergiliran seperti kartu angka: portal, TKIT, SDIT, SMPIT (`lib/warna.ts`). Pilar halaman jenjang memakai kartu yang sama; kartu programnya tetap putih dengan ikon berwarna bergiliran (SMKIT: singkatan kompetensi sebagai ganti ikon).

**Poles kartu butir dan testimoni** (permintaan engineer, 26 Des 2026). Kartu butir (alasan, kurikulum, pilar jenjang; kelas `kartu-butir`): gradasi `--brand` 4–12% bergaris tipis, sudut "daun" 44/16 px berselang, bintang khatam diam di sudut, garis pendek di bawah judul; mulai 640 px rata tengah, di ponsel ikon tetap di samping. Sorot: kartu terangkat, bintang berputar 22,5°, garis melebar (dimatikan bila gerak dikurangi). Testimoni: satu kartu putih di tengah bersudut daun dengan dua bintang khatam, tanda kutip, kalimat rata tengah, lencana inisial nama (tanpa foto), lalu kontrol: sebelumnya, bilah progres, hitungan, berikutnya, jeda.

**Rel fasilitas dan slider berita** (permintaan engineer, 25 Des 2026): kartu seragam (fasilitas lengkung 3:4, berita foto 16:11), tombol sebelumnya/berikutnya, bisa diseret dan digeser jari, panah papan ketik saat rel terfokus. Bergeser sendiri (berita tiap 4 dtk), tertahan saat disorot atau fokus, dan diam bila gerak dikurangi. Seretan tetikus tidak membuka tautan. Fasilitas ≤ 4 muat sekaligus mulai 1024 px, jadi tombolnya disembunyikan. Berita: 1 kartu di ponsel, 2 mulai 640 px, 3 mulai 1024 px; beranda dan halaman jenjang memakai komponen yang sama.

**Pencarian** (permintaan engineer, 25 Des 2026): ikon kaca pembesar di header semua halaman, juga Ctrl+K / ⌘K, membuka popup (`<dialog>` bawaan). Mencari di data halaman yang sudah termuat (jenjang, halaman, program, fasilitas, berita, tanya jawab) tanpa rute server. Panah menelusuri hasil, Enter membuka yang teratas, Esc menutup.

**Header dan menu ponsel** (permintaan engineer, 25 Des 2026): di bawah 640 px header hanya berisi nama, cari, pengalih tema (ikon saja), dan menu; tombol "Informasi SPMB" pindah ke dalam menu. Di bawah 360 px logo dan judul sedikit mengecil, dan tombol "Beranda" di `/spmb` menjadi ikon rumah, agar nama yayasan tetap satu baris. Menu ponsel berupa daftar baris 19 px dengan garis pemisah dan panah, diikuti tombol pendaftaran selebar layar. Selama menu terbuka, tombol yang sama di header disembunyikan.

**Kartu angka**: tiap kartu memakai ikon sesuai labelnya (ditebak dari kata kuncinya), tanpa pembungkus. **Pita keunggulan dan kartu angka** bergaya lembut (engineer, 26 Des 2026): latar `--brand` 9% bergaris tipis, warna bergantian portal/TKIT/SDIT/SMPIT, tulisan `--head`, ikon `--tint`. Tiap butir pita juga berikon sesuai isinya. Pita **diam** untuk semua orang (petak 2 kolom, 4 mulai 900 px), sehingga tidak perlu tombol jeda. Tombol jeda slider, teks berjalan, dan testimoni sengaja halus, dengan bidang sentuh tetap 44 px. Ikon media sosial di footer memakai warna asli tiap layanan. Kartu angka bersudut "daun" berselang-seling dengan bintang khatam di sudut (diam bila animasi dimatikan).

Beranda **tidak** punya panel pendaftaran (keputusan engineer, 25 Des 2026; panel kubah dihapus). Pintu SPMB di beranda hanya tautan "Informasi SPMB" di header (menu pada ponsel) dan hero; alur dan brosur ada di `/spmb`.

**Kartu jenjang tanpa foto** (engineer, 26 Des 2026): urutan gambarnya foto model, foto hero 2, foto hero 3; bila ketiganya kosong, logo jenjang (blok `section` `identitas` khusus jenjang itu) tampil utuh di lingkaran putih; tanpa logo, bintang khatam.

**Jarak tepi:** semua isi, termasuk rel geser dan pita, berada di dalam `.wrap` sehingga jarak kiri dan kanan sama. Hanya warna latar seksi yang selebar layar.

**Tanya jawab** (portal, SPMB, unit; komponen `FaqList`): kartu sewarna footer halamannya (`night` di portal dan SPMB, `deep` di unit), teks putih, pertanyaan 18 px (20 px mulai 640 px), jawaban 17 px. Portal dan SPMB: dua kolom berdiri sendiri mulai 1024 px, satu kolom di bawahnya. Unit: judul di kiri, satu kolom daftar di kanan.

#### 3.1.1 Hero slider dan navbar portal

Menggantikan kolase tiga foto prototipe (keputusan engineer, 25 Des 2026), lalu hero "gerbang lengkung" diganti model kartu banner ("Model C", engineer, 26 Des 2026).

- **Isi slide** mengikuti blok konten `hero` (04 §5.2): judul, kalimat, foto mendatar 1890×1063, foto tegak opsional 1063×1890 untuk ponsel, dan satu tautan. Foto tegak dipakai (di bawah 640 px) hanya bila **semua** slide memilikinya, supaya tinggi kartu tidak melompat.
- **Susunan:** kartu banner di tengah (utuh, tanpa teks di atasnya), tetangganya mengintip miring di kiri-kanan, latar bercahaya dari salinan kecil foto aktif. Di bawahnya bilah kaca berisi judul (`h2`), kalimat, tautan slide, penanda, dan jeda; chip status SPMB dan usia yayasan. `h1` halaman adalah nama yayasan, hanya untuk pembaca layar.
- "Informasi SPMB" di header. Di dalam slider tombolnya hanya muncul di bawah 640 px, karena header ponsel tidak memuatnya. Tautan slide mengikuti blok (`/#seksi` menggulir, selain itu tautan biasa; kosong = tidak ada).
- **Putaran** 6 dtk, digerakkan selesainya bilah progres. Tertahan saat bilah disorot atau fokus papan ketik ada di dalam slider. Ada panah, penanda slide, jeda/putar, seret tetikus pada kartu, geser jari (≥ 48 px), dan klik kartu samping.
- **Animasi:** pembukaan sekali, zoom pelan, kilau saat kartu tiba, latar "bernapas", teks bilah naik, kartu miring mengikuti kursor. **Tetap bergerak walaupun `prefers-reduced-motion: reduce`** (keputusan engineer, 26 Des 2026; pengecualian dari §6), sehingga tombol jeda wajib selalu ada. Selama popup terbuka gerak ditahan.
- **Ukuran:** lebar kartu selebar isi halaman tetapi tidak lebih tinggi dari sisa layar; di 1366×700 bilah terlihat tanpa menggulir. Tidak ada gulir mendatar.
- **Tanpa slide terbit:** bidang malam berisi nama yayasan dan dua tombol.
- **Navbar:** tembus di atas hero, menjadi padat setelah digulir ≥ 24 px (tinggi tetap 80 px, tanpa blur). Menu portal: Profil, Jenjang, Fasilitas, Kegiatan, Berita; satu garis meluncur ke item yang disorot atau difokus.

### 3.2 Unit

Hero bertema unit (Pesantren: langit malam, bulan sabit, bintang berkedip) → fakta singkat → sambutan kepala → visi dan misi → pilar → profil lulusan → program/kompetensi (SMKIT: 4 kompetensi bertag) → mata pelajaran dan ekstrakurikuler (wajib/pilihan) → keseharian (garis waktu tergambar saat terlihat) → guru → prestasi → galeri (foto membuka penampil, §3.7) → testimoni unit → berita → FAQ unit → panel SPMB unit (§4) → jenjang lain. Seksi tanpa isi atau berstatus draf tidak tampil, begitu juga menunya.

### 3.3 Berita & Lainnya

- Halaman domain utama (`/profil`, `/kurikulum`, `/ambulans`, `/halaman/{slug}`, `/fasilitas`, `/prestasi`, `/galeri`, `/agenda`, `/unduhan`): header berisi menu berupa tautan, satu H1, lalu isi; daftar kosong diberi satu kalimat penjelas. Kodenya dimuat terpisah dari beranda. Halaman teks: lebar baca 880 px.
- `/profil` (engineer, 26 Des) yang isinya punya dua `h2` atau lebih: lebar 1160 px dengan daftar isi "Di halaman ini" (menempel di kiri pada ≥1024 px; deretan chip geser di bawahnya). Tampilan tiap bagian mengikuti bentuk isinya, bukan judulnya: ≥2 `h3` → petak kartu 2 kolom; hanya daftar → panel berbutir bintang; satu paragraf ≤320 huruf → panel pernyataan; selain itu teks biasa. Staf yayasan berderet rata tengah.
- Potret orang tidak memakai latar LQIP (foto potongan tembus pandang jadi berbayang); bingkai lengkungnya bergradasi warna unit.
- Pratinjau revisi diberi penanda "Pratinjau — belum terbit" di kiri bawah.

- Daftar berita: grid 3 kolom (1 di mobile), sampul `soft`, filter unit sebagai chip.
- Daftar dan detail berita memakai menu header yang sama dengan beranda hostnya, dengan "Berita" tertandai; di host jenjang ada "Beranda" untuk kembali. Pada 1024–1279 px jarak menu dirapatkan dan judul header 16 px agar nama jenjang tetap satu baris.
- Detail: lebar baca 680 px, sampul penuh, tanggal WIB, tombol bagikan WhatsApp. Mulai 1024 px ada kolom samping "Berita Terbaru" (5 berita, lengket); di bawahnya daftar itu pindah ke bawah artikel. "Berita Lainnya" (3 kartu) selalu di bawah. Berita yang tampil di satu daftar tidak diulang di daftar lain (permintaan engineer, 25 Des 2026).
- 404/500: ilustrasi lengkung + tautan 6 unit + tombol beranda.
- Privasi: teks dari pengaturan + tanggal pembaruan.

### 3.4 Navigasi Antar Host

Tautan unit memakai path di domain utama (`/sd`, ADR-009), diturunkan dari data halaman (`Unit.path`). Menu mobile: panel geser dari kanan, fokus terkunci, `Esc` menutup.

### 3.5 Aplikasi Terpasang (ADR-008)

- Tombol "Pasang aplikasi" ada di menu ponsel, hanya bila peramban bisa memasang dan situs belum terpasang. Di iOS tombol menampilkan petunjuk "Di Safari, ketuk Bagikan, lalu Tambah ke Layar Utama."
- Ikon di `public/images/pwa/` (192, 512, maskable 512, iOS 180), dibuat dari logo yayasan.
- Halaman `/luring` memakai tata letak halaman galat: tanpa aset build, terang dan gelap.

### 3.6 Aksi Melayang

Pojok kanan bawah semua halaman publik (permintaan engineer, 25 Des 2026), di bawah header, menu ponsel, dan popup pencarian (z-30).

- **Chat:** bulatan warna unit berikon balon chat berhati (bukan logo WhatsApp) dengan denyut halus (mati bila animasi dimatikan), membuka WhatsApp di tab baru; pesan awalnya menyebut nama unit (portal: "Tiara Aksara"). Nomor: di halaman jenjang (termasuk beritanya) memakai WhatsApp jenjang (`units.whatsapp_e164`), kosong = `contact.whatsapp`; berlaku juga untuk tombol "Tanya panitia"/"Tanya lewat WhatsApp" dan baris WhatsApp di footer jenjang (engineer, 26 Des 2026). Tanpa nomor, bulatan tidak tampil. Jam layanan tidak ditampilkan di sini (engineer, 26 Des 2026), tetap ada di footer.
- **Sapaan sekali** (engineer, 26 Des 2026): 2,5 dtk setelah pengunjung menggulir lewat layar pertama (500 px) muncul balon "Assalamu'alaikum / Ada yang bisa kami bantu?" di atas tombol (di layar pertama ia menutupi tombol slide; bersembunyi bila kembali ke atas), hilang sendiri sesudah 8 dtk (tertahan selama disorot atau difokus), bisa ditutup, dan menuju WhatsApp bila diklik. Menunggu popup pengumuman ditutup. Sekali per peramban per situs, ditandai `localStorage('tiara_sapa')`, bukan cookie (SEC-021).
- **Kembali ke atas:** muncul setelah digulir lebih dari 500 px, ditumpuk di atas tombol chat. Gulir halus (langsung bila `prefers-reduced-motion`), fokus pindah ke header.
- Baris bawah footer diberi ruang agar tidak tertutup tombol.

### 3.7 Penampil Foto

Semua petak foto (beranda, halaman jenjang, album, galeri halaman) membuka foto di atas halaman (permintaan engineer, 25 Des 2026), tanpa berpindah alamat dan tanpa tab baru.

- `<dialog>` bawaan selayar penuh: foto utuh (`object-contain`), penghitung, keterangan dari alt foto, tombol tutup, sebelumnya, dan berikutnya. Halaman di belakang tidak bergulir.
- Berpindah dengan tombol, panah kiri/kanan, atau geser jari (≥ 48 px), berputar di ujung. `Esc`, tombol tutup, atau klik ruang kosong menutup; fokus kembali ke foto pemicu.
- Petak di beranda dan halaman jenjang menyertakan tautan "Lihat album {judul}".
- Foto tetap tautan biasa: Ctrl/⌘+klik membuka tab baru. Kartu album di `/galeri` membuka halaman albumnya.

### 3.8 Popup Pengumuman & Teks Berjalan

Diisi dari menu admin Konten → Pengumuman (permintaan engineer, 26 Des 2026), untuk semua situs atau satu unit (BR-015). Jadwal memakai tanggal WIB dan diperiksa di peramban karena halaman di-cache.

- **Popup:** `<dialog>` di tengah layar: gambar utuh (tidak dipotong, alt wajib), judul, isi singkat, satu tombol tautan. Muncul di halaman publik mana pun yang pertama dibuka, sekali sehari per pengunjung (tanda disimpan di `localStorage` dan cookie `tiara_popup`); isi yang diubah muncul lagi. Ditutup dengan tombol, `Esc`, atau klik di luar.
- **Teks berjalan:** baris "Pengumuman" tepat di bawah slider portal dan hero unit, di atas pita keunggulan. Semua pengumuman yang berlaku tampil berurutan, masing-masing boleh bertautan dan bertanggal. Berhenti saat disorot, punya tombol jeda. **Tetap bergerak walaupun `prefers-reduced-motion: reduce`** (keputusan engineer, 26 Des 2026; pengecualian dari §6), sehingga tombol jeda wajib selalu ada. Tersembunyi bila tidak ada yang berlaku.

## 4. Tombol Daftar & Panel SPMB

Dialog 4 langkah di prototipe (`Registration.tsx`) **dihapus**. Komponen `RegisterButton` menjadi tautan biasa `<a href="/daftar?unit={slug}&src={posisi}">` (bukan `target="_blank"`, agar tombol Kembali berfungsi).

| Status unit (`spmb_status`) | Tombol | Panel SPMB |
|---|---|---|
| `open` | "Daftar di {unit}" (tombol utama, §2.3) | Label periode + 3 langkah singkat dari pengaturan + tombol |
| `soon` | "Segera dibuka" (nonaktif) + tautan "Tanya panitia" (WhatsApp) | Label periode + "Pendaftaran dibuka {tanggal}" |
| `closed` | "Tanya panitia" (WhatsApp) | "Pendaftaran sedang ditutup" + kontak |

- Portal: header dan menu ponsel berisi **satu** tautan "Informasi SPMB" yang membuka `/spmb` di tab baru (keputusan engineer, 25 Des 2026; menggantikan pemilih enam jenjang, yang saat SPMB ditutup menjadi enam tombol "Tanya panitia" yang sama). Halaman unit tetap punya satu tombol unitnya.
- **Halaman `/spmb`:** ringkasan status ("Pendaftaran dibuka untuk N jenjang" / "segera dibuka" / "sedang ditutup"), satu tombol WhatsApp, brosur (bila lebih dari satu, menuju `/unduhan`), tautan "Panduan pendaftaran" bila halaman `panduan-pendaftaran` terbit, tautan "Unduh aplikasi Tiara Aksara Mobile" bila `contact.app_url` diisi, status lima jenjang (tombol daftar hanya pada yang `open`; lembaga terkait tidak termasuk), alur, dan pertanyaan umum. Header berisi tautan "Beranda" saja.
- Badge kecil "SPMB dibuka" di kartu jenjang portal bila `open`.
- Teks tautan menjelaskan tujuan: "Daftar di SDIT Tiara Aksara"; ikon `arrow-up-right` kecil + teks khusus pembaca layar ", membuka aplikasi pendaftaran …" **sesudah** teks tombol. Jangan memakai `aria-label`: ia menggantikan teks yang terlihat (melanggar WCAG 2.5.3, gagal axe).

## 5. Tema Gelap (FR-008)

- Toggle tiga keadaan di header situs: Terang / Gelap / Ikuti perangkat (default).
- Disimpan di `localStorage('tiara-theme')` (dibungkus try/catch) + cookie `tiara_theme` (`SameSite=Lax`, 1 tahun) agar server bisa memberi kelas `dark` sebelum render.
- Karena halaman di-cache penuh (BR-010), kelas `dark` diterapkan oleh skrip inline kecil ber-nonce di `<head>` (bukan oleh server), sehingga satu salinan cache melayani kedua tema tanpa kedip.
- Foto tidak diubah; overlay hero menyesuaikan token; cutout model memakai latar `--soft-dark`.
- Uji: axe-core + kontras di kedua tema untuk beranda dan 6 halaman jenjang (T-035).
- Teks redup minimal `ink/70` (footer: `white/70`); opasitas di bawahnya tidak mencapai 4,5:1.
- Warna unit untuk teks kecil dipasang lewat kelas (`--cta` di terang, `--tint` di gelap), bukan inline style yang mengalahkan `.dark`.

## 6. Motion

| Pola | Penerapan | Durasi/easing | `prefers-reduced-motion: reduce` |
|---|---|---|---|
| Hero masuk | Unit: judul per kata, foto. Portal: kartu naik, tetangga masuk dari samping | 700–1100 ms, `cubic-bezier(.22,.8,.2,1)` | Unit: fade 300 ms tanpa geser. Slider portal: tetap (§3.1.1) |
| Hero slider | Ganti slide: kartu meluncur, teks bilah naik, kilau | 900 ms kartu, 500 ms teks; putaran 6 dtk | Tetap bergerak; tombol jeda (§3.1.1) |
| Navbar | Latar memadat saat digulir, garis menu meluncur | 300 ms | Tanpa transisi gerak |
| Reveal seksi | `.reveal`, `.reveal-img` (tirai clip-path) saat masuk layar | 600–800 ms | Fade saja |
| Counter | Angka statistik | 1,4 s ease-out | Tetap berjalan (bukan gerak spasial) |
| Testimoni | Autoplay 6,5 dtk + bar progres; tombol jeda/putar | 500 ms slide | Fade; autoplay tetap, jeda saat fokus atau lewat tombol |
| Parallax | `[data-speed]` di hero | — | Mati |
| Ken Burns | Foto hero unit | 18 s | Mati |
| Zoom slider | Foto kartu aktif, latar slider | 6,5 dtk; latar 14 dtk | Tetap (§3.1.1) |
| Tilt kartu | Desktop pointer halus | 200 ms | Mati |
| Bintang | Bintang Pesantren | lambat (3 s) | Mati |
| Menu mobile | Masuk/keluar | 220 ms | Fade 120 ms |
| Ikon toggle tema | Swap matahari/bulan | 250 ms | Instan |

Aturan: hanya `transform` dan `opacity` (dan `clip-path` untuk tirai), tanpa `filter: blur`; admin memakai animasi bawaan Filament saja; konten tidak boleh tersembunyi bila JS gagal (kelas `js` pada `<html>` mengaktifkan state awal reveal).

## 7. Teks Situs

**Judul** situs publik (hero, seksi, kartu, berita, halaman 404/500/luring) memakai huruf besar-kecil: huruf pertama tiap kata kapital, kecuali kata tugas (di, ke, dari, dan, yang, untuk, …) di tengah judul (keputusan engineer, 25 Des 2026). Judul dari CMS dirapikan saat tampil oleh `lib/judul.ts`. Tombol, chip status, pertanyaan FAQ, dan paragraf tetap kalimat biasa; panel admin tidak berubah.

| Kondisi | Teks |
|---|---|
| Tombol utama unit | "Daftar di {unit}" |
| Pendaftaran belum buka | "Segera dibuka" · "Tanya panitia" |
| Pendaftaran tutup | "Pendaftaran sedang ditutup. Tanya panitia lewat WhatsApp." |
| Berita kosong | "Belum ada berita untuk unit ini. Lihat berita semua unit." |
| 404 | "Halaman tidak ditemukan. Pilih jenjang di bawah atau kembali ke beranda." |

## 8. Panel Admin (Filament 5)

### 8.1 Tampilan

- Tema bawaan Filament dengan lapisan CSS biasa (`resources/css/filament/admin/theme.css`, ADR-006). Warna primer biru langit `#0764B0`, sama dengan portal (§2.3; engineer, 26 Des 2026, menggantikan teal), netral Slate; font Plus Jakarta Sans lokal, favicon.
- Identitas: sidebar biru tua `#0A3A5C` berpola khatam dengan lambang beralas putih; halaman masuk berlatar sama, kartunya berpuncak lengkung. Tanpa animasi tambahan (§6).
- Dasbor: sapaan "Assalamu'alaikum, {nama}"; kartu statistik berwarna sesuai keadaan (peringatan jingga, info biru, baik hijau, bahaya merah).
- Dark mode bawaan Filament aktif (standar Sintech).
- Bahasa Indonesia (`id`), format tanggal `d MMM yyyy HH.mm` WIB.
- Sidebar dapat diciutkan; grup navigasi 06 §5; badge jumlah di "Perubahan menunggu".

### 8.2 Pola Form Konten

- Form panjang dibagi **Tab** (Unit: Identitas · Tema · Isi · Program · Foto · SPMB & kontak · SEO).
- Bidang foto menampilkan pratinjau, wajib alt text (BR-005), opsi "Gambar dekoratif".
- Pilihan warna tema menampilkan kontras terhadap putih & latar gelap; < 4,5:1 → peringatan.
- Banner atas form: status (Terbit / Menunggu persetujuan / Draf), tombol "Pratinjau di situs", riwayat revisi.
- Halaman tinjau revisi: kolom "Sebelum" dan "Sesudah" per bidang yang berubah (diff teks), foto lama/baru berdampingan.

### 8.3 Label Aksi & Notifikasi

| Aksi | Tombol | Notifikasi |
|---|---|---|
| Simpan langsung (penerbit) | "Simpan & terbitkan" | "Perubahan diterbitkan." |
| Ajukan (non-penerbit) | "Ajukan perubahan" | "Perubahan diajukan. Peninjau akan diberi tahu." |
| Setujui | "Setujui & terbitkan" | "Disetujui dan diterbitkan." (ke pengaju: "Perubahan Anda pada {judul} sudah tayang.") |
| Tolak | "Tolak" (wajib alasan) | "Ditolak." (ke pengaju: "Perubahan pada {judul} dikembalikan: {alasan}") |
| Pulihkan versi | "Pulihkan versi ini" | "Versi {tanggal} dipulihkan." |
| Pratinjau | "Pratinjau di situs" | Tautan berlaku 30 menit |
| Konflik | — | "Konten sudah diubah orang lain sejak revisi ini dibuat. Buka versi terbaru lalu ajukan ulang." |
