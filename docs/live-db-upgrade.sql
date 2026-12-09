-- ============================================================================
-- peoplesb_bestaddl_pb : live DB (base + 2024 migrations)  ->  pb_new (current)
-- ----------------------------------------------------------------------------
-- The uploaded dump matches exactly the schema produced by the base +
-- 2024_* migrations. Everything below is what the 2026_* migrations add.
--
-- PREFERRED PATH: just run `php artisan migrate` on the live DB (see
-- docs/live-db-upgrade.md). Use this file only if you must apply the
-- changes by hand in phpMyAdmin - and if you do, insert the matching rows
-- into `migrations` at the end (the last statement here does that) so a
-- later `php artisan migrate` does not try to re-apply them.
--
-- TAKE A BACKUP FIRST.
-- Before the money/qty conversions (section 9), run:
--     php artisan phase1:validate-numeric-columns
-- ============================================================================

START TRANSACTION;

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

-- 13. money / quantity columns -> numeric  (2026_10_09_160800 + 2026_10_27_234531)
--     !! RUN `php artisan phase1:validate-numeric-columns` FIRST !!
--     Any non-numeric value in these columns becomes 0 / errors here.
ALTER TABLE `products`
  MODIFY `unit_price`        DECIMAL(10,2) NOT NULL,
  MODIFY `mrp`               DECIMAL(10,2) NOT NULL,
  MODIFY `direct_sale_price` DECIMAL(10,2) NOT NULL;

ALTER TABLE `carts`
  MODIFY `qty`   DECIMAL(10,2) UNSIGNED NOT NULL,
  MODIFY `price` DECIMAL(10,2) NOT NULL;

-- 14. join-column indexes  (2026_10_10_101026)
ALTER TABLE `shops`            ADD KEY `shops_branch_code_index`    (`branch_code`);
ALTER TABLE `products`         ADD KEY `products_item_number_index` (`item_number`);
ALTER TABLE `rep_assign_shops`
  ADD KEY `rep_assign_shops_rep_id_index`  (`rep_id`),
  ADD KEY `rep_assign_shops_shop_id_index` (`shop_id`);

-- 15. orders.order_date  (2026_10_28_000000)
ALTER TABLE `orders`
  ADD `order_date` DATE NULL AFTER `default_period`;

-- 16. category indexes (shop dashboard widget: 27s -> fast)  (2026_10_29_234916)
ALTER TABLE `products`           ADD KEY `products_category_index`           (`category`);
ALTER TABLE `product_categories` ADD KEY `product_categories_category_index` (`category`);

-- 17. shops beverage route  (2026_11_16_000000)
ALTER TABLE `shops`
  ADD `beverage_route` VARCHAR(255) NULL AFTER `evening_route_id`,
  ADD `beverage_route_id` BIGINT(20) UNSIGNED NULL AFTER `beverage_route`,
  ADD KEY `shops_beverage_route_id_foreign` (`beverage_route_id`),
  ADD CONSTRAINT `shops_beverage_route_id_foreign` FOREIGN KEY (`beverage_route_id`)
      REFERENCES `routes` (`id`) ON DELETE SET NULL;

-- 18. settings key/value store (Google Sheets config from the admin panel)
--     (2026_11_16_120000)
CREATE TABLE `settings` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `key` VARCHAR(255) NOT NULL,
  `value` TEXT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. Record these migrations as applied, so `php artisan migrate` skips them.
--     Only needed if you ran the statements above by hand.
INSERT INTO `migrations` (`migration`, `batch`) VALUES
  ('2026_10_09_000000_add_order_time_to_products_table',                                    99),
  ('2026_10_09_000100_create_order_times_table',                                            99),
  ('2026_10_09_000200_add_default_period_to_orders_table',                                   99),
  ('2026_10_09_000300_rename_both_to_all_in_products_order_time',                            99),
  ('2026_10_09_000400_rename_both_to_all_in_shops_order_time',                               99),
  ('2026_10_09_150839_make_email_verified_at_nullable_on_users_table',                       99),
  ('2026_10_09_160000_create_roles_table',                                                   99),
  ('2026_10_09_160100_add_role_id_to_users_table',                                           99),
  ('2026_10_09_160200_add_shop_id_to_orders_table',                                          99),
  ('2026_10_09_160300_add_route_ids_to_shops_table',                                         99),
  ('2026_10_09_160400_add_user_id_to_logs_table',                                            99),
  ('2026_10_09_160500_add_int_ids_to_rep_assign_shops_table',                                99),
  ('2026_10_09_160600_add_remark_to_carts_table',                                            99),
  ('2026_10_09_160700_add_indexes_to_orders_and_carts_tables',                               99),
  ('2026_10_09_160800_convert_money_and_quantity_columns_to_numeric_types',                  99),
  ('2026_10_10_101026_add_indexes_for_branch_code_item_number_and_rep_assign_shops_joins',   99),
  ('2026_10_27_234531_change_carts_qty_to_decimal',                                          99),
  ('2026_10_28_000000_add_order_date_to_orders_table',                                       99),
  ('2026_10_29_234916_add_indexes_to_products_and_product_categories_category_columns',      99),
  ('2026_11_16_000000_add_beverage_route_to_shops_table',                                    99),
  ('2026_11_16_120000_create_settings_table',                                                99);

COMMIT;

-- ============================================================================
-- AFTER the schema is in place, backfill the new FK columns:
--     php artisan phase1:backfill
-- ...or, if you want to stay in pure SQL, run docs/live-db-backfill.sql,
-- which is the statement-for-statement equivalent (plus the validation
-- queries for section 13 above, which you should run BEFORE it).
-- (fills users.role_id, orders.shop_id, shops.morning_route_id /
--  evening_route_id, logs.user_id, rep_assign_shops.rep_id_int /
--  shop_id_int and carts.remark from the existing string columns)
--
-- NOT covered by that command: shops.beverage_route / beverage_route_id -
-- they were added after it, so beverage routes have to be assigned per shop
-- from the Order Admin shop screen.
-- ============================================================================
