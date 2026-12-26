# Instalasi di cPanel

Untuk tim IT yayasan (NFR-010: kurang dari 2 jam). **Belum pernah dijalankan di server sungguhan**; catat penyimpangan saat pemasangan pertama di staging lalu perbarui dokumen ini.

Kata sandi dan kunci hanya ditulis di `.env` pada server dan di password manager yayasan. Jangan di tiket, chat, atau repo.

Ganti `<user>` dengan nama akun cPanel.

## 1. Periksa hosting

Lewat SSH (Terminal cPanel):

```bash
/usr/local/bin/ea-php85 -v
/usr/local/bin/ea-php85 -m
/usr/local/bin/ea-php85 -r 'var_dump(defined("PASSWORD_ARGON2ID"));'
mariadb --version
which mariadb-dump
df -h ~
```

Yang dibutuhkan (03 §8.1):

- PHP 8.5 dengan `bcmath ctype curl dom exif fileinfo gd intl mbstring openssl pdo_mysql sodium tokenizer xml zip`; `gd` mendukung WebP; `PASSWORD_ARGON2ID` bernilai `true`.
- MariaDB 10.11 atau lebih baru.
- SSH, Cron Jobs, MultiPHP INI Editor, disk minimal 5 GB.
- `proc_open` tidak dinonaktifkan (dipakai penjadwal dan backup).

Bila path PHP berbeda, pakai path yang benar di semua langkah dan di `deploy.env`.

## 2. Tata letak

```text
/home/<user>/
├── tiara/              rilis aktif; document root semua host = tiara/public
├── tiara-previous/     rilis sebelumnya (dibuat deploy)
├── tiara-shared/       .env, storage/, berkas khusus server
├── tiara-upload/       artefak yang diunggah pipeline
└── public_html/        dikosongkan
```

```bash
mkdir -p ~/tiara-shared && chmod 700 ~/tiara-shared
```

## 3. Database

Buat satu database `utf8mb4_unicode_ci` dan dua user (09 §7.7):

| User | Hak | Ditulis di |
|---|---|---|
| runtime | `SELECT, INSERT, UPDATE, DELETE` | `.env` |
| migrasi | semua hak pada database itu | `tiara-shared/migrate.env` |

`DELETE` pada `audit_logs` diperlukan retensi 2 tahun (BR-013). Bila hosting hanya menyediakan satu user dengan semua hak, `migrate.env` tidak perlu dibuat.

## 4. Domain dan SSL

cPanel → Domains. Arahkan **document root** 3 nama ke `/home/<user>/tiara/public`:

`tiaraaksara.sch.id`, `www`, `admin`.

Situs jenjang tidak butuh subdomain: alamatnya `tiaraaksara.sch.id/tkq`, `/tk`, `/sd`, `/smp`, `/smk`, `/daarel-allaamah` (ADR-009). Bila subdomain jenjang lama pernah disebarkan, tambahkan juga dengan document root yang sama; aplikasi mengalihkannya (301).

Lalu AutoSSL untuk semua nama yang ditambahkan. Pakai hanya SFTP/FTPS, aktifkan 2FA cPanel, hapus akun FTP yang tidak dipakai.

## 5. PHP

MultiPHP Manager: semua domain di langkah 4 → PHP 8.5.

MultiPHP INI Editor (09 §7.6):

```ini
expose_php = Off
display_errors = Off
allow_url_include = Off
upload_max_filesize = 12M
post_max_size = 14M
memory_limit = 256M
max_execution_time = 60
session.use_strict_mode = 1
```

cPanel menulis baris handler PHP ke `public/.htaccess`, dan kadang `.user.ini`/`php.ini` di folder yang sama. Deploy berikutnya menimpa folder itu. Setelah deploy pertama:

1. Salin **blok handler buatan cPanel** dari `~/tiara/public/.htaccess` ke `~/tiara-shared/htaccess-append.conf`.
2. Bila ada `~/tiara/public/.user.ini`, salin ke `~/tiara-shared/public.user.ini`.
3. `/usr/local/bin/ea-php85 ~/tiara/artisan tiara:build-manifest`.

Tanpa ini, cek integritas akan melaporkan perubahan (memang berubah) dan versi PHP domain bisa kembali ke bawaan server setelah deploy.

## 6. `.env`

Buat `~/tiara-shared/.env` (`chmod 600`) dari `.env.example`. Nilai yang wajib diperiksa:

