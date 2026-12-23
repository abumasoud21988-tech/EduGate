#!/usr/bin/env bash
# يعمل عند تشغيل الحاوية، حيث تكون متغيرات البيئة وقاعدة البيانات متاحة
set -euo pipefail
cd /var/www/html

# generateValue في Render يعطي مفتاح base64 بدون البادئة التي يتوقعها Laravel
if [[ -n "${APP_KEY:-}" && "$APP_KEY" != base64:* ]]; then
    export APP_KEY="base64:$APP_KEY"
fi

# الرابط العام الفعلي للخدمة
export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost}}"

# Apache يستمع على المنفذ الذي يحدده Render
PORT="${PORT:-10000}"
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

php artisan optimize:clear
php artisan migrate --force
php artisan edugate:seed-once
php artisan storage:link --force
php artisan optimize

chown -R www-data:www-data storage bootstrap/cache
exec "$@"
