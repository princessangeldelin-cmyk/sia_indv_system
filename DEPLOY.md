# LaraCarte POS Deployment

This guide covers deploying the POS application to an Ubuntu/Debian VPS.

## Requirements

- PHP 8.2+ with Laravel's required extensions
- MySQL 8+
- Composer
- Node.js and npm
- Nginx or Apache

## Install

```bash
cd /var/www
git clone <repository-url> laracarte
cd laracarte
composer install --no-dev --optimize-autoloader
npm ci
npm run build
cp .env.example .env
```

Edit `.env` and set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, and the database credentials. Then run:

```bash
php artisan key:generate --force
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Configure the web server document root to the project's `public` directory. Ensure `storage` and `bootstrap/cache` are writable by the web-server user.

## Queue Worker

If the configured queue driver is asynchronous, keep a Laravel queue worker running with Supervisor:

```ini
[program:laracarte-worker]
command=php /var/www/laracarte/artisan queue:work --sleep=3 --tries=3
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/laracarte/storage/logs/worker.log
```

Apply the Supervisor configuration with `sudo supervisorctl reread` and `sudo supervisorctl update`.

## HTTPS

Use HTTPS in production. For Nginx, Certbot can provision and renew a Let's Encrypt certificate:

```bash
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d your-domain.example
```
