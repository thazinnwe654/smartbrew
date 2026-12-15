<?php
declare(strict_types=1);

function sb_explain(array $codes, array $product, ?array $customer): string
{
    $sentences = [];
    $temp = $customer['temperature'] ?? '';
    if (in_array('COLD_START', $codes, true)) {
        $sentences[] = 'This pick follows your stated preferences and what other guests enjoy.';
    }
    if (in_array('FREQUENT_CHOICE', $codes, true)) {
        $sentences[] = 'It sits close to drinks you choose most often.';
    }
    if (in_array('TIME_OF_DAY', $codes, true) && in_array('MATCHES_TEMPERATURE', $codes, true)) {
        $word = $temp === 'hot' ? 'hot' : 'iced';
        $sentences[] = 'You often choose ' . $word . ' coffee around this time of day.';
    } elseif (in_array('TIME_OF_DAY', $codes, true)) {
        $sentences[] = 'Guests with a similar visit time often enjoy this style.';
    } elseif (in_array('MATCHES_TEMPERATURE', $codes, true)) {
        $sentences[] = 'It matches the temperature you prefer.';
    }
    if (in_array('MATCHES_CATEGORY', $codes, true)) {
        $sentences[] = 'The ' . strtolower((string) ($product['category'] ?? 'coffee')) . ' category fits your profile.';
    }
    if (in_array('MATCHES_SWEETNESS', $codes, true)) {
        $sentences[] = 'The flavor leans toward the sweetness you asked for.';
    }
    if (in_array('RECENT_REPEAT', $codes, true)) {
        $sentences[] = 'You ordered something like this on a recent visit.';
    }
    if (in_array('POPULAR_NOW', $codes, true) && !$sentences) {
        $sentences[] = 'This is one of the café’s current favorites.';
    }
    if (!$sentences) {
        $sentences[] = 'A balanced pick from your profile and the menu.';
    }
    return implode(' ', array_slice(array_unique($sentences), 0, 2));
}

function sb_ai_health(): array
{
    $cached = $_SESSION['ai_health'] ?? null;
    if (is_array($cached) && ($cached['at'] ?? 0) > time() - 15) {
        return $cached;
    }
    $result = ['ok' => false, 'model_version' => null, 'algorithm' => null, 'at' => time()];
    $url = rtrim(sb_config()['ai']['base_url'], '/') . '/health';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 1,
        CURLOPT_TIMEOUT => 1.5,
    ]);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw !== false && $code === 200) {
        $data = json_decode($raw, true);
        if (is_array($data) && ($data['status'] ?? '') === 'ok') {
            $result['ok'] = true;
            $result['model_version'] = $data['model_version'] ?? null;
            $result['algorithm'] = $data['algorithm'] ?? null;
            $result['model_loaded'] = !empty($data['model_loaded']);
        }
    }
    $_SESSION['ai_health'] = $result;
    return $result;
}

