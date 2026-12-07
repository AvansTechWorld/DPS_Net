# DPS Net — Setup Guide

## Prerequisites

- PHP 8.2+ with extensions: PDO, SQLite3, mbstring (optional), cURL
- A web server (Apache 2.4+ or Nginx) with PHP-FPM, or use the built-in PHP dev server
- Writable `storage/` directory

## Quick Start (Development)

```bash
# 1. Clone the repository
git clone https://github.com/AvansTechWorld/DPS_Net.git
cd DPS_Net

# 2. Copy environment config
cp .env.example .env
# Edit .env to set DPS_NET_STORAGE, DPS_NET_DEBUG, etc.

# 3. Copy client config template
cp config/client.example.php config/client.php
# Edit config/client.php to customize branding, locale, features

# 4. Ensure storage is writable
mkdir -p storage/logs
chmod 755 storage storage/logs

# 5. Start the dev server
php -S 127.0.0.1:8080 -t public_html public_html/router.php

# 6. Open http://127.0.0.1:8080 in your browser
```

## Docker Deployment

```bash
docker compose up -d
```

The app will be available at http://localhost:8080.

## Production Deployment

1. Set `DPS_NET_DEBUG=0` in `.env`
2. Set a strong `IP_HASH_SALT` in `.env` or `config/client.php`
3. Ensure `storage/` is writable by the web server user
4. Configure HTTPS (recommended: use a reverse proxy like Caddy or Traefik)
5. Set up the health check cron: `*/5 * * * * php /path/to/app/monitor_health.php`
6. Back up `storage/dps_net.sqlite` regularly

## Database

DPS Net uses SQLite by default (zero configuration). The database is created automatically on first request.

For the Business/Enterprise edition with PostgreSQL:
1. Set `APP_EDITION=business` or `enterprise` in config
2. Configure PostgreSQL connection in config/client.php
3. Run migrations (see docs/ARCHITECTURE.md)

## Testing

```bash
php -S 127.0.0.1:8080 -t public_html public_html/router.php &
php tests/run_tests.php http://127.0.0.1:8080
```

All 64 tests should pass.