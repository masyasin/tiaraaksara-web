# Checklist rilis

Gate T-034 dan T-039 (09 §9). Setiap butir diisi **bukti** (keluaran perintah, tautan, tangkapan layar), bukan centang saja. Di server, `php` pada dokumen ini berarti `/usr/local/bin/ea-php85`.

| # | Butir | Cara memeriksa | Bukti |
|---|---|---|---|
| 1 | `APP_DEBUG=false`, `APP_ENV=production`, kunci unik tersimpan di password manager | `php artisan about --only=environment` | |
| 2 | Uji `tests/Authorization` dan `tests/Feature/Security` hijau; Larastan, `composer audit`, `npm audit`, gitleaks bersih | CI pada commit yang dirilis | |
| 3 | Header dan CSP sesuai 09 §8 di apex, `www`, dan `admin`; SSL Labs ≥ A | `curl -sI https://<host>/`; ssllabs.com | |
| 4 | Semua akun admin sudah MFA; tidak ada akun demo | panel → Pengguna | |
| 5 | Backup terenkripsi berjalan, salinan di luar hosting, **uji restore sukses** | [backup-restore](backup-restore.md) | |
| 6 | Manifest integritas terpasang; peringatan diuji | lihat di bawah | |
| 7 | `test.php` di storage publik dan di `public/` tidak dieksekusi | lihat di bawah | |
| 8 | `spmb.allowed_hosts` hanya host SPMB resmi; 7 tombol Daftar sampai ke formulir unit yang benar | diklik satu per satu | |
| 9 | WordPress lama dinonaktifkan; 50 URL teratas teralihkan | `curl -sI` tiap URL | |
| 10 | Kontak insiden terisi; tabletop dilakukan | [incident](incident.md) | |
| 11 | Akses vendor terdokumentasi dan dapat dicabut | daftar akun dan kunci | |
| 12 | Cron jalan; antrean, terbit terjadwal, retensi tercatat | `php artisan schedule:list`, Log aktivitas | |
| 13 | Uptime monitor 8 alamat aktif | [maintenance](maintenance.md) | |
| 14 | Pratinjau tidak terindeks; staging ber-sandi dan `noindex` | `curl -sI` | |

## Uji integritas (butir 6)

```bash
cd ~/tiara
echo '<?php' > public/uji-integritas.php
php artisan tiara:integrity-check     # harus gagal dan mengirim email
rm public/uji-integritas.php
php artisan tiara:integrity-check     # harus lulus
```

## Uji eksekusi skrip (butir 7)

```bash
cd ~/tiara
echo '<?php echo "DIEKSEKUSI";' > storage/app/public/uji.php
cp storage/app/public/uji.php public/uji.php
curl -s -o /dev/null -w '%{http_code}\n' https://<domain>/storage/uji.php   # 403
curl -s -o /dev/null -w '%{http_code}\n' https://<domain>/uji.php           # 403
rm storage/app/public/uji.php public/uji.php
```

Ulangi di tiap server: perilaku LiteSpeed dan Apache bisa berbeda.

## CSP (SEC-023)

1. Rilis dengan `CSP_ENFORCE=false`.
2. Selama 2 minggu, tinjau `storage/logs/csp-*.log` (disimpan 7 hari: tinjau minimal tiap minggu). Admin dipakai penuh: unggah foto, editor berita, persetujuan.
3. Tidak ada pelanggaran sah → `CSP_ENFORCE=true`, [segel ulang cache](maintenance.md#segel-ulang-cache), jalankan E2E di apex (termasuk enam halaman jenjang) dan `admin`.

## Pemindaian

ZAP baseline terhadap **staging** (bukan produksi tanpa izin hosting); lampirkan laporannya.
