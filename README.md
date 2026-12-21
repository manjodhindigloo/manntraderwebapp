# Mann Traders Web App

PHP + MySQL electronics store. Status: **homepage, product listing and checkout built**; product detail, cart page, account and admin are next.

## Run it (needs PHP 8.1+)
```
php -S localhost:8000 -t public
```
Open http://localhost:8000. With no database configured, the site shows built-in sample products.

## Use MySQL (optional for the homepage)
1. Import `database/schema.sql`, then `database/seed.sql` (phpMyAdmin > Import).
2. Copy `.env.example` to `.env` and set `DB_USER` / `DB_PASS`.
   If you imported an older `schema.sql` before, drop the `manntraders` database first (the new one adds a column).
3. Reload the page. It now reads products from MySQL.

Sample products, prices and reviews are placeholders. Replace them from the admin panel once it is built.

## Pages so far
- `/` homepage
- `/products.php?category=air-conditioners` listing with brand, price, capacity/energy filters, sorting, search (`?q=`) and pagination
- `/checkout.php` 3-step checkout (address, delivery slot, payment) placing Cash on Delivery orders, then `/order-success.php`

## Checkout notes
- Needs MySQL (it saves orders). Without it the page shows a notice and the Place Order button is disabled.
- Only Cash on Delivery is live. UPI, card, EMI and net banking are shown as "Coming soon" until Razorpay is connected.
- Delivery is free on orders of Rs 10,000 or more, otherwise Rs 499 (store pickup is always free). Change with `FREE_DELIVERY_MIN` and `DELIVERY_FEE` in `.env`.
- Prices and stock are re-checked from the database inside the order transaction.
- To try it before the cart page exists: click Add to Cart on any product, then open `/checkout.php`.
