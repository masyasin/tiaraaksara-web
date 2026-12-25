# Backup dan pemulihan

FR-032, SEC-017, NFR-006 (RPO ≤ 24 jam, RTO ≤ 4 jam). Di server, `php` pada dokumen ini berarti `/usr/local/bin/ea-php85`.

## Status

| Butir | Keadaan |
|---|---|
| Backup database + `storage/app/public`, AES-256, harian 02.00 WIB | siap |
| Retensi 7 harian, 4 mingguan, 3 bulanan | siap, dibatasi `BACKUP_MAX_MEGABYTES` |
| Peringatan gagal (`system.backup_failed`) dan arsip basi (`backup:monitor`) | siap, butuh `SECURITY_ALERT_EMAIL` dan SMTP |
| **Salinan di luar hosting** | **belum**: adapter S3 `league/flysystem-aws-s3-v3` tidak terpasang dan tidak ada di 03 §4 |
| Uji restore di staging | belum |

Selama salinan offsite belum ada, SEC-017 **belum terpenuhi**: unduh arsip terbaru ke penyimpanan yayasan secara berkala, dan pertahankan backup cPanel sebagai lapis kedua.

### Mengaktifkan S3 (butuh persetujuan engineer)

1. Setujui paket `league/flysystem-aws-s3-v3`, tambahkan ke 03 §4 dan `composer.json`.
2. Di `.env`: `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, endpoint penyedia, `BACKUP_DISKS=local,s3`. Disk `s3` di `config/filesystems.php` membaca `AWS_ENDPOINT` dan `AWS_USE_PATH_STYLE_ENDPOINT`.
3. Kredensial *write-only* bila penyedia mendukung. Perhatikan: `backup:clean` dan `backup:monitor` butuh hak daftar dan hapus; dengan kunci *write-only*, atur retensi lewat *lifecycle* bucket.
4. `php artisan tiara:backup` lalu pastikan objek muncul di bucket.

### Ukuran

Satu arsip kira-kira sebesar media. Dengan batas bawaan 5000 MB, media 500 MB hanya menyisakan sekitar 9 arsip, kurang dari retensi 7/4/3. Sesuaikan `BACKUP_MAX_MEGABYTES` dengan sisa disk hosting; untuk media di atas beberapa ratus MB, retensi penuh hanya realistis di penyimpanan offsite.

## Perintah

```bash
php artisan tiara:backup            # penuh
php artisan tiara:backup --only-db  # database saja (dipakai deploy)
php artisan backup:list             # arsip yang ada
```

Arsip lokal: `storage/app/private/<APP_NAME>/`. Ekspor audit lama: `storage/app/private/audit-archive/` (tidak ikut dibuang `backup:clean`, dan tidak ikut di dalam arsip backup — salin juga ke luar hosting).

Bila `mariadb-dump` tidak ada di PATH cron, isi `BACKUP_DUMP_BINARY_PATH` dengan foldernya.

## Pemulihan

Yang dibutuhkan: arsip `.zip`, `BACKUP_ARCHIVE_PASSWORD`, **`APP_KEY` yang sama** (tanpa itu rahasia MFA tidak terbaca), dan artefak rilis. Kode, `vendor/`, dan `.env` tidak ada di dalam arsip.

1. Server kosong: pasang lewat [INSTALL-cPanel](../INSTALL-cPanel.md) sampai deploy pertama. Server hidup: `php artisan down`.
2. Ekstrak. `unzip` biasa tidak membuka AES-256:

   ```bash
   read -rs BACKUP_PASSWORD && export BACKUP_PASSWORD
   mkdir -p ~/restore && chmod 700 ~/restore
   php -r '$z = new ZipArchive; $z->open($argv[1]) === true || exit(1); $z->setPassword(getenv("BACKUP_PASSWORD")); $z->extractTo($argv[2]) || exit(1);' arsip.zip ~/restore
   unset BACKUP_PASSWORD
   ```

   Hasil: `db-dumps/mariadb-<database>.sql` dan `storage/app/public/`.
3. Database (**menimpa** isi database). `db:wipe` dan `migrate` butuh user migrasi; konfigurasi yang ter-cache harus dibuang dulu supaya `migrate.env` terpakai:

   ```bash
   cd ~/tiara
   php artisan config:clear
   set -a; . ~/tiara-shared/migrate.env; set +a
   php artisan db:wipe --force
   mariadb -h <host> -u "$DB_USERNAME" -p <database> < ~/restore/db-dumps/mariadb-<database>.sql
   php artisan migrate --force      # berguna bila arsip lebih tua dari rilis
   unset DB_USERNAME DB_PASSWORD
   ```

4. Berkas:

   ```bash
   cp -a ~/restore/storage/app/public/. ~/tiara-shared/storage/app/public/
   ```

5. `php artisan optimize`, `php artisan filament:optimize`, `php artisan tiara:build-manifest --cache`, `php artisan tiara:clear-page-cache`, `php artisan up`.
6. Periksa: `/up`, beranda dan satu halaman unit, foto tampil, login admin dengan MFA.
7. Hapus `~/restore` (berisi data akun).

## Latihan bulanan

Pulihkan arsip terbaru ke staging, ukur waktunya, catat di bawah. Jangan memulihkan data produksi ke mesin pengembang atau memberikannya ke AI agent (09 §11).

| Tanggal | Arsip | Lama | Hasil | Oleh |
|---|---|---|---|---|
| 2026-12-25 | lokal, database uji agen + 6.727 berkas (502 MB) | backup 55 dtk, ekstrak 34 dtk | data dan berkas sama; bukan staging | agen (mesin pengembang) |
