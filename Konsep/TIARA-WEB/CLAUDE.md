# CLAUDE.md — TIARA-WEB

Instruksi kerja untuk Claude Code (dan agent lain lewat `AGENTS.md`). Baca seluruh file ini sebelum task pertama setiap sesi.

## 1. Proyek

Portal yayasan + 6 situs unit (TKQ, TKIT, SDIT, SMPIT, SMKIT, Pesantren) di subdomain `*.tiaraaksara.sch.id`, plus admin CMS di `admin.`. **Pendaftaran siswa ada di aplikasi SPMB terpisah**; situs ini hanya menautkan lewat `/daftar` dan mencatat jumlah klik. Pemilik: Yayasan Sekolah Islam Tiara Aksara. Pengembang: PT Sintech. Produksi: **shared hosting cPanel**.

## 2. Stack (terkunci — jangan ganti tanpa ADR)

- **PHP 8.5** · **Laravel 13.x** · struktur `app/Domain/*` + `app/Filament/*`
- Admin: **Filament 5.x** (Livewire 4) — tema bawaan + warna yayasan, tanpa tema kustom Tailwind 4 (ADR-006)
- Situs publik: **React 19 + TypeScript strict + Vite**, **Tailwind CSS 3.4** (`darkMode: 'class'`), shadcn/ui Accordion (Radix), lucide-react, animasi CSS + IntersectionObserver (ADR-004). Tanpa Inertia, tanpa SSR (ADR-002)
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
- Teks UI Bahasa Indonesia, sentence case, label 07 §7 & §8.3.
- Diagram Mermaid: label dengan karakter khusus (`/ : ( ) ,`) wajib diapit tanda kutip.

## 6. Perintah

```bash
composer install && npm ci
cp .env.example .env && php artisan key:generate
php artisan migrate --seed                     # lokal: + DemoSeeder
php artisan filament:assets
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

## 8. Kapan Berhenti & Bertanya

- Dokumen bertentangan, ID rujukan tidak ada, atau kriteria terima tidak bisa diuji.
- Task butuh keputusan `12-OPEN-QUESTIONS` yang masih terbuka (pakai default sementara **hanya** bila tertulis di sana).
- API Filament/Livewire yang dibutuhkan tidak ditemukan di dokumentasi 5.x atau `vendor/`.
- Perubahan menyentuh skema, matriks hak akses, kontrol SEC, atau rute di luar yang tertulis.

## 9. Definition of Done

- [ ] Kriteria Given/When/Then terbukti oleh uji otomatis (atau bukti tertulis untuk task Manusia)
- [ ] CI hijau (lint, stan, test, audit, gitleaks)
- [ ] Uji otorisasi relevan (06 §8) ditambah/diperbarui bila menyentuh panel
- [ ] Situs diperiksa di 390 & 1440 px, tema terang & gelap, reduced motion; admin di tema terang & gelap Filament
- [ ] Tidak ada rahasia di log/kode
- [ ] Dokumen terkait & `Implementasi_Plan.md` §6 diperbarui
