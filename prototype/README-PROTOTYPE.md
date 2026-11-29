# Prototipe v5.1 "Galeri terang" (read-only)

Acuan visual (golden UI) untuk T-024. Jangan diubah; port ke `resources/js/site/`.

- `src/` — komponen React 19 + TS + Tailwind 3.4 (data statis di `src/data/`, foto di `src/assets/photos/`)
- `build-v5.1.html` — build satu file, bisa dibuka langsung di browser (routing hash `#sdit`, `#pesantren`, dst.)
- Perbedaan dengan versi produksi:
  - `src/components/Registration.tsx` (dialog pendaftaran 4 langkah) **tidak dipakai** — pendaftaran ada di aplikasi SPMB terpisah; `RegisterButton` menjadi tautan `/daftar?unit=…` (07 §4)
  - Tema gelap belum ada di prototipe → ditambahkan (FR-008)
  - Data konten dari server (`page-data`), bukan file statis
