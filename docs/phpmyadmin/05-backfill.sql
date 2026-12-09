-- ============================================================================
-- STEP 5 of 6 - the backfill: fill the new id columns from the old string
-- columns. phpMyAdmin -> SQL tab -> paste all of this -> Go
--
-- Nothing here deletes or changes any existing column - it only fills in
-- columns that are still NULL, so it is safe to run more than once.
-- Next: 06-verify.sql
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
