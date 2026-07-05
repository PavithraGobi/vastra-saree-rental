-- Run once on production DB for better query performance:
-- mysql -u root -p vastra_db < config/recommended_indexes.sql

CREATE INDEX IF NOT EXISTS idx_rentals_user_status ON rentals(user_id, status);
CREATE INDEX IF NOT EXISTS idx_rentals_saree_dates ON rentals(saree_id, rental_from, rental_to);
CREATE INDEX IF NOT EXISTS idx_rentals_created_at ON rentals(created_at);
CREATE INDEX IF NOT EXISTS idx_sarees_available_created ON sarees(available, created_at);
CREATE INDEX IF NOT EXISTS idx_cart_user ON cart(user_id);
CREATE INDEX IF NOT EXISTS idx_wishlist_user ON wishlist(user_id);
