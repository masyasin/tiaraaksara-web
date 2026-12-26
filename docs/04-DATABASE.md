# 04 — Database (Sumber Kebenaran Skema)

## 1. Ringkasan

24 tabel aplikasi + tabel paket (Spatie permission 5, Spatie media library 1) + tabel bawaan Laravel, di **MariaDB ≥ 10.11 LTS** (InnoDB, `utf8mb4`, `utf8mb4_unicode_ci`). DDL di dokumen ini adalah sumber kebenaran; migrasi wajib menghasilkan skema identik (diuji `SchemaParityTest` di T-011). Situs **tidak menyimpan data pendaftar** (SPMB terpisah).

## 2. Konvensi

| Aspek | Ketentuan |
|---|---|
| PK | `BIGINT UNSIGNED AUTO_INCREMENT` (`$table->id()`); `units` memakai `SMALLINT UNSIGNED` |
| ID publik | `public_id CHAR(26)` ULID pada `users` dan `posts` (muncul di URL admin) |
| Waktu | `DATETIME` disimpan **UTC** (`APP_TIMEZONE=UTC`), ditampilkan **Asia/Jakarta**. Migrasi memakai `dateTime()`, bukan `timestamp()` |
| Kolom audit | `created_at`, `updated_at`; `created_by`, `updated_by` (FK logis ke `users.id`, NULL = sistem) di tabel konten |
| Soft delete | `deleted_at` pada `users` dan `posts` |
| Optimistic lock | `lock_version INT UNSIGNED` pada entitas yang diedit dari admin (BR-006) |
| Status | `ENUM` untuk himpunan stabil, juga didefinisikan sebagai PHP Enum |
| JSON | Untuk data yang tidak di-query (tema, fakta, pilar, jadwal, snapshot revisi, before/after audit) + `CHECK (JSON_VALID(...))` |
| Media | Berkas lewat Spatie media library (tabel `media`, polimorfik); tidak ada FK media di tabel konten |
| UNIQUE + NULL | Bila NULL bermakna "global", pakai kolom generated `scope_unit_id = IFNULL(unit_id, 0)` |
| Nama | Tabel jamak snake_case; indeks `idx_<tabel>_<kolom>`, unik `uq_<tabel>_<kolom>` |
| Perubahan | Hanya via migrasi baru |

## 3. ERD

### 3.1 Akses & Audit

```mermaid
erDiagram
  users ||--o{ user_units : "scope unit"
  units ||--o{ user_units : ""
  users ||--o{ model_has_roles : "role (Spatie)"
  roles ||--o{ model_has_roles : ""
  roles ||--o{ role_has_permissions : ""
  permissions ||--o{ role_has_permissions : ""
  users ||--o{ audit_logs : "aktor"
  users ||--o{ sessions : ""
```

### 3.2 Konten

```mermaid
erDiagram
  units ||--o{ unit_programs : ""
  units |o--o{ content_blocks : "NULL = portal"
  units |o--o{ faqs : "NULL = umum"
  units |o--o{ site_settings : "NULL = global"
  units ||--o{ unit_facilities : ""
  facilities ||--o{ unit_facilities : ""
  units ||--o{ testimonial_units : ""
  testimonials ||--o{ testimonial_units : ""
  units ||--o{ post_units : ""
  posts ||--o{ post_units : ""
  units |o--o{ albums : "NULL = yayasan"
  units |o--o{ achievements : "NULL = yayasan"
  units |o--o{ events : "NULL = yayasan"
  units |o--o{ downloads : "NULL = yayasan"
  units |o--o{ announcements : "NULL = semua situs"
  units ||--o{ staff_units : ""
  staff ||--o{ staff_units : ""
  units |o--o{ content_revisions : "scope"
  media }o--|| units : "polimorfik: model, hero2, hero3"
  media }o--o| pages : "cover, inline"
  media }o--o| albums : "gallery"
```

`content_revisions.revisable_type/revisable_id` menunjuk entitas konten mana pun (polimorfik); `media` menempel ke `units`, `unit_programs`, `content_blocks`, `facilities`, `testimonials`, `posts`, `pages`, `albums`, `staff`, `achievements`, `events`, `announcements`. `pages` tidak punya unit (selalu konten yayasan).

## 4. Daftar Tabel

