#!/usr/bin/env bash
#
# Memasang satu artefak rilis di akun cPanel (03 §8.4), tanpa root.
#
#   bash deploy.sh <artefak.tar.gz>      (di samping <artefak.tar.gz>.sha256)
#
# Tata letak di bawah $TIARA_HOME (bawaan $HOME):
#   tiara/            rilis aktif; document root semua host = tiara/public
#   tiara-previous/   rilis sebelumnya, dipakai untuk memulihkan
#   tiara-shared/     .env, storage/, dan berkas khusus server (lihat di bawah)
#
# Berkas opsional di tiara-shared/:
#   deploy.env             PHP_BIN, SMOKE_URL, SMOKE_AUTH, MAINT_SECRET
#   migrate.env            DB_USERNAME dan DB_PASSWORD user migrasi (punya DDL)
#   htaccess-append.conf   ditempel ke public/.htaccess (handler cPanel, staging)
#   public.user.ini        disalin ke public/.user.ini
#
# Migrasi yang gagal: kode lama tetap aktif. Langkah sesudah pertukaran yang
# gagal: kode lama dikembalikan. Database TIDAK dipulihkan otomatis — backup
# sebelum migrasi ada di tujuan backup, langkahnya di runbook backup-restore.

set -Eeuo pipefail

ARTIFACT="${1:?Pakai: deploy.sh <artefak.tar.gz>}"
ROOT="${TIARA_HOME:-$HOME}"
APP="$ROOT/tiara"
NEXT="$ROOT/tiara-next"
PREVIOUS="$ROOT/tiara-previous"
FAILED="$ROOT/tiara-failed"
SHARED="$ROOT/tiara-shared"

if [ -f "$SHARED/deploy.env" ]; then
    # shellcheck disable=SC1091
    . "$SHARED/deploy.env"
fi

PHP_BIN="${PHP_BIN:-/usr/local/bin/ea-php85}"
SMOKE_URL="${SMOKE_URL:-}"
SMOKE_AUTH="${SMOKE_AUTH:-}"
MAINT_SECRET="${MAINT_SECRET:-}"

DOWN=0
SWAPPED=0
LOCKED=0
HAS_RELEASE=0

say() { printf '==> %s\n' "$*"; }
die() { printf 'GAGAL: %s\n' "$*" >&2; exit 1; }

artisan() {
    local release="$1"
    shift
    "$PHP_BIN" "$release/artisan" "$@"
}

# Segel cache bootstrap, lalu cetak sidiknya ke log deploy (di luar server).
seal() {
    artisan "$1" tiara:build-manifest --cache
    if [ -f "$1/integrity-cache.json" ]; then
        say "Sidik cache $(sha256sum < "$1/integrity-cache.json" | cut -d ' ' -f 1)"
    fi
}

restore() {
    local status=$?
    trap - ERR EXIT
    set +e

    if [ "$status" -ne 0 ]; then
        if [ "$SWAPPED" -eq 1 ] && [ -d "$PREVIOUS" ]; then
            say "Mengembalikan rilis sebelumnya"
            rm -rf "$FAILED"
            if [ -d "$APP" ]; then mv "$APP" "$FAILED"; fi
            mv "$PREVIOUS" "$APP"
            # Cache lama tidak dipercaya: foldernya dibuat ulang (tautan ikut
            # terbuang) agar segel hanya memuat hasil `optimize` yang baru.
            rm -rf -- "$APP/bootstrap/cache" && mkdir -p "$APP/bootstrap/cache"
            purged=$?
            artisan "$APP" optimize
            artisan "$APP" filament:optimize
            if [ "$purged" -eq 0 ]; then
                seal "$APP"
            else
                say "Cache lama tidak bisa dibuang: tidak disegel, periksa bootstrap/cache"
            fi
            artisan "$APP" tiara:clear-page-cache
        fi

        if [ "$DOWN" -eq 1 ]; then
            artisan "$APP" up
        fi

        printf 'GAGAL: deploy dibatalkan (kode %s).\n' "$status" >&2
    fi

    if [ "$LOCKED" -eq 1 ]; then
        rmdir "$SHARED/deploy.lock"
    fi

    exit "$status"
}
trap restore EXIT

