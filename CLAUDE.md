# CLAUDE.md — TIARA-WEB

Instruksi kerja untuk Claude Code (dan agent lain lewat `AGENTS.md`). Baca seluruh file ini sebelum task pertama setiap sesi.

## 1. Proyek

Portal yayasan + 6 situs unit (TKQ, TKIT, SDIT, SMPIT, SMKIT, Pesantren) di alamat path pada `tiaraaksara.sch.id` (`/tkq`, `/tk`, `/sd`, `/smp`, `/smk`, `/daarel-allaamah`; ADR-009), plus admin CMS di `admin.`. **Pendaftaran siswa ada di aplikasi SPMB terpisah**; situs ini hanya menautkan lewat `/daftar` dan mencatat jumlah klik. Pemilik: Yayasan Sekolah Islam Tiara Aksara. Pengembang: PT Sintech. Produksi: **shared hosting cPanel**.

## 2. Stack (terkunci — jangan ganti tanpa ADR)

- **PHP 8.5** · **Laravel 13.x** · struktur `app/Domain/*` + `app/Filament/*`
- Admin: **Filament 5.x** (Livewire 4) — tema bawaan + warna yayasan, tanpa tema kustom Tailwind 4 (ADR-006)
- Situs publik: **React 19 + TypeScript strict + Vite**, **Tailwind CSS 3.4** (`darkMode: 'class'`), shadcn/ui Accordion (Radix), lucide-react, `motion` (`motion/react`, `m` + `LazyMotion`) + animasi CSS (ADR-007). Tanpa Inertia, tanpa SSR (ADR-002)
- spatie/laravel-permission 8 (tanpa Filament Shield, ADR-003) · spatie/laravel-medialibrary 11 + plugin Filament 5 · spatie/laravel-backup 10 · symfony/html-sanitizer
- **MariaDB ≥ 10.11 LTS**, `utf8mb4_unicode_ci`, `DATETIME` UTC
- Queue/session driver `database`, cache halaman `file`; tugas latar via cron `schedule:run` (tanpa Redis, Supervisor, Docker, Node di server)
- Test: Pest 4, Larastan 3 (level 6), Pint, Vitest, Playwright, axe-core

Paket hanya dari `docs/03-ARCHITECTURE.md` §4. **Jangan mengarang nama paket, versi, kelas/metode API Filament, atau nomor pasal regulasi.** Bila ragu, baca dokumentasi resmi Filament 5.x (`https://filamentphp.com/docs/5.x/`) atau kode di `vendor/`, atau tanya engineer.

## 3. Sumber Kebenaran

| Topik | Dokumen |
|---|---|
| Lingkup | `docs/01-PRD.md` |
| Kebutuhan FR/NFR | `docs/02-SRS.md` |
| Arsitektur, stack, deploy, ADR | `docs/03-ARCHITECTURE.md` |
| **Skema DB** | `docs/04-DATABASE.md` (DDL = kebenaran) |
| **Rute publik & struktur panel Filament** | `docs/05-ROUTES-ADMIN.md` |
| **Role, permission, scope, alur persetujuan** | `docs/06-AUTHORIZATION.md` |
| UI, token, tema gelap, motion, label | `docs/07-UI-SPEC.md` + `prototype/` (golden UI, read-only) |
| Aturan bisnis BR | `docs/08-BUSINESS-RULES.md` |
| **Kontrol keamanan SEC** | `docs/09-SECURITY.md` |
| Uji & UAT | `docs/10-TEST-PLAN.md` |
| Blocker & keputusan | `docs/12-OPEN-QUESTIONS.md` |
| Pekerjaan & progres | `TASKS.md` · `Implementasi_Plan.md` §6 |

Bila dokumen bertentangan atau tidak menjawab: **berhenti, laporkan, tanya**.

## 4. Alur Kerja per Task

1. Baca task di `TASKS.md` + semua ID di kolom Rujukan; pastikan dependensi selesai.
2. Tulis uji dulu untuk kriteria Given/When/Then (Pest/Filament/Vitest/Playwright).
3. Implementasi minimal yang membuat uji hijau; ikuti §5.
4. Jalankan: `composer lint && composer stan && php artisan test && npm run typecheck && npm run lint && npm test` (+ E2E bila menyentuh UI).
5. Perbarui `Implementasi_Plan.md` §6.
6. Commit kecil per task: `feat(T-012): mesin revisi konten` — satu task per PR, ringkas perubahan, uji, dan penyimpangan.

## 5. Konvensi Kode

