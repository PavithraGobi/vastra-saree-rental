# AGENTS.md — VASTRA Saree Rental Platform

This file gives AI coding assistants (and human contributors) the context
they need to work on this project correctly. Read this before making any
changes. It exists specifically because past AI sessions, working without
this context, introduced bugs by guessing at things that are actually
documented here.

## What this project is

VASTRA is a saree rental e-commerce site: browse sarees, pick rental dates,
add to cart, checkout, and admins manage products/orders/returns/coupons.
Plain PHP + MySQL (PDO), no framework, no Composer, no npm. Vanilla HTML/CSS
in `css/style.css` and vanilla JS in `js/main.js`.

## Stack & local setup

- PHP 8+, MySQL/MariaDB, PDO with prepared statements everywhere.
- No build step. No Composer. No npm. Just PHP files served directly
  (XAMPP/WAMP/MAMP, or `php -S localhost:8000`).
- The project folder is expected to be named `vastra` at your web root
  (e.g. `htdocs/vastra/`), because most internal links and redirects are
  hardcoded as `/vastra/...` rather than using the `SITE_URL` constant in
  `config/app.php`. If you rename the folder, those links break. This is a
  known limitation — see "Known issues / things not yet fixed" below.

### First-time setup, in order

Most likely case — you have a `vastra_db` with `rentals` as a real table
and no `bookings` table (created by an earlier run of `schema.sql`):
```
1. mysql -u root -p vastra_db < database/fix_current_db.sql            (creates the 'bookings' compatibility view)
2. mysql -u root -p vastra_db < database/fix_payment_method_column.sql (adds payment_method column — checkout.php
                                                                         needs this; without it every checkout fails)
3. mysql -u root -p vastra_db < database/final_catalog.sql             (sample catalog with real photos)
4. Edit settings.env if your DB user/password differ from root/(empty).
5. Open http://localhost/vastra/setup-admin.php once to create your first
   admin login, then delete that file.
```

Starting from a **completely empty** database with nothing in it at all:
```
1. CREATE DATABASE vastra_db CHARACTER SET utf8mb4;
2. mysql -u root -p vastra_db < database/schema.sql   (already includes payment_method on rentals)
3. Open http://localhost/vastra/setup-admin.php once to create your first
   admin login, then delete that file.
4. Optionally run database/final_catalog.sql for sample catalog data.
```

`config/db.php` also auto-creates a few tables on every request if missing
(`login_attempts`, `reviews`, `booking_locks`, `wishlist`,
`newsletter_subscribers`, `contact_messages`, `user_tokens`) and adds a
couple of columns to `cart` if absent. This runs regardless of which setup
path above you took.

## The single most important fact about this codebase

**The application code (`checkout.php`, `admin/orders.php`,
`admin/return-management.php`, `return-request.php`) writes new/updated
orders to a table called `bookings`. Everything else reads orders through
something called `rentals`.** Which one is the "real" table and which is
a view depends on which database you're running against — this project
has been set up two different ways at different points, and you need to
know which one you currently have:

- **If `rentals` is a VIEW and `bookings` is the real base table** — this
  is the original developer's setup. The view renames
  `total_amount`/`deposit_amount` to `total_price`/`deposit` for some
  older code. Run `database/align_with_code.sql` (if present) to bring it
  up to date.
- **If `rentals` is a real base table and `bookings` doesn't exist at
  all** — this happens if `database/schema.sql` was run on an empty
  database (schema.sql creates `rentals` directly, with no `bookings`).
  In this case, run `database/fix_current_db.sql`, which creates
  `bookings` as a simple, fully-updatable pass-through view
  (`CREATE VIEW bookings AS SELECT * FROM rentals`, no column renaming)
  so `checkout.php`'s `INSERT INTO bookings` works correctly.

Either way: **you can SELECT through whichever one is the view just
fine** — only INSERT/UPDATE/DELETE must target the real base table, or a
*simple, non-renaming* view (a plain `SELECT * FROM table`, which MySQL/
MariaDB does allow writes through, unlike a view with renamed/aliased
columns, which it generally does not).

Check which situation you're in with:
```sql
SELECT TABLE_NAME, TABLE_TYPE FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('bookings','rentals');
```

A previous AI session got this backwards more than once over the course
of this project's development — assuming whichever table name *wasn't*
being read from by most pages must be a leftover mistake, and "fixing" it
by pointing writes at the view instead of the base table. That doesn't
work — `INSERT`/`UPDATE` against a view with renamed columns fails or
behaves unpredictably. If you ever see `checkout.php`, `admin/orders.php`,
`admin/return-management.php`, or `return-request.php` writing to
`rentals` while `rentals` is confirmed to be a renaming view (per the
query above), that's a regression — point the write back at `bookings`,
or check which table is real first if you're not sure.

`status` lifecycle (whichever table is real): `pending` →
`approved`/`confirmed` (admin approves) → `active` (in the customer's
hands) → `return_requested` (customer asked to return it) → `completed`
(returned & closed). Also `cancelled` as a terminal non-success state.
There is no `returned` status anywhere in the app — don't introduce one;
the terminal state is `completed`.

## Where shared logic actually lives

- `includes/auth.php` — `requireLogin()`, `requireGuest()`, `requireAdmin()`,
  `isLoggedIn()`. All redirect using hardcoded `/vastra/...` paths (see
  folder-name note above).
