<?php
/**
 * Product Stock Orphan Check
 *
 * ব্যবহার (যেকোনো folder থেকে):
 *   php product-stock-check.php 1648
 *
 * শুধু SELECT চালায়, কোনো data বদল করে না।
 * Database connection .env file থেকে নেয়।
 */

$pid = isset($argv[1]) ? (int) $argv[1] : 0;
if ($pid <= 0) {
    echo "ব্যবহার: php product-stock-check.php <product_id>\n";
    echo "উদাহরণ: php product-stock-check.php 1648\n";
    exit(1);
}

// ---------- .env পড়া ----------
// script যেখানেই থাকুক, উপরের folder গুলোতে .env খোঁজা হয়
$envFile = null;
$dir = __DIR__;
for ($i = 0; $i < 6; $i++) {
    if (file_exists($dir . '/.env')) {
        $envFile = $dir . '/.env';
        break;
    }
    $parent = dirname($dir);
    if ($parent === $dir) {
        break;
    }
    $dir = $parent;
}
$env = [];
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $env[trim($key)] = trim($value, " \t\"'");
    }
}

$host = $env['DB_HOST'] ?? '127.0.0.1';
$port = $env['DB_PORT'] ?? '3306';
$db   = $env['DB_DATABASE'] ?? '';
$user = $env['DB_USERNAME'] ?? 'root';
$pass = $env['DB_PASSWORD'] ?? '';

if ($db === '') {
    echo ".env-এ DB_DATABASE পাওয়া যায়নি। Script-টা project-এর ভেতরে যেকোনো folder-এ রেখে run করো।\n";
    exit(1);
}

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    echo "Database connection হয়নি: " . $e->getMessage() . "\n";
    exit(1);
}

function q(PDO $pdo, string $sql, array $params = []): array
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function one(PDO $pdo, string $sql, array $params = [])
{
    $rows = q($pdo, $sql, $params);
    return $rows[0] ?? [];
}

function fmt($n): string
{
    if ($n === null) {
        return '-';
    }
    return number_format((float) $n, 2);
}

function line(string $char = '-', int $len = 72): void
{
    echo str_repeat($char, $len) . "\n";
}

// ---------- Product তথ্য ----------
$product = one($pdo, "SELECT id, name FROM products WHERE id = ?", [$pid]);
echo "\n";
line('=');
echo "Product Stock Check\n";
echo "Product ID : {$pid}\n";
echo "Name       : " . ($product['name'] ?? '(products table-এ পাওয়া যায়নি)') . "\n";
echo "Database   : {$db}\n";
line('=');

// ---------- 1. সারাংশ ----------
echo "\n[1] কোন table-এ কত আছে\n";
line();

