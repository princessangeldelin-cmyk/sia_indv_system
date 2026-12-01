# LaraCarte POS

LaraCarte is a restaurant point-of-sale system built with Laravel 12, Livewire 3, and Tailwind CSS.

## POS Features

- Search and browse products by category.
- Build and edit an order cart.
- Create dine-in, takeaway, and delivery orders.
- Accept cash or card payments and calculate change.
- Apply configured tax, service charges, and discounts.
- Track product stock and print thermal receipts.
- Review completed orders and transaction history.
- Manage products, categories, tables, inventory, and cashier accounts.

## Requirements

- PHP 8.2+
- Composer
- Node.js and npm
- MySQL 8+ or another Laravel-supported database

## Local Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

Configure the database credentials and application URL in `.env` before running migrations. Sign in with an owner or cashier account, then open the POS register.

After registering a store, run `php artisan db:seed` to add a sample café menu to any empty store catalog. Existing products are left unchanged.

## POS Catalog API

The versioned API uses Laravel Sanctum bearer tokens. Send `Accept: application/json` with every request. Obtain a token by posting credentials to `/api/v1/login`:

```json
{
  "email": "cashier@example.com",
  "password": "your-password",
  "device_name": "POS tablet"
}
```

Use the returned `access_token` as `Authorization: Bearer <token>`. `GET /api/v1/products` reads the catalog; only owners can create, update, or delete products. Revoke a token with `POST /api/v1/logout`.

## Deployment

For production deployment, see [DEPLOYMENT.md](./DEPLOYMENT.md).
