-- ============================================================================
-- VASTRA-Vision — Additional SIMULATED demo users + their seed events
-- ============================================================================
-- ⚠️ SAME DISCLOSURE AS seed_simulated_events.sql — READ BEFORE RUNNING ⚠️
--
-- These are 3 additional demo accounts + their rental/review/wishlist
-- history, created to diversify the real behavioral training signal beyond
-- a single user (id 4, "anu"). They are NOT real customers — they are
-- simulated for the explicit purpose of testing whether the ML pipeline
-- generalizes across more than one user pattern, which a single-account
-- dataset cannot demonstrate.
--
-- If asked in a viva: "I added simulated demo accounts with deliberately
-- different behavior patterns (budget-conscious, premium/repeat, sparse
-- window-shopper) to test the recommender beyond one user's history — here
-- is the SQL, and here is how each row is tagged in the training pipeline."
--
-- Passwords (bcrypt-hashed below, for completeness/consistency only — not
-- meant to be logged into): all "demo12345"
--
-- Safe to run multiple times? NO — re-running will violate the UNIQUE
-- email constraint. To re-run, first:
--   DELETE FROM reviews  WHERE user_id IN (5, 6, 7);
--   DELETE FROM wishlist WHERE user_id IN (5, 6, 7);
--   DELETE FROM rentals  WHERE user_id IN (5, 6, 7);
--   DELETE FROM users    WHERE id IN (5, 6, 7);
-- ============================================================================

-- ────────────────────────────────────────────────────────────────────────
-- USERS — 3 new demo accounts, each with a deliberately different
-- spending/rating pattern so the training data isn't just one person's
-- preferences repeated three times.
-- ────────────────────────────────────────────────────────────────────────
INSERT INTO users (name, email, phone, password, role, created_at) VALUES
    ('Priya Raman', 'priya.demo@vastra.example', '9876500001', '$2b$12$cHPyJciqvjJbHRaW0trQZeftGljrgQkB5RKvZSlt5DMDeclFwrReS', 'user', '2026-05-01 10:00:00'),
    ('Deepa Krishnan', 'deepa.demo@vastra.example', '9876500002', '$2b$12$mBB109eQxySshmWlCp0aXON051zjgIIIz7fhf15QxyP8evVrrQ7a2', 'user', '2026-05-03 11:30:00'),
    ('Kavya Subramani', 'kavya.demo@vastra.example', '9876500003', '$2b$12$hQE.Ppu7M.DkHgv6XkHcYuWroBIC3bmwp7yO1ZvvOd6ogxYUUrVky', 'user', '2026-05-05 14:15:00');

-- Look up the actual auto-incremented IDs just assigned, so the rest of
-- this script doesn't have to guess them (different MySQL setups may not
-- start at exactly 5/6/7 depending on what's already in your table).
SET @priya_id = (SELECT id FROM users WHERE email = 'priya.demo@vastra.example');
SET @deepa_id = (SELECT id FROM users WHERE email = 'deepa.demo@vastra.example');
SET @kavya_id = (SELECT id FROM users WHERE email = 'kavya.demo@vastra.example');

-- ────────────────────────────────────────────────────────────────────────
-- PRIYA — budget-conscious, Casual + Festival renter, moderate ratings.
-- Pattern: 4 rentals, all completed, all lower-price-tier sarees, ratings
-- 3-4 stars (not effusive — realistic budget-shopper feedback).
-- ────────────────────────────────────────────────────────────────────────
INSERT INTO rentals (user_id, saree_id, rental_from, rental_to, total_days, total_amount, deposit_amount, payment_method, address, city, pincode, status, created_at) VALUES
    (@priya_id, 28,  '2026-05-10', '2026-05-11', 1, 2094.00, 1745.00, 'UPI', '45 Anna Nagar', 'Chennai', '600040', 'completed', '2026-05-09 09:00:00'),
    (@priya_id, 45,  '2026-05-18', '2026-05-19', 1, 1794.00, 1495.00, 'COD', '45 Anna Nagar', 'Chennai', '600040', 'completed', '2026-05-17 16:20:00'),
    (@priya_id, 85,  '2026-06-02', '2026-06-03', 1, 1794.00, 1495.00, 'UPI', '45 Anna Nagar', 'Chennai', '600040', 'completed', '2026-06-01 12:10:00'),
    (@priya_id, 32,  '2026-06-12', '2026-06-13', 1, 2994.00, 2495.00, 'COD', '45 Anna Nagar', 'Chennai', '600040', 'completed', '2026-06-11 08:45:00');

INSERT INTO reviews (user_id, saree_id, rental_id, rating, review_text, created_at)
SELECT @priya_id, 28, id, 4, 'Nice casual saree, comfortable fabric, good for the price.', '2026-05-12 10:00:00'
FROM rentals WHERE user_id = @priya_id AND saree_id = 28 AND status = 'completed' LIMIT 1;

INSERT INTO reviews (user_id, saree_id, rental_id, rating, review_text, created_at)
SELECT @priya_id, 45, id, 3, 'Decent quality, color was a touch faded compared to the photo.', '2026-05-20 09:30:00'
FROM rentals WHERE user_id = @priya_id AND saree_id = 45 AND status = 'completed' LIMIT 1;

