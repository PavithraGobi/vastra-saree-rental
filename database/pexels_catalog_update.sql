-- ============================================================================
-- VASTRA — Replace saree images with verified Pexels photos
-- ============================================================================
-- USE THIS FILE IF: you already have a working vastra_db with real sarees/
-- cart/rental data in it, and just want to fix the `image` column on the
-- existing 18 sarees without touching anything else.
--
-- (database/final_catalog.sql has also been updated with these same Pexels
-- URLs, but it starts with `DELETE FROM sarees WHERE id BETWEEN 1 AND 17`,
-- which will fail or cascade-delete cart/rental rows if you have real data
-- tied to those saree ids. This file is the safe alternative — it only
-- runs UPDATE statements, nothing is deleted.)
--
-- The original final_catalog.sql used Unsplash photo IDs that were picked
-- without visually verifying what they actually showed — several didn't
-- match the saree's name/color/fabric at all. This file replaces them with
-- 18 photos that were individually checked on pexels.com before being
-- chosen, one distinct photo per saree, no repeats.
--
-- Pexels license: free for commercial use, no attribution required.
-- https://www.pexels.com/license/
--
-- Run in phpMyAdmin's SQL tab on vastra_db, or:
--   mysql -u root -p vastra_db < database/pexels_catalog_update.sql
-- ============================================================================

UPDATE sarees SET image = 'https://images.pexels.com/photos/29156972/pexels-photo-29156972.jpeg?cs=srgb&dl=pexels-suman-karmakar-2882002-29156972.jpg&fm=jpg' WHERE id = 1;  -- Royal Red Banarasi Bridal Saree
UPDATE sarees SET image = 'https://images.pexels.com/photos/27719404/pexels-photo-27719404.jpeg?cs=srgb&dl=pexels-909646465-27719404.jpg&fm=jpg' WHERE id = 2;            -- Magenta Silk Sangeet Saree
UPDATE sarees SET image = 'https://images.pexels.com/photos/36041249/pexels-photo-36041249.jpeg?cs=srgb&dl=pexels-satyampixels-36041249.jpg&fm=jpg' WHERE id = 3;         -- Emerald Garden Georgette Saree
UPDATE sarees SET image = 'https://images.pexels.com/photos/28316406/pexels-photo-28316406.jpeg?cs=srgb&dl=pexels-stardustmultimedia-28316406.jpg&fm=jpg' WHERE id = 4;   -- Maroon Heritage Pooja Saree
UPDATE sarees SET image = 'https://images.pexels.com/photos/28517477/pexels-photo-28517477.jpeg?cs=srgb&dl=pexels-aaerux-studio-1839557418-28517477.jpg&fm=jpg' WHERE id = 5;  -- Slate Grey Reception Saree
UPDATE sarees SET image = 'https://images.pexels.com/photos/35586011/pexels-photo-35586011.jpeg?cs=srgb&dl=pexels-kolkatarchobiwala-35586011.jpg&fm=jpg' WHERE id = 6;    -- Forest Green Veiled Saree
UPDATE sarees SET image = 'https://images.pexels.com/photos/28943603/pexels-photo-28943603.jpeg?cs=srgb&dl=pexels-manishjangid-28943603.jpg&fm=jpg' WHERE id = 7;        -- Green & Gold Reception Saree
UPDATE sarees SET image = 'https://images.pexels.com/photos/20161456/pexels-photo-20161456.jpeg?cs=srgb&dl=pexels-kolkata-models-591755317-20161456.jpg&fm=jpg' WHERE id = 8;  -- Crimson Gold Bridal Saree
UPDATE sarees SET image = 'https://images.pexels.com/photos/32312140/pexels-photo-32312140.jpeg?cs=srgb&dl=pexels-paulheaven-32312140.jpg&fm=jpg' WHERE id = 9;          -- Emerald Jewel Festival Saree
UPDATE sarees SET image = 'https://images.pexels.com/photos/36521474/pexels-photo-36521474.jpeg?cs=srgb&dl=pexels-shootsaga-36521474.jpg&fm=jpg' WHERE id = 10;          -- Gold & Green Temple Saree
UPDATE sarees SET image = 'https://images.pexels.com/photos/14928074/pexels-photo-14928074.jpeg?cs=srgb&dl=pexels-rina-islam-101153347-14928074.jpg&fm=jpg' WHERE id = 11;  -- Scarlet Gold Wedding Saree
UPDATE sarees SET image = 'https://images.pexels.com/photos/34964322/pexels-photo-34964322.jpeg?cs=srgb&dl=pexels-nishantdas-34964322.jpg&fm=jpg' WHERE id = 12;         -- Ruby Bridal Silk Saree
UPDATE sarees SET image = 'https://images.pexels.com/photos/34368242/pexels-photo-34368242.jpeg?cs=srgb&dl=pexels-don-chowdhury-2155766907-34368242.jpg&fm=jpg' WHERE id = 13;  -- Jade Green Sangeet Saree
UPDATE sarees SET image = 'https://images.pexels.com/photos/32315363/pexels-photo-32315363.jpeg?cs=srgb&dl=pexels-jeet-banik-613798107-32315363.jpg&fm=jpg' WHERE id = 14;  -- Vermilion Wedding Silk Saree
UPDATE sarees SET image = 'https://images.pexels.com/photos/32383364/pexels-photo-32383364.jpeg?cs=srgb&dl=pexels-dinil-dileep-660527633-32383364.jpg&fm=jpg' WHERE id = 15;  -- Olive Gold Festival Saree
UPDATE sarees SET image = 'https://images.pexels.com/photos/28058186/pexels-photo-28058186.jpeg?cs=srgb&dl=pexels-dream_-makkerzz-1603229-28058186.jpg&fm=jpg' WHERE id = 16;  -- Lavender Doorway Sangeet Saree
UPDATE sarees SET image = 'https://images.pexels.com/photos/33754389/pexels-photo-33754389.jpeg?cs=srgb&dl=pexels-kareena-joseph-321161182-33754389.jpg&fm=jpg' WHERE id = 17;  -- Rose Red Celebration Saree
UPDATE sarees SET image = 'https://images.pexels.com/photos/33556315/pexels-photo-33556315.jpeg?cs=srgb&dl=pexels-sxylen-1669472-33556315.jpg&fm=jpg' WHERE id = 18;      -- Traditional Couple Wedding Saree

-- ============================================================================
-- If you added more sarees beyond id 18 (e.g. via add_more_sarees.sql), those
-- rows are untouched by this file — their images stay whatever they were.
-- ============================================================================