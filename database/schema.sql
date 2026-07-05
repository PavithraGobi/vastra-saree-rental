-- ============================================================================
-- VASTRA — Full Database Schema
-- ============================================================================
-- This file was MISSING from the project. config/db.php only ALTERs tables
-- that it assumes already exist, so a fresh database could not be created
-- from this codebase before. Run this file FIRST, before starting the app.
--
-- Usage:
--   mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS vastra_db CHARACTER SET utf8mb4"
--   mysql -u root -p vastra_db < database/schema.sql
--   mysql -u root -p vastra_db < database/seed.sql   (sample data + admin login)
--   mysql -u root -p vastra_db < config/recommended_indexes.sql   (optional, extra perf indexes)
--
-- After this runs, config/db.php's auto-migration block will add a few more
-- columns/tables on first request (login_attempts, reviews, etc.) — that is
-- expected and safe to leave as-is.
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ────────────────────────────────────────────────────────────────────────
-- users
-- ────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(150)  NOT NULL,
    email      VARCHAR(255)  NOT NULL UNIQUE,
    phone      VARCHAR(20)   NOT NULL,
    password   VARCHAR(255)  NOT NULL,         -- bcrypt hash (password_hash)
    role       ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────────────────────────────
-- sarees (product catalog)
-- ────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS sarees (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(200)  NOT NULL,
    description     TEXT          NULL,
    occasion        VARCHAR(50)   NOT NULL,    -- Wedding, Festival, Party, Casual, Reception, Sangeet, Pooja
    fabric          VARCHAR(50)   NOT NULL,    -- Silk, Cotton, Georgette, Chanderi, Chiffon, Banarasi, Patola
    color           VARCHAR(50)   NOT NULL,
    price_per_day   DECIMAL(10,2) NOT NULL DEFAULT 0,
    deposit_amount  DECIMAL(10,2) NOT NULL DEFAULT 0,
    image           VARCHAR(500)  NULL,
    available       TINYINT(1)    NOT NULL DEFAULT 1,
    badge           VARCHAR(20)   NULL,        -- New, Popular, Premium, or NULL
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sarees_available_created (available, created_at),
    INDEX idx_sarees_occasion (occasion),
    INDEX idx_sarees_fabric (fabric)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────────────────────────────
-- rentals (orders — formerly mismatched with checkout.php's "bookings")
-- This is the single source of truth for every order in the app.
-- ────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS rentals (
    id                   INT AUTO_INCREMENT PRIMARY KEY,
    user_id              INT NOT NULL,
    saree_id             INT NOT NULL,
    rental_from          DATE NOT NULL,
    rental_to            DATE NOT NULL,
    total_days           INT NOT NULL DEFAULT 1,
    total_amount         DECIMAL(10,2) NOT NULL DEFAULT 0,   -- rental + deposit
    deposit_amount       DECIMAL(10,2) NOT NULL DEFAULT 0,
    discount_amount      DECIMAL(10,2) NOT NULL DEFAULT 0,
    coupon_id            INT NULL,
    payment_method       ENUM('UPI','Card','COD') NOT NULL DEFAULT 'COD',
    address              VARCHAR(500) NULL,
    city                 VARCHAR(100) NULL,
    pincode              VARCHAR(10)  NULL,
    status               ENUM('pending','approved','confirmed','active',
                               'return_requested','completed','cancelled')
                         NOT NULL DEFAULT 'pending',
    return_reason        VARCHAR(1000) NULL,
    return_requested_at  DATETIME NULL,
    damage_charges       DECIMAL(10,2) NULL DEFAULT 0,
    return_notes         VARCHAR(1000) NULL,
    created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (saree_id) REFERENCES sarees(id) ON DELETE CASCADE,
    INDEX idx_rentals_user_status (user_id, status),
    INDEX idx_rentals_saree_dates (saree_id, rental_from, rental_to),
    INDEX idx_rentals_created_at (created_at),
    INDEX idx_rentals_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────────────────────────────
-- cart
-- ────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS cart (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    saree_id     INT NOT NULL,
    quantity     INT NOT NULL DEFAULT 1,
    rental_from  DATE NOT NULL,
    rental_to    DATE NOT NULL,
    total_days   INT NOT NULL DEFAULT 1,
    total_price  DECIMAL(10,2) NOT NULL DEFAULT 0,
    deposit      DECIMAL(10,2) NOT NULL DEFAULT 0,
    added_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (saree_id) REFERENCES sarees(id) ON DELETE CASCADE,
    INDEX idx_cart_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────────────────────────────
-- coupons
-- ────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS coupons (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    code              VARCHAR(50) NOT NULL UNIQUE,
    discount_type     ENUM('percentage','fixed') NOT NULL DEFAULT 'percentage',
    discount_value    DECIMAL(10,2) NOT NULL DEFAULT 0,
    min_order_amount  DECIMAL(10,2) NOT NULL DEFAULT 0,
    max_discount      DECIMAL(10,2) NULL,
    usage_limit       INT NULL,
    used_count        INT NOT NULL DEFAULT 0,
    valid_from        DATE NULL,
    valid_to          DATE NULL,
    is_active         TINYINT(1) NOT NULL DEFAULT 1,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────────────────────────────
-- wishlist
-- ────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS wishlist (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    saree_id   INT NOT NULL,
    added_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (saree_id) REFERENCES sarees(id) ON DELETE CASCADE,
    UNIQUE KEY uq_wishlist (user_id, saree_id),
    INDEX idx_wl_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────────────────────────────
-- reviews
-- ────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS reviews (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    saree_id    INT NOT NULL,
    rental_id   INT NOT NULL,
    rating      TINYINT(1) NOT NULL,
    review_text TEXT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (saree_id)  REFERENCES sarees(id)  ON DELETE CASCADE,
    FOREIGN KEY (rental_id) REFERENCES rentals(id) ON DELETE CASCADE,
    UNIQUE KEY uq_user_rental (user_id, rental_id),
    INDEX idx_reviews_saree (saree_id),
    INDEX idx_reviews_user (user_id),
    INDEX idx_reviews_rental (rental_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────────────────────────────
-- booking_locks (short-lived holds to prevent double-booking at checkout)
-- ────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS booking_locks (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    saree_id    INT NOT NULL,
    rental_from DATE NOT NULL,
    rental_to   DATE NOT NULL,
    user_id     INT NOT NULL,
    session_id  VARCHAR(128) NOT NULL,
    locked_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at  DATETIME NOT NULL DEFAULT (CURRENT_TIMESTAMP + INTERVAL 5 MINUTE),
    UNIQUE KEY uq_lock (saree_id, rental_from, rental_to),
    INDEX idx_bl_expires (expires_at),
    INDEX idx_bl_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────────────────────────────
-- login_attempts / password_reset_attempts (rate limiting)
-- ────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS login_attempts (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    email        VARCHAR(255) NOT NULL,
    attempt_time DATETIME NOT NULL,
    INDEX idx_la_email_time (email, attempt_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS password_reset_attempts (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    email        VARCHAR(255) NOT NULL,
    attempt_time DATETIME NOT NULL,
    INDEX idx_pra_email_time (email, attempt_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────────────────────────────
-- password_resets (forgot-password OTP/code flow)
-- ────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS password_resets (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    email      VARCHAR(255) NOT NULL,
    code       VARCHAR(10) NOT NULL,
    used       TINYINT(1) NOT NULL DEFAULT 0,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_pr_email (email),
    INDEX idx_pr_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────────────────────────────
-- user_tokens (remember-me)
-- ────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS user_tokens (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    token      VARCHAR(255) NOT NULL UNIQUE,
    type       ENUM('remember_me','email_verify','password_reset') NOT NULL DEFAULT 'remember_me',
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_ut_user (user_id),
    INDEX idx_ut_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────────────────────────────
-- newsletter_subscribers / contact_messages
-- ────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS newsletter_subscribers (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    email         VARCHAR(255) NOT NULL UNIQUE,
    subscribed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status        ENUM('active','unsubscribed') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contact_messages (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(255) NOT NULL,
    email      VARCHAR(255) NOT NULL,
    subject    VARCHAR(255) DEFAULT NULL,
    message    TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_read    TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ────────────────────────────────────────────────────────────────────────
-- bookings — compatibility view over `rentals`
-- ────────────────────────────────────────────────────────────────────────
-- checkout.php and a few other files write/read orders through a table
-- name 'bookings'. The real table is 'rentals' (see above). This view lets
-- both names work without duplicating data. A plain `SELECT * FROM rentals`
-- with no column renaming is simple enough to remain insertable/updatable.
DROP VIEW IF EXISTS bookings;
CREATE VIEW bookings AS SELECT * FROM rentals;
