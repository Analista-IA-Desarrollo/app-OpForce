#!/bin/bash
# OpForce · publica una versión en el servidor. Lo llama bitbucket-pipelines.yml por SSH, o a mano:
#   cd /opt/opforce && ./desplegar.sh <versión>        (versión = commit que construyó el pipeline, o «latest»)
# Necesita: Docker, AWS CLI y que el servidor tenga un rol de IAM con lectura de ECR (y del bucket, si usa S3).
set -euo pipefail
cd "$(dirname "$0")"

VERSION="${1:-latest}"
set -a; source ./servidor.conf; set +a   # AWS_REGION, ECR_REGISTRO, ECR_REPOSITORIO, PUERTO_HTTPS
export IMAGEN="$ECR_REGISTRO/$ECR_REPOSITORIO:$VERSION"

echo "== OpForce: desplegando $IMAGEN"
aws ecr get-login-password --region "$AWS_REGION" | docker login --username AWS --password-stdin "$ECR_REGISTRO"
docker pull "$IMAGEN"

mkdir -p datos/storage datos/fotos datos/empleadores
# El contenedor corre como www-data (uid 33)
sudo chown -R 33:33 datos

echo "== Migraciones"
docker compose run --rm --no-deps -e ROL=migrar web php artisan migrate --force

echo "== Encendiendo la versión nueva"
docker compose up -d --remove-orphans

echo "$VERSION" > VERSION_ACTUAL
docker image prune -f >/dev/null
echo "== Listo: $VERSION"
