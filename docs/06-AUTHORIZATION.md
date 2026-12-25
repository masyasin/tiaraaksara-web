# 06 — Otorisasi (RBAC + Scope Unit)

**Permission** menjawab *boleh melakukan apa* (`modul.aksi`, Spatie). **Scope** menjawab *pada unit mana* (`users.all_units` / `user_units`). Keduanya selalu dicek bersama di Policy (ADR-003). Dokumen ini memuat 8 keluaran wajib R&D Sintech: §1 prinsip, §2 role, §3 permission, §4 matriks, §5 menu, §6 alur persetujuan, §7 delegasi, §8 uji.

## 1. Prinsip

1. **Deny by default.** Setiap Resource/Page Filament punya Policy atau `canAccess()`; uji `PanelCoverageTest` gagal bila ada yang terlewat.
2. **Permission ≠ scope.** Policy memeriksa `$user->can('content.update')` **dan** `$user->inScope($record->unit_id)`.
3. **Global scope.** Query Resource memakai `UnitScope` (`WHERE unit_id IN (scope)`, ditambah konten yayasan `unit_id IS NULL` hanya bila `all_units`). Rekaman di luar scope → **404**.
4. **Konten yayasan** (portal, halaman teks, FAQ umum, fasilitas tanpa unit, pengaturan global, serta berita, album, prestasi, agenda, unduhan, dan staf tanpa unit) hanya untuk `all_units = 1`.
5. **Konten multi-unit** (fasilitas, testimoni, berita, guru & staf dengan beberapa unit): boleh diubah bila **semua** unit relasinya dalam scope; bila tidak, hanya bisa dilihat.
6. **UI hanya menyembunyikan**; Policy tetap memutuskan. Scope penempatan juga ditegakkan saat menyimpan: tidak ada jalur yang memindahkan konten ke unit di luar scope atau menautkan unit di luar scope, sekalipun form dilewati.
7. Perubahan role/scope tercatat di audit dan langsung berlaku (cache permission di-reset).

## 2. Role

| Role | Untuk | Scope | MFA |
|---|---|---|---|
| `super_admin` | Tim IT yayasan & Sintech | Semua unit (`all_units`) | Wajib |
| `admin_yayasan` | Humas yayasan | Semua unit | Wajib |
| `admin_unit` | Admin/TU tiap unit | Unit yang ditetapkan | Wajib |
| `editor_konten` | Guru/staf penulis | Unit yang ditetapkan atau semua | Wajib |

MFA wajib untuk semua (panel `isRequired: true`). Akun vendor ditandai `is_vendor = 1` (SEC-020).

## 3. Permission

| Permission | Arti |
|---|---|
| `dashboard.view` | Melihat dashboard |
| `content.view` | Melihat daftar & form konten |
| `content.create` | Membuat konten baru (langsung atau sebagai revisi) |
| `content.update` | Mengubah konten (langsung atau sebagai revisi) |
| `content.delete` | Menghapus/mengarsipkan konten (langsung atau sebagai revisi) |
| `content.publish` | Menyimpan langsung ke situs, menyetujui/menolak revisi, rollback |
| `setting.view` | Melihat pengaturan situs |
| `setting.update` | Mengubah pengaturan situs & SPMB |
| `redirect.manage` | Mengelola redirect |
| `user.view` | Melihat pengguna |
| `user.create` | Membuat pengguna |
| `user.update` | Mengubah, menonaktifkan, mencabut sesi, mereset MFA pengguna |
| `user.delete` | Menghapus pengguna |
| `role.view` | Melihat matriks peran |
| `audit.view` | Melihat audit log |

Total **15 permission**, didefinisikan di `App\Domain\Access\Enums\Permission` dan disinkronkan `AccessSeeder` (idempoten). Tidak ada permission langsung ke user.

## 4. Matriks Role × Permission

✅ = ya, pada scope role · 🔸 = ya, dengan batasan (catatan) · ❌ = tidak

