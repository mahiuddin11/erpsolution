<!-- 1. php artisan migrate -->
<!-- 2. php artisan voucher-date:fix -->
<!-- 3.php artisan voucher-date:fix --fix -->
<!-- 4. retainearning currection and blance trial blanc, blance sheet  -->
<!--5. Purchase return parant id 20 theke 22 e nite hobe  -->
<!--6. Purchase PV00019 e je product purchase dekhano hoyeche seta kono product talikai nai . possible eta child product e thakai priviuse ei issue ta create hoyeche bole mone hoche  -->
<!--7. PV01130 ei purchase e warehosue id select kora hoi ni  -->

<!--8. stock entry currection er jonno quarry 1 bar run korte hobe  -->
INSERT INTO stocks
  (date, invoice_no, general_id, project_id, branch_id, warehouse_id,
   backup_branch_id, product_id, quantity, unit_price, total_price,
   status, created_by, created_at, updated_at)
VALUES
  ('2024-07-01', 'OS00008', 0, NULL, 2, 6, 6, 1648, 9450, 236.90,
   2238705.00, 'Opening', 1, NOW(), NOW());


   <!-- 9. stock dublicate opeing entry currection  -->
    -- 3512: একটা entry (detail 90, OS00018)
INSERT INTO stocks
  (date, invoice_no, general_id, project_id, branch_id, warehouse_id,
   backup_branch_id, product_id, quantity, unit_price, total_price,
   status, created_by, created_at, updated_at)
SELECT '2024-07-01', 'OS00018', 0, NULL, 2, 6, 6, 3512, 625,
       650.00, 406250.00, 'Opening', 1, NOW(), NOW()
WHERE NOT EXISTS (
  SELECT 1 FROM stocks
  WHERE product_id = 3512 AND status = 'Opening' AND deleted_at IS NULL
);

-- 1647: শুধু OS00013-এর entry
INSERT INTO stocks
  (date, invoice_no, general_id, project_id, branch_id, warehouse_id,
   backup_branch_id, product_id, quantity, unit_price, total_price,
   status, created_by, created_at, updated_at)
SELECT '2024-07-01', 'OS00013', 0, NULL, 2, 6, 6, 1647, 9850,
       165.28, 1628008.00, 'Opening', 1, NOW(), NOW()
WHERE NOT EXISTS (
  SELECT 1 FROM stocks
  WHERE product_id = 1647 AND status = 'Opening' AND deleted_at IS NULL
);

-- 1539: দুটোই বসবে (OS00003)
INSERT INTO stocks
  (date, invoice_no, general_id, project_id, branch_id, warehouse_id,
   backup_branch_id, product_id, quantity, unit_price, total_price,
   status, created_by, created_at, updated_at)
SELECT '2024-07-01', 'OS00003', 0, NULL, 2, 6, 6, 1539, 23000,
       39.33, 904590.00, 'Opening', 1, NOW(), NOW()
WHERE NOT EXISTS (
  SELECT 1 FROM stocks
  WHERE product_id = 1539 AND status = 'Opening'
    AND invoice_no = 'OS00003' AND deleted_at IS NULL
);

-- 1539: দুটোই বসবে (OS00002)
INSERT INTO stocks
  (date, invoice_no, general_id, project_id, branch_id, warehouse_id,
   backup_branch_id, product_id, quantity, unit_price, total_price,
   status, created_by, created_at, updated_at)
SELECT '2024-07-01', 'OS00002', 0, NULL, 2, 6, 6, 1539, 33350,
       39.33, 1311655.50, 'Opening', 1, NOW(), NOW()
WHERE NOT EXISTS (
  SELECT 1 FROM stocks
  WHERE product_id = 1539 AND status = 'Opening'
    AND invoice_no = 'OS00002' AND deleted_at IS NULL
);

