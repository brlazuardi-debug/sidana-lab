#!/bin/sh
# Entrypoint SiDana-Kampus
#  - Mode normal : kode berada di dalam image (/app).
#  - Mode dev    : /app di-bind-mount dari folder src di host (start-lab.sh --dev),
#                  sehingga kode bisa diubah dengan VS Code dan langsung terlihat.
set -e
cd /app

[ -f .env ] || cp .env.example .env

# [KEAMANAN – P9] APP_KEY unik per instalasi, dibuat saat pertama kali jalan.
# Image TIDAK membawa APP_KEY: kunci yang sama di banyak server berarti
# siapa pun yang punya image bisa memalsukan/mendekripsi cookie & data terenkripsi.
if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force --no-interaction >/dev/null
    echo "[sidana] APP_KEY baru dibuat."
fi

mkdir -p storage/app/private storage/logs storage/framework/cache/data \
         storage/framework/sessions storage/framework/views bootstrap/cache

if [ ! -f database/database.sqlite ]; then
    echo "[sidana] Membuat database & data contoh ..."
    touch database/database.sqlite
    php artisan migrate --force --seed --no-interaction
else
    php artisan migrate --force --no-interaction
fi

echo "[sidana] Siap: http://localhost:8082  (worker: ${PHP_CLI_SERVER_WORKERS})"
# Tanpa --no-reload: perubahan .env (mode dev) otomatis me-restart server.
exec php artisan serve --host=0.0.0.0 --port=8000
