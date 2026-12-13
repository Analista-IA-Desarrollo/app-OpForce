#!/bin/bash
# OpForce · arranque del contenedor en AWS.
# ROL=web (por defecto) | queue | scheduler. Solo «web» deja cachés de vistas y prepara carpetas.
set -e

if [ -z "$APP_KEY" ]; then
    echo "[opforce] Falta APP_KEY en las variables de entorno (deploy/aws/env.ejemplo). No arranco." >&2
    exit 1
fi

# Carpetas de trabajo (los volúmenes llegan vacíos la primera vez)
mkdir -p storage/app/public storage/app/templates storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
cp -rn /opt/opforce/plantillas/. storage/app/templates/ 2>/dev/null || true
# Fotos: imágenes por defecto que falten (sin pisar las subidas) y la protección de la carpeta siempre al día
if [ -d /opt/opforce/fotos ] && [ -w public/fotos ]; then
    cp -rn /opt/opforce/fotos/. public/fotos/ 2>/dev/null || true
    cp -f /opt/opforce/fotos/.htaccess public/fotos/.htaccess 2>/dev/null || true
fi

php artisan package:discover --ansi >/dev/null
php artisan config:cache
php artisan route:cache
php artisan event:cache
if [ "${ROL:-web}" = "web" ]; then
    php artisan view:cache
    # public/storage se crea al construir la imagen (www-data no puede escribir en public/)
fi

exec "$@"
