#!/bin/sh
set -e

# ============================================================
#  Titik masuk container produksi Washy Washy.
#
#  Urutan kerja:
#   1. Sesuaikan port nginx dengan $PORT dari platform.
#   2. Tunggu database siap.
#   3. Generate APP_KEY kalau belum ada.
#   4. Migrasi + seeding awal (hanya saat database masih kosong).
#   5. Cache konfigurasi/route/view untuk performa.
#   6. Serahkan ke supervisord (nginx + php-fpm).
# ============================================================

PORT="${PORT:-8080}"

echo "[entrypoint] Menyiapkan aplikasi pada port ${PORT}…"

# --- 1. Port ---------------------------------------------------------------
# Platform (Railway/Render) menyuntikkan $PORT saat runtime, sementara
# nginx.conf ditulis saat build. Jadi nilainya disubstitusi di sini.
sed -i "s/listen 8080;/listen ${PORT};/" /etc/nginx/nginx.conf

# --- 2. Tunggu database ----------------------------------------------------
# DB_HOST/DB_PORT opsional; kalau tidak diisi, lewati penungguan.
if [ -n "${DB_HOST:-}" ] && [ -n "${DB_PORT:-}" ]; then
    echo "[entrypoint] Menunggu database di ${DB_HOST}:${DB_PORT}…"
    percobaan=0
    sampai=60
    until php -r "exit(@fsockopen(getenv('DB_HOST'), (int) getenv('DB_PORT')) ? 0 : 1);" 2>/dev/null; do
        percobaan=$((percobaan + 1))
        if [ "$percobaan" -ge "$sampai" ]; then
            echo "[entrypoint] Database tidak merespons setelah ${sampai} percobaan — lanjut saja, migrasi akan melaporkan kesalahannya."
            break
        fi
        sleep 2
    done
    echo "[entrypoint] Database siap."
fi

# --- 3. APP_KEY ------------------------------------------------------------
if [ -z "${APP_KEY:-}" ]; then
    echo "[entrypoint] APP_KEY belum diisi — membuat kunci baru."
    php artisan key:generate --force --no-interaction || true
fi

# --- 4. Migrasi & seeding --------------------------------------------------
# Migrasi jalan setiap deploy (idempoten).
echo "[entrypoint] Menjalankan migrasi…"
php artisan migrate --force --no-interaction

# Seeding dikendalikan SEED_DATABASE:
#   true  (default) → isi master data + riwayat order contoh, supaya
#                     dashboard dan laporan langsung ada isinya saat dicek.
#   false           → hanya master data wajib (role, permission, outlet,
#                     admin). Pilih ini kalau akan dipakai untuk data nyata.
# Seluruh seeder memakai updateOrCreate, jadi aman dijalankan berulang.
SEED_DATABASE="${SEED_DATABASE:-true}"

if [ "$SEED_DATABASE" = "true" ]; then
    echo "[entrypoint] Mengisi data awal + contoh…"
    php artisan db:seed --force --no-interaction || echo "[entrypoint] Seeding dilewati."
else
    echo "[entrypoint] Mengisi master data saja (tanpa data contoh)…"
    php artisan db:seed --class=RolePermissionSeeder --force --no-interaction
    php artisan db:seed --class=OutletSeeder --force --no-interaction
    php artisan db:seed --class=UserSeeder --force --no-interaction
    php artisan db:seed --class=ServiceSeeder --force --no-interaction
    echo "[entrypoint] Data contoh dilewati (SEED_DATABASE=false)."
fi

# --- 5. Cache produksi -----------------------------------------------------
echo "[entrypoint] Membangun cache konfigurasi, route, dan view…"
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Symlink storage publik (idempoten).
php artisan storage:link 2>/dev/null || true

# Pastikan direktori runtime tetap bisa ditulis.
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

echo "[entrypoint] Siap. Menjalankan nginx + php-fpm."

# --- 6. Serahkan ke supervisord -------------------------------------------
exec "$@"
