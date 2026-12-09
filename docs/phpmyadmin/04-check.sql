-- ============================================================================
-- STEP 4 of 6 - "what will not resolve" report (read-only, changes nothing)
-- phpMyAdmin -> SQL tab -> paste -> Go
--
-- 7 result sets. Empty everywhere = perfectly clean data.
-- Rows here are NOT errors: the new FK columns are all nullable and the app
-- still reads the old string columns, so the site works either way. But the
-- two "duplicate" checks (B2b, B3b) are worth fixing before step 5, because
-- a duplicated shops.branch_code / routes.name makes the backfill pick one
-- of them arbitrarily.
-- Next: 05-backfill.sql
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


