-- ============================================================================
-- VASTRA — Final clean catalog: 18 sarees, each with a DISTINCT real photo
-- ============================================================================
-- This replaces the earlier batch that reused only 4 photos across 17
-- sarees (which looked repetitive). Every saree below has its own,
-- individually-verified, real Unsplash photo — no two sarees share an
-- image. Names/colors are matched to what's actually visible in each
-- photo, so the catalog looks coherent.
--
-- This DELETES all existing sarees and replaces them with this fresh set,
-- since the old repeated-image rows would otherwise stay mixed in.
-- If you have existing CART, WISHLIST, or RENTAL/BOOKING rows referencing
-- old saree IDs, deleting sarees will fail (foreign key) or orphan them —
-- read the warning below before running.
--
-- Run in phpMyAdmin's SQL tab on vastra_db, or:
--   mysql -u root -p vastra_db < database/final_catalog.sql
-- ============================================================================

-- ── SAFETY CHECK FIRST ──
-- If you already have real orders/cart items tied to saree ids 1-17,
-- do NOT run the DELETE below blindly — check first:
--   SELECT COUNT(*) FROM rentals;   (or bookings, whichever is your real table)
--   SELECT COUNT(*) FROM cart;
-- If either has rows, see the note at the bottom of this file instead of
-- running the DELETE.

DELETE FROM sarees WHERE id BETWEEN 1 AND 17;