| Domain | Tabel |
|---|---|
| Akses | `users`, `user_units`, `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` (Spatie) |
| Audit | `audit_logs` |
| Konten | `units`, `unit_programs`, `content_blocks`, `faqs`, `facilities`, `unit_facilities`, `testimonials`, `testimonial_units`, `posts`, `post_units`, `content_revisions`, `site_settings`, `redirects`, `pages`, `albums`, `staff`, `staff_units`, `achievements`, `events`, `downloads`, `announcements` |
| Statistik | `spmb_clicks` |
| Media | `media` (Spatie media library) |
| Framework | `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `notifications` |

## 5. DDL

> Klausa tabel: `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`, disingkat `/* tbl */`.
> **Urutan migrasi:** framework → `units` → `users` + akses (Spatie) → `audit_logs` → konten → `media` (paket) → `spmb_clicks`.

### 5.1 Unit, Akses & Audit

```sql
CREATE TABLE units (
  id                SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug              VARCHAR(20)  NOT NULL,          -- tkq|tkit|sdit|smpit|smkit|pesantren; alamatnya di config('tiara.units'), ADR-009
  short_name        VARCHAR(30)  NOT NULL,
  name              VARCHAR(120) NOT NULL,
  full_name         VARCHAR(160) NOT NULL,
  arabic_name       VARCHAR(160) NULL,
  level             ENUM('tk','sd','smp','smk','pesantren') NOT NULL,
  age_label         VARCHAR(60)  NOT NULL,
  tagline           VARCHAR(160) NOT NULL,
  intro             TEXT         NOT NULL,
  program_title     VARCHAR(80)  NOT NULL,
  day_title         VARCHAR(80)  NOT NULL,
  theme             JSON NOT NULL CHECK (JSON_VALID(theme)),      -- {"brand":"#1D5FA8","deep":…,"accent":…,"soft":…,"night":false}
  facts             JSON NOT NULL CHECK (JSON_VALID(facts)),      -- [{"label":"Usia","value":"6–12 tahun"}]
  pillars           JSON NOT NULL CHECK (JSON_VALID(pillars)),    -- [{"title":…,"description":…}]
  schedule          JSON NOT NULL CHECK (JSON_VALID(schedule)),   -- [{"time":"07.00","label":…}] waktu WIB
  head_greeting     TEXT NULL,                      -- sambutan kepala; nama & foto dari staff.is_leader
  vision            TEXT NULL,
  missions          JSON NULL CHECK (missions IS NULL OR JSON_VALID(missions)),                     -- ["…"]
  graduate_profile  JSON NULL CHECK (graduate_profile IS NULL OR JSON_VALID(graduate_profile)),     -- ["…"]
  subjects          JSON NULL CHECK (subjects IS NULL OR JSON_VALID(subjects)),                     -- ["…"]
  extracurriculars  JSON NULL CHECK (extracurriculars IS NULL OR JSON_VALID(extracurriculars)),     -- [{"name":…,"type":"wajib"|"pilihan"}]
  whatsapp_e164     VARCHAR(16)  NULL,              -- NULL = pakai kontak global
  spmb_status       ENUM('open','soon','closed') NOT NULL DEFAULT 'closed',
  spmb_period_label VARCHAR(80)  NULL,              -- "SPMB 2027/2028 Gelombang 1"
  spmb_url          VARCHAR(255) NULL,              -- NULL = URL global + ?unit={slug} (BR-001)
  seo_title         VARCHAR(70)  NULL,
  seo_description   VARCHAR(170) NULL,
  is_active         TINYINT(1)   NOT NULL DEFAULT 1,
  sort_order        SMALLINT     NOT NULL DEFAULT 0,
  lock_version      INT UNSIGNED NOT NULL DEFAULT 1,
  created_by        BIGINT UNSIGNED NULL,
  updated_by        BIGINT UNSIGNED NULL,
  created_at        DATETIME NOT NULL,
  updated_at        DATETIME NOT NULL,
  UNIQUE KEY uq_units_slug (slug),
  CONSTRAINT ck_units_slug CHECK (slug REGEXP '^[a-z]{2,20}$')
) /* tbl */;

