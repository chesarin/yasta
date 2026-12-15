#!/usr/bin/env bash
# Sube public/ a un hosting con SSH y crea/actualiza las tablas.
# Uso:  SSH_HOST=mi-servidor bash tools/deploy.sh /ruta/a/public_html
#   (SSH_HOST es un alias de ~/.ssh/config o usuario@servidor)
# La config (claves) vive FUERA de public_html: ~/app-private/config.php (créala una vez a mano o con tools/setup.php).
set -euo pipefail
DOCROOT="${1:?Indica la carpeta pública del sitio (public_html)}"
HOST="${SSH_HOST:?Define SSH_HOST (alias de ~/.ssh/config o usuario@servidor)}"
cd "$(dirname "$0")/../public"

# Las fotos subidas desde el panel (uploads/) viven solo en el servidor: no se tocan.
tar --exclude='./uploads/*.jpg' --exclude='./uploads/*.png' --exclude='./uploads/*.webp' -czf /tmp/site.tgz .
scp -q /tmp/site.tgz "$HOST":~/site.tgz
ssh "$HOST" "set -e; mkdir -p '$DOCROOT'; tar -xzf ~/site.tgz -C '$DOCROOT'; rm ~/site.tgz; \
  test -f ~/app-private/config.php || { echo 'FALTA ~/app-private/config.php'; exit 1; }; \
  cd '$DOCROOT' && php app/migrate.php"
rm -f /tmp/site.tgz
echo "Publicado en $DOCROOT"