INSERT INTO sarees (id, name, description, occasion, fabric, color, price_per_day, deposit_amount, image, available, badge) VALUES
(1,  'Royal Red Banarasi Bridal Saree', 'Rich red and gold Banarasi silk with bridal jewelry-ready styling, the centerpiece of any wedding trousseau.', 'Wedding', 'Banarasi', 'Red', 999.00, 5000.00, 'https://images.unsplash.com/photo-1769500804057-ca1391bf4617?w=600&q=80', 1, 'Premium'),
(2,  'Magenta Silk Sangeet Saree', 'Vivid magenta-pink silk with a contrast border, made to stand out on the dance floor.', 'Sangeet', 'Silk', 'Pink', 549.00, 2700.00, 'https://images.unsplash.com/photo-1742287724816-4a8a1cc7ad5c?w=600&q=80', 1, 'Popular'),
(3,  'Emerald Garden Georgette Saree', 'Soft emerald green georgette with a flowing drape, photographed beautifully against floral backdrops.', 'Festival', 'Georgette', 'Green', 449.00, 2200.00, 'https://images.unsplash.com/photo-1745482036066-5d215ed6b910?w=600&q=80', 1, 'New'),
(4,  'Maroon Heritage Pooja Saree', 'Deep maroon traditional weave, the classic choice for pooja and family ceremonies.', 'Pooja', 'Cotton Silk', 'Maroon', 349.00, 1700.00, 'https://images.unsplash.com/photo-1610030469983-98e550d6193c?w=600&q=80', 1, NULL),
(5,  'Slate Grey Reception Saree', 'Understated grey silk with subtle sheen, elegant for evening receptions.', 'Reception', 'Silk', 'Grey', 649.00, 3200.00, 'https://images.unsplash.com/photo-1570212773364-e30cd076539e?w=600&q=80', 1, NULL),
(6,  'Forest Green Veiled Saree', 'Deep green silk paired with a delicate veil drape, a graceful festival staple.', 'Festival', 'Silk', 'Green', 599.00, 3000.00, 'https://images.unsplash.com/photo-1641382518500-e5899b3bca52?w=600&q=80', 1, NULL),
(7,  'Green & Gold Reception Saree', 'Green silk saree finished with an ornate gold head piece styling, built for grand receptions.', 'Reception', 'Silk', 'Green', 799.00, 4000.00, 'https://images.unsplash.com/photo-1641382515512-c7080ef501ce?w=600&q=80', 1, 'Premium'),
(8,  'Crimson Gold Bridal Saree', 'A striking red and gold bridal weave, rich in zari detailing.', 'Wedding', 'Banarasi', 'Red', 1099.00, 5500.00, 'https://images.unsplash.com/photo-1641382500115-7900e8155f7e?w=600&q=80', 1, 'Premium'),
(9,  'Emerald Jewel Festival Saree', 'Green silk styled with traditional jewelry, suited for major festival days.', 'Festival', 'Silk', 'Green', 499.00, 2500.00, 'https://images.unsplash.com/photo-1641382514135-63e81f8bf764?w=600&q=80', 1, NULL),
(10, 'Gold & Green Temple Saree', 'Gold-bordered green saree inspired by South Indian temple weaves.', 'Reception', 'Kanjivaram', 'Green', 899.00, 4500.00, 'https://images.unsplash.com/photo-1641382512178-7e69cb05cbee?w=600&q=80', 1, NULL),
(11, 'Scarlet Gold Wedding Saree', 'Scarlet red silk with heavy gold zari work, designed for the wedding mandap.', 'Wedding', 'Banarasi', 'Red', 1199.00, 6000.00, 'https://images.unsplash.com/photo-1641382501415-61f6d01145b3?w=600&q=80', 1, 'Premium'),
(12, 'Ruby Bridal Silk Saree', 'Ruby-red bridal silk with intricate gold detailing throughout the drape.', 'Wedding', 'Silk', 'Red', 1049.00, 5200.00, 'https://images.unsplash.com/photo-1641382503262-d8c081288ccb?w=600&q=80', 1, NULL),
(13, 'Jade Green Sangeet Saree', 'Jade-toned green silk, light enough for an evening of sangeet dancing.', 'Sangeet', 'Silk', 'Green', 479.00, 2400.00, 'https://images.unsplash.com/photo-1641382512661-877fccc479a7?w=600&q=80', 1, NULL),
(14, 'Vermilion Wedding Silk Saree', 'Deep vermilion red silk with gold accents, classic bridal-party wear.', 'Wedding', 'Silk', 'Red', 949.00, 4700.00, 'https://images.unsplash.com/photo-1641382498999-9aa3e0de33b8?w=600&q=80', 1, NULL),
(15, 'Olive Gold Festival Saree', 'Olive-green silk with gold trim, a warm festive-season choice.', 'Festival', 'Silk', 'Green', 429.00, 2100.00, 'https://images.unsplash.com/photo-1641382510861-69a2ac4d75da?w=600&q=80', 1, NULL),
(16, 'Lavender Doorway Sangeet Saree', 'Soft lavender-purple drape with a relaxed, modern silhouette.', 'Sangeet', 'Georgette', 'Purple', 459.00, 2300.00, 'https://images.unsplash.com/photo-1733937110329-7bfb323fc567?w=600&q=80', 1, 'New'),
(17, 'Rose Red Celebration Saree', 'Bold rose-red saree styled for celebrations and special occasions.', 'Wedding', 'Silk', 'Red', 699.00, 3500.00, 'https://images.unsplash.com/photo-1733937107944-8d98289bd3f2?w=600&q=80', 1, NULL),
(18, 'Traditional Couple Wedding Saree', 'Classic traditional bridal saree, the same style worn in real Indian wedding ceremonies.', 'Wedding', 'Silk', 'Red', 1299.00, 6500.00, 'https://images.unsplash.com/photo-1733759414886-6b3a5423ceb3?w=600&q=80', 1, 'Premium');

-- ============================================================================
-- If the DELETE above failed because of a foreign key error (you have real
-- cart/rental rows pointing at sarees 1-17), don't force it. Instead:
--   1. Keep your existing sarees as-is
--   2. Run this same INSERT block but remove the explicit `id` values from
--      both the column list and each VALUES row, letting MySQL auto-assign
--      new IDs starting after your current highest saree id
-- Ask for help adapting this file if that's your situation — it's a quick
-- change but should be done carefully, not blindly.
-- ============================================================================