CREATE TABLE users (
  id                                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id                         CHAR(26)     NOT NULL,
  name                              VARCHAR(120) NOT NULL,
  email                             VARCHAR(160) NOT NULL,
  email_verified_at                 DATETIME     NULL,
  password                          VARCHAR(255) NOT NULL,        -- Argon2id
  remember_token                    VARCHAR(100) NULL,
  app_authentication_secret         TEXT NULL,                    -- Filament MFA TOTP (terenkripsi)
  app_authentication_recovery_codes TEXT NULL,                    -- Filament kode pemulihan (terenkripsi)
  has_email_authentication          TINYINT(1) NOT NULL DEFAULT 0, -- Filament MFA email
  status                            ENUM('active','suspended') NOT NULL DEFAULT 'active',
  all_units                         TINYINT(1) NOT NULL DEFAULT 0, -- 1 = scope semua unit + konten yayasan
  is_vendor                         TINYINT(1) NOT NULL DEFAULT 0, -- akun Sintech (SEC-020)
  must_change_password              TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at                     DATETIME NULL,
  created_by                        BIGINT UNSIGNED NULL,
  updated_by                        BIGINT UNSIGNED NULL,
  created_at                        DATETIME NOT NULL,
  updated_at                        DATETIME NOT NULL,
  deleted_at                        DATETIME NULL,
  UNIQUE KEY uq_users_public_id (public_id),
  UNIQUE KEY uq_users_email (email)
) /* tbl */;

CREATE TABLE user_units (
  user_id    BIGINT UNSIGNED   NOT NULL,
  unit_id    SMALLINT UNSIGNED NOT NULL,
  created_by BIGINT UNSIGNED   NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (user_id, unit_id),
  KEY idx_user_units_unit (unit_id),
  CONSTRAINT fk_uu_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_uu_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE
) /* tbl */;

-- Tabel Spatie permission (roles, permissions, model_has_roles, model_has_permissions, role_has_permissions):
-- dari migrasi bawaan paket, tanpa fitur teams, guard_name = 'web'.

CREATE TABLE audit_logs (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_id    BIGINT UNSIGNED NULL,                -- NULL = sistem
  action      VARCHAR(60)  NOT NULL,               -- daftar event: 09 §6
  entity_type VARCHAR(40)  NULL,
  entity_id   BIGINT UNSIGNED NULL,
  unit_id     SMALLINT UNSIGNED NULL,
  before_data JSON NULL CHECK (before_data IS NULL OR JSON_VALID(before_data)),
  after_data  JSON NULL CHECK (after_data IS NULL OR JSON_VALID(after_data)),
  request_id  CHAR(26)     NULL,
  ip_hash     CHAR(64)     NULL,                   -- HMAC-SHA256(ip, AUDIT_HASH_KEY)
  user_agent  VARCHAR(255) NULL,
  created_at  DATETIME     NOT NULL,
  KEY idx_audit_entity (entity_type, entity_id, created_at),
  KEY idx_audit_actor (actor_id, created_at),
  KEY idx_audit_action_time (action, created_at),
  KEY idx_audit_unit_time (unit_id, created_at)
) /* tbl */;
```

### 5.2 Konten

```sql
CREATE TABLE unit_programs (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  unit_id      SMALLINT UNSIGNED NOT NULL,
  title        VARCHAR(100) NOT NULL,
  description  VARCHAR(400) NOT NULL,
  tag          VARCHAR(30)  NULL,                  -- SMKIT: DKV|MP|AK|TKJ
  sort_order   SMALLINT NOT NULL DEFAULT 0,
  created_at   DATETIME NOT NULL,
  updated_at   DATETIME NOT NULL,
  KEY idx_unit_programs_unit (unit_id, sort_order),
  CONSTRAINT fk_unit_programs_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE
) /* tbl */;

CREATE TABLE content_blocks (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  unit_id       SMALLINT UNSIGNED NULL,            -- NULL = portal yayasan
  block_type    ENUM('hero','ribbon','stat','milestone','activity','reason','section','partner','curriculum','video') NOT NULL,
  title         VARCHAR(120) NOT NULL,
  body          VARCHAR(600) NULL,
  value_num     INT NULL,                          -- stat: 1039
  value_suffix  VARCHAR(10)  NULL,                 -- stat: "+"
  label_small   VARCHAR(40)  NULL,                 -- milestone: "1997"; section: kunci seksi; partner: ptn|industri|strategis; video: ID YouTube
  link_url      VARCHAR(255) NULL,                 -- tombol hero, tautan logo: path "/…" atau https
  link_label    VARCHAR(40)  NULL,
  status        ENUM('draft','published') NOT NULL DEFAULT 'draft',
  sort_order    SMALLINT NOT NULL DEFAULT 0,
  lock_version  INT UNSIGNED NOT NULL DEFAULT 1,
  created_by    BIGINT UNSIGNED NULL,
  updated_by    BIGINT UNSIGNED NULL,
  created_at    DATETIME NOT NULL,
  updated_at    DATETIME NOT NULL,
  KEY idx_blocks_scope (unit_id, block_type, status, sort_order),
  CONSTRAINT fk_blocks_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE
) /* tbl */;

