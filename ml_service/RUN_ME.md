# VASTRA-Vision ML Service — Quick Start (Windows)

This folder goes inside your project at:
`C:\xampp\htdocs\vastra\ml_service`

You already have Python 3.14 installed and reachable via `py` (not `python`)
— use `py` for every command below.

## 1. Install dependencies (you've likely already done this)

Open cmd, navigate here:
```
cd C:\xampp\htdocs\vastra\ml_service
py -m pip install -r requirements.txt --user
```

## 2. What's already done for you

- `model/model_v1.pkl` — already trained on your real 57-saree catalog.
- `model_metadata.json` — shows real_label_count: 0, bootstrap_label_count: 399
  right now, because real rentals/reviews/wishlist data hasn't been exported
  yet. This is honest and expected — see "Step 4" below to fix it.

## 3. Start the service (test it works at all)

```
cd C:\xampp\htdocs\vastra\ml_service
py -m uvicorn main:app --port 8001 --reload
```

Leave this window open — it's your ML service running. Open a browser to:
```
http://127.0.0.1:8001/health
```
You should see something like `{"status":"ok","model_version":"v1","model_loaded":true}`.

If you see that, the service is alive and ready. Keep this terminal window
running alongside XAMPP (XAMPP serves PHP, this serves the ML API — two
separate things running side by side, both needed).

## 4. Get real behavioral data (recommended next step)

Open phpMyAdmin → vastra_db → run these and paste results back to Claude,
same way you did for the `sarees` table:
```sql
SELECT * FROM rentals WHERE status = 'completed';
SELECT * FROM reviews;
SELECT * FROM wishlist;
```
With this, the model can be retrained with real `behavioral` labels instead
of relying entirely on bootstrapped ones.

## 5. Set your real database password

Edit `config.py` in this folder — or better, set an environment variable
before starting uvicorn, so you don't hardcode a password into a file:
```
set ML_DB_PASS=your_real_mysql_password
py -m uvicorn main:app --port 8001 --reload
```
(If your XAMPP MySQL root user has no password, the default empty string
already works — most default XAMPP installs are this way.)

## 6. Run the test suite (optional, but reassuring)

```
py -m pytest tests/ -v
```
All tests should pass without touching your real database — they use
mocked/fake data on purpose.

## 7. PHP integration — already done ✅

`includes/ml_recommender.php` is already in place in `vastra/includes/`,
and `product.php` already calls `getMLRecommendations()` for its related
products section (with automatic fallback to the rule-based query if this
service is unreachable). No further wiring needed — just make sure this
service is running alongside XAMPP.
