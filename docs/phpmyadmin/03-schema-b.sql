-- ============================================================================
-- STEP 3 of 6 - schema changes, part B (the type conversions + the rest)
-- phpMyAdmin -> SQL tab -> paste all of this -> Go
--
-- !! ONLY run this once step 2 came back with three EMPTY result sets. !!
-- Section 13 rewrites products/carts price+qty values in place and cannot
-- be undone without your backup.
-- Next: 04-check.sql
-- ============================================================================

-- 13. money / quantity columns -> numeric  (2026_10_09_160800 + 2026_10_27_234531)
--     !! RUN 02-validate.sql FIRST - all three result sets must be empty !!
--     Any non-numeric value left in these columns silently becomes 0 here.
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

