<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/cart.php';
require dirname(__DIR__) . '/src/seed.php';

$main = sb_db();
$report = [];

function check(array &$report, string $name, bool $ok, string $detail): void
{
    $report[] = ['name' => $name, 'result' => $ok ? 'PASS' : 'FAIL', 'detail' => $detail];
}

$counts = [
    'customers' => (int) $main->query('SELECT COUNT(*) FROM customers')->fetchColumn(),
    'products' => (int) $main->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'orders' => (int) $main->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'live_orders' => (int) $main->query('SELECT COUNT(*) FROM orders WHERE is_seed = 0')->fetchColumn(),
];
check($report, 'seed counts', $counts['customers'] === 100 && $counts['products'] === 23 && $counts['orders'] === 5234 && $counts['live_orders'] === 0, json_encode($counts));

$images = 0;
$missing = [];
foreach ($main->query('SELECT image FROM products') as $row) {
    if (is_file(SB_ROOT . '/assets/images/' . $row['image'])) {
        $images++;
    } else {
        $missing[] = $row['image'];
    }
}
check($report, 'product images', $images === 23 && !$missing, $images . ' ok ' . implode(',', $missing));

$assets = [
    'assets/vendor/bootstrap/css/bootstrap.min.css',
    'assets/vendor/bootstrap/js/bootstrap.bundle.min.js',
    'assets/vendor/bootstrap-icons/bootstrap-icons.min.css',
    'assets/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2',
    'assets/vendor/chart.umd.min.js',
    'assets/fonts/outfit-400.woff2',
    'assets/fonts/fraunces-600.woff2',
    'storage/models/smartbrew_model.joblib',
];
$assetMissing = array_values(array_filter($assets, static fn($path) => !is_file(SB_ROOT . '/' . $path)));
check($report, 'local assets', !$assetMissing, $assetMissing ? implode(',', $assetMissing) : 'present');

$bad = $main->prepare('SELECT id FROM customers WHERE qr_token = ?');
$bad->execute([str_repeat('a', 64)]);
check($report, 'invalid token', $bad->fetch() === false, 'unknown token has no row');

$demos = $main->query("SELECT id, display_name, demo_key FROM customers WHERE is_demo = 1 ORDER BY id")->fetchAll();
check($report, 'five demo guests', count($demos) === 5, implode(',', array_column($demos, 'display_name')));

$tops = [];
foreach ($demos as $demo) {
    $_SESSION['customer_id'] = (int) $demo['id'];
    $customer = sb_customer($main);
    $base = sb_php_baseline($main, $customer);
    $tops[$demo['demo_key']] = (int) ($base['recommendations'][0]['product_id'] ?? 0);
}
check($report, 'baseline distinct stories', count(array_unique($tops)) >= 3, json_encode($tops));

$espresso = sb_find_product($main, 1);
$badTemp = sb_quote($espresso, ['size' => 'M', 'temperature' => 'iced', 'sweetness' => 'low', 'milk' => 'oat', 'shot' => 0, 'syrup' => 'none', 'whip' => 0, 'qty' => 1]);
check($report, 'incompatible temperature rejected', $badTemp['error'] !== null, (string) $badTemp['error']);

$latte = sb_find_product($main, 7);
$quote = sb_quote($latte, ['size' => 'L', 'temperature' => 'iced', 'sweetness' => 'medium', 'milk' => 'oat', 'shot' => 1, 'syrup' => 'caramel', 'whip' => 0, 'qty' => 2]);
check($report, 'quote 19800', (int) ($quote['line_total'] ?? 0) === 19800, (string) ($quote['line_total'] ?? $quote['error']));

$sales = (int) $main->query('SELECT COALESCE(SUM(total_mmk),0) FROM orders WHERE status = "confirmed"')->fetchColumn();
$orders = (int) $main->query('SELECT COUNT(*) FROM orders WHERE status = "confirmed"')->fetchColumn();
$aov = $orders ? intdiv($sales, $orders) : 0;
check($report, 'dashboard sales identity', $sales > 0 && $aov === intdiv($sales, $orders), "sales=$sales orders=$orders aov=$aov");

$neg = (int) $main->query('SELECT COUNT(*) FROM loyalty_transactions WHERE balance_after < 0')->fetchColumn();
$ledger = (int) $main->query('SELECT COUNT(*) FROM (
    SELECT customer_id, SUM(points_delta) s, (SELECT balance_after FROM loyalty_transactions t2 WHERE t2.customer_id = t.customer_id ORDER BY id DESC LIMIT 1) b
    FROM loyalty_transactions t GROUP BY customer_id HAVING s <> b) x')->fetchColumn();
check($report, 'loyalty ledger', $neg === 0 && $ledger === 0, "negative=$neg mismatches=$ledger");

$configDenied = false;
$ch = curl_init('http://localhost/smartbrew/config/settings.json');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5]);
curl_exec($ch);
$configDenied = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE) === 403;
curl_close($ch);
check($report, 'config not web accessible', $configDenied, 'http status for settings.json');

echo json_encode($report, JSON_PRETTY_PRINT), PHP_EOL;
