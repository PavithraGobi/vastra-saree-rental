<?php
// migrate_foreign_keys.php - Run this once
require_once 'config/db.php';

$sqls = [
    "ALTER TABLE rentals ADD CONSTRAINT fk_rentals_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE",
    "ALTER TABLE rentals ADD CONSTRAINT fk_rentals_saree FOREIGN KEY (saree_id) REFERENCES sarees(id) ON DELETE RESTRICT",
    "ALTER TABLE cart ADD CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE",
    "ALTER TABLE cart ADD CONSTRAINT fk_cart_saree FOREIGN KEY (saree_id) REFERENCES sarees(id) ON DELETE CASCADE",
    "ALTER TABLE wishlist ADD CONSTRAINT fk_wishlist_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE",
    "ALTER TABLE wishlist ADD CONSTRAINT fk_wishlist_saree FOREIGN KEY (saree_id) REFERENCES sarees(id) ON DELETE CASCADE",
    "ALTER TABLE reviews ADD CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE",
    "ALTER TABLE reviews ADD CONSTRAINT fk_reviews_saree FOREIGN KEY (saree_id) REFERENCES sarees(id) ON DELETE CASCADE",
];

foreach ($sqls as $sql) {
    try {
        $pdo->exec($sql);
        echo "✓ $sql\n";
    } catch (PDOException $e) {
        echo "✗ " . $e->getMessage() . "\n";
    }
}