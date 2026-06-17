<?php
/**
 * VASTRA™ — Database Migration Script
 * Run this ONCE when setting up the project on a new server.
 * Then DELETE or restrict access to this file.
 *
 * Usage: Open in browser → http://localhost/vastra/migrate.php
 *        Or run via CLI  → php migrate.php
 */

require_once 'config/db.php';

$results = [];

function runMigration(PDO $pdo, string $label, string $sql): void {
    global $results;
    try {
        $pdo->exec($sql);
        $results[] = ['status' => 'ok', 'label' => $label];
    } catch (PDOException $e) {
        $results[] = ['status' => 'err', 'label' => $label, 'msg' => $e->getMessage()];
    }
}

// ── 1. users ────────────────────────────────────────────────
runMigration($pdo, 'users table', "
    CREATE TABLE IF NOT EXISTS users (
        id       INT AUTO_INCREMENT PRIMARY KEY,
        name     VARCHAR(100)  NOT NULL,
        email    VARCHAR(100)  NOT NULL UNIQUE,
        phone    VARCHAR(20)   DEFAULT NULL,
        password VARCHAR(255)  NOT NULL,
        role     ENUM('user','admin') DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

// ── 2. sarees ───────────────────────────────────────────────
runMigration($pdo, 'sarees table', "
    CREATE TABLE IF NOT EXISTS sarees (
        id             INT AUTO_INCREMENT PRIMARY KEY,
        name           VARCHAR(150) NOT NULL,
        description    TEXT         DEFAULT NULL,
        occasion       VARCHAR(100) DEFAULT NULL,
        fabric         VARCHAR(100) DEFAULT NULL,
        color          VARCHAR(100) DEFAULT NULL,
        price_per_day  DECIMAL(10,2) NOT NULL,
        deposit_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
        badge          VARCHAR(50)  DEFAULT NULL,
        image          VARCHAR(255) DEFAULT NULL,
        image2         VARCHAR(255) DEFAULT NULL,
        image3         VARCHAR(255) DEFAULT NULL,
        available      TINYINT(1)  DEFAULT 1,
        created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

// ── 3. cart ─────────────────────────────────────────────────
runMigration($pdo, 'cart table', "
    CREATE TABLE IF NOT EXISTS cart (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        user_id     INT NOT NULL,
        saree_id    INT NOT NULL,
        rental_from DATE NOT NULL,
        rental_to   DATE NOT NULL,
        total_days  INT  NOT NULL DEFAULT 1,
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_user_saree (user_id, saree_id)
    )
");

// ── 4. rentals ──────────────────────────────────────────────
runMigration($pdo, 'rentals table', "
    CREATE TABLE IF NOT EXISTS rentals (
        id             INT AUTO_INCREMENT PRIMARY KEY,
        user_id        INT NOT NULL,
        saree_id       INT NOT NULL,
        rental_from    DATE NOT NULL,
        rental_to      DATE NOT NULL,
        total_days     INT  NOT NULL,
        rental_amount  DECIMAL(10,2) NOT NULL,
        deposit_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
        total_amount   DECIMAL(10,2) NOT NULL,
        address        TEXT          DEFAULT NULL,
        city           VARCHAR(100)  DEFAULT NULL,
        pincode        VARCHAR(10)   DEFAULT NULL,
        payment_method VARCHAR(50)   DEFAULT NULL,
        status         ENUM('pending','confirmed','approved','active','completed','cancelled','return_requested','returned') DEFAULT 'pending',
        coupon_id      INT           DEFAULT NULL,
        discount       DECIMAL(10,2) DEFAULT 0,
        return_reason  TEXT          DEFAULT NULL,
        created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_id  (user_id),
        INDEX idx_saree_id (saree_id),
        INDEX idx_status   (status)
    )
");

// ── 5. wishlist ─────────────────────────────────────────────
runMigration($pdo, 'wishlist table', "
    CREATE TABLE IF NOT EXISTS wishlist (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        user_id    INT NOT NULL,
        saree_id   INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_user_saree (user_id, saree_id)
    )
");

// ── 6. reviews ──────────────────────────────────────────────
runMigration($pdo, 'reviews table', "
    CREATE TABLE IF NOT EXISTS reviews (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        user_id    INT NOT NULL,
        saree_id   INT NOT NULL,
        rating     TINYINT NOT NULL DEFAULT 5,
        review     TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_user_saree (user_id, saree_id)
    )
");

// ── 7. coupons ──────────────────────────────────────────────
runMigration($pdo, 'coupons table', "
    CREATE TABLE IF NOT EXISTS coupons (
        id               INT AUTO_INCREMENT PRIMARY KEY,
        code             VARCHAR(50)  NOT NULL UNIQUE,
        discount_type    ENUM('percentage','fixed') DEFAULT 'percentage',
        discount_value   DECIMAL(10,2) NOT NULL DEFAULT 10,
        min_order_amount DECIMAL(10,2) DEFAULT 0,
        max_discount     DECIMAL(10,2) DEFAULT NULL,
        usage_limit      INT           DEFAULT NULL,
        used_count       INT           DEFAULT 0,
        valid_from       DATE          NOT NULL,
        valid_to         DATE          NOT NULL,
        is_active        TINYINT(1)    DEFAULT 1,
        created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

// ── 8. contact_messages ─────────────────────────────────────
runMigration($pdo, 'contact_messages table', "
    CREATE TABLE IF NOT EXISTS contact_messages (
        id           INT AUTO_INCREMENT PRIMARY KEY,
        user_id      INT          DEFAULT NULL,
        name         VARCHAR(100) NOT NULL,
        email        VARCHAR(100) NOT NULL,
        subject      VARCHAR(200) NOT NULL,
        message      TEXT         NOT NULL,
        is_read      TINYINT(1)   DEFAULT 0,
        is_replied   TINYINT(1)   DEFAULT 0,
        reply_text   TEXT         DEFAULT NULL,
        reply_sent_at DATETIME    DEFAULT NULL,
        created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_id (user_id)
    )
");

// ── 9. login_attempts (rate limiting) ──────────────────────
runMigration($pdo, 'login_attempts table', "
    CREATE TABLE IF NOT EXISTS login_attempts (
        id           INT AUTO_INCREMENT PRIMARY KEY,
        email        VARCHAR(255) NOT NULL,
        attempt_time DATETIME NOT NULL,
        INDEX idx_email_time (email, attempt_time)
    )
");

// ── 10. Add Foreign Keys ─────────────────────────────────────
runMigration($pdo, 'foreign key: rentals → users', "
    ALTER TABLE rentals 
    ADD CONSTRAINT fk_rentals_user 
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
");

runMigration($pdo, 'foreign key: rentals → sarees', "
    ALTER TABLE rentals 
    ADD CONSTRAINT fk_rentals_saree 
    FOREIGN KEY (saree_id) REFERENCES sarees(id) ON DELETE RESTRICT
");

runMigration($pdo, 'foreign key: cart → users', "
    ALTER TABLE cart 
    ADD CONSTRAINT fk_cart_user 
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
");

runMigration($pdo, 'foreign key: cart → sarees', "
    ALTER TABLE cart 
    ADD CONSTRAINT fk_cart_saree 
    FOREIGN KEY (saree_id) REFERENCES sarees(id) ON DELETE CASCADE
");

runMigration($pdo, 'foreign key: wishlist → users', "
    ALTER TABLE wishlist 
    ADD CONSTRAINT fk_wishlist_user 
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
");

runMigration($pdo, 'foreign key: wishlist → sarees', "
    ALTER TABLE wishlist 
    ADD CONSTRAINT fk_wishlist_saree 
    FOREIGN KEY (saree_id) REFERENCES sarees(id) ON DELETE CASCADE
");

runMigration($pdo, 'foreign key: reviews → users', "
    ALTER TABLE reviews 
    ADD CONSTRAINT fk_reviews_user 
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
");

runMigration($pdo, 'foreign key: reviews → sarees', "
    ALTER TABLE reviews 
    ADD CONSTRAINT fk_reviews_saree 
    FOREIGN KEY (saree_id) REFERENCES sarees(id) ON DELETE CASCADE
");

// ── Output ───────────────────────────────────────────────────
$allOk = !in_array('err', array_column($results, 'status'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>VASTRA™ Migration</title>
<style>
  body { font-family: 'DM Sans', sans-serif; background: #FDF9F5; padding: 40px; }
  h1   { color: #6B1F2A; margin-bottom: 24px; }
  .ok  { color: #2E7D32; }
  .err { color: #C62828; }
  li   { margin-bottom: 8px; font-size: 14px; }
  .done { margin-top: 24px; padding: 16px; background: #E8F5E9; border-radius: 8px; color: #2E7D32; font-weight: 600; }
  .warn { margin-top: 24px; padding: 16px; background: #FFF3E0; border-radius: 8px; color: #E65100; font-size: 13px; }
</style>
</head>
<body>
<h1>🪔 VASTRA™ — Database Migration</h1>
<ul>
<?php foreach ($results as $r): ?>
  <li class="<?= $r['status'] ?>">
    <?= $r['status'] === 'ok' ? '✅' : '❌' ?>
    <strong><?= htmlspecialchars($r['label']) ?></strong>
    <?= isset($r['msg']) ? '— ' . htmlspecialchars($r['msg']) : '' ?>
  </li>
<?php endforeach; ?>
</ul>

<?php if ($allOk): ?>
  <div class="done">✅ All tables created successfully! You can now delete this file.</div>
<?php else: ?>
  <div class="warn">⚠️ Some migrations failed. Check errors above.</div>
<?php endif; ?>

<div class="warn" style="margin-top:12px;">
  🔒 <strong>Security:</strong> Delete <code>migrate.php</code> from your server after setup is complete.
</div>
</body>
</html>