# Pemeliharaan

Jendela: Minggu 22.00–24.00 WIB (NFR-005). Di server, `php` pada dokumen ini berarti `/usr/local/bin/ea-php85`.

## Uptime monitor (FR-034, NFR-012)

Pakai layanan pemantau **di luar hosting**. `/up` menjawab 200 hanya bila aplikasi dan database hidup.

8 URL, interval 1 menit, peringatan bila gagal lebih dari 2 menit:

```text
https://tiaraaksara.sch.id/up
https://admin.tiaraaksara.sch.id/up
https://tiaraaksara.sch.id/tkq
https://tiaraaksara.sch.id/tk
https://tiaraaksara.sch.id/sd
https://tiaraaksara.sch.id/smp
https://tiaraaksara.sch.id/smk
https://tiaraaksara.sch.id/daarel-allaamah
```

Jenjang yang dinonaktifkan menjawab 301 ke beranda: lepas alamatnya dari monitor saat menonaktifkan.

Tambahkan peringatan sertifikat kedaluwarsa < 14 hari dan perubahan DNS. Peringatan "5xx > 1% per 5 menit" (NFR-012) tidak bisa dipenuhi monitor luar; butuh analisis log hosting.

## Rutin

| Kapan | Tugas |
|---|---|
| Harian | Widget dashboard: backup terakhir; email peringatan |
| Mingguan | PR Dependabot; `php artisan queue:failed`; `storage/logs/security-*.log` |
| Bulanan | Latihan restore ([backup-restore](backup-restore.md)); sisa disk; akun admin yang tidak dipakai |
| Saat rilis keamanan Laravel/Filament/Livewire | Pasang ≤ 7 hari (SEC-015) |
| Saat PHP/cPanel diubah | Perbarui `tiara-shared/htaccess-append.conf`, lalu `php artisan tiara:build-manifest` |

## Perintah

```bash
php artisan down --secret=<string acak>   # buka https://<domain>/<string> untuk melewati
php artisan up
php artisan tiara:clear-page-cache
php artisan tiara:retention --dry-run     # hitung tanpa menghapus
php artisan schedule:list
```

`tiara:build-manifest` di server **mempercayai isi server saat itu**. Jalankan hanya setelah `tiara:integrity-check` menunjukkan satu-satunya selisih adalah perubahan yang Anda buat sendiri.

## Segel ulang cache

Setelah menjalankan `php artisan optimize` di luar deploy (misalnya sesudah mengubah `.env`), segel ulang cache, atau peringatan integritas akan terkirim. Buang cache lama lebih dulu, supaya berkas sisipan tidak ikut disahkan:

```bash
cd ~/tiara
rm -rf bootstrap/cache && mkdir bootstrap/cache
php artisan optimize
php artisan filament:optimize
php artisan tiara:build-manifest --cache
sha256sum integrity-cache.json    # catat di luar server: pembanding saat insiden
```

## Kembali ke rilis sebelumnya

Deploy yang gagal pulih sendiri. Untuk mundur setelah deploy berhasil, jalankan Actions → Deploy dengan tag sebelumnya. Migrasi harus kompatibel satu versi (03 §8.4); database tidak ikut mundur.

## Peringatan integritas

Temuan yang sama diberitahukan ulang tiap 6 jam sampai diselesaikan. Lihat [incident](incident.md).
