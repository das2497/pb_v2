-- ============================================================================
-- STEP 2 of 6 - data validation BEFORE the money/qty columns are converted
-- phpMyAdmin -> SQL tab -> paste -> Go. This only READS, it changes nothing.
--
-- You get 3 result sets. ALL THREE MUST BE EMPTY ("MySQL returned an empty
-- result set") before you run step 3.
--   If a row shows up: open that table in phpMyAdmin, find that `id`, and fix
--   the value (empty string, "-", "n/a", letters, a 3rd decimal place, or a
--   number bigger than 99,999,999.99). Then run this file again.
-- Next: 03-schema-b.sql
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