CREATE TABLE faqs (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  unit_id      SMALLINT UNSIGNED NULL,             -- NULL = FAQ umum (portal)
  question     VARCHAR(200) NOT NULL,
  answer       TEXT NOT NULL,                      -- teks polos
  status       ENUM('draft','published') NOT NULL DEFAULT 'draft',
  sort_order   SMALLINT NOT NULL DEFAULT 0,
  lock_version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by   BIGINT UNSIGNED NULL,
  updated_by   BIGINT UNSIGNED NULL,
  created_at   DATETIME NOT NULL,
  updated_at   DATETIME NOT NULL,
  KEY idx_faqs_unit (unit_id, status, sort_order),
  CONSTRAINT fk_faqs_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE
) /* tbl */;

CREATE TABLE facilities (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(80)  NOT NULL,
  slug         VARCHAR(100) NOT NULL,              -- /fasilitas/{slug}
  description  VARCHAR(300) NULL,
  is_featured  TINYINT(1)   NOT NULL DEFAULT 0,    -- tampil di galeri portal
  status       ENUM('draft','published') NOT NULL DEFAULT 'draft',
  sort_order   SMALLINT NOT NULL DEFAULT 0,
  lock_version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by   BIGINT UNSIGNED NULL,
  updated_by   BIGINT UNSIGNED NULL,
  created_at   DATETIME NOT NULL,
  updated_at   DATETIME NOT NULL,
  UNIQUE KEY uq_facilities_slug (slug),
  KEY idx_facilities_featured (status, is_featured, sort_order)
) /* tbl */;

CREATE TABLE unit_facilities (
  unit_id     SMALLINT UNSIGNED NOT NULL,
  facility_id BIGINT UNSIGNED   NOT NULL,
  sort_order  SMALLINT NOT NULL DEFAULT 0,
  PRIMARY KEY (unit_id, facility_id),
  KEY idx_uf_facility (facility_id),
  CONSTRAINT fk_uf_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE,
  CONSTRAINT fk_uf_facility FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE CASCADE
) /* tbl */;

CREATE TABLE testimonials (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  person_name     VARCHAR(100) NOT NULL,
  person_role     VARCHAR(100) NOT NULL,           -- "Wali murid SDIT"
  summary         VARCHAR(300) NOT NULL,
  consent_on_file TINYINT(1) NOT NULL DEFAULT 0,   -- izin tertulis publikasi tersimpan (BR-004)
  status          ENUM('draft','published') NOT NULL DEFAULT 'draft',
  sort_order      SMALLINT NOT NULL DEFAULT 0,
  lock_version    INT UNSIGNED NOT NULL DEFAULT 1,
  created_by      BIGINT UNSIGNED NULL,
  updated_by      BIGINT UNSIGNED NULL,
  created_at      DATETIME NOT NULL,
  updated_at      DATETIME NOT NULL,
  KEY idx_testimonials_status (status, sort_order),
  CONSTRAINT ck_testimonials_publish CHECK (status <> 'published' OR consent_on_file = 1)
) /* tbl */;

CREATE TABLE testimonial_units (
  testimonial_id BIGINT UNSIGNED   NOT NULL,
  unit_id        SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (testimonial_id, unit_id),
  KEY idx_tu_unit (unit_id),
  CONSTRAINT fk_tu_t FOREIGN KEY (testimonial_id) REFERENCES testimonials(id) ON DELETE CASCADE,
  CONSTRAINT fk_tu_u FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE
) /* tbl */;

