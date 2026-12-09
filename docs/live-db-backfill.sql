-- ============================================================================
-- Pure-SQL equivalent of php artisan phase1:validate-numeric-columns
-- and php artisan phase1:backfill.
--
-- Run AFTER docs/live-db-upgrade.sql sections 1-12 and 14-19.
-- IMPORTANT: run PART A before section 13 of that file (the DECIMAL
-- conversions) - if PART A returns any rows, fix that data first.
--
-- Every statement here is re-runnable: the UPDATEs only touch rows whose
-- new column is still NULL, exactly like the artisan command.
-- ============================================================================


-- ============================================================================
-- PART A - validation (= phase1:validate-numeric-columns)
-- Each query must return ZERO rows before you convert the columns to DECIMAL.
-- MariaDB note: these use a regex instead of PHP's is_numeric(), so a value
-- like '1e3' or ' 12 ' shows up here even though is_numeric() accepts it -
-- which is what you want, because the DECIMAL conversion mangles those too.
-- ============================================================================

SELECT 'products.unit_price' AS col, id, unit_price AS value
FROM `products`
WHERE unit_price IS NOT NULL
  AND unit_price NOT REGEXP '^-?[0-9]+(\\.[0-9]+)?$'
UNION ALL
SELECT 'products.mrp', id, mrp
FROM `products`
WHERE mrp IS NOT NULL
  AND mrp NOT REGEXP '^-?[0-9]+(\\.[0-9]+)?$'
UNION ALL
SELECT 'products.direct_sale_price', id, direct_sale_price
FROM `products`
WHERE direct_sale_price IS NOT NULL
  AND direct_sale_price NOT REGEXP '^-?[0-9]+(\\.[0-9]+)?$'
UNION ALL
SELECT 'carts.qty', id, qty
FROM `carts`
WHERE qty IS NOT NULL
  AND qty NOT REGEXP '^-?[0-9]+(\\.[0-9]+)?$'
UNION ALL
SELECT 'carts.price', id, price
FROM `carts`
WHERE price IS NOT NULL
  AND price NOT REGEXP '^-?[0-9]+(\\.[0-9]+)?$'
ORDER BY col, id;

-- carts.qty becomes UNSIGNED, so negatives are a problem too:
SELECT id, qty FROM `carts` WHERE qty REGEXP '^-' ORDER BY id;

-- Values that will be silently rounded by DECIMAL(10,2) (more than 2 decimals),
-- or that are too big for DECIMAL(10,2) (max 99,999,999.99):
SELECT 'products.unit_price' AS col, id, unit_price AS value FROM `products`
  WHERE unit_price REGEXP '^-?[0-9]+\\.[0-9]{3,}$' OR CAST(unit_price AS DECIMAL(20,4)) > 99999999.99
UNION ALL
SELECT 'products.mrp', id, mrp FROM `products`
  WHERE mrp REGEXP '^-?[0-9]+\\.[0-9]{3,}$' OR CAST(mrp AS DECIMAL(20,4)) > 99999999.99
UNION ALL
SELECT 'products.direct_sale_price', id, direct_sale_price FROM `products`
  WHERE direct_sale_price REGEXP '^-?[0-9]+\\.[0-9]{3,}$' OR CAST(direct_sale_price AS DECIMAL(20,4)) > 99999999.99
UNION ALL
SELECT 'carts.price', id, price FROM `carts`
  WHERE price REGEXP '^-?[0-9]+\\.[0-9]{3,}$' OR CAST(price AS DECIMAL(20,4)) > 99999999.99
ORDER BY col, id;


