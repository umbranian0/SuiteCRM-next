#!/bin/sh
set -e

# Ensure /var/www exists
mkdir -p /var/www

warn() {
  echo "WARN: $1" >&2
}

# Ensure a given path is a regular file path, not a directory path.
ensure_file_path() {
  target="$1"
  if [ -d "$target" ]; then
    rm -rf "$target" 2>/dev/null || true
  fi
  if [ ! -e "$target" ]; then
    touch "$target" 2>/dev/null || true
  fi
  return 0
}

# Ensure install files exist and are writable
mkdir -p /var/www/html/install
mkdir -p /var/www/html/cache/images /var/www/html/cache/layout /var/www/html/cache/pdf /var/www/html/cache/xml /var/www/html/cache/include/javascript
ensure_file_path /var/www/html/install/status.json
ensure_file_path /var/www/html/config.php
ensure_file_path /var/www/html/.htaccess
chmod -R 775 /var/www/html/cache /var/www/html/install || true
chmod 666 /var/www/html/install/status.json /var/www/html/config.php /var/www/html/.htaccess || true

# Run composer install if a composer.json is present and vendor is missing
if [ -f /var/www/html/composer.json ] && [ ! -f /var/www/html/vendor/autoload.php ]; then
  echo "Running composer install..."
  cd /var/www/html
  composer install --no-dev --prefer-dist --no-interaction
fi

# Provide fallback autoloader paths expected by SuiteCRM-next
if [ -d /var/www/html/vendor ] && [ ! -e /var/vendor ]; then
  ln -s /var/www/html/vendor /var/vendor
fi
if [ -d /var/www/html/vendor ] && [ ! -e /var/www/vendor ]; then
  ln -s /var/www/html/vendor /var/www/vendor
fi

exec "$@"
