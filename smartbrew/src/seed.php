<?php
declare(strict_types=1);

function sb_product_catalog(): array
{
    $drink = static fn(array $row) => $row + [
        'allow_size' => 1, 'allow_sweet' => 1, 'allow_milk' => 1, 'allow_shot' => 1,
        'allow_syrup' => 1, 'allow_whip' => 0, 'is_available' => 1, 'is_featured' => 0,
    ];
    return [
        $drink(['id' => 1, 'sku' => 'ESP-01', 'name' => 'Classic Espresso', 'category' => 'Espresso', 'base_price_mmk' => 2500, 'image' => 'espresso.jpg', 'temperatures' => 'hot', 'allow_milk' => 0, 'allow_syrup' => 0, 'is_featured' => 1, 'description' => 'A short, intense shot with a hazelnut crema. The house morning standard.']),
        $drink(['id' => 2, 'sku' => 'ESP-02', 'name' => 'Double Espresso', 'category' => 'Espresso', 'base_price_mmk' => 3500, 'image' => 'espresso.jpg', 'temperatures' => 'hot', 'allow_milk' => 0, 'allow_syrup' => 0, 'description' => 'Two pulls for a longer, stronger cup without adding milk.']),
        $drink(['id' => 3, 'sku' => 'ESP-03', 'name' => 'Espresso Macchiato', 'category' => 'Espresso', 'base_price_mmk' => 4000, 'image' => 'macchiato.jpg', 'temperatures' => 'hot', 'allow_syrup' => 0, 'description' => 'Espresso marked with a spoon of foam. Small, warm, and precise.']),
        $drink(['id' => 4, 'sku' => 'AME-01', 'name' => 'Hot Americano', 'category' => 'Americano', 'base_price_mmk' => 3500, 'image' => 'americano.jpg', 'temperatures' => 'hot', 'allow_milk' => 0, 'description' => 'Espresso lengthened with hot water. Clean, dark, and unfussy.']),
        $drink(['id' => 5, 'sku' => 'AME-02', 'name' => 'Iced Americano', 'category' => 'Americano', 'base_price_mmk' => 4000, 'image' => 'iced-americano.jpg', 'temperatures' => 'iced', 'allow_milk' => 0, 'description' => 'A tall iced americano with a bright, unsweetened finish.']),
        $drink(['id' => 6, 'sku' => 'LAT-01', 'name' => 'Classic Latte', 'category' => 'Latte', 'base_price_mmk' => 5000, 'image' => 'vanilla-latte.jpg', 'temperatures' => 'hot,iced', 'is_featured' => 1, 'description' => 'Silky milk and espresso. Equally at home hot or over ice.']),
        $drink(['id' => 7, 'sku' => 'LAT-02', 'name' => 'Iced Caramel Latte', 'category' => 'Latte', 'base_price_mmk' => 6500, 'image' => 'iced-caramel-latte.jpg', 'temperatures' => 'iced', 'is_featured' => 1, 'description' => 'Cold milk, espresso, and caramel. The afternoon signature.']),
        $drink(['id' => 8, 'sku' => 'LAT-03', 'name' => 'Vanilla Latte', 'category' => 'Latte', 'base_price_mmk' => 6000, 'image' => 'vanilla-latte.jpg', 'temperatures' => 'hot,iced', 'description' => 'A soft vanilla latte with a rounded, dessert-like aroma.']),
        $drink(['id' => 9, 'sku' => 'CAP-01', 'name' => 'Classic Cappuccino', 'category' => 'Cappuccino', 'base_price_mmk' => 5000, 'image' => 'cappuccino.jpg', 'temperatures' => 'hot', 'description' => 'Equal parts espresso, milk, and a thick foam cap.']),
        $drink(['id' => 10, 'sku' => 'CAP-02', 'name' => 'Dry Cappuccino', 'category' => 'Cappuccino', 'base_price_mmk' => 5200, 'image' => 'cappuccino.jpg', 'temperatures' => 'hot', 'description' => 'More foam, less milk. A lighter cappuccino for slow mornings.']),
        $drink(['id' => 11, 'sku' => 'MOC-01', 'name' => 'Dark Mocha', 'category' => 'Mocha', 'base_price_mmk' => 6000, 'image' => 'mocha.jpg', 'temperatures' => 'hot,iced', 'allow_whip' => 1, 'description' => 'Cocoa and espresso with just enough sweetness to stay a coffee.']),
        $drink(['id' => 12, 'sku' => 'MOC-02', 'name' => 'Iced White Mocha', 'category' => 'Mocha', 'base_price_mmk' => 6800, 'image' => 'mocha.jpg', 'temperatures' => 'iced', 'allow_whip' => 1, 'description' => 'A cooler, creamier mocha poured over ice.']),
        $drink(['id' => 13, 'sku' => 'CLD-01', 'name' => 'Classic Cold Brew', 'category' => 'Cold Brew', 'base_price_mmk' => 5500, 'image' => 'cold-brew.jpg', 'temperatures' => 'iced', 'allow_sweet' => 1, 'allow_milk' => 1, 'description' => 'Steeped overnight for a smooth, low-acid iced coffee.']),
        $drink(['id' => 14, 'sku' => 'CLD-02', 'name' => 'Citrus Cold Brew', 'category' => 'Cold Brew', 'base_price_mmk' => 6200, 'image' => 'cold-brew.jpg', 'temperatures' => 'iced', 'description' => 'Cold brew lifted with a bright citrus peel.']),
        $drink(['id' => 15, 'sku' => 'FRP-01', 'name' => 'Caramel Frappé', 'category' => 'Frappé', 'base_price_mmk' => 7000, 'image' => 'frappe.jpg', 'temperatures' => 'iced', 'allow_whip' => 1, 'description' => 'A blended caramel coffee with a plush, icy texture.']),
        $drink(['id' => 16, 'sku' => 'FRP-02', 'name' => 'Mocha Frappé', 'category' => 'Frappé', 'base_price_mmk' => 7000, 'image' => 'frappe.jpg', 'temperatures' => 'iced', 'allow_whip' => 1, 'description' => 'Blended mocha, ice, and a cocoa finish.']),
        $drink(['id' => 17, 'sku' => 'TEA-01', 'name' => 'Jasmine Tea', 'category' => 'Tea & cocoa', 'base_price_mmk' => 3000, 'image' => 'jasmine-tea.jpg', 'temperatures' => 'hot', 'allow_shot' => 0, 'allow_milk' => 0, 'allow_syrup' => 0, 'description' => 'A floral green tea for a quieter break.']),
        $drink(['id' => 18, 'sku' => 'TEA-02', 'name' => 'Matcha Latte', 'category' => 'Tea & cocoa', 'base_price_mmk' => 5800, 'image' => 'matcha.jpg', 'temperatures' => 'hot,iced', 'allow_shot' => 0, 'description' => 'Stone-milled style matcha with milk. Grassy, gentle, and vivid.']),
        $drink(['id' => 19, 'sku' => 'TEA-03', 'name' => 'Signature Hot Chocolate', 'category' => 'Tea & cocoa', 'base_price_mmk' => 4500, 'image' => 'hot-chocolate.jpg', 'temperatures' => 'hot', 'allow_shot' => 0, 'allow_whip' => 1, 'description' => 'A deep cocoa cup, steamed and finished with a little foam.']),
        ['id' => 20, 'sku' => 'BAK-01', 'name' => 'Butter Croissant', 'category' => 'Bakery', 'base_price_mmk' => 3500, 'image' => 'croissant.jpg', 'temperatures' => '', 'allow_size' => 0, 'allow_sweet' => 0, 'allow_milk' => 0, 'allow_shot' => 0, 'allow_syrup' => 0, 'allow_whip' => 0, 'is_available' => 1, 'is_featured' => 1, 'description' => 'A laminated butter croissant, baked until the layers shatter.'],
        ['id' => 21, 'sku' => 'BAK-02', 'name' => 'Almond Biscotti', 'category' => 'Bakery', 'base_price_mmk' => 2500, 'image' => 'bakery.jpg', 'temperatures' => '', 'allow_size' => 0, 'allow_sweet' => 0, 'allow_milk' => 0, 'allow_shot' => 0, 'allow_syrup' => 0, 'allow_whip' => 0, 'is_available' => 1, 'is_featured' => 0, 'description' => 'Twice-baked almond biscuit. Made for dunking.'],
        ['id' => 22, 'sku' => 'BAK-03', 'name' => 'Banana Bread', 'category' => 'Bakery', 'base_price_mmk' => 4000, 'image' => 'bakery.jpg', 'temperatures' => '', 'allow_size' => 0, 'allow_sweet' => 0, 'allow_milk' => 0, 'allow_shot' => 0, 'allow_syrup' => 0, 'allow_whip' => 0, 'is_available' => 1, 'is_featured' => 0, 'description' => 'A thick slice of ripe banana bread with a caramel crust.'],
        ['id' => 23, 'sku' => 'BAK-04', 'name' => 'Chocolate Cookie', 'category' => 'Bakery', 'base_price_mmk' => 2800, 'image' => 'bakery.jpg', 'temperatures' => '', 'allow_size' => 0, 'allow_sweet' => 0, 'allow_milk' => 0, 'allow_shot' => 0, 'allow_syrup' => 0, 'allow_whip' => 0, 'is_available' => 1, 'is_featured' => 0, 'description' => 'A warm-tasting chocolate cookie with a soft center.'],
    ];
}