-- 1513: তিনটেই বসবে (OS00020, warehouse 5)
INSERT INTO stocks
  (date, invoice_no, general_id, project_id, branch_id, warehouse_id,
   backup_branch_id, product_id, quantity, unit_price, total_price,
   status, created_by, created_at, updated_at)
SELECT '2024-07-01', 'OS00020', 0, NULL, 2, 5, 5, 1513, 15000,
       35.00, 525000.00, 'Opening', 1, NOW(), NOW()
WHERE NOT EXISTS (
  SELECT 1 FROM stocks
  WHERE product_id = 1513 AND status = 'Opening'
    AND invoice_no = 'OS00020' AND deleted_at IS NULL
);

-- 1513: তিনটেই বসবে (OS00022, warehouse 5)
INSERT INTO stocks
  (date, invoice_no, general_id, project_id, branch_id, warehouse_id,
   backup_branch_id, product_id, quantity, unit_price, total_price,
   status, created_by, created_at, updated_at)
SELECT '2024-07-01', 'OS00022', 0, NULL, 2, 5, 5, 1513, 21325,
       35.00, 746375.00, 'Opening', 1, NOW(), NOW()
WHERE NOT EXISTS (
  SELECT 1 FROM stocks
  WHERE product_id = 1513 AND status = 'Opening'
    AND invoice_no = 'OS00022' AND deleted_at IS NULL
);

-- 1513: তিনটেই বসবে (OS00023, warehouse 5)
INSERT INTO stocks
  (date, invoice_no, general_id, project_id, branch_id, warehouse_id,
   backup_branch_id, product_id, quantity, unit_price, total_price,
   status, created_by, created_at, updated_at)
SELECT '2025-05-13', 'OS00023', 0, NULL, 2, 5, 5, 1513, 1000,
       35.00, 35000.00, 'Opening', 1, NOW(), NOW()
WHERE NOT EXISTS (
  SELECT 1 FROM stocks
  WHERE product_id = 1513 AND status = 'Opening'
    AND invoice_no = 'OS00023' AND deleted_at IS NULL
);

-- 3512: summary থেকে duplicate-এর 625 কমানো (1,828 -> 1,203)
UPDATE stock_summaries
SET quantity = 1203, updated_at = NOW()
WHERE id = 1494 AND product_id = 3512 AND quantity = 1828;


<!-- check data  -->
 SELECT id, invoice_no, product_id, quantity, unit_price, total_price
FROM stocks
WHERE product_id IN (3512, 1647, 1539, 1513)
  AND status = 'Opening' AND deleted_at IS NULL
ORDER BY product_id, id;

SELECT id, product_id, quantity FROM stock_summaries WHERE id = 1494;


SELECT id, product_opening_stock_id, product_id, quantity, unit_price, created_at, deleted_at
FROM product_opening_stock_details
WHERE product_id = 3512
ORDER BY id;


UPDATE product_opening_stock_details
SET deleted_at = NOW(), updated_at = NOW()
WHERE id = 91 AND product_id = 3512 AND quantity = 625
  AND deleted_at IS NULL;


 <!-- 10. orphane data check and fix  -->
  -- 1. Orphan Purchase entry (2559)
SELECT s.id, s.date, s.product_id, s.quantity, s.total_price, s.general_id
FROM stocks s
LEFT JOIN purchases_details pd
  ON pd.purchases_id = s.general_id AND pd.product_id = s.product_id
WHERE s.status = 'Purchase' AND s.deleted_at IS NULL AND pd.id IS NULL;

-- 2. Orphan transfer detail (header নেই)
SELECT ptd.id, ptd.project_transfer_id, ptd.product_id, ptd.qty
FROM project_transfer_details ptd
LEFT JOIN project_transfers pt ON pt.id = ptd.project_transfer_id
WHERE pt.id IS NULL;

-- 3. ভুল তারিখের entry (2400 সাল)
SELECT id, date, product_id, quantity, status
FROM stocks
WHERE deleted_at IS NULL AND (YEAR(date) > 2030 OR YEAR(date) < 2020);


