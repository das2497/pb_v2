-- ============================================================================
-- STEP 7 of 6 - OPTIONAL. Nothing in the app breaks today without this.
-- phpMyAdmin -> SQL tab -> paste -> Go
--
-- After steps 1-6, the live schema was diffed against a database built by
-- running `php artisan migrate` from scratch. Everything the 2026 migrations
-- add matched exactly. These 5 columns were the only leftovers, and they were
-- ALREADY different before this upgrade - they are older hand-edits on the
-- live server that never matched the migration files:
--
--   live now                              migrations declare
--   ------------------------------------  ------------------
--   shops.sinhala_name        varchar(50)   varchar(255)
--   product_categories.main_category v(50)  varchar(255)
--   reps.access               varchar(20)   varchar(255)
--   routes.time               varchar(50)   varchar(255)
--   users.email               NOT NULL      NULL allowed
--
-- Why you may want to run it anyway:
--   * shops.sinhala_name varchar(50) is the one that can actually bite - a
--     Sinhala shop name longer than 50 characters is rejected/truncated on
--     save, even though the form accepts up to 255.
--   * The other three are comfortably long enough for the values in use
--     ('Beverage', 'full', category names), so widening them is just
--     housekeeping.
--   * users.email: the app requires an email on every single form today, so
--     NOT NULL changes nothing in practice. Laravel's own migration declares
--     it nullable, so a future `php artisan migrate:fresh` on a staging copy
--     would differ from live until this runs.
--
-- All of these are WIDENING changes: no existing value can be lost.
-- ============================================================================

ALTER TABLE `shops`
  MODIFY `sinhala_name` VARCHAR(255) NOT NULL;

ALTER TABLE `product_categories`
  MODIFY `main_category` VARCHAR(255) NOT NULL;

ALTER TABLE `reps`
  MODIFY `access` VARCHAR(255) NOT NULL;

ALTER TABLE `routes`
  MODIFY `time` VARCHAR(255) NOT NULL;

ALTER TABLE `users`
  MODIFY `email` VARCHAR(255) NULL DEFAULT NULL;

-- Not included on purpose: `logs` and `shops` have their PRIMARY KEY stored
-- as "PRIMARY KEY (`id`) USING BTREE" on live vs plain "PRIMARY KEY (`id`)"
-- from the migrations. InnoDB only has BTREE indexes, so the two are the
-- same thing written two ways - there is nothing to fix.
