-- ============================================================================
-- VASTRA-Vision — ml_recommendation_log migration
-- ============================================================================
-- ADDITIVE ONLY. No ALTER on sarees/rentals/reviews/wishlist/users.
-- Run after database/schema.sql, same way other migrations are applied:
--   mysql -u root -p vastra_db < database/ml_recommendation_log.sql
--
-- Logs every recommendation served, whether by the ML service (Layer A +
-- optionally Layer B) or by the rule-based fallback in
-- includes/ml_recommender.php. admin/ml-insights.php reads from this table
-- only — it never writes to it.
-- ============================================================================

CREATE TABLE IF NOT EXISTS ml_recommendation_log (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    context_type     ENUM('product_page','browse','occasion_search') NOT NULL,
    context_occasion VARCHAR(50) NULL,
    user_id          INT NULL,                       -- nullable: guests are allowed to browse
    saree_id         INT NOT NULL,
    rank_position    TINYINT NOT NULL,
    score            DECIMAL(6,4) NULL,               -- NULL for fallback rows (no model score exists)
    confidence       ENUM('behavioral','bootstrapped') NOT NULL,
    served_by        ENUM('ml','fallback') NOT NULL,
    latency_ms       INT NULL,
    model_version    VARCHAR(20) NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (saree_id) REFERENCES sarees(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE SET NULL,
    INDEX idx_mrl_served_by (served_by),
    INDEX idx_mrl_occasion (context_occasion),
    INDEX idx_mrl_created (created_at),
    INDEX idx_mrl_saree (saree_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================================
-- Optional: dedicated read-only MySQL user for the Python service, so the
-- ML service can never write to any existing table even if a bug tried to.
-- Run manually as a DB admin (not part of the app's auto-migration flow) —
-- adjust the password before running in any real environment.
-- ============================================================================
-- CREATE USER IF NOT EXISTS 'ml_reader'@'localhost' IDENTIFIED BY 'changeme';
-- GRANT SELECT ON vastra_db.sarees      TO 'ml_reader'@'localhost';
-- GRANT SELECT ON vastra_db.rentals     TO 'ml_reader'@'localhost';
-- GRANT SELECT ON vastra_db.reviews     TO 'ml_reader'@'localhost';
-- GRANT SELECT ON vastra_db.wishlist    TO 'ml_reader'@'localhost';
-- FLUSH PRIVILEGES;
