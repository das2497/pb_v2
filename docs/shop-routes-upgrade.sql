-- ============================================================================
-- shop_routes: one route per shop per order time
-- (same as migration 2026_12_10_000000_create_shop_routes_table)
-- ----------------------------------------------------------------------------
-- PREFERRED PATH: `php artisan migrate` on the live server. Use this file
-- only to apply the change by hand in phpMyAdmin.
--
-- TAKE A BACKUP OF `shops` FIRST: step 3 rewrites shops.order_time.
--
-- Run the steps in order. Step 0 only reads.
-- ============================================================================


-- 0. PRE-CHECKS (read only) ---------------------------------------------------

-- 0a. Shop routes whose name does not match exactly one route of that time.
--     These shops get no shop_routes row for that time. Fix them (pick the
--     right route on the shop form, or correct the name) before step 2.
--     Expected: no rows.
SELECT 'Morning' AS order_time, s.branch_code, s.name, s.morning_route AS route_name
FROM shops s
WHERE COALESCE(TRIM(s.morning_route), '') NOT IN ('', 'none')
  AND (SELECT COUNT(*) FROM routes r WHERE r.name = s.morning_route AND r.time = 'Morning') <> 1
UNION ALL
SELECT 'Evening', s.branch_code, s.name, s.evening_route
FROM shops s
WHERE COALESCE(TRIM(s.evening_route), '') NOT IN ('', 'none')
  AND (SELECT COUNT(*) FROM routes r WHERE r.name = s.evening_route AND r.time = 'Evening') <> 1
UNION ALL
SELECT 'Beverage', s.branch_code, s.name, s.beverage_route
FROM shops s
WHERE COALESCE(TRIM(s.beverage_route), '') NOT IN ('', 'none')
  AND (SELECT COUNT(*) FROM routes r WHERE r.name = s.beverage_route AND r.time = 'Beverage') <> 1;

-- 0b. Shops whose routes give them an order time their order_time does
--     not have today (the six shops fixed on 2026-12-10).
--     Expected: no rows.
SELECT s.branch_code, s.name, s.order_time, s.morning_route, s.evening_route, s.beverage_route
FROM shops s
WHERE (COALESCE(TRIM(s.morning_route), '') NOT IN ('', 'none') AND s.order_time NOT IN ('', 'All', 'Both', 'Morning'))
   OR (COALESCE(TRIM(s.evening_route), '') NOT IN ('', 'none') AND s.order_time NOT IN ('', 'All', 'Both', 'Evening'))
   OR (COALESCE(TRIM(s.beverage_route), '') NOT IN ('', 'none') AND s.order_time NOT IN ('', 'All', 'Both', 'Beverage'));


-- 1. TABLE ---------------------------------------------------------------------
CREATE TABLE `shop_routes` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `shop_id` BIGINT(20) UNSIGNED NOT NULL,
  `order_time_id` BIGINT(20) UNSIGNED NOT NULL,
  `route_id` BIGINT(20) UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `shop_routes_shop_id_order_time_id_unique` (`shop_id`, `order_time_id`),
  KEY `shop_routes_order_time_id_foreign` (`order_time_id`),
  KEY `shop_routes_route_id_foreign` (`route_id`),
  CONSTRAINT `shop_routes_shop_id_foreign` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE,
  CONSTRAINT `shop_routes_order_time_id_foreign` FOREIGN KEY (`order_time_id`) REFERENCES `order_times` (`id`) ON DELETE CASCADE,
  CONSTRAINT `shop_routes_route_id_foreign` FOREIGN KEY (`route_id`) REFERENCES `routes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 2. BACKFILL from the legacy route columns -------------------------------------
INSERT INTO shop_routes (shop_id, order_time_id, route_id, created_at, updated_at)
SELECT s.id, ot.id, r.id, NOW(), NOW()
FROM shops s
JOIN order_times ot ON ot.name = 'Morning'
JOIN routes r ON r.name = s.morning_route AND r.time = ot.name;

INSERT INTO shop_routes (shop_id, order_time_id, route_id, created_at, updated_at)
SELECT s.id, ot.id, r.id, NOW(), NOW()
FROM shops s
JOIN order_times ot ON ot.name = 'Evening'
JOIN routes r ON r.name = s.evening_route AND r.time = ot.name;

INSERT INTO shop_routes (shop_id, order_time_id, route_id, created_at, updated_at)
SELECT s.id, ot.id, r.id, NOW(), NOW()
FROM shops s
JOIN order_times ot ON ot.name = 'Beverage'
JOIN routes r ON r.name = s.beverage_route AND r.time = ot.name;


-- 3. shops.order_time = the order times the shop has a route for -----------------
--    Shops with no shop_routes row keep their order_time unchanged.
UPDATE shops s
JOIN (
  SELECT sr.shop_id, GROUP_CONCAT(ot.name ORDER BY ot.id SEPARATOR ',') AS times
  FROM shop_routes sr
  JOIN order_times ot ON ot.id = sr.order_time_id
  GROUP BY sr.shop_id
) t ON t.shop_id = s.id
SET s.order_time = t.times;


-- 4. Record the migration as applied, so `php artisan migrate` skips it ----------
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_10_000000_create_shop_routes_table', COALESCE(MAX(batch), 0) + 1 FROM `migrations`;


-- 5. CHECK -----------------------------------------------------------------------
-- Every shop's order times now. Shops still on 'All' had no route that
-- matched in step 2 (see 0a).
SELECT order_time, COUNT(*) AS shops FROM shops GROUP BY order_time;