CREATE TABLE posts (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id       CHAR(26)     NOT NULL,
  slug            VARCHAR(160) NOT NULL,
  title           VARCHAR(200) NOT NULL,
  excerpt         VARCHAR(300) NOT NULL,
  body_html       MEDIUMTEXT   NOT NULL,           -- output rich editor — disanitasi saat simpan & render (SEC-009)
  status          ENUM('draft','scheduled','published','archived') NOT NULL DEFAULT 'draft',
  published_at    DATETIME NULL,
  seo_title       VARCHAR(70)  NULL,
  seo_description VARCHAR(170) NULL,
  legacy_wp_id    INT UNSIGNED NULL,
  legacy_path     VARCHAR(255) NULL,
  lock_version    INT UNSIGNED NOT NULL DEFAULT 1,
  created_by      BIGINT UNSIGNED NULL,
  updated_by      BIGINT UNSIGNED NULL,
  created_at      DATETIME NOT NULL,
  updated_at      DATETIME NOT NULL,
  deleted_at      DATETIME NULL,
  UNIQUE KEY uq_posts_public_id (public_id),
  UNIQUE KEY uq_posts_slug (slug),
  UNIQUE KEY uq_posts_legacy (legacy_wp_id),
  KEY idx_posts_feed (status, published_at),
  CONSTRAINT ck_posts_schedule CHECK (status NOT IN ('scheduled','published') OR published_at IS NOT NULL)
) /* tbl */;

CREATE TABLE post_units (
  post_id BIGINT UNSIGNED   NOT NULL,
  unit_id SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (post_id, unit_id),
  KEY idx_post_units_unit (unit_id, post_id),
  CONSTRAINT fk_pu_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  CONSTRAINT fk_pu_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE
) /* tbl */;

CREATE TABLE content_revisions (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  revisable_type    VARCHAR(40)  NOT NULL,         -- unit|unit_program|content_block|faq|facility|testimonial|post|page|album|staff|achievement|event|download|announcement
  revisable_id      BIGINT UNSIGNED NULL,          -- NULL = usulan item baru sebelum dibuat
  unit_id           SMALLINT UNSIGNED NULL,        -- scope penampil/peninjau — NULL = konten yayasan
  scope_unit_id     SMALLINT UNSIGNED AS (IFNULL(unit_id, 0)) STORED,
  action            ENUM('create','update','delete','publish','unpublish','rollback') NOT NULL,
  status            ENUM('submitted','approved','rejected','superseded') NOT NULL,
  base_lock_version INT UNSIGNED NULL,             -- lock_version konten saat revisi dibuat (BR-006)
  snapshot          JSON NOT NULL CHECK (JSON_VALID(snapshot)),   -- data form lengkap + relasi + id media
  note              VARCHAR(500) NULL,             -- catatan pengaju
  review_note       VARCHAR(500) NULL,             -- alasan tolak / catatan peninjau
  submitted_by      BIGINT UNSIGNED NOT NULL,
  reviewed_by       BIGINT UNSIGNED NULL,
  reviewed_at       DATETIME NULL,
  created_at        DATETIME NOT NULL,
  updated_at        DATETIME NOT NULL,
  KEY idx_revisions_entity (revisable_type, revisable_id, created_at),
  KEY idx_revisions_queue (status, scope_unit_id, created_at),
  KEY idx_revisions_submitter (submitted_by, status)
) /* tbl */;

CREATE TABLE site_settings (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  unit_id       SMALLINT UNSIGNED NULL,            -- NULL = global
  scope_unit_id SMALLINT UNSIGNED AS (IFNULL(unit_id, 0)) STORED,
  setting_key   VARCHAR(60) NOT NULL,              -- daftar kunci: 08 §6
  value         JSON NOT NULL CHECK (JSON_VALID(value)),
  updated_by    BIGINT UNSIGNED NULL,
  updated_at    DATETIME NOT NULL,
  UNIQUE KEY uq_settings_scope_key (scope_unit_id, setting_key),
  CONSTRAINT fk_settings_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE
) /* tbl */;

CREATE TABLE redirects (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  from_host   VARCHAR(80)  NOT NULL,               -- tiaraaksara.sch.id
  from_path   VARCHAR(255) NOT NULL,               -- /sdit-tiara-aksara/ (dinormalkan, BR-008)
  to_url      VARCHAR(255) NOT NULL,               -- path internal atau https://{host allowlist}/...
  status_code SMALLINT     NOT NULL DEFAULT 301,
  hits        INT UNSIGNED NOT NULL DEFAULT 0,
  last_hit_at DATETIME NULL,
  created_by  BIGINT UNSIGNED NULL,
  created_at  DATETIME NOT NULL,
  updated_at  DATETIME NOT NULL,
  UNIQUE KEY uq_redirects_from (from_host, from_path),
  CONSTRAINT ck_redirects_code CHECK (status_code IN (301, 302, 410))
) /* tbl */;

