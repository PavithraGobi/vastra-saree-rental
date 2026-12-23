# VASTRA — Saree Rental Platform

VASTRA is a full-stack saree rental platform built with PHP and MySQL. Customers can browse sarees, check availability for rental dates, add items to cart or wishlist, check out, track rentals, and request returns. Admins manage products, orders, returns, coupons, users, reviews, and rental reports from a dashboard.

The project also includes a separate Python ML service for recommendation-related features and admin ML insights.

## Screenshots

### Home
![VASTRA home page](docs/screenshots/home.jpg)

### Collections
![VASTRA collections](docs/screenshots/collections.jpg)

### Product rental
![VASTRA product rental page](docs/screenshots/product-rental.jpg)

### Saree Search Assistant
![VASTRA Saree Search Assistant](docs/screenshots/saree-search-assistant.jpg)

### Admin dashboard
![VASTRA admin dashboard](docs/screenshots/admin-dashboard.jpg)

### Admin products
![VASTRA admin products](docs/screenshots/admin-products.jpg)

## Features

### Customer
- Browse collections and individual saree product pages
- Check rental-date availability
- Cart and wishlist
- Checkout and receipt generation
- Account, rentals, order tracking, and return requests
- Reviews, messages, newsletter, FAQ, and policy pages

### Admin
- Dashboard and analytics
- Product management
- Order and return management
- Coupons, users, reviews, and contact messages
- Rental reports and calendar view
- ML insights

### ML service
- Separate Python service under `ml_service/`
- Recommendation support and model metadata
- Evaluation and test folders included

## Tech stack

- **Backend:** PHP 8+ (vanilla PHP, PDO)
- **Database:** MySQL / MariaDB
- **Frontend:** HTML, CSS, and vanilla JavaScript
- **Local server:** XAMPP / WAMP / MAMP
- **ML service:** Python

No Composer or npm build step is required for the PHP application.

## Setup

1. Copy the project into your web root as `vastra`, for example:
   - Windows XAMPP: `C:\xampp\htdocs\vastra`
   - Linux LAMPP: `/opt/lampp/htdocs/vastra`
2. Create a MySQL database named `vastra_db`.
3. For a fresh database, import `database/schema.sql`, then the catalog/seed SQL files you need from `database/`.
4. Configure your local database credentials. Never commit real credentials or secrets.
5. Start Apache and MySQL, then open:

```txt
http://localhost/vastra/
```

6. Create an admin account through the setup flow, then remove or disable any one-time setup script before deployment.

## Core flows

### Customer flow
Browse → product page → select rental dates → add to cart → checkout → receipt → my rentals → return request

### Admin flow
Admin login → dashboard → manage products → manage orders → approve returns → coupons/users/reports

## Project structure

```txt
.
├── admin/          # Admin dashboard and management pages
├── ajax/           # AJAX endpoints for cart, wishlist, coupons, reviews, availability
├── assets/         # Images, logo, and favicon
├── config/         # Database and application configuration
├── css/            # Stylesheets
├── database/       # Schema, catalog, and migration SQL files
├── includes/       # Shared auth, cart, CSRF, mail, WhatsApp, and ML helpers
├── js/             # Client-side JavaScript
├── ml_service/     # Separate Python ML recommendation service
├── uploads/        # Uploaded product images
└── *.php           # Public customer-facing pages
```

## Known limitations

- The app currently expects the project folder to be named `vastra` at the web root because some paths are hardcoded.
- The ML service must be started and deployed separately from the PHP application.
- A public production deployment is not yet configured.
- See `TODO.md` for known cleanup items.

## Future work

- Add a short demo video
- Deploy the PHP app and ML service
- Remove hardcoded `/vastra/` paths
- Add automated PHP syntax checks in CI
- Select and add a license