-- ============================================================================
-- PART B - "what will not resolve" reports (= the artisan command's warnings)
-- Run these BEFORE the UPDATEs in PART C. Zero rows everywhere = clean.
-- ============================================================================

-- B1. users.role values with no matching roles.slug
SELECT u.id, u.email, u.role
FROM `users` u
LEFT JOIN `roles` r ON r.slug = u.role
WHERE u.role_id IS NULL AND r.id IS NULL
ORDER BY u.id;

-- B2. orders.shop branch codes matching no shop
SELECT o.id, o.unique_id, o.shop
FROM `orders` o
LEFT JOIN `shops` s ON s.branch_code = o.shop
WHERE o.shop_id IS NULL AND s.id IS NULL
ORDER BY o.id;

-- B2b. branch_code duplicated across shops -> the join below would be
--      ambiguous; the artisan version silently picks one. Fix these first.
SELECT branch_code, COUNT(*) AS shops
FROM `shops` GROUP BY branch_code HAVING COUNT(*) > 1
ORDER BY branch_code;

-- B3. shops.morning_route / evening_route / beverage_route matching no route
SELECT s.id, s.name, 'morning_route' AS col, s.morning_route AS value
FROM `shops` s LEFT JOIN `routes` r ON r.name = s.morning_route
WHERE s.morning_route_id IS NULL AND r.id IS NULL
UNION ALL
SELECT s.id, s.name, 'evening_route', s.evening_route
FROM `shops` s LEFT JOIN `routes` r ON r.name = s.evening_route
WHERE s.evening_route_id IS NULL AND r.id IS NULL
UNION ALL
SELECT s.id, s.name, 'beverage_route', s.beverage_route
FROM `shops` s LEFT JOIN `routes` r ON r.name = s.beverage_route
WHERE s.beverage_route_id IS NULL AND s.beverage_route IS NOT NULL AND r.id IS NULL
ORDER BY id, col;

-- B3b. duplicated routes.name -> ambiguous join
SELECT name, COUNT(*) AS routes FROM `routes` GROUP BY name HAVING COUNT(*) > 1
ORDER BY name;

-- B4. logs.user names that match no user, or more than one (ambiguous).
--     Ambiguous ones are deliberately LEFT UNRESOLVED by the UPDATE in C4.
SELECT l.`user`,
       COUNT(DISTINCT l.id) AS log_rows,
       (SELECT COUNT(*) FROM `users` u WHERE u.name = l.`user`) AS matching_users
FROM `logs` l
WHERE l.user_id IS NULL
GROUP BY l.`user`
HAVING matching_users <> 1
ORDER BY l.`user`;

-- B5. rep_assign_shops string ids that are not a real reps.id / shops.id
SELECT ras.id, 'rep_id' AS col, ras.rep_id AS value
FROM `rep_assign_shops` ras
WHERE ras.rep_id_int IS NULL
  AND (ras.rep_id NOT REGEXP '^[0-9]+$'
       OR NOT EXISTS (SELECT 1 FROM `reps` r WHERE r.id = ras.rep_id))
UNION ALL
SELECT ras.id, 'shop_id', ras.shop_id
FROM `rep_assign_shops` ras
WHERE ras.shop_id_int IS NULL
  AND (ras.shop_id NOT REGEXP '^[0-9]+$'
       OR NOT EXISTS (SELECT 1 FROM `shops` s WHERE s.id = ras.shop_id))
ORDER BY id, col;


-- ============================================================================
-- PART C - the backfill itself (= phase1:backfill)
-- Nothing here touches or deletes the old string columns.
-- ============================================================================

START TRANSACTION;

-- C1. users.role_id  <- roles.slug = users.role
UPDATE `users` u
JOIN `roles` r ON r.slug = u.role
SET u.role_id = r.id
WHERE u.role_id IS NULL;

-- C2. orders.shop_id  <- shops.branch_code = orders.shop
UPDATE `orders` o
JOIN `shops` s ON s.branch_code = o.shop
SET o.shop_id = s.id
WHERE o.shop_id IS NULL;

-- C3. shops.morning_route_id / evening_route_id  <- routes.name
UPDATE `shops` s
JOIN `routes` r ON r.name = s.morning_route
SET s.morning_route_id = r.id
WHERE s.morning_route_id IS NULL;

UPDATE `shops` s
JOIN `routes` r ON r.name = s.evening_route
SET s.evening_route_id = r.id
WHERE s.evening_route_id IS NULL;

-- C3b. BONUS - the artisan command does NOT do this one (beverage_route was
--      added later). Only useful if shops.beverage_route already holds
--      route names; on a fresh upgrade it is NULL everywhere, so this is a
--      no-op and beverage routes get assigned from the Order Admin screen.
UPDATE `shops` s
JOIN `routes` r ON r.name = s.beverage_route
SET s.beverage_route_id = r.id
WHERE s.beverage_route_id IS NULL AND s.beverage_route IS NOT NULL;

-- C4. logs.user_id  <- users.name = logs.user, ONLY where the name matches
--     exactly one user. Ambiguous names stay NULL (same as artisan).
UPDATE `logs` l
JOIN `users` u ON u.name = l.`user`
SET l.user_id = u.id
WHERE l.user_id IS NULL
  AND (SELECT COUNT(*) FROM `users` u2 WHERE u2.name = l.`user`) = 1;

-- C5. rep_assign_shops.rep_id_int / shop_id_int  <- the numeric string ids
UPDATE `rep_assign_shops` ras
JOIN `reps` r ON r.id = ras.rep_id
SET ras.rep_id_int = r.id
WHERE ras.rep_id_int IS NULL AND ras.rep_id REGEXP '^[0-9]+$';

UPDATE `rep_assign_shops` ras
JOIN `shops` s ON s.id = ras.shop_id
SET ras.shop_id_int = s.id
WHERE ras.shop_id_int IS NULL AND ras.shop_id REGEXP '^[0-9]+$';

-- C6. carts.remark  <- carts.remarke
UPDATE `carts`
SET remark = remarke
WHERE remark IS NULL AND remarke IS NOT NULL;

COMMIT;


-- ============================================================================
-- PART D - verify. Re-run every query in PART B: anything still listed is a
-- row the backfill could not resolve, which is fine as long as you know why
-- (the new FK columns are all nullable and the app still reads the old string
-- columns). A quick count of what is left:
-- ============================================================================

SELECT 'users.role_id'                 AS col, COUNT(*) AS still_null FROM `users`            WHERE role_id IS NULL
UNION ALL SELECT 'orders.shop_id',               COUNT(*) FROM `orders`           WHERE shop_id IS NULL
UNION ALL SELECT 'shops.morning_route_id',       COUNT(*) FROM `shops`            WHERE morning_route_id IS NULL
UNION ALL SELECT 'shops.evening_route_id',       COUNT(*) FROM `shops`            WHERE evening_route_id IS NULL
UNION ALL SELECT 'logs.user_id',                 COUNT(*) FROM `logs`             WHERE user_id IS NULL
UNION ALL SELECT 'rep_assign_shops.rep_id_int',  COUNT(*) FROM `rep_assign_shops` WHERE rep_id_int IS NULL
UNION ALL SELECT 'rep_assign_shops.shop_id_int', COUNT(*) FROM `rep_assign_shops` WHERE shop_id_int IS NULL
ORDER BY col;
