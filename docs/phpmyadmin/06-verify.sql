-- ============================================================================
-- STEP 6 of 6 - verify (read-only)
-- phpMyAdmin -> SQL tab -> paste -> Go
--
-- One result set: how many rows still have a NULL in each new column.
-- These numbers should match what step 4 reported. Anything left over is a
-- row whose old string value matched nothing (or matched ambiguously, for
-- logs.user) - the site still works, those rows just have no id link yet.
--
-- Then: log in to the live site and check an order, a report, and a profile
-- email change. See docs/phpmyadmin/README.md for the last few manual bits
-- (Beverage order time, beverage routes per shop, Google Sheets settings).
-- ============================================================================


SELECT 'users.role_id'                 AS col, COUNT(*) AS still_null FROM `users`            WHERE role_id IS NULL
UNION ALL SELECT 'orders.shop_id',               COUNT(*) FROM `orders`           WHERE shop_id IS NULL
UNION ALL SELECT 'shops.morning_route_id',       COUNT(*) FROM `shops`            WHERE morning_route_id IS NULL
UNION ALL SELECT 'shops.evening_route_id',       COUNT(*) FROM `shops`            WHERE evening_route_id IS NULL
UNION ALL SELECT 'logs.user_id',                 COUNT(*) FROM `logs`             WHERE user_id IS NULL
UNION ALL SELECT 'rep_assign_shops.rep_id_int',  COUNT(*) FROM `rep_assign_shops` WHERE rep_id_int IS NULL
UNION ALL SELECT 'rep_assign_shops.shop_id_int', COUNT(*) FROM `rep_assign_shops` WHERE shop_id_int IS NULL
ORDER BY col;
