# VASTRA — Saree Rental Platform

A full-stack saree rental e-commerce site built with PHP and MySQL.
Customers browse sarees, pick rental dates, add to cart, and check out;
admins manage products, orders, returns, and coupons from a dashboard.

## Tech stack

* **Backend:** PHP 8+ (vanilla, no framework), PDO for MySQL
* **Database:** MySQL / MariaDB
* **Frontend:** Vanilla HTML/CSS/JS (`css/style.css`, `js/main.js`)
* No Composer, no npm, no build step — just serve the PHP files.

## Setup (XAMPP / WAMP / MAMP)

1. Copy this folder into your web root as `vastra`
(e.g. `C:\\xampp\\htdocs\\vastra` or `/opt/lampp/htdocs/vastra`).
The project assumes this folder name — see `AGENTS.md` for why.
2. Run these SQL files on your existing `vastra\_db`, in this order,
from phpMyAdmin's SQL tab (or `mysql -u root -p vastra\_db < file.sql`):

```
   database/fix\_current\_db.sql             (creates the 'bookings' compatibility view checkout.php needs)
   database/fix\_payment\_method\_column.sql  (adds the payment\_method column checkout.php needs —
                                             without this, every checkout fails with a SQL error)
   database/final\_catalog.sql              (sample saree catalog with real photos)
   ```

   `database/pexels\_catalog\_update.sql` is optional and redundant if you've
already run `final\_catalog.sql` (images are already current there).

   These only add things — they don't delete or touch your existing data.

3. Check `settings.env` matches your MySQL credentials. The defaults
(`root` / no password) work for a typical local XAMPP install.
4. Open `http://localhost/vastra/setup-admin.php` once to create your
admin login (your database doesn't have one yet), then delete that file.
5. Visit `http://localhost/vastra/` — you're up and running. Register a
normal customer account from the site, or log in as admin at
`/vastra/login.php`.

   *(`database/schema.sql` is only for setting up a brand new, completely
empty database from scratch — not needed for your current database,
which already has tables and data in it.)*

   ## Project structure

   ```
vastra/
├── admin/              Admin panel (dashboard, products, orders, returns, coupons, users)
├── ajax/                AJAX endpoints used by cart, wishlist, coupons, reviews, availability
├── assets/               Images, logo, favicon
├── config/               db.php (connection + auto-migrations), app.php (site constants)
├── css/ , js/            Stylesheet and client-side JS
├── database/             schema.sql (run first) and seed.sql (sample data)
├── includes/             Shared PHP: auth, csrf, cart logic, whatsapp notifications, etc.
├── uploads/sarees/        Uploaded product images
├── \*.php                  Public pages: index, browse, product, cart, checkout, my-rentals, etc.
├── AGENTS.md              Notes for AI coding assistants / contributors — read before editing
└── settings.env           Local DB credentials (not committed with real secrets)
```

   ## Core user flow

   Browse (`browse.php`/`product.php`) → pick dates → Add to Cart → Cart
(`cart.php`) → Checkout (`checkout.php`, collects address + payment choice)
→ Receipt (`receipt.php`) → My Rentals (`my-rentals.php`) to track status
and request a return.

   ## Core admin flow

   Login as admin → Dashboard (`admin/dashboard.php`) for stats → Manage
Products / Add Product → Orders (approve/update status) → Returns
(`admin/return-management.php`, approve return requests and record damage
charges) → Coupons → Users.

   ## More detail

   See `AGENTS.md` for the database table reference, where shared logic
lives, and a list of known limitations that haven't been fixed yet
(notably: hardcoded `/vastra/` paths throughout, so the folder must be
named `vastra` at your web root for links to resolve correctly).

