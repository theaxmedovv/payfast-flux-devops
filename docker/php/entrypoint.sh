#!/bin/sh
# Konteyner ishga tushganda: papkalar, config/route keshi, so'ng asosiy buyruq.
# Migratsiya bu yerda bajarilmaydi: u alohida servis/Job'da (D-18).
set -e

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

# Kesh faqat ilova jarayoni (php-fpm) uchun va ishga tushgan paytdagi env bilan quriladi.
# Build paytida keshlansa, bo'sh env image'ga "pishib" qoladi.
if [ "$1" = "php-fpm" ]; then
    php artisan config:cache
    php artisan route:cache
fi

exec "$@"