$summarySql = "
SELECT 'Opening (bill detail)' AS item, COUNT(*) AS rows_count, SUM(quantity) AS qty, SUM(total_price) AS value
FROM product_opening_stock_details WHERE product_id = ? AND deleted_at IS NULL
UNION ALL
SELECT 'Opening (stock entry)', COUNT(*), SUM(quantity), SUM(total_price)
FROM stocks WHERE product_id = ? AND status = 'Opening' AND deleted_at IS NULL
UNION ALL
SELECT 'Purchase (detail)', COUNT(*), SUM(quantity), SUM(total_price)
FROM purchases_details WHERE product_id = ? AND deleted_at IS NULL
UNION ALL
SELECT 'Purchase (stock entry)', COUNT(*), SUM(quantity), SUM(total_price)
FROM stocks WHERE product_id = ? AND status = 'Purchase' AND deleted_at IS NULL
UNION ALL
SELECT 'Sale (detail)', COUNT(*), SUM(qty), SUM(price)
FROM sales__details WHERE product_id = ?
UNION ALL
SELECT 'Sale (stock entry)', COUNT(*), SUM(quantity), SUM(total_price)
FROM stocks WHERE product_id = ? AND status = 'Sale' AND deleted_at IS NULL
UNION ALL
SELECT 'Project Transfer (detail)', COUNT(*), SUM(qty), NULL
FROM project_transfer_details WHERE product_id = ?
UNION ALL
SELECT 'Project Out (stock entry)', COUNT(*), SUM(quantity), NULL
FROM stocks WHERE product_id = ? AND status = 'Project Out' AND deleted_at IS NULL
UNION ALL
SELECT 'Project In (stock entry)', COUNT(*), SUM(quantity), NULL
FROM stocks WHERE product_id = ? AND status = 'Project In' AND deleted_at IS NULL
UNION ALL
SELECT 'Branch to Project', COUNT(*), SUM(quantity), NULL
FROM stocks WHERE product_id = ? AND status = 'Branch to Project' AND deleted_at IS NULL
UNION ALL
SELECT 'Project Transfer In', COUNT(*), SUM(quantity), NULL
FROM stocks WHERE product_id = ? AND status = 'Project Transfer In' AND deleted_at IS NULL
UNION ALL
SELECT 'Transfer In', COUNT(*), SUM(quantity), NULL
FROM stocks WHERE product_id = ? AND status = 'Transfer In' AND deleted_at IS NULL
UNION ALL
SELECT 'Transfer Out', COUNT(*), SUM(quantity), NULL
FROM stocks WHERE product_id = ? AND status = 'Transfer Out' AND deleted_at IS NULL
UNION ALL
SELECT 'Sale Return', COUNT(*), SUM(quantity), SUM(total_price)
FROM stocks WHERE product_id = ? AND status = 'Sale Return' AND deleted_at IS NULL
UNION ALL
SELECT 'Damage', COUNT(*), SUM(quantity), NULL
FROM stocks WHERE product_id = ? AND status = 'Damage' AND deleted_at IS NULL
UNION ALL
SELECT 'Gain', COUNT(*), SUM(quantity), NULL
FROM stocks WHERE product_id = ? AND status = 'Gain' AND deleted_at IS NULL
UNION ALL
SELECT 'Lost', COUNT(*), SUM(quantity), NULL
FROM stocks WHERE product_id = ? AND status = 'Lost' AND deleted_at IS NULL
UNION ALL
SELECT 'Stock Summary (Branch)', COUNT(*), SUM(quantity), NULL
FROM stock_summaries WHERE product_id = ? AND type = 'Branch'
UNION ALL
SELECT 'Stock Summary (Project)', COUNT(*), SUM(quantity), NULL
FROM stock_summaries WHERE product_id = ? AND type = 'Project'
";

printf("%-32s %10s %16s %18s\n", 'Item', 'Rows', 'Quantity', 'Value');
line();
foreach (q($pdo, $summarySql, array_fill(0, 19, $pid)) as $r) {
    printf("%-32s %10s %16s %18s\n", $r['item'], $r['rows_count'], fmt($r['qty']), fmt($r['value']));
}

// ---------- 2. Movement বনাম Summary ----------
echo "\n[2] Movement balance বনাম Summary\n";
line();

