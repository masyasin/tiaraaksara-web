# Penanganan insiden

SEC-025, 09 §10. Isi kontak sebelum go-live dan lakukan tabletop sekali. Di server, `php` pada dokumen ini berarti `/usr/local/bin/ea-php85`.

## Kontak

| Peran | Nama | Telepon / WA | Email |
|---|---|---|---|
| Engineer jaga (Sintech) | | | |
| IT yayasan (pemegang cPanel dan DNS) | | | |
| Ketua yayasan (pemutus pengumuman) | | | |
| Penyedia hosting | | | |
| Pengelola aplikasi SPMB | | | |

## Pemicu

Email `system.integrity_alert`, `system.backup_failed`, `security.spmb_url_rejected`, perubahan role/MFA yang tidak dikenal; uptime monitor; laporan defacement; temuan di Log aktivitas.

## Langkah

### 1. Triase (≤ 1 jam)

Defacement? Akun terkompromi? Masih berlangsung? Catat waktu dan temuan di log insiden sejak menit pertama.

Peringatan integritas:

```bash
cd ~/tiara && php artisan tiara:integrity-check
```

Hasil "cocok" belum tentu benar: pemeriksa dan manifestnya ada di server yang sama. Bandingkan `sha256sum ~/tiara/integrity-manifest.json ~/tiara/integrity-cache.json` dengan baris `Sidik manifest` dan `Sidik cache` di log Actions → Deploy terakhir (atau catatan [segel ulang](maintenance.md#segel-ulang-cache) yang lebih baru). Bila berbeda, anggap berkas itu sudah ditulis ulang dan lanjutkan ke penahanan.

`added`, `modified`, `missing`, `suspicious` menunjukkan berkasnya. **Salin dulu berkas mencurigakan ke luar web root sebagai bukti** (jangan dijalankan), baru hapus. Perubahan yang sah (blok handler cPanel, `.user.ini`): lihat INSTALL-cPanel §5.

### 2. Penahanan

```bash
php artisan down --secret=<string acak baru>
php artisan tiara:revoke-sessions --all
```

- Ganti password cPanel, database, SMTP, dan penyimpanan backup; cabut kunci SSH deploy dan hapus akun FTP asing.
- Nonaktifkan akun terkompromi dan reset MFA-nya lewat panel.
- `APP_KEY` terekspos: buat kunci baru, simpan yang lama di `APP_PREVIOUS_KEYS`.
- Hapus cron yang tidak dikenal di cPanel.

### 3. Pemberantasan

Pasang ulang dari artefak bersih (Actions → Deploy, tag terakhir yang baik). Periksa juga berkas di luar rilis: `~/tiara-shared/` (termasuk `htaccess-append.conf`, `public.user.ini`, `deploy.env`), `~/public_html`, `~/.ssh/authorized_keys`. Hapus `~/tiara-previous` dan `~/tiara-failed` bila ikut terkena. Tambal celahnya.

### 4. Pemulihan

Bila database atau media rusak: [backup-restore](backup-restore.md), pakai arsip **sebelum** waktu kompromi. Lalu:

```bash
php artisan tiara:integrity-check
php artisan tiara:clear-page-cache
php artisan up
```

Pantau 72 jam.

### 5. Komunikasi dan pasca-insiden

Ketua yayasan memutuskan pengumuman; bila menyentuh SPMB, koordinasi dengan pengelolanya. Dalam 5 hari kerja: laporan akar masalah, task perbaikan, pembaruan 09.

## Tabletop

Skenario: peringatan integritas menyebut `public/x.php` pukul 23.00. Jalankan langkah 1–4 di staging.

| Tanggal | Peserta | Lama | Kekurangan yang ditemukan |
|---|---|---|---|
| | | | |
