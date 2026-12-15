<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/cart.php';
$pdo = sb_db();
$checks = [];
$checks['customers'] = (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
$checks['orders'] = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$checks['products'] = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$checks['blank_names'] = (int) $pdo->query("SELECT COUNT(*) FROM customers WHERE display_name IS NULL OR display_name = ''")->fetchColumn();
$checks['negative_balances'] = (int) $pdo->query('SELECT COUNT(*) FROM loyalty_transactions WHERE balance_after < 0')->fetchColumn();
$maya = $pdo->query("SELECT id FROM customers WHERE demo_key = 'afternoon'")->fetchColumn();
$_SESSION['customer_id'] = (int) $maya;
$customer = sb_customer($pdo);
$base = sb_php_baseline($pdo, $customer);
$checks['baseline_top'] = $base['recommendations'][0]['product_id'] ?? 0;
$product = sb_find_product($pdo, 7);
$quote = sb_quote($product, ['size' => 'L', 'temperature' => 'iced', 'sweetness' => 'medium', 'milk' => 'oat', 'shot' => 1, 'syrup' => 'caramel', 'whip' => 0, 'qty' => 2]);
$checks['quote'] = $quote['line_total'];
$images = 0;
foreach ($pdo->query('SELECT image FROM products') as $row) {
    if (!is_file(SB_ROOT . '/assets/images/' . $row['image'])) {
        $checks['missing_image'] = $row['image'];
    } else {
        $images++;
    }
}
$checks['images_ok'] = $images;
echo json_encode($checks, JSON_PRETTY_PRINT), PHP_EOL;
