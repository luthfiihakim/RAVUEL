#!/usr/bin/env bash
set -euo pipefail

if [ "$(id -u)" -ne 0 ]; then
    echo "Run as root: sudo bash deploy/oracle-setup.sh <repo-url> <domain> <email>"
    exit 1
fi

if [ "$#" -lt 3 ]; then
    echo "Usage: sudo bash deploy/oracle-setup.sh <repo-url> <domain> <email> [--no-seed]"
    echo "Example: sudo bash deploy/oracle-setup.sh https://github.com/you/cargotrace.git ravuel.duckdns.org you@example.com"
    exit 1
fi

REPO="$1"
DOMAIN="$2"
EMAIL="$3"
SEED=1
if [ "${4:-}" = "--no-seed" ]; then SEED=0; fi

APP_DIR=/var/www/ravuel
DB_NAME=ravuel
DB_USER=ravuel_app
DB_PASS="$(openssl rand -base64 24 | tr -d '=+/')"
ADMIN_PASS="$(openssl rand -base64 18 | tr -d '=+/')"

export DEBIAN_FRONTEND=noninteractive
export COMPOSER_ALLOW_SUPERUSER=1

echo "==> Installing packages"
apt-get update -y
apt-get install -y nginx mariadb-server php-fpm php-cli php-mysql php-mbstring php-xml php-curl php-zip php-bcmath php-intl unzip git curl composer certbot python3-certbot-nginx ca-certificates gnupg openssl

if ! command -v node >/dev/null 2>&1 || [ "$(node -p 'process.versions.node.split(".")[0]')" -lt 20 ]; then
    echo "==> Installing Node.js 22"
    curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
    apt-get install -y nodejs
fi

PHPV="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
echo "==> PHP version: ${PHPV}"
php -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);' || { echo "PHP 8.2 or newer is required."; exit 1; }

echo "==> Preparing the database"
mysql -e "CREATE DATABASE IF NOT EXISTS ${DB_NAME} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -e "CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';"
mysql -e "ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';"
mysql -e "GRANT ALL PRIVILEGES ON ${DB_NAME}.* TO '${DB_USER}'@'localhost'; FLUSH PRIVILEGES;"

echo "==> Fetching the application"
if [ -d "${APP_DIR}/.git" ]; then
    git -C "${APP_DIR}" pull --ff-only
else
    git clone "${REPO}" "${APP_DIR}"
fi
cd "${APP_DIR}"

echo "==> Installing dependencies and building assets"
composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build

echo "==> Configuring the environment"
if [ ! -f .env ]; then
    cp .env.production.example .env
fi
sed -i "s|^APP_URL=.*|APP_URL=https://${DOMAIN}|" .env
sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_PASS}|" .env
sed -i "s|^CORS_ALLOWED_ORIGINS=.*|CORS_ALLOWED_ORIGINS=https://${DOMAIN}|" .env
if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

echo "==> Migrating"
php artisan migrate --force
if [ "${SEED}" -eq 1 ]; then
    php artisan db:seed --force
    php artisan ravuel:demo-passwords "${ADMIN_PASS}"
fi

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> Configuring nginx"
cat > /etc/nginx/sites-available/ravuel <<NGINX
server {
    listen 80;
    server_name ${DOMAIN};
    root ${APP_DIR}/public;
    index index.php;
    client_max_body_size 5m;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php${PHPV}-fpm.sock;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
NGINX
ln -sf /etc/nginx/sites-available/ravuel /etc/nginx/sites-enabled/ravuel
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl reload nginx
systemctl restart "php${PHPV}-fpm"

echo "==> Requesting the HTTPS certificate"
certbot --nginx -d "${DOMAIN}" --non-interactive --agree-tos -m "${EMAIL}" --redirect

echo
echo "Done. Open https://${DOMAIN}"
if [ "${SEED}" -eq 1 ]; then
    echo "Demo accounts (admin@cargotrace.test, operator@cargotrace.test, customer1@cargotrace.test, customer2@cargotrace.test)"
    echo "Password for all of them: ${ADMIN_PASS}"
    echo "Save it now, it is not stored anywhere else."
fi
