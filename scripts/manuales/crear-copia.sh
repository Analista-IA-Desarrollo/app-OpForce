#!/usr/bin/env bash
# Manuales · copia AISLADA de OpForce para tomar capturas con datos de ejemplo sin tocar la base real.
#  - base zafora_manuales = copia de zafora_nueva (se rehace cada vez);
#  - contenedor zafora-manuales (misma imagen y código que app-web-1) en https://localhost:8445,
#    con caché en memoria, cola síncrona y correo desactivado (no envía nada).
#  - anonimizar.php cambia las personas reales por ficticias (nombres, cédulas, correos, teléfonos) SOLO en la copia;
#  - semilla.php carga solicitudes, casos y demás de ejemplo SOLO en la copia.
# Uso (Git Bash, desde la raíz del proyecto):  bash scripts/manuales/crear-copia.sh
# Al terminar los manuales:                   docker rm -f zafora-manuales; docker exec app-db-1 dropdb -U postgres zafora_manuales
set -euo pipefail
export MSYS_NO_PATHCONV=1
cd "$(dirname "$0")/../.."
P="$(pwd -W 2>/dev/null || pwd)"

docker exec app-db-1 sh -c 'dropdb -U postgres --if-exists zafora_manuales && createdb -U postgres zafora_manuales && pg_dump -U postgres -Fc zafora_nueva | pg_restore -U postgres -d zafora_manuales --no-owner'

docker rm -f zafora-manuales >/dev/null 2>&1 || true
docker run -d --name zafora-manuales --network app_laravel -p 8445:443 \
  -v "$P/storage:/var/www/html/storage" -v "$P/app:/var/www/html/app" -v "$P/resources:/var/www/html/resources" \
  -v "$P/routes:/var/www/html/routes" -v "$P/config:/var/www/html/config" -v "$P/database:/var/www/html/database" \
  -v "$P/.env:/var/www/html/.env:ro" -v "$P/public/assets/images/empleadores:/var/www/html/public/assets/images/empleadores" \
  -e ASSET_URL= -e APACHE_RUN_USER=www-data -e APACHE_RUN_GROUP=www-data \
  -e DB_DATABASE=zafora_manuales -e CACHE_DRIVER=array -e CACHE_STORE=array -e QUEUE_CONNECTION=sync -e MAIL_MAILER=array -e APP_ENV=production -e APP_URL=https://localhost:8445 \
  opforce-local
sleep 6

# Personas ficticias: cambia nombres, cédulas, correos y teléfonos reales de la copia (los manuales no muestran gente real)
docker cp scripts/manuales/anonimizar.php zafora-manuales:/tmp/anonimizar.php
docker exec zafora-manuales php /tmp/anonimizar.php

# Datos de ejemplo (solo en zafora_manuales)
docker cp scripts/manuales/semilla.php zafora-manuales:/tmp/semilla.php
docker exec -u root zafora-manuales sh -c 'rm -rf /tmp/semillas && mkdir -p /tmp/semillas'
docker cp scripts/manuales/semillas/. zafora-manuales:/tmp/semillas
docker exec -u root zafora-manuales chmod -R a+rwX /tmp/semillas
docker exec zafora-manuales php /tmp/semilla.php
echo "Copia lista en https://localhost:8445"
