# TIARA-WEB — Paket Dokumen AI Agent

**Proyek:** Portal & situs unit Sekolah Islam Tiara Aksara (`tiaraaksara.sch.id`; tiap jenjang di `/{alamat}`, ADR-009)
**Versi dokumen:** 2.0 · 25 November 2026
**Penyusun:** R&D PT Sintech
**Pembaca:** engineer Sintech, Claude Code / AI coding agent, perwakilan yayasan

## Riwayat Revisi

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.0 | 24 Nov 2026 | Konsep awal: backend Go, VPS |
| 1.1 | 24 Nov 2026 | Laravel 12 + Inertia + React 19, shared hosting cPanel; SPMB di dalam situs |
| **2.0** | **25 Nov 2026** | **SPMB dipindah ke aplikasi terpisah** (situs hanya mengarahkan). Stack: **PHP 8.5 + Laravel 13 + Filament 5** (admin CMS) + React 19 (situs publik) + **MariaDB**. Scope, skema, hak akses, keamanan, dan task disusun ulang |

## Ringkasan

Satu aplikasi Laravel 13 di shared hosting cPanel melayani:

- **Situs publik** — portal yayasan (`tiaraaksara.sch.id`) dan 6 unit (`tkq.`, `tkit.`, `sdit.`, `smpit.`, `smkit.`, `pesantren.`), tampilan React 19 dari prototipe v5.1 "Galeri terang", tema terang/gelap, halaman di-cache penuh.
- **Admin CMS** — `admin.tiaraaksara.sch.id`, dibangun dengan **Filament 5**: konten unit & portal, berita, FAQ, fasilitas, testimoni, foto, persetujuan terbit, pengaturan, redirect, pengguna & hak akses per unit, audit log.
- **Tombol "Daftar"** di setiap halaman mengarah ke **aplikasi SPMB terpisah** dengan parameter unit (lewat endpoint `/daftar` yang mencatat jumlah klik). Situs **tidak** menyimpan data pendaftar.

## Cara Membaca Paket

| Urutan | Dokumen | Isi | Sumber kebenaran untuk |
|---|---|---|---|
| 1 | `01-PRD.md` | Masalah, tujuan, KPI, persona, user story (US-xxx), scope | Lingkup produk |
| 2 | `02-SRS.md` | Kebutuhan fungsional (FR-xxx) & non-fungsional (NFR-xxx) | Kebutuhan |
| 3 | `03-ARCHITECTURE.md` | C4, stack + versi, rendering, deployment cPanel, ADR-001…ADR-006 | Arsitektur & stack |
| 4 | `04-DATABASE.md` | ERD, DDL MariaDB, index, seed | **Skema database** |
| 5 | `05-ROUTES-ADMIN.md` | Rute publik, data halaman, struktur panel Filament (resource, page, form) | **Kontrak rute & admin** |
| 6 | `06-AUTHORIZATION.md` | Role, permission, matriks, scope, menu, alur persetujuan | **Hak akses** |
| 7 | `07-UI-SPEC.md` | Token, tema gelap, halaman publik, motion, tampilan admin, copy | Antarmuka |
| 8 | `08-BUSINESS-RULES.md` | Aturan bisnis BR-xxx, kunci pengaturan | Aturan bisnis |
| 9 | `09-SECURITY.md` | Threat model, kontrol SEC-xxx, header/CSP, hardening, checklist, playbook | **Kontrol keamanan** |
| 10 | `10-TEST-PLAN.md` | Strategi uji, gate, skenario UAT | Pengujian |
| 11 | `11-GLOSSARY.md` | Istilah | Istilah |
| 12 | `12-OPEN-QUESTIONS.md` | Pertanyaan terbuka & log keputusan | Blocker |
| — | `../Implementasi_Plan.md` | Fase, exit gate, jadwal, risiko, **Status Progres** | Kendali eksekusi |
| — | `../TASKS.md` | Task T-001…T-039 + traceability | Pekerjaan |
| — | `../CLAUDE.md` / `../AGENTS.md` | Instruksi kerja agent | Aturan agent |
| — | `../prototype/` | Source & build prototipe v5.1 (read-only) | Golden UI |

Satu konsep = satu sumber kebenaran. Dokumen lain hanya **merujuk** (tabel di 04, permission di 06, kontrol keamanan di 09).

## Status Dokumen

| Dokumen | Status |
|---|---|
| 01–11 | Draf siap review |
| 12-OPEN-QUESTIONS | **5 blocker** (Q-01…Q-05); Q-01 & Q-02 harus dijawab sebelum T-002 |
| Prototipe | v5.1; dialog pendaftaran di prototipe **diganti tautan** ke aplikasi SPMB (T-024) |

## Asumsi Utama (berlaku sampai dibatalkan di 12-OPEN-QUESTIONS)

1. Shared hosting cPanel menyediakan **PHP 8.5** (EasyApache 4 sudah menyediakan `ea-php85`), **MariaDB ≥ 10.11 LTS**, SSH (jailshell), cron, dan ekstensi GD dengan WebP (Q-01).
2. DNS & subdomain (`www`, `admin`) `tiaraaksara.sch.id` dikelola di cPanel yang sama (Q-02).
3. Aplikasi SPMB terpisah tersedia di alamat tetap (usulan `https://spmb.tiaraaksara.sch.id`) dan menerima parameter `unit` (Q-03).
4. Pengedit konten: humas yayasan (semua unit) dan 1–2 admin per unit (Q-04).
5. Volume: ≤ 25 akun admin, puncak ≤ 5.000 kunjungan/hari saat SPMB dibuka.
