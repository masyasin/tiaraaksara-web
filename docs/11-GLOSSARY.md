# 11 — Glosarium

| Istilah | Arti dalam proyek ini |
|---|---|
| **Yayasan** | Pengelola Sekolah Islam Tiara Aksara; pemilik situs |
| **Unit** | Satu jenjang dengan alamat sendiri di domain utama: TKQ, TKIT, SDIT, SMPIT, SMKIT, Pesantren |
| **Portal** | Halaman utama yayasan di `tiaraaksara.sch.id` |
| **TKQ** | Taman Kanak-kanak Al-Qur'an |
| **TKIT / SDIT / SMPIT / SMKIT** | TK / SD / SMP / SMK Islam Terpadu |
| **Pesantren** | Unit berasrama; santri bersekolah formal di SMPIT atau SMKIT |
| **SPMB** | Sistem Penerimaan Murid Baru; di proyek ini berupa **aplikasi terpisah** yang dituju tombol "Daftar" |
| **Status SPMB unit** | Dibuka / Segera dibuka / Ditutup, diatur admin (BR-002) |
| **Klik Daftar** | Agregat harian jumlah klik tombol Daftar per unit & posisi (`spmb_clicks`) |
| **Filament** | Framework panel admin untuk Laravel berbasis Livewire; dipakai untuk seluruh admin CMS |
| **Livewire** | Pustaka Laravel untuk antarmuka interaktif berbasis PHP; fondasi Filament |
| **Resource (Filament)** | Halaman daftar + form untuk satu model (mis. Berita) |
| **MFA** | Autentikasi multi-faktor: kode aplikasi authenticator (TOTP) atau kode email |
| **Kode pemulihan** | Kode sekali pakai bila perangkat authenticator hilang |
| **Scope** | Unit yang boleh dikelola pengguna (`all_units` atau `user_units`) |
| **Permission** | Hak aksi berformat `modul.aksi` (06 §3) |
| **Penerbit** | Pengguna dengan `content.publish` pada scope konten |
| **Revisi** | Salinan isi form (snapshot) beserta status: diajukan, disetujui, ditolak, digantikan |
| **Ajukan perubahan** | Simpan oleh non-penerbit; situs belum berubah sampai disetujui |
| **Four-eyes** | Pengaturan yang mewajibkan peninjau berbeda dari pengaju |
| **Pratinjau** | Tautan bertoken 30 menit untuk melihat revisi di situs |
| **Rollback / pulihkan versi** | Mengembalikan konten ke isi revisi lama |
| **Cache halaman** | Salinan HTML halaman publik yang disajikan tanpa query ulang; dibuang saat konten terbit |
| **content_version** | Angka versi yang dinaikkan setiap ada perubahan terbit; bagian dari kunci cache |
| **Cutout** | Foto model berlatar transparan di atas lengkung warna unit |
| **LQIP** | Gambar kabur kecil sebagai placeholder |
| **Tema gelap** | Varian warna untuk lingkungan gelap (FR-008) |
| **Reduced motion** | Preferensi perangkat "kurangi animasi" |
| **Shared hosting (cPanel)** | Hosting bersama tanpa root; aplikasi lewat Apache/PHP, tugas latar lewat cron |
| **Manifest integritas** | Daftar hash file rilis untuk mendeteksi perubahan file di server |
| **Staging** | Salinan uji di server Hetzner Sintech |
| **Prototipe v5.1** | Desain React "Galeri terang" acuan visual |
| **ADR** | Architecture Decision Record (03 §7) |
| **FR / NFR / BR / SEC / US / UAT / T / Q** | ID kebutuhan fungsional / non-fungsional / aturan bisnis / kontrol keamanan / user story / skenario UAT / task / pertanyaan terbuka |
| **WIB** | Waktu Indonesia Barat (UTC+7) |