<!-- orphane data fix  -->
UPDATE project_transfer_details
SET status = 'Cancel', updated_at = NOW()
WHERE id IN (1, 3) AND product_id = 1646 AND status = 'Accepted';


-- 1648 transfer entry-র তারিখ ঠিক করা (2400 -> 2025)
UPDATE stocks SET date = '2025-08-10', updated_at = NOW()
WHERE id IN (4780, 4781) AND product_id = 1648 AND date = '2400-08-10';

-- 1645 orphan transfer entry soft-delete
UPDATE stocks SET deleted_at = NOW(), updated_at = NOW()
WHERE id IN (4782, 4783) AND product_id = 1645 AND deleted_at IS NULL;

<!-- সমসা 5: Summary -->
 SELECT id, product_id, quantity, type, branch_id, warehouse_id, purchasetype
FROM stock_summaries
WHERE product_id IN (1648, 1646, 1772, 4805, 1612, 3512)
ORDER BY product_id, type;

SELECT s.product_id,
  SUM(CASE
    WHEN s.status IN ('Opening','Purchase','Manual Purchase','Production','Transfer In','Return','Sale Return','Gain','Project to Branch')
      THEN s.quantity
    WHEN s.status IN ('Sale','Production Sale','Production Out','Damage','Lost','Transfer Out','Project Out','Project Use','Purchase Return','Branch to Project','Project To Project Out','Project Transfer Out')
      THEN -s.quantity
    ELSE 0 END) AS movement
FROM stocks s
WHERE s.deleted_at IS NULL
  AND (s.project_id IS NULL OR s.project_id = 0)
  AND s.date <= '2026-12-31'
  AND s.product_id IN (1648, 1646, 1772, 4805, 1612, 3512)
GROUP BY s.product_id
ORDER BY s.product_id;

SELECT COUNT(*) AS mismatch_products FROM (
  SELECT s.product_id,
    SUM(CASE
      WHEN s.status IN ('Opening','Purchase','Manual Purchase','Production','Transfer In','Return','Sale Return','Gain','Project to Branch')
        THEN s.quantity
      WHEN s.status IN ('Sale','Production Sale','Production Out','Damage','Lost','Transfer Out','Project Out','Project Use','Purchase Return','Branch to Project','Project To Project Out','Project Transfer Out')
        THEN -s.quantity
      ELSE 0 END) AS movement,
    COALESCE((SELECT SUM(quantity) FROM stock_summaries
              WHERE product_id = s.product_id AND type = 'Branch'), 0) AS branch_summary
  FROM stocks s
  WHERE s.deleted_at IS NULL
    AND (s.project_id IS NULL OR s.project_id = 0)
    AND s.date <= '2026-12-31'
  GROUP BY s.product_id
) t
WHERE t.movement <> t.branch_summary;

<!-- update  stock summary issue fix  -->
 -- 1772: summary 25 -> 75
UPDATE stock_summaries SET quantity = 75, updated_at = NOW()
WHERE id = 657 AND product_id = 1772 AND quantity = 25;

-- 4805: summary 50 -> 27 (Damage 23 বাদ)
UPDATE stock_summaries SET quantity = 27, updated_at = NOW()
WHERE id = 3910 AND product_id = 4805 AND quantity = 50;

-- 1612: summary 1 -> 0
UPDATE stock_summaries SET quantity = 0, updated_at = NOW()
WHERE id = 29 AND product_id = 1612 AND quantity = 1;


<!-- সমসা 6: ভল — 2400-08-10 -->


SELECT id, date, product_id, quantity, status
FROM stocks
WHERE deleted_at IS NULL
  AND (YEAR(date) > 2030 OR YEAR(date) < 2020);

  SELECT id, date, product_id, quantity, status, deleted_at
FROM stocks
WHERE YEAR(date) > 2030 OR YEAR(date) < 2020;