function sb_php_baseline(PDO $pdo, array $customer): array
{
    $started = microtime(true);
    $products = $pdo->query('SELECT * FROM products WHERE is_available = 1')->fetchAll();
    $byId = [];
    foreach ($products as $product) {
        $byId[(int) $product['id']] = $product;
    }
    $pop = $pdo->query('SELECT product_id, COUNT(*) c FROM order_items GROUP BY product_id')->fetchAll();
    $popularity = [];
    $max = 1;
    foreach ($pop as $row) {
        $popularity[(int) $row['product_id']] = (int) $row['c'];
        $max = max($max, (int) $row['c']);
    }
    $hist = $pdo->prepare('SELECT oi.product_id, p.category, oi.temperature, o.created_at
        FROM order_items oi
        JOIN orders o ON o.id = oi.order_id
        JOIN products p ON p.id = oi.product_id
        WHERE o.customer_id = ?
        ORDER BY o.created_at DESC
        LIMIT 40');
    $hist->execute([(int) $customer['id']]);
    $history = $hist->fetchAll();
    $freq = [];
    $hours = [];
    foreach ($history as $row) {
        $pid = (int) $row['product_id'];
        $freq[$pid] = ($freq[$pid] ?? 0) + 1;
    }
    $hourStmt = $pdo->prepare('SELECT HOUR(created_at) h, COUNT(*) c FROM orders WHERE customer_id = ? GROUP BY HOUR(created_at)');
    $hourStmt->execute([(int) $customer['id']]);
    foreach ($hourStmt as $row) {
        $hours[(int) $row['h']] = (int) $row['c'];
    }
    $now = (int) date('G');
    $scored = [];
    foreach ($byId as $id => $product) {
        $codes = [];
        $score = ($popularity[$id] ?? 0) / $max * 0.35;
        if (($customer['category'] ?? '') === $product['category']) {
            $score += 0.28;
            $codes[] = 'MATCHES_CATEGORY';
        }
        $temps = sb_temps($product);
        $pref = $customer['temperature'] ?? 'either';
        if ($temps && ($pref === 'either' || in_array($pref, $temps, true))) {
            $score += 0.12;
            $codes[] = 'MATCHES_TEMPERATURE';
        }
        if (($customer['sweetness'] ?? '') === 'high' && in_array($product['category'], ['Frappé', 'Mocha', 'Tea & cocoa'], true)) {
            $score += 0.1;
            $codes[] = 'MATCHES_SWEETNESS';
        }
        if (($customer['sweetness'] ?? '') === 'none' && in_array($product['category'], ['Espresso', 'Americano', 'Cold Brew'], true)) {
            $score += 0.1;
            $codes[] = 'MATCHES_SWEETNESS';
        }
        if (($freq[$id] ?? 0) >= 2) {
            $score += min(0.3, $freq[$id] / 12);
            $codes[] = 'FREQUENT_CHOICE';
        }
        $typical = $hours ? array_keys($hours, max($hours))[0] : $now;
        if (abs($typical - $now) <= 2) {
            $score += 0.08;
            $codes[] = 'TIME_OF_DAY';
        }
        if (!$codes) {
            $codes[] = 'POPULAR_NOW';
        }
        if (count($history) < 3) {
            $codes[] = 'COLD_START';
        }
        $scored[] = ['product_id' => $id, 'score' => round(min($score, 0.99), 4), 'explanation_codes' => array_values(array_unique($codes))];
    }
    usort($scored, static fn($a, $b) => $b['score'] <=> $a['score']);
    $top = array_slice($scored, 0, 3);
    return [
        'customer_id' => (int) $customer['id'],
        'recommendations' => $top,
        'model_version' => null,
        'source' => 'php_fallback',
        'inference_ms' => (int) round((microtime(true) - $started) * 1000),
    ];
}

function sb_ai_predict(PDO $pdo, array $customer, bool $force = false): array
{
    $cacheKey = 'reco_' . $customer['id'];
    if (!$force && !empty($_SESSION[$cacheKey]['payload']) && ($_SESSION[$cacheKey]['at'] ?? 0) > time() - 600) {
        return $_SESSION[$cacheKey]['payload'];
    }
    $payload = null;
    $url = rtrim(sb_config()['ai']['base_url'], '/') . '/predict';
    $body = json_encode(['customer_id' => (int) $customer['id'], 'hour' => (int) date('G')], JSON_THROW_ON_ERROR);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 1,
        CURLOPT_TIMEOUT => (float) (sb_config()['ai']['timeout_seconds'] ?? 2.5),
    ]);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw !== false && $code === 200) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded) && !empty($decoded['recommendations']) && in_array($decoded['source'] ?? '', ['ml', 'baseline'], true)) {
            $payload = $decoded;
        }
    }
    if ($payload === null) {
        $payload = sb_php_baseline($pdo, $customer);
    }
    $ids = [];
    foreach ($payload['recommendations'] as $row) {
        $ids[] = (int) $row['product_id'];
    }
    $ids = array_values(array_unique(array_filter($ids)));
    if (!$ids) {
        $payload = sb_php_baseline($pdo, $customer);
        $ids = array_map(static fn($row) => (int) $row['product_id'], $payload['recommendations']);
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id FROM products WHERE is_available = 1 AND id IN ($placeholders)");
    $stmt->execute($ids);
    $valid = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    $payload['recommendations'] = array_values(array_filter(
        $payload['recommendations'],
        static fn($row) => in_array((int) $row['product_id'], $valid, true)
    ));
    if (count($payload['recommendations']) < 1) {
        $payload = sb_php_baseline($pdo, $customer);
    }
    $source = $payload['source'] === 'ml' ? 'ml' : ($payload['source'] === 'baseline' ? 'baseline' : 'php_fallback');
    $insert = $pdo->prepare('INSERT INTO recommendation_events
        (customer_id, source, model_version, product_ids, scores, explanation_codes, outcome, inference_ms, is_seed, created_at)
        VALUES (?, ?, ?, ?, ?, ?, "pending", ?, 0, NOW())');
    $codes = [];
    $scores = [];
    $pids = [];
    foreach ($payload['recommendations'] as $row) {
        $pids[] = (int) $row['product_id'];
        $scores[] = $row['score'];
        foreach ($row['explanation_codes'] ?? [] as $code) {
            $codes[] = (string) $code;
        }
    }
    $insert->execute([
        (int) $customer['id'],
        $source,
        $payload['model_version'] ?? null,
        implode(',', $pids),
        implode(',', $scores),
        implode(',', array_slice(array_unique($codes), 0, 12)),
        (int) ($payload['inference_ms'] ?? 0),
    ]);
    $payload['event_id'] = (int) $pdo->lastInsertId();
    $payload['source'] = $source;
    $_SESSION[$cacheKey] = ['at' => time(), 'payload' => $payload];
    return $payload;
}

function sb_load_products(PDO $pdo, array $ids): array
{
    if (!$ids) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $map = [];
    foreach ($stmt as $row) {
        $map[(int) $row['id']] = $row;
    }
    return $map;
}

function sb_mark_recommendation(PDO $pdo, array $customer, array $cartProductIds, ?int $acceptedId, string $outcome): void
{
    $cacheKey = 'reco_' . $customer['id'];
    $eventId = (int) ($_SESSION[$cacheKey]['payload']['event_id'] ?? 0);
    if ($eventId < 1) {
        return;
    }
    $stmt = $pdo->prepare('UPDATE recommendation_events
        SET outcome = ?, accepted_product_id = ?, order_id = ?
        WHERE id = ? AND customer_id = ? AND outcome = "pending"');
    $stmt->execute([$outcome, $acceptedId, $_SESSION['last_order_pk'] ?? null, $eventId, (int) $customer['id']]);
    unset($_SESSION[$cacheKey]);
}