CREATE TABLE pages (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug            VARCHAR(80)  NOT NULL,
  title           VARCHAR(120) NOT NULL,
  lead            VARCHAR(300) NULL,
  body_html       MEDIUMTEXT   NOT NULL,           -- disanitasi saat simpan & render (SEC-009)
  is_system       TINYINT(1)   NOT NULL DEFAULT 0, -- 1 = dipakai rute tetap: tak bisa dihapus / ganti slug
  seo_title       VARCHAR(70)  NULL,
  seo_description VARCHAR(170) NULL,
  status          ENUM('draft','published') NOT NULL DEFAULT 'draft',
  sort_order      SMALLINT NOT NULL DEFAULT 0,
  lock_version    INT UNSIGNED NOT NULL DEFAULT 1,
  created_by      BIGINT UNSIGNED NULL,
  updated_by      BIGINT UNSIGNED NULL,
  created_at      DATETIME NOT NULL,
  updated_at      DATETIME NOT NULL,
  UNIQUE KEY uq_pages_slug (slug),
  KEY idx_pages_status (status, sort_order)
) /* tbl */;

CREATE TABLE albums (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  unit_id      SMALLINT UNSIGNED NULL,             -- NULL = yayasan
  slug         VARCHAR(160) NOT NULL,
  title        VARCHAR(160) NOT NULL,
  description  VARCHAR(600) NULL,
  category     ENUM('kbm','munaqosyah','ekskul','upacara','outing','siswa','guru','lainnya') NOT NULL DEFAULT 'lainnya',
  event_date   DATE NULL,
  status       ENUM('draft','published') NOT NULL DEFAULT 'draft',
  sort_order   SMALLINT NOT NULL DEFAULT 0,
  lock_version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by   BIGINT UNSIGNED NULL,
  updated_by   BIGINT UNSIGNED NULL,
  created_at   DATETIME NOT NULL,
  updated_at   DATETIME NOT NULL,
  UNIQUE KEY uq_albums_slug (slug),
  KEY idx_albums_scope (unit_id, status, event_date),
  KEY idx_albums_feed (status, event_date),
  CONSTRAINT fk_albums_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE
) /* tbl */;

CREATE TABLE staff (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(100) NOT NULL,              -- tanpa NUPTK, tempat & tanggal lahir
  position     VARCHAR(100) NOT NULL,
  is_leader    TINYINT(1) NOT NULL DEFAULT 0,      -- kepala jenjang / ketua yayasan
  status       ENUM('draft','published') NOT NULL DEFAULT 'draft',
  sort_order   SMALLINT NOT NULL DEFAULT 0,
  lock_version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by   BIGINT UNSIGNED NULL,
  updated_by   BIGINT UNSIGNED NULL,
  created_at   DATETIME NOT NULL,
  updated_at   DATETIME NOT NULL,
  KEY idx_staff_status (status, sort_order)
) /* tbl */;

CREATE TABLE staff_units (
  staff_id BIGINT UNSIGNED   NOT NULL,
  unit_id  SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (staff_id, unit_id),
  KEY idx_su_unit (unit_id),
  CONSTRAINT fk_su_staff FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
  CONSTRAINT fk_su_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE
) /* tbl */;

CREATE TABLE achievements (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  unit_id      SMALLINT UNSIGNED NULL,
  title        VARCHAR(160) NOT NULL,
  description  VARCHAR(600) NULL,
  level        VARCHAR(40)  NULL,                  -- teks bebas: "Tingkat kota"
  year         SMALLINT UNSIGNED NULL,
  status       ENUM('draft','published') NOT NULL DEFAULT 'draft',
  sort_order   SMALLINT NOT NULL DEFAULT 0,
  lock_version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by   BIGINT UNSIGNED NULL,
  updated_by   BIGINT UNSIGNED NULL,
  created_at   DATETIME NOT NULL,
  updated_at   DATETIME NOT NULL,
  KEY idx_achievements_scope (unit_id, status, year),
  KEY idx_achievements_feed (status, year),
  CONSTRAINT fk_achievements_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE
) /* tbl */;