$movement = one($pdo, "
SELECT
  COALESCE(SUM(CASE WHEN status IN ('Opening','Purchase','Transfer In','Sale Return','Gain','Project to Branch')
                    THEN quantity ELSE 0 END),0) AS total_in,
  COALESCE(SUM(CASE WHEN status IN ('Sale','Damage','Lost','Transfer Out','Project Out','Branch to Project')
                    THEN quantity ELSE 0 END),0) AS total_out
FROM stocks
WHERE product_id = ? AND (project_id IS NULL OR project_id = 0) AND deleted_at IS NULL
", [$pid]);

$branchSummary = one($pdo,
    "SELECT COALESCE(SUM(quantity),0) AS qty FROM stock_summaries WHERE product_id = ? AND type = 'Branch'",
    [$pid])['qty'];
$projectSummary = one($pdo,
    "SELECT COALESCE(SUM(quantity),0) AS qty FROM stock_summaries WHERE product_id = ? AND type = 'Project'",
    [$pid])['qty'];

$totalIn  = (float) $movement['total_in'];
$totalOut = (float) $movement['total_out'];
$balance  = $totalIn - $totalOut;

echo "Total IN          : " . fmt($totalIn) . "\n";
echo "Total OUT         : " . fmt($totalOut) . "\n";
echo "Movement balance  : " . fmt($balance) . "\n";
echo "Branch summary    : " . fmt($branchSummary) . "\n";
echo "Project summary   : " . fmt($projectSummary) . "\n";
echo "Summary ফারাক     : " . fmt((float) $branchSummary - $balance) . "\n";

// ---------- 3. Orphan check ----------
echo "\n[3] Orphan check — কোন table-এ orphan data আছে\n";
line();

$orphanSql = "
SELECT 'project_transfer_details: header নেই' AS check_item, COUNT(*) AS orphan_row,
       COALESCE(SUM(ptd.qty),0) AS orphan_qty
FROM project_transfer_details ptd
LEFT JOIN project_transfers pt ON pt.id = ptd.project_transfer_id
WHERE pt.id IS NULL AND ptd.product_id = ?
UNION ALL
SELECT 'stocks Project In/Out: transfer header নেই', COUNT(*), COALESCE(SUM(s.quantity),0)
FROM stocks s
LEFT JOIN project_transfers pt ON pt.id = s.general_id
WHERE s.status IN ('Project In','Project Out')
  AND pt.id IS NULL AND s.product_id = ? AND s.deleted_at IS NULL
UNION ALL
SELECT 'Opening detail আছে, stock entry নেই', COUNT(*), COALESCE(SUM(d.quantity),0)
FROM product_opening_stock_details d
WHERE d.product_id = ? AND d.deleted_at IS NULL
  AND NOT EXISTS (SELECT 1 FROM stocks s
                  WHERE s.product_id = d.product_id AND s.status = 'Opening'
                    AND s.quantity = d.quantity AND s.deleted_at IS NULL)
UNION ALL
SELECT 'Opening stock entry আছে, detail নেই', COUNT(*), COALESCE(SUM(s.quantity),0)
FROM stocks s
WHERE s.product_id = ? AND s.status = 'Opening' AND s.deleted_at IS NULL
  AND NOT EXISTS (SELECT 1 FROM product_opening_stock_details d
                  WHERE d.product_id = s.product_id AND d.quantity = s.quantity
                    AND d.deleted_at IS NULL)
UNION ALL
SELECT 'Purchase detail আছে, stock entry নেই', COUNT(*), COALESCE(SUM(pd.quantity),0)
FROM purchases_details pd
WHERE pd.product_id = ? AND pd.deleted_at IS NULL
  AND NOT EXISTS (SELECT 1 FROM stocks s
                  WHERE s.product_id = pd.product_id AND s.status = 'Purchase'
                    AND s.general_id = pd.purchases_id AND s.deleted_at IS NULL)
UNION ALL
SELECT 'Purchase stock entry আছে, detail নেই', COUNT(*), COALESCE(SUM(s.quantity),0)
FROM stocks s
WHERE s.product_id = ? AND s.status = 'Purchase' AND s.deleted_at IS NULL
  AND NOT EXISTS (SELECT 1 FROM purchases_details pd
                  WHERE pd.product_id = s.product_id AND pd.purchases_id = s.general_id
                    AND pd.deleted_at IS NULL)
UNION ALL
SELECT 'Sale detail আছে, stock entry নেই', COUNT(*), COALESCE(SUM(sd.qty),0)
FROM sales__details sd
WHERE sd.product_id = ?
  AND NOT EXISTS (SELECT 1 FROM stocks s
                  WHERE s.product_id = sd.product_id AND s.status = 'Sale'
                    AND s.general_id = sd.sale_id AND s.deleted_at IS NULL)
UNION ALL
SELECT 'Sale stock entry আছে, detail নেই', COUNT(*), COALESCE(SUM(s.quantity),0)
FROM stocks s
WHERE s.product_id = ? AND s.status = 'Sale' AND s.deleted_at IS NULL
  AND NOT EXISTS (SELECT 1 FROM sales__details sd
                  WHERE sd.product_id = s.product_id AND sd.sale_id = s.general_id)
UNION ALL
SELECT 'ভুল date (stocks)', COUNT(*), COALESCE(SUM(quantity),0)
FROM stocks
WHERE product_id = ? AND deleted_at IS NULL
  AND (YEAR(date) < 2020 OR YEAR(date) > 2027)
UNION ALL
SELECT 'Manual purchase (project সহ purchase detail)', COUNT(*), COALESCE(SUM(quantity),0)
FROM purchases_details
WHERE product_id = ? AND deleted_at IS NULL
  AND project_id IS NOT NULL AND project_id > 0
";

$orphans = q($pdo, $orphanSql, array_fill(0, 10, $pid));
printf("%-48s %10s %16s\n", 'Check', 'Rows', 'Quantity');
line();
foreach ($orphans as $r) {
    $mark = ((int) $r['orphan_row'] > 0) ? ' <<<' : '';
    printf("%-48s %10s %16s%s\n", $r['check_item'], $r['orphan_row'], fmt($r['orphan_qty']), $mark);
}

// ---------- 4. Orphan row বিস্তারিত ----------
$orphanDetails = q($pdo, "
SELECT ptd.id AS detail_id, ptd.project_transfer_id, ptd.qty,
       ptd.project_id, ptd.status, ptd.created_at
FROM project_transfer_details ptd
LEFT JOIN project_transfers pt ON pt.id = ptd.project_transfer_id
WHERE pt.id IS NULL AND ptd.product_id = ?
ORDER BY ptd.project_transfer_id
", [$pid]);

$orphanStocks = q($pdo, "
SELECT s.id, s.date, s.general_id AS transfer_id, s.quantity,
       s.status, s.project_id, s.created_at
FROM stocks s
LEFT JOIN project_transfers pt ON pt.id = s.general_id
WHERE s.status IN ('Project In','Project Out')
  AND pt.id IS NULL AND s.product_id = ? AND s.deleted_at IS NULL
ORDER BY s.general_id, s.id
", [$pid]);

$badDates = q($pdo, "
SELECT id, date, general_id, quantity, status
FROM stocks
WHERE product_id = ? AND deleted_at IS NULL
  AND (YEAR(date) < 2020 OR YEAR(date) > 2027)
", [$pid]);

if ($orphanDetails || $orphanStocks || $badDates) {
    echo "\n[4] Orphan row গুলোর বিস্তারিত\n";
    line();

    if ($orphanDetails) {
        echo "project_transfer_details (header নেই):\n";
        foreach ($orphanDetails as $r) {
            echo "  detail_id={$r['detail_id']} transfer_id={$r['project_transfer_id']} "
               . "qty={$r['qty']} project_id={$r['project_id']} status={$r['status']} "
               . "created_at={$r['created_at']}\n";
        }
    }
    if ($orphanStocks) {
        echo "stocks (transfer header নেই):\n";
        foreach ($orphanStocks as $r) {
            echo "  id={$r['id']} date={$r['date']} transfer_id={$r['transfer_id']} "
               . "qty={$r['quantity']} status={$r['status']} project_id=" . ($r['project_id'] ?? 'NULL') . "\n";
        }
    }
    if ($badDates) {
        echo "stocks (ভুল date):\n";
        foreach ($badDates as $r) {
            echo "  id={$r['id']} date={$r['date']} general_id={$r['general_id']} "
               . "qty={$r['quantity']} status={$r['status']}\n";
        }
    }
}

// ---------- 5. Diagnosis ----------
echo "\n[5] Diagnosis — কী করলে fix হবে\n";
line();

$hasOrphanTransfer = (int) ($orphans[0]['orphan_row'] ?? 0) > 0;
$hasBadDate        = (int) ($orphans[8]['orphan_row'] ?? 0) > 0;
$summaryMismatch   = abs((float) $branchSummary - $balance) > 0.001;

if ($hasOrphanTransfer) {
    echo "- Orphan transfer detail আছে: মাল সত্যিই project-এ গেলে header ফিরিয়ে আনো,\n";
    echo "  না গেলে detail + stocks movement delete করে summary ঠিক করো।\n";
} else {
    echo "- Orphan transfer detail নেই।\n";
}

if ($hasBadDate) {
    echo "- ভুল date আছে: header-এর order_date-এর সাথে মিলিয়ে stocks-এর date ঠিক করো,\n";
    echo "  নাহলে Income Statement ওই row ধরবে না।\n";
} else {
    echo "- ভুল date নেই।\n";
}

if ($summaryMismatch) {
    echo "- Branch summary (" . fmt($branchSummary) . ") movement balance (" . fmt($balance)
       . ")-এর সাথে মেলে না:\n";
    echo "  summary quantity movement balance অনুযায়ী ঠিক করো।\n";
} else {
    echo "- Branch summary movement balance-এর সাথে মিলেছে।\n";
}

echo "\n";
line('=');
echo "Check শেষ। এই script কোনো data বদল করেনি।\n";

// cd E:\workingzone\ERPSoftwerWtbl\tests\Feature
// php product-stock-check.php 1648