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

## POS Integration API

The versioned API uses Laravel Sanctum bearer tokens. Send `Accept: application/json` and `Content-Type: application/json` with requests. Obtain a token by posting credentials to `/api/v1/login`:

```json
{
  "email": "cashier@example.com",
  "password": "your-password",
  "device_name": "POS tablet"
}
```

Use the returned `access_token` as `Authorization: Bearer <token>`. Owner and cashier tokens can read the dashboard, products, categories, orders, transactions, reports, and inventory status, and can create orders, process payments, and record full refunds. Only owners can create, update, or delete catalog products. Revoke a token with `POST /api/v1/logout`.

### POS endpoints

| Method | Endpoint | Purpose |
| --- | --- | --- |
| GET | `/api/v1/dashboard` | POS order and sales summary |
| GET | `/api/v1/products` | Paginated products, category name, stock, and availability |
| GET | `/api/v1/categories` | Active product categories |
| POST | `/api/v1/orders` | Create an order from `customer_name` and `items` (`product_id`, `quantity`) |
| GET | `/api/v1/orders` | Paginated order history and line items |
| POST | `/api/v1/payments` | Pay an order using `order_id`, `payment_method`, and `amount_paid` |
| GET | `/api/v1/transactions` | Paginated order payment/refund records |
| GET | `/api/v1/reports/sales` | Daily, weekly, and monthly sales totals |
| GET | `/api/v1/reports/top-products` | Best-selling products |
| POST | `/api/v1/refunds` | Record a full refund for a paid order (`order_id`, optional `reason` and `amount`) |
| GET | `/api/v1/inventory-status` | Stock and availability status |

Orders use the store's configured tax and service-charge settings. Payment processing records the payment in the order; refunds are full refunds recorded in the order history and restore stock when it had been reduced. The API does not connect to an external payment gateway.

## Deployment

For production deployment, see [DEPLOYMENT.md](./DEPLOYMENT.md).