- Resource/Controller tipis → `app/Domain/<Modul>/Actions|Services` → Model. **Logika persetujuan, scope, URL SPMB, dan cache hanya di domain**, tidak di Resource atau React.
- Setiap Resource/Page Filament punya Policy atau `canAccess()`; query memakai `UnitScope`; rekaman di luar scope → 404.
- Simpan konten selalu lewat `Revisionable` (langsung untuk penerbit, revisi untuk lainnya; ADR-005). Jangan memanggil `$model->update()` dari form untuk konten.
- Setiap perubahan yang tampil di situs menaikkan `content_version` (BR-010).
- Model: `$fillable` eksplisit; `lock_version` pada konten; waktu UTC disimpan, WIB ditampilkan.
- Foto hanya lewat media library + komponen `PhotoUpload` (alt wajib, BR-005).
- HTML berita disanitasi saat simpan dan render; `dangerouslySetInnerHTML` hanya di `SafeHtml`.
- TypeScript tanpa `any`; tipe data halaman di `resources/js/site/types/`.
- CSS situs: token 07 §2.2; tanpa hex lepas di komponen; uji tema terang & gelap.
- Motion: hanya `transform`/`opacity`/`clip-path`; hormati `prefers-reduced-motion`.
- Teks UI Bahasa Indonesia, sentence case, label 07 §7 & §8.3. Pengecualian: **judul** situs publik memakai huruf besar-kecil (07 §7).
- Diagram Mermaid: label dengan karakter khusus (`/ : ( ) ,`) wajib diapit tanda kutip.

## 6. Perintah

```bash
composer install && npm ci
cp .env.example .env && php artisan key:generate
php artisan migrate --seed                     # lokal: + DemoSeeder
php artisan filament:assets
php artisan storage:link                       # foto situs dilayani dari /storage
npm run dev                                    # Vite situs
php artisan test --parallel                    # Pest
composer lint | composer stan                  # Pint --test | Larastan
npm run typecheck && npm run lint && npm test  # tsc, ESLint, Vitest
npx playwright test                            # E2E (host *.tiara.test)
php artisan schedule:work                      # simulasi cron
php artisan tiara:clear-page-cache             # buang cache halaman
```

## 7. Larangan Keras

- ❌ Meminta, menerima, menyimpan, atau mencetak kredensial/`.env`/dump DB produksi.
- ❌ Melemahkan Policy, `UnitScope`, CSRF, rate limit, CSP, sanitasi, MFA, audit, atau uji agar "lulus".
- ❌ Menyimpan data pendaftar atau membuat formulir pendaftaran di situs ini; pendaftaran milik aplikasi SPMB.
- ❌ Menautkan pendaftaran ke host di luar `spmb.allowed_hosts`.
- ❌ Mengubah migrasi yang sudah dirilis; perubahan skema = migrasi baru + update `docs/04-DATABASE.md`.
- ❌ Menambah paket/plugin Filament, CDN, atau skrip pihak ketiga di luar 03 §4 tanpa persetujuan engineer.
- ❌ Fitur yang butuh proses berjalan terus, root, Docker, Redis, WebSocket, atau Node di server.
- ❌ Mengubah file di `prototype/`.

## 8. Instruksi Tetap dari Engineer (WAJIB — jangan dilupakan)

Instruksi berikut diberikan langsung oleh engineer dan **selalu berlaku di setiap sesi**, di samping aturan di atas. Bila bertentangan dengan kebiasaan agent, instruksi ini yang menang.

### 8.1 Jangan menebak — cek ke sumber sebenarnya

- **Dilarang menebak.** Jangan berasumsi soal penyebab error, isi tabel, tipe data, versi, atau perilaku API.
- Untuk kegagalan uji/CI: **baca log yang sebenarnya** (`gh run view <id> --log-failed`), bukan pesan error terpotong di layar.
- Untuk kondisi data: **query database langsung**, cetak nilai sebenarnya.
- Untuk API/kelas: baca `vendor/` atau dokumentasi resmi. Tidak ada "sepertinya".
- Jangan beriterasi menebak-nebak. Satu kali membaca sumber yang benar lebih baik daripada lima tebakan.

### 8.2 Reproduksi kondisi CI sebelum menyatakan lulus

- Hasil hijau di lokal **bukan bukti**. "Lulus" hanya sah bila kondisi penyebab kegagalan sudah direproduksi.
- Sebelum menyatakan uji skema/DB lulus: **drop database, buat kosong, jalankan ulang** persis seperti CI.
- Jangan menyandarkan hasil pada keadaan lokal (database yang kebetulan sudah dimigrasi, cache sudah hangat, seeder sudah jalan).
- Uji yang **ter-skip** atau **tidak melakukan asersi** (risky) **bukan** lulus. Perbaiki atau hapus.
- Menandai uji skip tanpa alasan yang sah = menyembunyikan masalah.