INSERT INTO reviews (user_id, saree_id, rental_id, rating, review_text, created_at)
SELECT @priya_id, 85, id, 4, 'Good value, fits well, would rent again for casual outings.', '2026-06-04 11:00:00'
FROM rentals WHERE user_id = @priya_id AND saree_id = 85 AND status = 'completed' LIMIT 1;

INSERT INTO reviews (user_id, saree_id, rental_id, rating, review_text, created_at)
SELECT @priya_id, 32, id, 4, 'Lovely festival saree, vibrant in person too.', '2026-06-14 10:30:00'
FROM rentals WHERE user_id = @priya_id AND saree_id = 32 AND status = 'completed' LIMIT 1;

INSERT INTO wishlist (user_id, saree_id, added_at) VALUES
    (@priya_id, 102, '2026-06-08 19:00:00'),
    (@priya_id, 9,   '2026-06-09 20:00:00');

-- ────────────────────────────────────────────────────────────────────────
-- DEEPA — premium/wedding-focused, higher spend, repeat customer pattern
-- (2 separate Wedding-occasion rentals), consistently high ratings.
-- ────────────────────────────────────────────────────────────────────────
INSERT INTO rentals (user_id, saree_id, rental_from, rental_to, total_days, total_amount, deposit_amount, payment_method, address, city, pincode, status, created_at) VALUES
    (@deepa_id, 23,  '2026-05-15', '2026-05-18', 3, 9395.00, 6495.00, 'Card', '7 Boat Club Road', 'Chennai', '600028', 'completed', '2026-05-13 17:00:00'),
    (@deepa_id, 46,  '2026-06-05', '2026-06-08', 3, 10245.00, 6245.00, 'Card', '7 Boat Club Road', 'Chennai', '600028', 'completed', '2026-06-03 18:30:00'),
    (@deepa_id, 7,   '2026-06-20', '2026-06-22', 2, 5598.00, 4000.00, 'UPI',  '7 Boat Club Road', 'Chennai', '600028', 'completed', '2026-06-18 14:00:00');

INSERT INTO reviews (user_id, saree_id, rental_id, rating, review_text, created_at)
SELECT @deepa_id, 23, id, 5, 'Absolutely stunning Kanjivaram, worth every rupee for the wedding.', '2026-05-19 09:00:00'
FROM rentals WHERE user_id = @deepa_id AND saree_id = 23 AND status = 'completed' LIMIT 1;

INSERT INTO reviews (user_id, saree_id, rental_id, rating, review_text, created_at)
SELECT @deepa_id, 46, id, 5, 'Second time renting from VASTRA for a function, never disappointed.', '2026-06-09 10:15:00'
FROM rentals WHERE user_id = @deepa_id AND saree_id = 46 AND status = 'completed' LIMIT 1;

INSERT INTO reviews (user_id, saree_id, rental_id, rating, review_text, created_at)
SELECT @deepa_id, 7, id, 4, 'Beautiful reception saree, slightly heavier than expected to drape.', '2026-06-23 11:45:00'
FROM rentals WHERE user_id = @deepa_id AND saree_id = 7 AND status = 'completed' LIMIT 1;

INSERT INTO wishlist (user_id, saree_id, added_at) VALUES
    (@deepa_id, 18, '2026-06-15 21:00:00'),
    (@deepa_id, 112, '2026-06-16 21:30:00'),
    (@deepa_id, 110, '2026-06-17 20:45:00');

-- ────────────────────────────────────────────────────────────────────────
-- KAVYA — sparse window-shopper: only 1 actual rental, several wishlist
-- entries with no follow-through. Tests the model's realistic behavior on
-- a thin-signal user, which is itself a useful, honest data point.
-- ────────────────────────────────────────────────────────────────────────
INSERT INTO rentals (user_id, saree_id, rental_from, rental_to, total_days, total_amount, deposit_amount, payment_method, address, city, pincode, status, created_at) VALUES
    (@kavya_id, 13, '2026-06-10', '2026-06-11', 1, 1958.00, 2400.00, 'UPI', '22 Besant Nagar', 'Chennai', '600090', 'completed', '2026-06-09 13:00:00');

INSERT INTO reviews (user_id, saree_id, rental_id, rating, review_text, created_at)
SELECT @kavya_id, 13, id, 4, 'Pretty sangeet saree, exactly as described.', '2026-06-12 15:00:00'
FROM rentals WHERE user_id = @kavya_id AND saree_id = 13 AND status = 'completed' LIMIT 1;

INSERT INTO wishlist (user_id, saree_id, added_at) VALUES
    (@kavya_id, 1,   '2026-06-19 18:00:00'),
    (@kavya_id, 38,  '2026-06-20 18:15:00'),
    (@kavya_id, 6,   '2026-06-21 19:00:00'),
    (@kavya_id, 120, '2026-06-22 19:20:00');

-- ============================================================================
-- After running this, re-export and retrain:
--   1. py dataset\export_real_data.py
--   2. py dataset\build_training_set.py
--   3. py model\train.py
-- Then restart uvicorn so reranker.py picks up the freshly trained model.
--
-- Expected effect: real_label_count should rise from 12 toward roughly
-- 25-35 (more rentals/reviews/wishlist rows, across more distinct saree
-- IDs and occasions) — report the new exact number, don't assume it.
-- ============================================================================
