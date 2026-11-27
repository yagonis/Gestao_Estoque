#!/bin/sh
set -eu

source_dir=$(CDPATH='' cd -- "$(dirname -- "$0")/.." && pwd)
output=${1:-"$source_dir/dist/GestaoEstoque-Linux.tar.gz"}
staging=$(mktemp -d)
trap 'rm -rf -- "$staging"' EXIT

bundle="$staging/GestaoEstoque"
app="$bundle/app"
mkdir -p "$app/bootstrap/cache" "$app/database" "$app/public" "$app/desktop"

cd "$source_dir"
npm run build

cp -R app config resources routes artisan composer.json composer.lock "$app/"
cp bootstrap/*.php "$app/bootstrap/"
cp -R database/migrations "$app/database/"
cp -R public/index.php public/favicon.ico public/build "$app/public/"
cp desktop/local.env desktop/router.php desktop/start.php "$app/desktop/"
cp desktop/GestaoEstoque "$bundle/"
cp README.md "$bundle/LEIA-ME.md"

# Reuse installed packages in the temporary build directory when available.
if [ -d vendor ]; then
    cp -R vendor "$app/"
fi
composer --working-dir="$app" install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts --no-plugins
composer --working-dir="$app" check-platform-reqs --no-dev

mkdir -p "$(dirname -- "$output")"
tar -czf "$output" -C "$staging" GestaoEstoque
printf 'Pacote criado em %s\n' "$output"