[ -f "$ARTIFACT" ] || die "artefak tidak ditemukan: $ARTIFACT"
[ -f "$ARTIFACT.sha256" ] || die "berkas checksum tidak ditemukan: $ARTIFACT.sha256"
[ -f "$SHARED/.env" ] || die "$SHARED/.env belum ada (lihat deploy/INSTALL-cPanel.md)"

mkdir "$SHARED/deploy.lock" 2>/dev/null || die "deploy lain sedang berjalan ($SHARED/deploy.lock)"
LOCKED=1

say "Memeriksa artefak"
expected="$(cut -d ' ' -f 1 < "$ARTIFACT.sha256")"
actual="$(sha256sum < "$ARTIFACT" | cut -d ' ' -f 1)"
[ "$expected" = "$actual" ] || die "checksum artefak tidak cocok"

say "Mengekstrak ke $NEXT"
rm -rf "$NEXT"
mkdir -p "$NEXT"
tar -xzf - -C "$NEXT" < "$ARTIFACT"

say "Menautkan berkas bersama"
mkdir -p "$SHARED"/storage/app/public "$SHARED"/storage/app/private "$SHARED"/storage/logs \
    "$SHARED"/storage/framework/cache/data "$SHARED"/storage/framework/sessions "$SHARED"/storage/framework/views
rm -rf "$NEXT/storage" "$NEXT/public/storage"
ln -s "$SHARED/storage" "$NEXT/storage"
ln -s "$SHARED/.env" "$NEXT/.env"
mkdir -p "$NEXT/bootstrap/cache"
cp "$NEXT/deploy/htaccess/storage-public.htaccess" "$SHARED/storage/app/public/.htaccess"
chmod 600 "$SHARED/.env"

overrides=0
if [ -f "$SHARED/htaccess-append.conf" ]; then
    { printf '\n'; cat "$SHARED/htaccess-append.conf"; } >> "$NEXT/public/.htaccess"
    overrides=1
fi
if [ -f "$SHARED/public.user.ini" ]; then
    cp "$SHARED/public.user.ini" "$NEXT/public/.user.ini"
    overrides=1
fi

if [ "$overrides" -eq 1 ]; then
    say "Membangun ulang manifest (ada berkas khusus server)"
    artisan "$NEXT" tiara:build-manifest
fi

# Dicetak ke log deploy (di luar server) sebagai pembanding saat insiden.
if [ -f "$NEXT/integrity-manifest.json" ]; then
    say "Sidik manifest $(sha256sum < "$NEXT/integrity-manifest.json" | cut -d ' ' -f 1)"
fi

# Folder tanpa artisan bukan rilis: cPanel membuat tiara/public saat subdomain
# ditambahkan, sebelum deploy pertama.
if [ -f "$APP/artisan" ]; then
    HAS_RELEASE=1
fi

if [ "$HAS_RELEASE" -eq 1 ]; then
    say "Menurunkan situs"
    if [ -n "$MAINT_SECRET" ]; then
        artisan "$APP" down --retry=60 --secret="$MAINT_SECRET"
    else
        artisan "$APP" down --retry=60
    fi
    DOWN=1

    say "Backup database sebelum migrasi"
    artisan "$APP" tiara:backup --only-db
fi

say "Migrasi"
(
    if [ -f "$SHARED/migrate.env" ]; then
        set -a
        # shellcheck disable=SC1091
        . "$SHARED/migrate.env"
        set +a
    fi
    artisan "$NEXT" migrate --force
)

say "Mengaktifkan rilis baru"
if [ -d "$APP" ]; then
    rm -rf "$PREVIOUS"
    mv "$APP" "$PREVIOUS"
    SWAPPED=$HAS_RELEASE
fi
mv "$NEXT" "$APP"

# Cache konfigurasi menyimpan path absolut: dibuat setelah folder di posisi akhir.
artisan "$APP" storage:link
artisan "$APP" optimize
artisan "$APP" filament:optimize
seal "$APP"
artisan "$APP" tiara:clear-page-cache
artisan "$APP" up

if [ -n "$SMOKE_URL" ]; then
    say "Smoke test $SMOKE_URL"
    if [ -n "$SMOKE_AUTH" ]; then
        curl --fail --silent --show-error --max-time 30 --user "$SMOKE_AUTH" --output /dev/null "$SMOKE_URL"
    else
        curl --fail --silent --show-error --max-time 30 --output /dev/null "$SMOKE_URL"
    fi
fi

DOWN=0
say "Selesai"