CREATE TABLE events (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  unit_id      SMALLINT UNSIGNED NULL,
  title        VARCHAR(160) NOT NULL,
  description  VARCHAR(600) NULL,
  starts_on    DATE NOT NULL,                      -- tanggal kalender WIB
  ends_on      DATE NULL,                          -- NULL = satu hari
  location     VARCHAR(120) NULL,
  status       ENUM('draft','published') NOT NULL DEFAULT 'draft',
  sort_order   SMALLINT NOT NULL DEFAULT 0,
  lock_version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by   BIGINT UNSIGNED NULL,
  updated_by   BIGINT UNSIGNED NULL,
  created_at   DATETIME NOT NULL,
  updated_at   DATETIME NOT NULL,
  KEY idx_events_scope (unit_id, status, starts_on),
  KEY idx_events_feed (status, starts_on),
  CONSTRAINT fk_events_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE,
  CONSTRAINT ck_events_dates CHECK (ends_on IS NULL OR ends_on >= starts_on)
) /* tbl */;

CREATE TABLE downloads (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  unit_id      SMALLINT UNSIGNED NULL,
  title        VARCHAR(120) NOT NULL,
  period_label VARCHAR(40)  NULL,                  -- "2027/2028"
  url          VARCHAR(500) NOT NULL,              -- https: Google Drive/Docs atau *.TIARA_DOMAIN
  status       ENUM('draft','published') NOT NULL DEFAULT 'draft',
  sort_order   SMALLINT NOT NULL DEFAULT 0,
  lock_version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by   BIGINT UNSIGNED NULL,
  updated_by   BIGINT UNSIGNED NULL,
  created_at   DATETIME NOT NULL,
  updated_at   DATETIME NOT NULL,
  KEY idx_downloads_scope (unit_id, status, sort_order),
  CONSTRAINT fk_downloads_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE
) /* tbl */;

CREATE TABLE announcements (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  unit_id      SMALLINT UNSIGNED NULL,              -- NULL = tampil di semua situs
  type         ENUM('popup','ticker') NOT NULL,     -- popup | teks berjalan
  title        VARCHAR(140) NOT NULL,               -- judul popup / isi teks berjalan
  body         VARCHAR(300) NULL,                   -- isi singkat popup
  link_label   VARCHAR(30)  NULL,                   -- teks tombol popup
  link_url     VARCHAR(255) NULL,                   -- "/..." atau https
  starts_on    DATE         NULL,                   -- tanggal WIB; NULL = langsung
  ends_on      DATE         NULL,                   -- NULL = tanpa batas akhir
  is_active    TINYINT(1)   NOT NULL DEFAULT 1,     -- saklar "Aktif", terpisah dari status terbit
  status       ENUM('draft','published') NOT NULL DEFAULT 'draft',
  sort_order   SMALLINT NOT NULL DEFAULT 0,
  lock_version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by   BIGINT UNSIGNED NULL,
  updated_by   BIGINT UNSIGNED NULL,
  created_at   DATETIME NOT NULL,
  updated_at   DATETIME NOT NULL,
  deleted_at   DATETIME NULL,                       -- dihapus = disembunyikan, histori tetap ada
  KEY idx_announcements_scope (unit_id, type, status),
  KEY idx_announcements_feed (type, status, is_active, ends_on),
  CONSTRAINT fk_announcements_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE,
  CONSTRAINT ck_announcements_dates CHECK (ends_on IS NULL OR starts_on IS NULL OR ends_on >= starts_on)
) /* tbl */;
```

### 5.3 Statistik Klik Daftar

```sql
CREATE TABLE spmb_clicks (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  day         DATE         NOT NULL,                -- tanggal WIB
  unit_slug   VARCHAR(20)  NOT NULL,                -- slug unit atau 'semua' (tombol portal tanpa unit)
  source      VARCHAR(40)  NOT NULL,                -- posisi tombol: nav|hero|panel|unit-card|footer
  utm_source  VARCHAR(60)  NOT NULL DEFAULT '',
  clicks      INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_clicks_bucket (day, unit_slug, source, utm_source),
  KEY idx_clicks_unit_day (unit_slug, day)
) /* tbl */;
-- Hanya agregat — tidak menyimpan IP, user agent, atau cookie pengunjung (SEC-021).
-- Diisi dengan INSERT ... ON DUPLICATE KEY UPDATE clicks = clicks + 1.
```

### 5.4 Tabel Paket & Framework

| Tabel | Sumber | Catatan proyek |
|---|---|---|
| `media` | Migrasi `spatie/laravel-medialibrary` 11 | `custom_properties` menyimpan `alt` (wajib, BR-005), `decorative` (bool), `has_alpha` (bool, dideteksi saat unggah). Koleksi per model: 05 §3.3. `model_type` berisi alias morph yang sama dengan `revisable_type` (didaftarkan di `AppServiceProvider`), bukan nama kelas; migrasi `2026_12_25_000001` menyeragamkan data lama |
| `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` | Migrasi `spatie/laravel-permission` 8 | Tanpa teams |
| `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `notifications` | Bawaan Laravel 13 | `notifications` untuk notifikasi database Filament (revisi diajukan/disetujui) |

