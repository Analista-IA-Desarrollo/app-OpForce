#!/bin/bash
# OpForce · preparación de un servidor EC2 nuevo (Amazon Linux 2023). Se corre una sola vez:
#   curl -fsSL <este archivo> | bash      o      bash instalar-servidor.sh
set -euo pipefail

echo "== Docker y Docker Compose"
sudo dnf install -y docker
sudo systemctl enable --now docker
sudo usermod -aG docker "$USER"
sudo mkdir -p /usr/local/lib/docker/cli-plugins
sudo curl -fsSL "https://github.com/docker/compose/releases/latest/download/docker-compose-linux-$(uname -m)" \
    -o /usr/local/lib/docker/cli-plugins/docker-compose
sudo chmod +x /usr/local/lib/docker/cli-plugins/docker-compose

echo "== Carpeta de OpForce"
sudo mkdir -p /opt/opforce/datos
sudo chown -R "$USER":"$USER" /opt/opforce

echo ""
echo "Listo. Falta (ver docs/04-operacion/aws.md):"
echo "  1. Copiar deploy/aws/env.ejemplo a /opt/opforce/.env y completarlo."
echo "  2. Copiar deploy/aws/servidor.conf.ejemplo a /opt/opforce/servidor.conf y completarlo."
echo "  3. Cerrar sesión y volver a entrar (para usar docker sin sudo)."