| Permission | super_admin | admin_yayasan | admin_unit | editor_konten |
|---|---|---|---|---|
| `dashboard.view` | ✅ | ✅ | ✅ | ✅ |
| `content.view` | ✅ | ✅ | ✅ | ✅ |
| `content.create` | ✅ | ✅ | ✅ | 🔸¹ |
| `content.update` | ✅ | ✅ | ✅ | 🔸¹ |
| `content.delete` | ✅ | ✅ | 🔸² | 🔸¹ |
| `content.publish` | ✅ | ✅ | 🔸³ | ❌ |
| `setting.view` | ✅ | ✅ | ✅ | ❌ |
| `setting.update` | ✅ | ✅ | 🔸⁴ | ❌ |
| `redirect.manage` | ✅ | ✅ | ❌ | ❌ |
| `user.view` | ✅ | ✅ | 🔸⁵ | ❌ |
| `user.create` | ✅ | ✅ | 🔸⁵ | ❌ |
| `user.update` | ✅ | ✅ | 🔸⁵ | ❌ |
| `user.delete` | ✅ | ❌ | ❌ | ❌ |
| `role.view` | ✅ | ✅ | ❌ | ❌ |
| `audit.view` | ✅ | ✅ | 🔸⁶ | ❌ |

Catatan:
1. Selalu sebagai **revisi diajukan** (ADR-005); tidak pernah langsung ke situs.
2. Hanya konten unitnya; konten terbit dihapus = diarsipkan (berita) atau ditarik (lainnya).
3. Hanya konten yang seluruh unitnya dalam scope; bila `content.four_eyes = true`, tidak bisa menyetujui revisi yang ia ajukan sendiri (BR-003).
4. Hanya status/label/URL SPMB dan WhatsApp unitnya (field di `units`); pengaturan global tidak.
5. Hanya pengguna dalam unitnya dengan role `editor_konten`; tidak bisa memberi `all_units`.
6. Hanya event dengan `unit_id` dalam scope, tanpa event `auth.*` pengguna lain.

**Hapus permanen dan urut-tarik** langsung mengubah situs tanpa jalur revisi, jadi keduanya mensyaratkan `content.publish` selain `content.delete`/scope (blok portal, FAQ, fasilitas, testimoni, berita, halaman, album, guru & staf, prestasi, agenda, unduhan). Halaman bawaan (`is_system`) tidak bisa dihapus oleh siapa pun. Urutan guru & staf hanya diubah `all_units`, karena daftarnya memuat baris bersama unit lain.

## 5. Menu Admin (Navigasi Filament)

| Grup | Item | Komponen | Tampil bila |
|---|---|---|---|
| — | Beranda | `Dashboard` | `dashboard.view` |
| Konten | Halaman unit | `UnitResource` | `content.view` |
| Konten | Halaman utama | `PortalBlockResource` | `content.view` + `all_units` |
| Konten | Berita | `PostResource` | `content.view` |
| Konten | Tanya jawab | `FaqResource` | `content.view` |
| Konten | Fasilitas | `FacilityResource` | `content.view` |
| Konten | Testimoni | `TestimonialResource` | `content.view` |
| Konten | Halaman | `PageResource` | `content.view` + `all_units` |
| Konten | Galeri | `AlbumResource` | `content.view` |
| Konten | Guru & staf | `StaffResource` | `content.view` |
| Konten | Prestasi | `AchievementResource` | `content.view` |
| Konten | Pengumuman | `AnnouncementResource` | `content.view` |
| Konten | Agenda | `EventResource` | `content.view` |
| Konten | Unduhan | `DownloadResource` | `content.view` |
| Persetujuan | Perubahan menunggu (badge jumlah) | `RevisionResource` | `content.view` (editor: hanya miliknya) |
| Pengaturan | Situs & kontak | `SiteSettings` | `setting.view` |
| Pengaturan | SPMB | `SpmbSettings` | `setting.view` |
| Pengaturan | Pengalihan URL | `RedirectResource` | `redirect.manage` |
| Sistem | Pengguna | `UserResource` | `user.view` |
| Sistem | Peran & hak akses | `RoleMatrix` | `role.view` |
| Sistem | Log aktivitas | `AuditLogResource` | `audit.view` |

