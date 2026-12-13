#!/bin/bash
echo "Verificando APP_KEY..."

# Verificar si .env existe y si APP_KEY est?? vac??o o no definido
if [ ! -f ".env" ] || grep -q "APP_KEY=$" .env || ! grep -q "APP_KEY=" .env; then
    echo "Generando APP_KEY..."
    if [ ! -f ".env" ]; then
        echo "Copiando .env.example a .env..."
        cp .env.example .env
    fi
    php artisan key:generate --ansi
    if [ $? -eq 0 ]; then
        echo "APP_KEY generado exitosamente."
    else
        echo "Error al generar APP_KEY."
        exit 1
    fi
else
    echo "APP_KEY ya est?? configurado."
fi

# Limpiar el cach?? de configuraci??n para asegurar que se usen las variables actuales
echo "Limpiando cach?? de configuraci??n..."
# Paquetes según lo instalado (en producción sin los de desarrollo)
php artisan package:discover --ansi
php artisan route:cache
php artisan view:cache
php artisan config:clear

exec "$@"