function sb_install_schema(PDO $server): void
{
    $db = sb_config()['db']['name'];
    $server->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $db) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $sql = file_get_contents(SB_ROOT . '/sql/schema.sql');
    $sql = preg_replace('/^--.*$/m', '', (string) $sql);
    foreach (array_filter(array_map('trim', explode(';', (string) $sql))) as $statement) {
        $server->exec($statement);
    }
}

function sb_batch(PDO $pdo, string $sqlPrefix, array $rows, int $width, int $size = 150): void
{
    if (!$rows) {
        return;
    }
    $chunk = [];
    $flush = static function () use ($pdo, $sqlPrefix, $width, &$chunk): void {
        if (!$chunk) {
            return;
        }
        $marks = implode(',', array_fill(0, count($chunk), '(' . implode(',', array_fill(0, $width, '?')) . ')'));
        $stmt = $pdo->prepare($sqlPrefix . $marks);
        $stmt->execute(array_merge(...$chunk));
        $chunk = [];
    };
    foreach ($rows as $row) {
        $chunk[] = $row;
        if (count($chunk) >= $size) {
            $flush();
        }
    }
    $flush();
}

function sb_seed(PDO $pdo): array
{
    mt_srand(42);
    $products = sb_product_catalog();
    $byId = [];
    foreach ($products as $product) {
        $byId[$product['id']] = $product;
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach ([
        'reward_redemptions', 'payments', 'order_items', 'recommendation_events', 'loyalty_transactions',
        'orders', 'customer_preferences', 'customers', 'products', 'loyalty_rewards', 'demo_sessions', 'application_settings',
    ] as $table) {
        $pdo->exec('TRUNCATE TABLE ' . $table);
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');

    $productRows = [];
    foreach ($products as $p) {
        $productRows[] = [
            $p['id'], $p['sku'], $p['name'], $p['category'], $p['description'], $p['base_price_mmk'], $p['image'],
            $p['allow_size'], $p['temperatures'], $p['allow_sweet'], $p['allow_milk'], $p['allow_shot'],
            $p['allow_syrup'], $p['allow_whip'], $p['is_available'], $p['is_featured'],
        ];
    }
    sb_batch($pdo, 'INSERT INTO products (id, sku, name, category, description, base_price_mmk, image, allow_size, temperatures, allow_sweet, allow_milk, allow_shot, allow_syrup, allow_whip, is_available, is_featured) VALUES ', $productRows, 16);

    $rewards = [
        ['SMALL_DISCOUNT', 'Small thank-you', '1,000 MMK off this order.', 10, 'discount_mmk', 1000, 1],
        ['SIZE_UPGRADE', 'Size upgrade credit', '800 MMK toward a larger cup.', 25, 'size_upgrade', 800, 2],
        ['FREE_DRINK', 'Free selected drink', 'Up to 7,000 MMK off one order.', 50, 'free_drink', 7000, 3],
    ];
    sb_batch($pdo, 'INSERT INTO loyalty_rewards (code, name, description, points_cost, reward_type, reward_value, sort_order) VALUES ', $rewards, 7);
    $pdo->exec("INSERT INTO application_settings (setting_key, setting_value) VALUES
        ('loyalty_mmk_per_point','1000'),
        ('model_note','Random forest trained on synthetic histories. Scores are uncalibrated.')");
    $pdo->exec("INSERT INTO demo_sessions (started_at, note) VALUES (NOW(), 'Seeded exhibition dataset')");

    $names = ['Alex','Maya','Jordan','Sam','Priya','Hlaing','Su Su','Min Khant','Thiri','Nandar','Aung','Ei Ei','Yoon','Htet','Khin','Aye','Noah','Ava','Liam','Sofia','Omar','Leila','Kenji','Hana','Diego','Camila','Nora','Eli','Amir','Ines','Ravi','Mei','Jonas','Clara','Hugo','Aisha','Leo','Freya','Arun','Sasha','Nils','Yara','Owen','Lina','Farid','Greta','Ivan','Chloe','Tariq','Mina','Bo','Ansel','Willa','Idris','Pia','Seth','Noor','Jules','Esme','Kai','Rin','Theo','Amara','Luca','Zara','Neil','Hope','Omar','Siti','Paul','Dina','Chris','Ruth','Mark','Lana','Victor','Iris','Omar','Gina','Felix','Rosa','Adam','Celine','Jon','Betty','Karl','Nina','Peter','Olga','Sean','Tara','Will','Vera','Hugh','Kate','Dean','Ruby','Wint','Hnin','Zaw'];
    $demo = [
        1 => ['morning', 'Espresso', 'hot', 'low', 'dairy', 48],
        2 => ['afternoon', 'Latte', 'iced', 'medium', 'dairy', 54],
        3 => ['sweet', 'Frappé', 'iced', 'high', 'dairy', 42],
        4 => ['health', 'Cold Brew', 'iced', 'none', 'oat', 40],
        5 => ['loyal', 'Latte', 'either', 'medium', 'dairy', 110],
    ];
    $weights = [
        'morning' => [1 => 30, 2 => 22, 4 => 16, 9 => 12, 3 => 8, 20 => 7, 6 => 5],
        'afternoon' => [7 => 30, 5 => 16, 13 => 14, 6 => 10, 8 => 8, 18 => 6, 23 => 5],
        'sweet' => [15 => 18, 16 => 16, 12 => 14, 8 => 12, 11 => 10, 19 => 8, 7 => 8, 23 => 6],
        'health' => [13 => 24, 17 => 18, 5 => 16, 14 => 12, 18 => 10, 4 => 8, 21 => 6],
        'loyal' => [6 => 16, 9 => 12, 7 => 12, 1 => 8, 20 => 10, 11 => 8, 13 => 8, 8 => 6, 22 => 5],
        'varied' => [6 => 10, 7 => 9, 4 => 8, 9 => 8, 11 => 8, 13 => 8, 5 => 7, 1 => 7, 18 => 6, 20 => 7, 15 => 5, 8 => 6],
    ];
    $categories = ['Espresso','Americano','Latte','Cappuccino','Mocha','Cold Brew','Frappé','Tea & cocoa','Bakery'];
    $temps = ['hot','iced','either'];
    $sweets = ['none','low','medium','high'];
    $milks = ['dairy','oat','almond','soy','none'];
    $start = strtotime('2025-11-01 08:00:00');
    $end = strtotime('2026-11-12 19:00:00');
    $customers = [];
    $prefRows = [];
    $custRows = [];
    for ($i = 1; $i <= 100; $i++) {
        if (isset($demo[$i])) {
            [$arch, $cat, $temp, $sweet, $milk, $orders] = $demo[$i];
        } else {
            $roll = mt_rand(1, 100);
            $arch = $roll <= 18 ? 'morning' : ($roll <= 36 ? 'afternoon' : ($roll <= 52 ? 'sweet' : ($roll <= 68 ? 'health' : ($roll <= 80 ? 'loyal' : 'varied'))));
            $cat = $categories[mt_rand(0, count($categories) - 1)];
            $temp = $temps[mt_rand(0, 2)];
            $sweet = $sweets[mt_rand(0, 3)];
            $milk = $milks[mt_rand(0, 4)];
            $orders = $arch === 'loyal' ? mt_rand(70, 90) : mt_rand(36, 58);
        }
        $token = hash('sha256', 'smartbrew-guest-' . $i . '-seed-v1');
        $created = date('Y-m-d H:i:s', $start + ($i * 3600));
        $demoKey = $demo[$i][0] ?? null;
        $custRows[] = [$i, $names[$i - 1], $token, isset($demo[$i]) ? 1 : 0, $demoKey, 1, $created];
        $prefRows[] = [$i, $cat, $temp, $sweet, $milk];
        $customers[$i] = compact('arch', 'cat', 'temp', 'sweet', 'milk', 'orders', 'token') + ['name' => $names[$i - 1]];
    }
    sb_batch($pdo, 'INSERT INTO customers (id, display_name, qr_token, is_demo, demo_key, is_seed, created_at) VALUES ', $custRows, 7);
    sb_batch($pdo, 'INSERT INTO customer_preferences (customer_id, category, temperature, sweetness, milk) VALUES ', $prefRows, 5);

    $orderRows = [];
    $itemRows = [];
    $payRows = [];
    $loyaltyRows = [];
    $redeemRows = [];
    $recoRows = [];
    $orderId = 1;
    $methods = ['demo_cash', 'demo_card', 'demo_qr'];
    $pick = static function (array $w): int {
        $total = array_sum($w);
        $r = mt_rand(1, $total);
        foreach ($w as $id => $weight) {
            $r -= $weight;
            if ($r <= 0) {
                return (int) $id;
            }
        }
        return (int) array_key_first($w);
    };
    foreach ($customers as $cid => $c) {
        $balance = 0;
        $times = [];
        for ($n = 0; $n < $c['orders']; $n++) {
            $times[] = mt_rand($start, $end);
        }
        sort($times);
        $made = 0;
        foreach ($times as $ts) {
            $made++;
            $hour = (int) date('G', $ts);
            if ($c['arch'] === 'morning') {
                $hour = mt_rand(7, 10);
            } elseif ($c['arch'] === 'afternoon') {
                $hour = mt_rand(13, 16);
            } elseif ($c['arch'] === 'sweet') {
                $hour = mt_rand(12, 18);
            } elseif ($c['arch'] === 'health') {
                $hour = mt_rand(8, 15);
            }
            $stamp = date('Y-m-d', $ts) . sprintf(' %02d:%02d:%02d', $hour, mt_rand(0, 59), mt_rand(0, 59));
            $countItems = mt_rand(1, 100) <= 78 ? 1 : 2;
            $lines = [];
            $subtotal = 0;
            $hasSize = false;
            for ($k = 0; $k < $countItems; $k++) {
                $pid = $k === 0 ? $pick($weights[$c['arch']]) : $pick([20 => 4, 21 => 2, 22 => 2, 23 => 3, 17 => 1]);
                $product = $byId[$pid];
                $tempsAvail = sb_temps($product);
                $temperature = $tempsAvail ? $tempsAvail[0] : null;
                if (count($tempsAvail) > 1) {
                    $temperature = ($c['temp'] === 'hot') ? 'hot' : (($c['temp'] === 'iced') ? 'iced' : $tempsAvail[mt_rand(0, 1)]);
                }
                $sel = [
                    'size' => $product['allow_size'] ? (mt_rand(1, 10) > 7 ? 'L' : 'M') : '',
                    'temperature' => $temperature,
                    'sweetness' => $product['allow_sweet'] ? $c['sweet'] : 'medium',
                    'milk' => $product['allow_milk'] ? $c['milk'] : 'dairy',
                    'shot' => $product['allow_shot'] && mt_rand(1, 10) === 1,
                    'syrup' => 'none',
                    'whip' => $product['allow_whip'] && $c['arch'] === 'sweet' && mt_rand(1, 2) === 1,
                    'qty' => 1,
                ];
                $quote = sb_quote($product, $sel);
                $subtotal += $quote['line_total'];
                $hasSize = $hasSize || $product['allow_size'];
                $lines[] = [$orderId, $pid, $product['name'], 1, $quote['size'], $quote['temperature'], $quote['sweetness'], $quote['milk'], $quote['extras'], $quote['unit_price'], $quote['line_total']];
            }
            $discount = 0;
            $reward = null;
            if ($balance >= 50 && $made % 14 === 0) {
                $reward = 'FREE_DRINK';
                $discount = min(7000, $subtotal);
                $balance -= 50;
                $loyaltyRows[] = [$cid, $orderId, -50, $balance, 'redeem', 'Seeded free drink', 1, $stamp];
                $redeemRows[] = [$cid, $orderId, 'FREE_DRINK', 50, $stamp];
            } elseif ($balance >= 10 && $c['arch'] === 'loyal' && $made % 9 === 0) {
                $reward = 'SMALL_DISCOUNT';
                $discount = min(1000, $subtotal);
                $balance -= 10;
                $loyaltyRows[] = [$cid, $orderId, -10, $balance, 'redeem', 'Seeded small discount', 1, $stamp];
                $redeemRows[] = [$cid, $orderId, 'SMALL_DISCOUNT', 10, $stamp];
            }
            $total = $subtotal - $discount;
            $points = intdiv($total, 1000);
            $balance += $points;
            $loyaltyRows[] = [$cid, $orderId, $points, $balance, 'earn', 'Seeded order', 1, $stamp];
            $orderRows[] = [$orderId, sprintf('SB%06d', 100000 + $orderId), $cid, 'confirmed', $subtotal, $discount, $total, $points, $reward, 'seed-' . $orderId, 1, 8, $stamp];
            $payRows[] = [$orderId, $methods[$orderId % 3], $total, 'simulated', $stamp];
            foreach ($lines as $line) {
                $itemRows[] = $line;
            }
            if ($made % 3 === 0) {
                $favorite = array_key_first($weights[$c['arch']]);
                $accepted = (int) $lines[0][1] === (int) $favorite;
                $recoRows[] = [
                    $cid, $orderId, $orderId % 5 === 0 ? 'ml' : 'baseline', 'sb-rf-1.0.0',
                    $favorite . ',' . $lines[0][1] . ',6',
                    '0.4200,0.2100,0.1100',
                    $accepted ? 'FREQUENT_CHOICE,TIME_OF_DAY' : 'POPULAR_NOW',
                    $accepted ? 'accepted' : 'rejected',
                    $accepted ? (int) $lines[0][1] : null,
                    mt_rand(8, 35), 1, $stamp,
                ];
            }
            $orderId++;
        }
    }
    sb_batch($pdo, 'INSERT INTO orders (id, order_number, customer_id, status, subtotal_mmk, discount_mmk, total_mmk, points_earned, reward_code, idempotency_key, is_seed, prep_minutes, created_at) VALUES ', $orderRows, 13, 80);
    sb_batch($pdo, 'INSERT INTO order_items (order_id, product_id, product_name, qty, size_code, temperature, sweetness, milk, extras, unit_price_mmk, line_total_mmk) VALUES ', $itemRows, 11, 150);
    sb_batch($pdo, 'INSERT INTO payments (order_id, method, amount_mmk, status, created_at) VALUES ', $payRows, 5, 200);
    sb_batch($pdo, 'INSERT INTO loyalty_transactions (customer_id, order_id, points_delta, balance_after, reason, note, is_seed, created_at) VALUES ', $loyaltyRows, 8, 150);
    sb_batch($pdo, 'INSERT INTO reward_redemptions (customer_id, order_id, reward_code, points_spent, created_at) VALUES ', $redeemRows, 5, 150);
    sb_batch($pdo, 'INSERT INTO recommendation_events (customer_id, order_id, source, model_version, product_ids, scores, explanation_codes, outcome, accepted_product_id, inference_ms, is_seed, created_at) VALUES ', $recoRows, 12, 150);
    $pdo->exec('ALTER TABLE customers AUTO_INCREMENT = 101');
    $pdo->exec('ALTER TABLE orders AUTO_INCREMENT = ' . $orderId);

    return [
        'customers' => count($custRows),
        'orders' => count($orderRows),
        'items' => count($itemRows),
        'products' => count($products),
        'demo_tokens' => [
            'morning' => ['name' => 'Alex', 'token' => $customers[1]['token']],
            'afternoon' => ['name' => 'Maya', 'token' => $customers[2]['token']],
            'sweet' => ['name' => 'Jordan', 'token' => $customers[3]['token']],
            'health' => ['name' => 'Sam', 'token' => $customers[4]['token']],
            'loyal' => ['name' => 'Priya', 'token' => $customers[5]['token']],
        ],
    ];
}
