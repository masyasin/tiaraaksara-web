# AGENTS.md — TIARA-WEB

Berlaku untuk semua AI coding agent (Claude Code, Codex, Cursor, dan lainnya).

**Instruksi utama ada di [`CLAUDE.md`](./CLAUDE.md).** Baca dan ikuti seluruhnya; file ini ringkasan agar agent lain menemukan aturan yang sama.

## Ringkasan Wajib

1. Stack terkunci: PHP 8.5 + Laravel 13 + Filament 5 (admin) + React 19/TypeScript/Vite/Tailwind 3.4 (situs publik) + MariaDB ≥ 10.11; driver queue/session `database`; produksi shared hosting cPanel (tanpa Redis, Docker, Node server, SSR).
2. Sumber kebenaran: skema `docs/04`, rute & panel `docs/05`, hak akses `docs/06`, keamanan `docs/09`. Jangan menebak bila dokumen diam — tanya.
3. Satu task `TASKS.md` per PR; uji dulu untuk Given/When/Then; perbarui `Implementasi_Plan.md` §6.
4. Situs ini tidak menyimpan data pendaftar; tombol Daftar hanya ke aplikasi SPMB lewat `/daftar` dan host allowlist.
5. Simpan konten lewat mesin revisi (`Revisionable`); setiap Resource punya Policy + `UnitScope`.
6. Jangan memakai kredensial/data produksi; jangan melemahkan validasi, otorisasi, CSRF, CSP, MFA, sanitasi, audit, atau uji.
7. Jangan menambah paket/plugin di luar `docs/03-ARCHITECTURE.md` §4; jangan mengarang API Filament, versi, atau pasal regulasi.
8. Setiap UI situs: tema terang & gelap, 390–1440 px, `prefers-reduced-motion`, WCAG 2.1 AA.

## Instruksi Tetap Engineer (lihat `CLAUDE.md` §8)

1. **Jangan menebak.** Baca log CI sebenarnya (`gh run view <id> --log-failed`), query database langsung, baca `vendor/` untuk API. Tidak ada "sepertinya".
2. **Reproduksi kondisi CI** sebelum menyatakan lulus: drop database, buat kosong, jalankan ulang. Hijau lokal tanpa itu bukan bukti.
3. **Semua uji harus lulus** — tanpa sisa "risky", tanpa uji yang tidak melakukan asersi. Jangan melemahkan uji demi hijau.
4. **Verifikasi keadaan sebenarnya** sebelum menjawab "sudah": tabel ada, migrasi jalan, data lama utuh.
5. **Jujur soal proses sendiri** — laporkan kesalahan langsung, tanpa dibungkus.
6. **Pantau CI sampai hijau** setelah push; baca log, perbaiki, ulangi.
7. **Baca file lewat tool `read_file`**, sunting lewat tool edit. Dilarang `Get-Content`/`cat`/`Select-String` untuk membaca dan `Set-Content`/`sed`/`awk` untuk menyunting.
8. **Satu perintah polos** tanpa pipe, redirection, atau chaining: `./vendor/bin/phpstan analyse --memory-limit=1G --no-progress`, bukan `cmd 2>&1 | Select-Object`.
9. **Tanpa file diagnostik sementara**; pakai `php artisan test --filter=NamaTest` atau `php artisan tinker --execute="..."`.
10. **Verifikasi setelah edit** — PHPStan dan uji relevan harus lolos sebelum melapor.
11. **Bahasa Indonesia ringkas**, langsung ke solusi; bertindak sebagai Principal Software Engineer otonom.

## Perintah Cepat


