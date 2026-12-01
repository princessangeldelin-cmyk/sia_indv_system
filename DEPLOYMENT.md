# LaraCarte POS Deployment Guide

## Docker Compose

Install Docker Engine and Docker Compose, then run these commands from the project directory:

```bash
cp .env.example .env
docker compose up --build -d
docker compose exec web php artisan key:generate --force
docker compose exec web php artisan migrate --force
docker compose exec web php artisan storage:link
```

The application is available at `http://localhost:8001`. MySQL data and Laravel storage are persisted in Docker volumes. Set `APP_URL` and the `DOCKER_DB_*` variables in `.env` before exposing the application publicly. Use HTTPS for production.

## VPS Deployment

For a non-Docker Ubuntu/Debian installation, follow [DEPLOY.md](./DEPLOY.md). Configure the web server document root to the project's `public` directory and ensure `storage` and `bootstrap/cache` are writable by the web-server user.

## Security

- Set `APP_ENV=production` and `APP_DEBUG=false`.
- Configure a strong `APP_KEY` and unique database credentials.
- Use HTTPS for all public traffic.
- Keep PHP, Composer dependencies, and the operating system updated.
