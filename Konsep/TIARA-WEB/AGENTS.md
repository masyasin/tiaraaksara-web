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

## Perintah Cepat

```bash
php artisan test --parallel && composer lint && composer stan
npm run typecheck && npm run lint && npm test && npx playwright test
```
