#!/usr/bin/env bash
# Deploy Secure Desa on a fresh Ubuntu VPS, served over HTTP on port 8080.
#
#   git clone <repo> secure-desa && cd secure-desa
#   bash deploy/vps-deploy.sh
#
# Optional overrides: PUBLIC_IP, ADMIN_USERNAME, ADMIN_EMAIL, ADMIN_PASSWORD.
# Safe to re-run: keeps an existing .env, rebuilds the images, re-applies migrations.
set -euo pipefail

cd "$(dirname "$0")/.."
[ -f artisan ] || { echo "Run this from the Secure Desa repository." >&2; exit 1; }

SUDO=""
[ "$(id -u)" -ne 0 ] && SUDO="sudo"

DOCKER="docker"
if ! docker info >/dev/null 2>&1; then
    DOCKER="$SUDO docker"
fi
dc() { $DOCKER compose "$@"; }

# ---------------------------------------------------------------- prerequisites
if ! command -v curl >/dev/null 2>&1; then
    $SUDO apt-get update
    $SUDO apt-get install -y curl
fi

if ! command -v docker >/dev/null 2>&1; then
    echo "Installing Docker..."
    curl -fsSL https://get.docker.com | $SUDO sh
    $SUDO systemctl enable --now docker
fi

# Compiling the PHP extensions needs more than 1 GB; give small VPSes swap.
if [ "$(awk '/MemTotal/{print int($2/1024)}' /proc/meminfo)" -lt 2048 ] && [ -z "$(swapon --show)" ]; then
    echo "Adding 2G swap for the build..."
    $SUDO fallocate -l 2G /swapfile
    $SUDO chmod 600 /swapfile
    $SUDO mkswap /swapfile >/dev/null
    $SUDO swapon /swapfile
    grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' | $SUDO tee -a /etc/fstab >/dev/null
fi

# ---------------------------------------------------------------- environment
if [ ! -f .env ]; then
    echo "Generating .env with fresh secrets..."
    cat > .env <<EOF
APP_NAME="Secure Desa"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:$(openssl rand -base64 32)
APP_URL=http://${PUBLIC_IP:-127.0.0.1}:8080
BIND_ADDR=0.0.0.0

DB_CONNECTION=mysql
DB_PASSWORD=$(openssl rand -hex 16)
MYSQL_ROOT_PASSWORD=$(openssl rand -hex 16)

BOOTSTRAP_ADMIN_USERNAME=${ADMIN_USERNAME:-admin}
BOOTSTRAP_ADMIN_EMAIL=${ADMIN_EMAIL:-admin@example.com}
BOOTSTRAP_ADMIN_PASSWORD=${ADMIN_PASSWORD:-$(openssl rand -hex 12)}
EOF
    chmod 600 .env
else
    echo "Keeping existing .env"
fi

# Keep the public address current without touching a domain the user set later.
if ! grep -q '^BIND_ADDR=' .env; then
    echo 'BIND_ADDR=0.0.0.0' >> .env
fi
if ! grep -q '^APP_URL=' .env; then
    echo "APP_URL=http://${PUBLIC_IP:-127.0.0.1}:8080" >> .env
elif grep -qE '^APP_URL=.*(localhost|127\.0\.0\.1)' .env; then
    sed -i "s|^APP_URL=.*|APP_URL=http://${PUBLIC_IP:-127.0.0.1}:8080|" .env
fi

set -a
. ./.env
set +a

# Enable Caddy's HTTPS profile only when a domain is configured.
PROFILE=""
[ -n "${APP_DOMAIN:-}" ] && PROFILE="--profile https"

# ---------------------------------------------------------------- build & start
dc $PROFILE up -d --build

echo "Waiting for MySQL..."
migrated=""
for _ in $(seq 1 40); do
    if dc exec -T app php artisan migrate --force; then
        migrated=1
        break
    fi
    sleep 3
done
[ -n "$migrated" ] || { echo "Database did not become ready." >&2; exit 1; }

if [ -n "${BOOTSTRAP_ADMIN_USERNAME:-}" ]; then
    dc exec -T \
        -e BOOTSTRAP_ADMIN_USERNAME="$BOOTSTRAP_ADMIN_USERNAME" \
        -e BOOTSTRAP_ADMIN_EMAIL="$BOOTSTRAP_ADMIN_EMAIL" \
        -e BOOTSTRAP_ADMIN_PASSWORD="$BOOTSTRAP_ADMIN_PASSWORD" \
        app php artisan db:seed --class='Database\Seeders\ProductionAdminSeeder' --force
fi

# ---------------------------------------------------------------- firewall
if command -v ufw >/dev/null 2>&1 && $SUDO -n ufw status 2>/dev/null | grep -q "Status: active"; then
    SSH_PORT="$(echo "${SSH_CONNECTION:-}" | awk '{print $4}')"
    [ -n "$SSH_PORT" ] || SSH_PORT=22
    $SUDO -n ufw allow "$SSH_PORT/tcp"
    $SUDO -n ufw allow 80/tcp
    $SUDO -n ufw allow 443/tcp
    $SUDO -n ufw allow 8080/tcp
fi

# ---------------------------------------------------------------- verify
sleep 2
if curl -fsS -o /dev/null "http://127.0.0.1:8080/up"; then
    echo
    echo "Secure Desa is running."
    echo "  URL:   http://${PUBLIC_IP:-<vps-ip>}:8080"
    if [ -n "${BOOTSTRAP_ADMIN_USERNAME:-}" ]; then
        echo "  Admin: ${BOOTSTRAP_ADMIN_USERNAME} / ${BOOTSTRAP_ADMIN_PASSWORD:-}"
    else
        echo "  Admin: none created (BOOTSTRAP_ADMIN_* is not in .env)"
    fi
    echo "  Logs:  ${DOCKER} compose logs -f app"
else
    echo "Containers are up but /up did not respond. Check: ${DOCKER} compose logs app" >&2
    exit 1
fi
echo "If the site is unreachable, allow TCP 8080 in ufw and your provider firewall."
