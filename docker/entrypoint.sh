#!/bin/sh
set -e

# Cria banco e usuário quando a senha do root é informada no painel.
if [ -n "$DB_ROOT_PASSWORD" ]; then
    php docker/prepare-database.php
fi
# O sistema não precisa da senha do root: ela não chega ao servidor web.
unset DB_ROOT_PASSWORD DB_ROOT_USERNAME

# Feito na inicialização porque depende das variáveis definidas no painel da VPS.
php artisan config:cache
php artisan route:cache
php artisan view:cache

if [ "$RUN_MIGRATIONS" = "true" ]; then
    php artisan migrate --force
fi

if [ -n "$PANEL_DEV_EMAIL" ]; then
    php artisan painel-dev:criar || echo "[painel-dev] conta nao criada"
fi
unset PANEL_DEV_EMAIL PANEL_DEV_PASSWORD

# Logos e banners das lojas. Monte um volume em storage/app/public para não perdê-los.
mkdir -p storage/app/public
php artisan storage:link --force

chown -R www-data:www-data storage bootstrap/cache

exec docker-php-entrypoint "$@"