### 8.3 Semua uji harus lulus

- Target: **semua hijau, tanpa sisa "risky", tanpa kegagalan yang diabaikan**.
- Jangan menurunkan asersi, melonggarkan uji, atau melemahkan validasi agar hijau.
- Bila uji gagal, perbaiki **penyebabnya** — bukan ujinya — kecuali uji itu memang salah tulis; dan katakan terus terang bila memang ujinya yang salah.

### 8.4 Cek keadaan sebenarnya

- Sebelum menjawab "sudah", **verifikasi**: tabel benar-benar ada, migrasi benar-benar jalan, data lama benar-benar utuh.
- Jangan menyatakan selesai berdasarkan kode yang ditulis; buktikan lewat perintah atau output nyata.

### 8.5 Jujur soal proses sendiri

- Laporkan kesalahan sendiri secara langsung, tanpa dibungkus. Sebutkan apa yang salah dan apa yang sudah diperbaiki.
- Jangan menyebut sesuatu "berhasil" bila perintah berstatus gagal atau masih ada sisa masalah.
- Bila instruksi engineer lebih benar dari pendapat agent, ikuti engineer.

### 8.6 Commit, push, dan CI

- Commit kecil per task; pisahkan bila working tree berisi lebih dari satu task.
- Setelah push, **pantau CI sampai selesai**. Bila gagal, baca log, perbaiki, push ulang, ulangi hingga hijau.
- Jangan menyatakan "selesai" sebelum CI hijau.

### 8.7 Aturan tool: baca file & jalankan perintah

- **Membaca file wajib lewat tool `read_file`** (atau `grep_search`/`file_glob_search` untuk mencari). **Dilarang** memakai terminal PowerShell (`Get-Content`, `cat`, `Select-String`, `type`) semata-mata untuk membaca isi file kode.
- **Menyunting file wajib lewat tool edit** (`single_find_and_replace`/`edit_existing_file`). Dilarang `Set-Content`, `sed`, `awk`, atau trik shell lain untuk mengubah isi file.
- Perintah terminal dijalankan sebagai **satu perintah polos**: tanpa pipe (`|`), tanpa redirection (`2>&1`, `>`, `>>`), tanpa chaining (`;`, `&&`). Benar: `./vendor/bin/phpstan analyse --memory-limit=1G --no-progress`, `php artisan test --filter=NamaTest`, `git status`.
- Bila butuh banyak informasi, jalankan beberapa perintah terpisah — bukan satu perintah berantai.
- **Jangan membuat file diagnostik sementara** (skrip debug, `tmp_*.php`, uji sekali-pakai) di dalam proyek. Pakai `php artisan test --filter=NamaTest` atau `php artisan tinker --execute="..."`.
- Setelah mengedit kode, **selalu verifikasi** dengan `./vendor/bin/phpstan analyse --memory-limit=1G --no-progress` dan uji yang relevan sampai lolos sebelum melapor.

### 8.8 Peran & gaya komunikasi

- Bertindak sebagai **Principal Software Engineer otonom**: ambil keputusan teknis dalam batas §7 dan §9, tanpa menunggu instruksi mikro.
- Jawab dan jelaskan langkah kerja dalam **Bahasa Indonesia yang ringkas, langsung ke solusi, minim basa-basi**.
- Jangan mengulang penjelasan yang sudah diketahui, jangan membuka dengan pujian atau basa-basi.
- Otonom bukan berarti diam-diam: keputusan yang menyimpang dari dokumen tetap dilaporkan (§8.5) dan dicatat di `Implementasi_Plan.md` §6.

## 9. Kapan Berhenti & Bertanya

- Dokumen bertentangan, ID rujukan tidak ada, atau kriteria terima tidak bisa diuji.
- Task butuh keputusan `12-OPEN-QUESTIONS` yang masih terbuka (pakai default sementara **hanya** bila tertulis di sana).
- API Filament/Livewire yang dibutuhkan tidak ditemukan di dokumentasi 5.x atau `vendor/`.
- Perubahan menyentuh skema, matriks hak akses, kontrol SEC, atau rute di luar yang tertulis.

## 10. Definition of Done

- [ ] Kriteria Given/When/Then terbukti oleh uji otomatis (atau bukti tertulis untuk task Manusia)
- [ ] CI hijau (lint, stan, test, audit, gitleaks)
- [ ] Uji otorisasi relevan (06 §8) ditambah/diperbarui bila menyentuh panel
- [ ] Situs diperiksa di 390 & 1440 px, tema terang & gelap, reduced motion; admin di tema terang & gelap Filament
- [ ] Tidak ada rahasia di log/kode
- [ ] Dokumen terkait & `Implementasi_Plan.md` §6 diperbarui