## 6. Index → Query yang Dilayani

| Index | Query |
|---|---|
| `uq_units_slug` | Resolusi host → unit (setiap request publik, di-cache) |
| `idx_blocks_scope`, `idx_faqs_unit`, `idx_unit_programs_unit` | Data halaman portal/unit: per unit, status terbit, urut |
| `idx_facilities_featured`, `idx_uf_facility`, `idx_tu_unit` | Galeri fasilitas & testimoni per unit/portal |
| `idx_posts_feed` + `idx_post_units_unit` | Berita terbit terbaru (portal / per unit); `tiara:publish-scheduled` |
| `uq_redirects_from` | Middleware redirect: lookup (host, path) |
| `uq_pages_slug`, `uq_albums_slug`, `uq_facilities_slug` | Halaman teks, album, dan fasilitas per alamat |
| `idx_albums_*`, `idx_achievements_*`, `idx_events_*`, `idx_downloads_scope` | Daftar terbit portal dan per jenjang |
| `idx_staff_status`, `idx_su_unit` | Guru & staf yayasan dan per jenjang |
| `idx_announcements_*` | Popup dan teks berjalan per situs; daftar panel per unit |
| `idx_revisions_queue` | Antrean persetujuan per scope: `WHERE status='submitted' AND scope_unit_id IN (...)` |
| `idx_revisions_entity` | Riwayat revisi & rollback per entitas |
| `uq_clicks_bucket`, `idx_clicks_unit_day` | Upsert klik; grafik 30 hari per unit |
| `idx_audit_*` | Penampil audit (entitas, aktor, aksi, unit) |

Volume kecil (NFR-001) → tanpa partitioning. `audit_logs` > 2 tahun diarsip lalu dihapus (BR-013).

## 7. Transaksi Kritis — Menyetujui Revisi

Dijalankan `App\Domain\Content\Actions\ApproveRevision` dalam `DB::transaction()`:

```sql
SELECT * FROM content_revisions WHERE id = :rev AND status = 'submitted' FOR UPDATE;
SELECT lock_version FROM {tabel konten} WHERE id = :entity FOR UPDATE;
-- bila lock_version <> base_lock_version → batal, revisi tetap 'submitted', peninjau diberi tahu (BR-006)
UPDATE {tabel konten} SET … (dari snapshot), lock_version = lock_version + 1, updated_by = :reviewer WHERE id = :entity;
-- relasi pivot & media: sinkron sesuai snapshot (media koleksi 'pending' dipindah ke koleksi tujuan)
UPDATE content_revisions SET status = 'approved', reviewed_by = :reviewer, reviewed_at = NOW() WHERE id = :rev;
UPDATE content_revisions SET status = 'superseded'
  WHERE revisable_type = :type AND revisable_id = :entity AND status = 'submitted' AND id <> :rev;
INSERT INTO audit_logs (...) VALUES (..., 'content.approved', ...);
-- setelah commit: hapus cache halaman terkait (BR-010), notifikasi ke pengaju
```

## 8. Seed Data

| Seeder | Isi |
|---|---|
| `AccessSeeder` | Permission & role sesuai 06 §3–4 (idempoten) |
| `UnitSeeder` | 6 unit + tema 07 §2.3 + fakta/pilar/jadwal dari prototipe |
| `PrototypeContentSeeder` | Konten prototipe v5.1 dari `database/seeders/data/prototype.json`: program, blok portal, FAQ, fasilitas (terbit); testimoni (**draft**, BR-004) |
| `PrototypeMediaSeeder` | 39 foto prototipe ke koleksi media yang sesuai (konversi dibuat ulang) |
| `SettingsSeeder` | Kunci 08 §6 dengan nilai kontak dari situs saat ini (menunggu Q-05) |
| `DemoSeeder` (hanya `local`/`staging`) | 1 akun per role, revisi contoh, klik contoh 30 hari |
