#!/usr/bin/env bash
# خطوات البناء: تُنفَّذ تلقائياً مع كل git push (يستدعيها الـ Dockerfile)
set -euo pipefail

composer install --no-dev --optimize-autoloader --no-interaction

# أصول Vite تُبنى فقط إذا كانت صفحات التطبيق تستخدم @vite
# (EduGate يستخدم ملفات جاهزة في public/css و public/js)
if grep -rq "@vite" resources/views --exclude=welcome.blade.php; then
    npm ci
    npm run build
fi