Menu profil (selalu): Profil & keamanan (password, MFA, sesi aktif), Keluar.

## 6. Alur Persetujuan Revisi (BR-003)

```mermaid
stateDiagram-v2
  [*] --> submitted : editor atau admin unit tanpa hak terbit
  [*] --> approved : penerbit menyimpan langsung
  submitted --> approved : peninjau menyetujui
  submitted --> rejected : peninjau menolak dengan alasan
  submitted --> superseded : revisi lain untuk entitas sama disetujui
  submitted --> submitted : pengaju menyunting ulang
  rejected --> [*]
  approved --> [*]
  superseded --> [*]
```

| Aksi | editor_konten | admin_unit | admin_yayasan / super_admin |
|---|---|---|---|
| Ajukan perubahan pada unitnya | ✅ | ✅ (bila memilih "Ajukan") | ✅ |
| Simpan langsung & terbitkan | ❌ | ✅ unitnya | ✅ |
| Setujui / tolak revisi orang lain | ❌ | ✅ unitnya | ✅ semua |
| Setujui revisi sendiri | ❌ | ✅, kecuali `four_eyes` | ✅, kecuali `four_eyes` |
| Rollback ke revisi lama | ❌ | ✅ unitnya | ✅ |
| Tarik revisi sendiri (selama `submitted`) | ✅ | ✅ | ✅ |

Revisi konten yayasan (`unit_id NULL`) hanya ditinjau `all_units`. Setiap transisi menulis audit (`content.submitted`, `content.approved`, `content.rejected`, `content.rolled_back`).

Setujui, tolak, dan rollback mensyaratkan peninjau dalam scope untuk **keadaan konten sekarang dan keadaan di dalam revisi**: unit pemilik (`unit_id`) pada keduanya, atau semua unit relasi pada keduanya untuk konten multi-unit; kosong berarti konten yayasan. Syarat ini diperiksa Policy dan diulang di dalam transaksi setelah baris dikunci.

## 7. Aturan Delegasi

1. Pengguna hanya memberi role yang lebih rendah dari dirinya (`super_admin` > `admin_yayasan` > `admin_unit` > `editor_konten`) dan hanya pada unit dalam scope-nya.
2. Hanya `super_admin` dan `admin_yayasan` yang memberi `all_units`; hanya `super_admin` yang membuat `super_admin`/`admin_yayasan`.
3. Minimal satu `super_admin` aktif non-vendor; peringatan bila kurang dari dua.
4. Pengguna tidak dapat mengubah role, scope, atau status dirinya sendiri.
5. Reset MFA pengguna lain: `super_admin` saja, dengan konfirmasi password ulang, tercatat audit, pengguna menerima email.
6. Perubahan matriks permission hanya lewat seeder + review kode (ADR-003).

## 8. Uji Otorisasi (wajib hijau di CI)

| Uji | Isi |
|---|---|
| `PanelCoverageTest` | Setiap Resource/Page di panel punya Policy/`canAccess()`; daftar pengecualian eksplisit kosong |
| `MatrixTest` | Data-driven dari §4: 4 role × 15 permission sesuai ✅/❌ (🔸 diuji di `ScopeTest`) |
| `ScopeTest` | admin_unit SDIT: rekaman TKIT → 404 di edit/view; daftar hanya SDIT; FAQ umum & blok portal tidak terlihat; fasilitas SDIT+TKIT hanya bisa dilihat |
| `RevisionFlowTest` | Editor menyimpan → revisi `submitted`, situs tidak berubah; admin unit menyetujui → terbit; four-eyes menolak persetujuan sendiri |
| `DelegationTest` | Aturan §7.1–§7.5 |
| `NavigationTest` | Menu per role sesuai §5 (snapshot) |
| `MfaRequiredTest` | Pengguna tanpa MFA diarahkan ke setup sebelum halaman lain |
