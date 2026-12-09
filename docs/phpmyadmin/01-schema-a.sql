-- ============================================================================
-- STEP 1 of 6 - schema changes, part A (migrations 2026_10_09_* .. 160700)
-- phpMyAdmin -> your database -> SQL tab -> paste all of this -> Go
--
-- These are DDL statements: MySQL/MariaDB CANNOT roll them back, so make
-- sure you exported a backup first.
-- Expected result: a row of green "success" messages, no red errors.
-- Next: 02-validate.sql
-- ============================================================================

-- 1. products.order_time  (2026_10_09_000000 + 2026_10_09_000300)
ALTER TABLE `products`
  ADD `order_time` VARCHAR(255) NOT NULL DEFAULT 'All' AFTER `visibility`;

-- 2. order_times lookup table  (2026_10_09_000100)
CREATE TABLE `order_times` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_times_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `order_times` (`name`, `created_at`, `updated_at`) VALUES
  ('Morning', NOW(), NOW()),
  ('Evening', NOW(), NOW());
-- NOTE: the migration seeds only these two. The app also supports a
-- 'Beverage' period (routes.time = 'Beverage', shops.beverage_route).
-- If the live site uses it, also run:
--   INSERT INTO `order_times` (`name`,`created_at`,`updated_at`) VALUES ('Beverage', NOW(), NOW());

-- 3. orders.default_period  (2026_10_09_000200)
ALTER TABLE `orders`
  ADD `default_period` VARCHAR(255) NULL AFTER `default_name`;

-- 4. shops.order_time data fix: 'Both' -> 'All'  (2026_10_09_000400)
UPDATE `shops` SET `order_time` = 'All' WHERE `order_time` = 'Both';

-- 5. users.email_verified_at must be NULLABLE  (2026_10_09_150839)
--    Breeze sets it to NULL on every email change; NOT NULL breaks profile updates.
ALTER TABLE `users`
  MODIFY `email_verified_at` TIMESTAMP NULL DEFAULT NULL;

-- 6. roles lookup table + users.role_id  (2026_10_09_160000 / 160100)
CREATE TABLE `roles` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(255) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`slug`, `name`, `created_at`, `updated_at`) VALUES
  ('s_admin',     'Super Admin', NOW(), NOW()),
  ('o_admin',     'Order Admin', NOW(), NOW()),
  ('admin',       'Admin',       NOW(), NOW()),
  ('view',        'View',        NOW(), NOW()),
  ('sales_admin', 'Sales Admin', NOW(), NOW()),
  ('rep',         'Rep',         NOW(), NOW()),
  ('shop',        'Shop',        NOW(), NOW());

ALTER TABLE `users`
  ADD `role_id` BIGINT(20) UNSIGNED NULL AFTER `role`,
  ADD KEY `users_role_id_foreign` (`role_id`),
  ADD CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`)
      REFERENCES `roles` (`id`) ON DELETE SET NULL;

-- 7. orders.shop_id  (2026_10_09_160200)
ALTER TABLE `orders`
  ADD `shop_id` BIGINT(20) UNSIGNED NULL AFTER `shop`,
  ADD KEY `orders_shop_id_foreign` (`shop_id`),
  ADD CONSTRAINT `orders_shop_id_foreign` FOREIGN KEY (`shop_id`)
      REFERENCES `shops` (`id`) ON DELETE SET NULL;

-- 8. shops route FKs  (2026_10_09_160300)
ALTER TABLE `shops`
  ADD `morning_route_id` BIGINT(20) UNSIGNED NULL AFTER `morning_route`,
  ADD `evening_route_id` BIGINT(20) UNSIGNED NULL AFTER `evening_route`,
  ADD KEY `shops_morning_route_id_foreign` (`morning_route_id`),
  ADD KEY `shops_evening_route_id_foreign` (`evening_route_id`),
  ADD CONSTRAINT `shops_morning_route_id_foreign` FOREIGN KEY (`morning_route_id`)
      REFERENCES `routes` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `shops_evening_route_id_foreign` FOREIGN KEY (`evening_route_id`)
      REFERENCES `routes` (`id`) ON DELETE SET NULL;

-- 9. logs.user_id  (2026_10_09_160400)
ALTER TABLE `logs`
  ADD `user_id` BIGINT(20) UNSIGNED NULL AFTER `user`,
  ADD KEY `logs_user_id_foreign` (`user_id`),
  ADD CONSTRAINT `logs_user_id_foreign` FOREIGN KEY (`user_id`)
      REFERENCES `users` (`id`) ON DELETE SET NULL;

-- 10. rep_assign_shops typed staging columns  (2026_10_09_160500)
ALTER TABLE `rep_assign_shops`
  ADD `rep_id_int` BIGINT(20) UNSIGNED NULL AFTER `rep_id`,
  ADD `shop_id_int` BIGINT(20) UNSIGNED NULL AFTER `shop_id`,
  ADD KEY `rep_assign_shops_rep_id_int_foreign` (`rep_id_int`),
  ADD KEY `rep_assign_shops_shop_id_int_foreign` (`shop_id_int`),
  ADD CONSTRAINT `rep_assign_shops_rep_id_int_foreign` FOREIGN KEY (`rep_id_int`)
      REFERENCES `reps` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `rep_assign_shops_shop_id_int_foreign` FOREIGN KEY (`shop_id_int`)
      REFERENCES `shops` (`id`) ON DELETE CASCADE;

-- 11. carts.remark (correctly spelled twin of `remarke`)  (2026_10_09_160600)
ALTER TABLE `carts`
  ADD `remark` VARCHAR(255) NULL AFTER `remarke`;

-- 12. indexes on orders / carts  (2026_10_09_160700)
ALTER TABLE `orders`
  ADD KEY `orders_unique_id_index`   (`unique_id`),
  ADD KEY `orders_shop_index`        (`shop`),
  ADD KEY `orders_status_index`      (`status`),
  ADD KEY `orders_time_period_index` (`time_period`),
  ADD KEY `orders_created_at_index`  (`created_at`);

ALTER TABLE `carts`
  ADD KEY `carts_order_number_index`   (`order_number`),
  ADD KEY `carts_shop_bc_number_index` (`shop_bc_number`),
  ADD KEY `carts_item_number_index`    (`item_number`);
