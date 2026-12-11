#!/usr/bin/env bash
# Run on the cPanel server (Terminal) to install or update the site from GitHub:
#     bash ~/cosmatics/backend/deploy/server-deploy.sh
# If `php` in Terminal is older than 8.2, run with the right binary, e.g.:
#     PHP=/opt/cpanel/ea-php82/root/usr/bin/php bash ~/cosmatics/backend/deploy/server-deploy.sh
set -euo pipefail

PHP="${PHP:-php}"
APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
cd "$APP_DIR"

echo "==> PHP: $($PHP -r 'echo PHP_VERSION;')"
$PHP -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);' || { echo "PHP 8.2+ needed. Set PHP=/opt/cpanel/ea-php82/root/usr/bin/php"; exit 1; }

if [ ! -f .env ]; then
  echo "No .env yet. Create it first:  cp .env.example .env  && nano .env   (then run this script again)"
  exit 1
fi

echo "==> Pulling latest code"
git -C "$APP_DIR/.." pull --ff-only

echo "==> Installing PHP packages"
if command -v composer >/dev/null 2>&1; then
  COMPOSER="$PHP $(command -v composer)"
else
  if [ ! -f "$HOME/composer.phar" ]; then
    echo "    (composer not found — downloading composer.phar to $HOME)"
    $PHP -r "copy('https://getcomposer.org/installer', '$HOME/composer-setup.php');"
    $PHP "$HOME/composer-setup.php" --install-dir="$HOME" --quiet
    rm -f "$HOME/composer-setup.php"
  fi
  COMPOSER="$PHP $HOME/composer.phar"
fi
$COMPOSER install --no-dev --optimize-autoloader --no-interaction

if ! grep -q '^APP_KEY=base64:' .env; then
  echo "==> Generating APP_KEY"
  $PHP artisan key:generate --force
fi

echo "==> Folders & permissions"
mkdir -p storage/logs storage/framework/{sessions,views,cache/data} bootstrap/cache public/images/products
chmod -R 775 storage bootstrap/cache public/images/products

echo "==> Database"
$PHP artisan migrate --force
$PHP artisan db:seed --force   # catalogue is loaded only on the first install; later runs just ensure the admin user

echo "==> Caching config, routes, views"
$PHP artisan optimize:clear
$PHP artisan config:cache
$PHP artisan route:cache
$PHP artisan view:cache

# If the website files were COPIED into ~/public_html (document root can't be changed and
# a symlink isn't allowed), copy the updated files there too. Uploaded product photos are kept.
WEB="$HOME/public_html"
if [ -d "$WEB" ] && [ ! -L "$WEB" ] && [ -f "$WEB/index.php" ] && grep -q "cosmatics/backend" "$WEB/index.php"; then
  echo "==> Copying website files to $WEB"
  mkdir -p "$WEB/images/products"
  ( cd public && find . -path ./images/products -prune -o -type f -print | while read -r f; do
      mkdir -p "$WEB/$(dirname "$f")"; cp -p "$f" "$WEB/$f"; done )
fi

echo "==> Done. Site updated."