| Kunci | Produksi |
|---|---|
| `APP_NAME` | tetap; dipakai sebagai nama folder backup, jangan diubah kemudian |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` (staging: `staging` / `false`) |
| `APP_KEY` | buat sekali: `php artisan key:generate --show`; simpan juga di password manager |
| `APP_URL`, `TIARA_DOMAIN` | domain yang dipakai |
| `HASH_DRIVER` | `argon2id` |
| `AUDIT_HASH_KEY` | acak: `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'`, bukan sama dengan `APP_KEY` |
| `DB_CONNECTION` | `mariadb`, dengan user **runtime** |
| `SESSION_DRIVER` / `SESSION_SECURE_COOKIE` / `SESSION_DOMAIN` | `database` / `true` / `null` |
| `QUEUE_CONNECTION` / `CACHE_STORE` / `TIARA_PAGE_CACHE_STORE` | `database` / `file` / `page` |
| `LOG_STACK` / `LOG_DAILY_DAYS` / `LOG_LEVEL` | `daily` / `30` / `warning` (BR-013) |
| `MAIL_*` | akun `noreply@` (SPF, DKIM, DMARC: 09 §7.8) |
| `SECURITY_ALERT_EMAIL` | penerima peringatan; kosong berarti **tidak ada peringatan sama sekali** |
| `CSP_ENFORCE` | `false` selama 2 minggu pertama, lalu `true` (SEC-023) |
| `SPMB_BASE_URL`, `SPMB_ALLOWED_HOSTS` | aplikasi SPMB resmi |
| `BACKUP_ARCHIVE_PASSWORD` | dari password manager; tanpa ini backup ditolak |
| `BACKUP_DISKS`, `BACKUP_MAX_MEGABYTES` | lihat [backup-restore](runbook/backup-restore.md) |

`~/tiara-shared/migrate.env` (`chmod 600`): hanya `DB_USERNAME=` dan `DB_PASSWORD=` milik user migrasi.

`~/tiara-shared/deploy.env`:

```bash
PHP_BIN=/usr/local/bin/ea-php85
SMOKE_URL=https://tiaraaksara.sch.id/up
# staging ber-sandi: SMOKE_AUTH='nama:sandi'
# opsional, untuk membuka situs saat maintenance: MAINT_SECRET=...
```

## 7. Pipeline deploy

GitHub → Settings → Environments → `staging` dan `production`. Di masing-masing isi secrets:

| Secret | Isi |
|---|---|
| `DEPLOY_HOST`, `DEPLOY_PORT`, `DEPLOY_USER` | alamat SSH akun cPanel |
| `DEPLOY_SSH_KEY` | kunci privat **khusus deploy**; publiknya di-*authorize* di cPanel → SSH Access |
| `DEPLOY_KNOWN_HOSTS` | keluaran `ssh-keyscan -p <port> <host>`, sidik jarinya dicocokkan dengan penyedia hosting |

Pada `production`: aktifkan *Required reviewers* dan batasi *Deployment branches and tags* ke `main` serta tag `v*`.

Jalankan: Actions → **Deploy** → pilih lingkungan dan tag. CI commit tersebut harus sudah hijau.

Tanpa SSH, pipeline ini tidak bisa dipakai (deploy FTPS manual belum disiapkan; lihat Q-01).

## 8. Setelah deploy pertama

```bash
cd ~/tiara
/usr/local/bin/ea-php85 artisan db:seed --force      # sekali saja: role, unit, pengaturan, konten awal
```

Akun super admin pertama (ganti nilai di dalam `<>`; sandi sementara wajib diganti saat masuk pertama, lalu MFA dipasang):

```bash
/usr/local/bin/ea-php85 artisan tinker
```

```php
$user = App\Models\User::forceCreate(['name' => '<nama>', 'email' => '<email>', 'password' => '<sandi sementara>', 'all_units' => true, 'must_change_password' => true, 'email_verified_at' => now()]);
$user->syncRoles([App\Domain\Access\Enums\Role::SuperAdmin->value]);
```

Pakai `forceCreate`, bukan `create`: `all_units` dan `must_change_password` sengaja tidak bisa diisi massal, sehingga `create` membuang keduanya tanpa pesan.

Bersihkan riwayat tinker sesudahnya: `rm ~/.config/psysh/psysh_history`.

## 9. Cron

cPanel → Cron Jobs, satu baris saja:

```text
* * * * * /usr/local/bin/ea-php85 /home/<user>/tiara/artisan schedule:run >> /dev/null 2>&1
```

Periksa: `php artisan schedule:list` menampilkan antrean, terbit terjadwal, integritas, retensi, backup, dan pembersihan.

## 10. Verifikasi

Kerjakan [release-checklist](runbook/release-checklist.md). Uptime monitor dan pemeliharaan rutin: [maintenance](runbook/maintenance.md).
