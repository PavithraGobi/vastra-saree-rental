<?php
// /vastra/config/db.php
require_once __DIR__ . '/app.php';
// Load variables from settings.env if it exists (simple loader, no Composer needed).
// This keeps real credentials OUT of code that gets committed to git.
$envPath = __DIR__ . '/../settings.env';
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) continue; // skip blanks/comments
        if (strpos($line, '=') === false) continue;
        list($key, $value) = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (getenv($key) === false) {
            putenv("$key=$value");
        }
    }
}

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: ''); // ⚠️ set a real DB_PASS in .env before going live
define('DB_NAME', getenv('DB_NAME') ?: 'vastra_db');

// APP_DEBUG is defined in config/app.php. Guard against re-definition
// in case db.php loads before app.php (e.g. index.php include order).
if (!defined('APP_DEBUG')) {
    $appDebugEnv = getenv('APP_DEBUG');
    define('APP_DEBUG', $appDebugEnv === false ? true : filter_var($appDebugEnv, FILTER_VALIDATE_BOOLEAN));
}

if (getenv('APP_ENV') === 'production' && DB_PASS === '') {
    die('Database configuration error.');
}

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    error_log('DB Connection failed: ' . $e->getMessage());
    $errorMsg = APP_DEBUG ? $e->getMessage() : 'Something went wrong. Please try again later.';
    die(json_encode(['error' => $errorMsg]));
}

// ── Schema migrations (idempotent) ─────────────────────────────────────────
// Add discount_amount and coupon_id to rentals if they don't yet exist.
// This runs on every request but is fast because INFORMATION_SCHEMA hits cache.
try {
    $existingCols = $pdo->query(
        "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'rentals'"
    )->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('discount_amount', $existingCols, true)) {
        $pdo->exec("ALTER TABLE rentals ADD COLUMN discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER total_amount");
    }
    if (!in_array('coupon_id', $existingCols, true)) {
        $pdo->exec("ALTER TABLE rentals ADD COLUMN coupon_id INT DEFAULT NULL AFTER discount_amount");
    }
} catch (PDOException $e) {
    error_log('Schema migration failed: ' . $e->getMessage());
}

// password_reset_attempts — rate limits forgot-password requests, mirrors
// login_attempts. See PERFORMANCE.md 4.1.
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS password_reset_attempts (
            id           INT AUTO_INCREMENT PRIMARY KEY,
            email        VARCHAR(255) NOT NULL,
            attempt_time DATETIME NOT NULL,
            INDEX idx_pra_email_time (email, attempt_time)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (PDOException $e) {
    error_log('Migration password_reset_attempts failed: ' . $e->getMessage());
}

// login_attempts — used by includes/rate_limit.php for login throttling.
// Referenced by code since the start of the project but never had a
// CREATE TABLE anywhere; assumed pre-existing in the original dev DB.
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS login_attempts (
            id           INT(11) AUTO_INCREMENT PRIMARY KEY,
            email        VARCHAR(255) NOT NULL,
            attempt_time DATETIME NOT NULL,
            INDEX idx_la_email_time (email, attempt_time)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (PDOException $e) {
    error_log('Migration login_attempts failed: ' . $e->getMessage());
}

// reviews — used by product.php (display) and ajax/submit-review.php
// (insert). Same situation as login_attempts: referenced but never
// created on a fresh DB.
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS reviews (
            id          INT(11) AUTO_INCREMENT PRIMARY KEY,
            user_id     INT(11) NOT NULL,
            saree_id    INT(11) NOT NULL,
            rental_id   INT(11) NOT NULL,
            rating      TINYINT(1) NOT NULL,
            review_text TEXT NULL,
            created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_user_rental (user_id, rental_id),
            INDEX idx_reviews_saree (saree_id),
            INDEX idx_reviews_user (user_id),
            INDEX idx_reviews_rental (rental_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (PDOException $e) {
    error_log('Migration reviews failed: ' . $e->getMessage());
}

// -- cart \u2014 add missing columns if not present -------------------------------------
// Original dump: id, user_id, saree_id, rental_from, rental_to, total_days, added_at
// Code also needs: quantity, total_price, deposit
try {
    $cartCols = $pdo->query(
        "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cart'"
    )->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('quantity', $cartCols, true)) {
        $pdo->exec("ALTER TABLE cart ADD COLUMN quantity INT NOT NULL DEFAULT 1 AFTER saree_id");
    }
    if (!in_array('total_price', $cartCols, true)) {
        $pdo->exec("ALTER TABLE cart ADD COLUMN total_price DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER total_days");
    }
    if (!in_array('deposit', $cartCols, true)) {
        $pdo->exec("ALTER TABLE cart ADD COLUMN deposit DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER total_price");
    }
} catch (PDOException $e) {
    error_log('Migration cart columns failed: ' . $e->getMessage());
}

// -- contact_messages — add missing user_id column if not present --------
// Original schema.sql only has id/name/email/subject/message/created_at/
// is_read. contact.php inserts a user_id (nullable — null for guests) to
// link a message to a logged-in account; without this column that INSERT
// throws "Unknown column 'user_id'", which the surrounding try/catch in
// contact.php surfaces as a generic "Something went wrong" error.
try {
    $contactCols = $pdo->query(
        "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'contact_messages'"
    )->fetchAll(PDO::FETCH_COLUMN);

    if (!empty($contactCols) && !in_array('user_id', $contactCols, true)) {
        $pdo->exec("ALTER TABLE contact_messages ADD COLUMN user_id INT DEFAULT NULL AFTER id");
    }
} catch (PDOException $e) {
    error_log('Migration contact_messages columns failed: ' . $e->getMessage());
}

// -- booking_locks \u2014 optimistic locking table for cart/checkout race ---------
try {
    $pdo->exec("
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (PDOException $e) {
    error_log('Migration booking_locks failed: ' . $e->getMessage());
}

// -- wishlist --------------------------------------------------------
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS wishlist (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            user_id    INT NOT NULL,
            saree_id   INT NOT NULL,
            added_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_wishlist (user_id, saree_id),
            INDEX idx_wl_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (PDOException $e) {
    error_log('Migration wishlist failed: ' . $e->getMessage());
}

// -- newsletter_subscribers -----------------------------------------------
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS newsletter_subscribers (
            id            INT AUTO_INCREMENT PRIMARY KEY,
            email         VARCHAR(255) NOT NULL UNIQUE,
            subscribed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            status        ENUM('active','unsubscribed') NOT NULL DEFAULT 'active'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (PDOException $e) {
    error_log('Migration newsletter_subscribers failed: ' . $e->getMessage());
}

// -- contact_messages --------------------------------------------------
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS contact_messages (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            name       VARCHAR(255) NOT NULL,
            email      VARCHAR(255) NOT NULL,
            subject    VARCHAR(255) DEFAULT NULL,
            message    TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            is_read    TINYINT(1) NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (PDOException $e) {
    error_log('Migration contact_messages failed: ' . $e->getMessage());
}

// -- user_tokens (remember-me / email verify) -----------------------------
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_tokens (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            user_id    INT NOT NULL,
            token      VARCHAR(255) NOT NULL UNIQUE,
            type       ENUM('remember_me','email_verify','password_reset') NOT NULL DEFAULT 'remember_me',
            expires_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ut_user (user_id),
            INDEX idx_ut_token (token)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (PDOException $e) {
    error_log('Migration user_tokens failed: ' . $e->getMessage());
}
?>