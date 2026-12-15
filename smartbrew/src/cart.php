<?php
declare(strict_types=1);

function sb_cart(): array
{
    return array_values($_SESSION['cart'] ?? []);
}

function sb_save_cart(array $lines): void
{
    $_SESSION['cart'] = array_values($lines);
}

function sb_find_product(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function sb_cart_totals(PDO $pdo, ?array $customer): array
{
    $subtotal = 0;
    $hasSize = false;
    $lines = [];
    foreach (sb_cart() as $line) {
        $product = sb_find_product($pdo, (int) $line['product_id']);
        if (!$product || !(int) $product['is_available']) {
            continue;
        }
        $quote = sb_quote($product, $line);
        if ($quote['error']) {
            continue;
        }
        $subtotal += $quote['line_total'];
        $hasSize = $hasSize || (int) $product['allow_size'] === 1;
        $line['quote'] = $quote;
        $line['product'] = $product;
        $lines[] = $line;
    }
    $discount = 0;
    $reward = null;
    $code = $_SESSION['reward_code'] ?? '';
    if ($code !== '' && $customer) {
        $stmt = $pdo->prepare('SELECT * FROM loyalty_rewards WHERE code = ?');
        $stmt->execute([$code]);
        $reward = $stmt->fetch() ?: null;
        if ($reward && sb_points($pdo, (int) $customer['id']) >= (int) $reward['points_cost']) {
            $discount = sb_reward_discount($reward, $subtotal, $hasSize);
        } else {
            $reward = null;
            unset($_SESSION['reward_code']);
        }
    }
    $total = max(0, $subtotal - $discount);
    $per = (int) (sb_config()['loyalty']['mmk_per_point'] ?? 1000);
    return [
        'lines' => $lines,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'total' => $total,
        'reward' => $reward,
        'points' => intdiv($total, max(1, $per)),
        'has_size' => $hasSize,
    ];
}

function sb_place_order(PDO $pdo, array $customer, string $method, string $idem): array
{
    $allowed = ['demo_cash', 'demo_card', 'demo_qr'];
    if (!in_array($method, $allowed, true)) {
        throw new RuntimeException('Choose a simulated payment.');
    }
    if (!preg_match('/^[a-zA-Z0-9-]{16,48}$/', $idem)) {
        throw new RuntimeException('Checkout reference was not valid.');
    }
    $existing = $pdo->prepare('SELECT * FROM orders WHERE idempotency_key = ?');
    $existing->execute([$idem]);
    $already = $existing->fetch();
    if ($already) {
        if ((int) $already['customer_id'] !== (int) $customer['id']) {
            throw new RuntimeException('This checkout was already used.');
        }
        return $already;
    }
    $totals = sb_cart_totals($pdo, $customer);
    if (!$totals['lines']) {
        throw new RuntimeException('Your cart is empty.');
    }

    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare('SELECT id FROM customers WHERE id = ? FOR UPDATE');
        $lock->execute([(int) $customer['id']]);
        if (!$lock->fetch()) {
            throw new RuntimeException('Guest profile was not found.');
        }
        $balStmt = $pdo->prepare('SELECT balance_after FROM loyalty_transactions WHERE customer_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE');
        $balStmt->execute([(int) $customer['id']]);
        $balance = (int) ($balStmt->fetchColumn() ?: 0);
        $reward = $totals['reward'];
        $discount = 0;
        if ($reward) {
            if ($balance < (int) $reward['points_cost']) {
                throw new RuntimeException('Not enough loyalty points for that reward.');
            }
            $discount = sb_reward_discount($reward, $totals['subtotal'], $totals['has_size']);
            if ($discount < 1) {
                throw new RuntimeException('That reward does not apply to this cart.');
            }
        }
        $total = $totals['subtotal'] - $discount;
        $per = (int) (sb_config()['loyalty']['mmk_per_point'] ?? 1000);
        $earned = intdiv($total, max(1, $per));
        $qty = 0;
        foreach ($totals['lines'] as $line) {
            $qty += (int) $line['quote']['qty'];
        }
        $prep = min(20, 6 + ($qty * 2));
        $number = 'SB' . date('ymdHis') . random_int(10, 99);
        $insert = $pdo->prepare('INSERT INTO orders
            (order_number, customer_id, status, subtotal_mmk, discount_mmk, total_mmk, points_earned, reward_code, idempotency_key, is_seed, prep_minutes, created_at)
            VALUES (?, ?, "confirmed", ?, ?, ?, ?, ?, ?, 0, ?, NOW())');
        $insert->execute([
            $number, (int) $customer['id'], $totals['subtotal'], $discount, $total, $earned,
            $reward['code'] ?? null, $idem, $prep,
        ]);
        $orderId = (int) $pdo->lastInsertId();
        $itemStmt = $pdo->prepare('INSERT INTO order_items
            (order_id, product_id, product_name, qty, size_code, temperature, sweetness, milk, extras, unit_price_mmk, line_total_mmk)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $accepted = null;
        $recommended = array_map('intval', explode(',', (string) ($_SESSION['reco_' . $customer['id']]['payload']['recommendations'][0]['product_id'] ?? '')));
        $recoIds = [];
        foreach ($_SESSION['reco_' . $customer['id']]['payload']['recommendations'] ?? [] as $rec) {
            $recoIds[] = (int) $rec['product_id'];
        }
        $customized = false;
        foreach ($totals['lines'] as $line) {
            $q = $line['quote'];
            $itemStmt->execute([
                $orderId, (int) $line['product_id'], $line['product']['name'], $q['qty'], $q['size'],
                $q['temperature'], $q['sweetness'], $q['milk'], $q['extras'], $q['unit_price'], $q['line_total'],
            ]);
            if (in_array((int) $line['product_id'], $recoIds, true)) {
                $accepted = (int) $line['product_id'];
                $product = $line['product'];
                $defaults = sb_default_selection($product, $customer);
                if (($q['size'] ?? null) !== ($defaults['size'] ?: null) || ($q['temperature'] ?? null) !== ($defaults['temperature'] ?: null) || (int) $q['shot'] === 1 || ($q['syrup'] ?? 'none') !== 'none' || (int) $q['whip'] === 1) {
                    $customized = true;
                }
            }
        }
        $pay = $pdo->prepare('INSERT INTO payments (order_id, method, amount_mmk, status, created_at) VALUES (?, ?, ?, "simulated", NOW())');
        $pay->execute([$orderId, $method, $total]);
        if ($reward) {
            $balance -= (int) $reward['points_cost'];
            if ($balance < 0) {
                throw new RuntimeException('Loyalty balance cannot go below zero.');
            }
            $pdo->prepare('INSERT INTO loyalty_transactions (customer_id, order_id, points_delta, balance_after, reason, note, is_seed, created_at) VALUES (?, ?, ?, ?, "redeem", ?, 0, NOW())')
                ->execute([(int) $customer['id'], $orderId, -1 * (int) $reward['points_cost'], $balance, $reward['name']]);
            $pdo->prepare('INSERT INTO reward_redemptions (customer_id, order_id, reward_code, points_spent, created_at) VALUES (?, ?, ?, ?, NOW())')
                ->execute([(int) $customer['id'], $orderId, $reward['code'], (int) $reward['points_cost']]);
        }
        $balance += $earned;
        $pdo->prepare('INSERT INTO loyalty_transactions (customer_id, order_id, points_delta, balance_after, reason, note, is_seed, created_at) VALUES (?, ?, ?, ?, "earn", "Order points", 0, NOW())')
            ->execute([(int) $customer['id'], $orderId, $earned, $balance]);
        $_SESSION['last_order_pk'] = $orderId;
        $outcome = 'rejected';
        if ($accepted) {
            $outcome = $customized ? 'customized' : 'accepted';
        } elseif (!$recoIds) {
            $outcome = 'ignored';
        }
        $upd = $pdo->prepare('UPDATE recommendation_events SET outcome = ?, accepted_product_id = ?, order_id = ? WHERE id = ? AND customer_id = ? AND outcome = "pending"');
        $eventId = (int) ($_SESSION['reco_' . $customer['id']]['payload']['event_id'] ?? 0);
        if ($eventId > 0) {
            $upd->execute([$outcome, $accepted, $orderId, $eventId, (int) $customer['id']]);
        }
        $pdo->commit();
        unset($_SESSION['cart'], $_SESSION['reward_code'], $_SESSION['checkout_key'], $_SESSION['reco_' . $customer['id']]);
        $order = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $order->execute([$orderId]);
        return $order->fetch();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException && str_contains($e->getMessage(), 'uq_orders_idem')) {
            $existing->execute([$idem]);
            $already = $existing->fetch();
            if ($already) {
                return $already;
            }
        }
        throw $e;
    }
}
