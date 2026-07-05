-- ============================================================================
-- VASTRA — Fix: missing payment_method column (checkout always fails)
-- ============================================================================
-- Problem: checkout.php inserts into bookings(..., payment_method, ...) but
-- the `rentals` table created by database/schema.sql has NO payment_method
-- column. Every checkout submission fails with:
--   SQLSTATE[42S22]: Column not found: 1054 Unknown column 'payment_method'
-- and the customer sees a raw "Booking failed: ..." SQL error on screen.
--
-- This happened because database/fix_current_db.sql assumes payment_method
-- already exists on rentals ("no ALTER needed here") — true for an older
-- version of the schema, but not for the schema.sql actually shipped here.
--
-- Run this once, after schema.sql and fix_current_db.sql, with:
--   mysql -u root -p vastra_db < fix_payment_method_column.sql
-- ============================================================================

ALTER TABLE rentals
  ADD COLUMN payment_method ENUM('UPI','Card','COD') NOT NULL DEFAULT 'COD'
  AFTER coupon_id;

-- Recreate the view so it picks up the new column (SELECT * views don't
-- auto-update their column list otherwise).
DROP VIEW IF EXISTS bookings;
CREATE VIEW bookings AS SELECT * FROM rentals;