- `includes/csrf.php` — `csrfToken()`, `csrfField()`, `csrfVerify()`,
  `csrfVerifyAjax()`, `verifyCsrfToken()`. Use these for every form/AJAX
  endpoint that mutates state.
- `includes/cart_helper.php` — cart/availability logic:
  `checkAvailabilityExcludingOwn()`, `acquireLock()`/`releaseLock()` (the
  `booking_locks` table, a short 5-minute hold to stop two users racing to
  book the same saree/dates), `getCartWithAvailability()`, `getCartCount()`.
- `includes/validation.php` — shared checkout/coupon helper functions:
  `fetchUserCartItems()`, `calculateCartTotals()`, `validateRentalDates()`,
  `isSareeBookedForDates()`, `calculateCouponDiscount()`. These are used by
  both `checkout.php` and the `ajax/apply-coupon.php` /
  `ajax/check-availability.php` endpoints.

  **Do not put session/auth/redirect logic in this file.** It used to
  contain an entire duplicate copy of `checkout.php`, including a top-level
  `requireLogin()` call that ran the instant the file was included. Since
  `register.php`, `contact.php`, and `newsletter.php` all `require_once`
  this file — and none of those pages should require login — every
  logged-out visitor who tried to register, use the contact form, or sign
  up for the newsletter was silently redirected to `login.php` before
  their own page logic ran. This was likely the main reason the site felt
  broken/incomplete. The fix was to strip this file down to pure function
  definitions with no top-level executable code. Keep it that way. If you
  need new shared logic that depends on `$_SESSION` state or redirects,
  put it in `includes/auth.php` instead, or call it explicitly from each
  page rather than triggering it on include.
- `includes/whatsapp.php` — builds the WhatsApp deep-link message sent to
  the admin number in `config/app.php` (`ADMIN_WHATSAPP_NUMBER`) after a
  successful checkout. Expects an array with `address`, `city`, `pincode`
  among other order fields — checkout.php now passes these correctly.
- `includes/rate_limit.php` — login/password-reset throttling, backed by
  the `login_attempts` and `password_reset_attempts` tables.

## Things that look like dead code but aren't (and vice versa)

- `ajax/get-cart-count.php` duplicates `ajax/cart-count.php`. Only
  `cart-count.php` is actually called from `js/main.js`. Harmless but
  unused; left in place rather than risk deleting something during a
  time-crunch.
- `admin/analytics.php`, `admin/calendar-view.php`,
  `admin/contact-messages.php`, `admin/rental-reports.php` were deleted
  from the codebase (visible in `git status` as deleted, never committed)
  but some admin pages still linked to them. Those dead links have been
  removed. If you want to rebuild any of these features, you'll need to
  write the page from scratch — there's no original to restore from this
  state of the repo (check earlier git commits if you need a reference).
- The admin sidebar markup is duplicated across all 7 `admin/*.php` files
  individually rather than coming from a shared include. If you add a new
  admin page or nav link, you currently have to update it in all 7 places.
  Worth factoring into `includes/admin_sidebar.php` if you have time before
  submission, but not done yet — too risky to restructure under deadline
  pressure without being able to test it live.

## Known issues / things not yet fixed

- **Hardcoded `/vastra/` paths.** ~360 occurrences across 36 files use
  literal `/vastra/...` paths instead of the `SITE_URL` constant in
  `config/app.php`. Works fine if deployed at `htdocs/vastra/` (the common
  case for local XAMPP submissions), breaks if deployed at domain root or
  a differently-named folder. Fixing this properly means threading
  `SITE_URL` through every `header('Location: ...')`, every `<a href>`,
  every form `action`, and the JS `fetch()` calls in `js/main.js` and
  inline `<script>` blocks — a large, mechanical but risky change. Do this
  with time to spare and test thoroughly, not the night before a deadline.
- `ajax/add-to-cart.php` has `ini_set('display_errors', 1)` and
  `error_reporting(E_ALL)` hardcoded at the top — fine for local debugging,
  but should be removed (or gated behind `APP_DEBUG`) before any real
  deployment, since it can leak stack traces/paths to users.
- `ajax/remove-from-cart.php` and `ajax/update-cart.php` don't call
  `csrfVerifyAjax()` the way `ajax/apply-coupon.php` and
  `ajax/toggle-wishlist.php` do. Inconsistent, not yet unified.
- `ajax/test_add.php` was a debug backdoor that hardcoded
  `$_SESSION['user_id'] = 2` with no authentication check, letting anyone
  who hit that URL be logged in as a real user. It has been deleted. If
  you ever see a file like this reappear (anything that sets `$_SESSION`
  outside of `login.php`/`register.php`/`includes/auth.php`/
  `includes/remember.php`), delete it — it doesn't belong in this app.

## Conventions to follow

- Every DB query uses PDO prepared statements with `?` placeholders. Never
  interpolate user input directly into SQL.
- Every state-changing form POST and AJAX call should run through
  `includes/csrf.php`'s verification functions.
- Passwords are hashed with `password_hash()` / verified with
  `password_verify()` — never store or compare plaintext.
- `requireLogin()` / `requireAdmin()` / `requireGuest()` from
  `includes/auth.php` are the only auth guards. Call them explicitly at
  the top of a page that needs them — don't rely on a shared include to
  trigger them as a side effect (see the `validation.php` lesson above).
- New tables should be added to `database/schema.sql` as the source of
  truth, using `CREATE TABLE IF NOT EXISTS` for consistency with the
  existing migration style in `config/db.php`.