SELECT id, invoice_no, order_date, status
FROM project_transfers
WHERE YEAR(order_date) > 2030 OR YEAR(order_date) < 2020;

SELECT id, invoice_no, order_date, status
FROM project_transfers
WHERE YEAR(order_date) > 2030 OR YEAR(order_date) < 2020;


SELECT id, invoice_no, order_date, status
FROM project_transfers
WHERE id = 8;

SELECT COUNT(*) AS cnt
FROM product_opening_stock_details
WHERE deleted_at IS NULL
  AND (YEAR(date) > 2030 OR YEAR(date) < 2020);

SELECT COUNT(*) AS cnt
FROM account_transactions
WHERE YEAR(voucher_date) > 2030 OR YEAR(voucher_date) < 2020;



<!-- promlem 7 sodo product stock out ache but purchase ba opeing ba adjuestment nai   -->

-- 1. দুই product-এর entry যোগফল
SELECT product_id, status, COUNT(*) AS entry_count, SUM(quantity) AS total_qty, SUM(total_price) AS total_value
FROM stocks
WHERE product_id IN (2716, 2972) AND deleted_at IS NULL
GROUP BY product_id, status
ORDER BY product_id, status;

-- 2. দুই product-এর summary
SELECT id, product_id, quantity, type, branch_id, warehouse_id, purchasetype
FROM stock_summaries
WHERE product_id IN (2716, 2972)
ORDER BY product_id, type;

-- 3. Gain entry আগেই আছে কিনা (0 row আসার কথা)
SELECT id, date, product_id, quantity, unit_price, status
FROM stocks
WHERE product_id IN (2716, 2972) AND status = 'Gain' AND deleted_at IS NULL;

<!-- Fix  -->
 -- 2972: Gain +2 @ 27,500
INSERT INTO stocks (date, general_id, branch_id, warehouse_id, backup_branch_id, product_id, unit_price, total_price, quantity, status, invoice_no, created_at, updated_at)
SELECT '2026-04-28', 0, 2, 6, 2, 2972, 27500, 55000, 2, 'Gain', 'GAIN-2972', NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM stocks WHERE product_id = 2972 AND status = 'Gain' AND deleted_at IS NULL);

-- 2716: Gain +4,970 @ 19.32
INSERT INTO stocks (date, general_id, branch_id, warehouse_id, backup_branch_id, product_id, unit_price, total_price, quantity, status, invoice_no, created_at, updated_at)
SELECT '2024-07-01', 0, 2, 6, 2, 2716, 19.32, 96020.40, 4970, 'Gain', 'GAIN-2716', NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM stocks WHERE product_id = 2716 AND status = 'Gain' AND deleted_at IS NULL);

SELECT id, date, invoice_no, product_id, quantity, unit_price, total_price, status
FROM stocks
WHERE product_id IN (2716, 2972) AND status = 'Gain' AND deleted_at IS NULL;


<!-- 8: GRN entry project_id  -->
 -- 1. GRN-এর 2টা entry
SELECT id, date, invoice_no, product_id, quantity, status, project_id, general_id
FROM stocks
WHERE id IN (7276, 7278);

-- 2. Project Out কিন্তু project_id নেই — মোট কয়টা
SELECT COUNT(*) AS cnt, COALESCE(SUM(quantity),0) AS total_qty
FROM stocks
WHERE status = 'Project Out'
  AND (project_id IS NULL OR project_id = 0)
  AND deleted_at IS NULL;

-- 3. GRN00861-এর project কোনটা (Project In entry থেকে)
SELECT id, date, invoice_no, product_id, quantity, status, project_id, general_id
FROM stocks
WHERE invoice_no = 'GRN00861' AND deleted_at IS NULL
ORDER BY id;

<!-- fix  -->
 UPDATE stocks SET project_id = 6, updated_at = NOW()
WHERE id IN (7276, 7278)
  AND status = 'Project Out'
  AND (project_id IS NULL OR project_id = 0)
  AND deleted_at IS NULL;


  