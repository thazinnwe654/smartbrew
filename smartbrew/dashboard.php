<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
sb_require_presenter();
$pdo = sb_db();
$from = $_GET['from'] ?? '2025-11-01';
$to = $_GET['to'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $from = '2025-11-01';
    $to = date('Y-m-d');
}
$range = [$from . ' 00:00:00', $to . ' 23:59:59'];
$sum = $pdo->prepare('SELECT COUNT(*) orders, COALESCE(SUM(total_mmk),0) sales FROM orders WHERE status = "confirmed" AND created_at BETWEEN ? AND ?');
$sum->execute($range);
$kpi = $sum->fetch();
$orders = (int) $kpi['orders'];
$sales = (int) $kpi['sales'];
$aov = $orders ? intdiv($sales, $orders) : 0;
$active = $pdo->prepare('SELECT COUNT(DISTINCT customer_id) FROM orders WHERE created_at BETWEEN ? AND ?');
$active->execute($range);
$activeCount = (int) $active->fetchColumn();
$repeat = $pdo->prepare('SELECT COUNT(*) FROM (SELECT customer_id FROM orders WHERE created_at BETWEEN ? AND ? GROUP BY customer_id HAVING COUNT(*) > 1) t');
$repeat->execute($range);
$repeatCount = (int) $repeat->fetchColumn();
$issued = $pdo->prepare('SELECT COALESCE(SUM(points_delta),0) FROM loyalty_transactions WHERE points_delta > 0 AND created_at BETWEEN ? AND ?');
$issued->execute($range);
$pointsIssued = (int) $issued->fetchColumn();
$acc = $pdo->prepare('SELECT outcome, COUNT(*) c FROM recommendation_events WHERE outcome IN ("accepted","customized","rejected") AND created_at BETWEEN ? AND ? GROUP BY outcome');
$acc->execute($range);
$outcomes = ['accepted' => 0, 'customized' => 0, 'rejected' => 0];
foreach ($acc as $row) { $outcomes[$row['outcome']] = (int) $row['c']; }
$decided = array_sum($outcomes);
$acceptRate = $decided ? round($outcomes['accepted'] / $decided * 100, 1) : 0;
$daily = $pdo->prepare('SELECT DATE(created_at) d, SUM(total_mmk) sales FROM orders WHERE created_at BETWEEN ? AND ? GROUP BY DATE(created_at) ORDER BY d');
$daily->execute($range);
$dailyRows = $daily->fetchAll();
$cats = $pdo->prepare('SELECT p.category, SUM(oi.line_total_mmk) sales FROM order_items oi JOIN orders o ON o.id = oi.order_id JOIN products p ON p.id = oi.product_id WHERE o.created_at BETWEEN ? AND ? GROUP BY p.category ORDER BY sales DESC');
$cats->execute($range);
$top = $pdo->prepare('SELECT oi.product_name, SUM(oi.qty) qty, SUM(oi.line_total_mmk) sales FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.created_at BETWEEN ? AND ? GROUP BY oi.product_id, oi.product_name ORDER BY qty DESC LIMIT 5');
$top->execute($range);
$hours = $pdo->prepare('SELECT HOUR(created_at) h, COUNT(*) c FROM orders WHERE created_at BETWEEN ? AND ? GROUP BY HOUR(created_at) ORDER BY h');
$hours->execute($range);
$hourMap = array_fill(0, 24, 0);
foreach ($hours as $row) { $hourMap[(int) $row['h']] = (int) $row['c']; }
$split = $pdo->prepare('SELECT SUM(CASE WHEN first_at >= ? THEN 1 ELSE 0 END) new_c, SUM(CASE WHEN first_at < ? THEN 1 ELSE 0 END) returning_c FROM (SELECT customer_id, MIN(created_at) first_at FROM orders GROUP BY customer_id) t WHERE customer_id IN (SELECT DISTINCT customer_id FROM orders WHERE created_at BETWEEN ? AND ?)');
$split->execute([$range[0], $range[0], $range[0], $range[1]]);
$splitRow = $split->fetch() ?: ['new_c' => 0, 'returning_c' => 0];
$recent = $pdo->prepare('SELECT o.order_number, o.total_mmk, o.created_at, c.display_name, o.is_seed FROM orders o JOIN customers c ON c.id = o.customer_id WHERE o.created_at BETWEEN ? AND ? ORDER BY o.created_at DESC LIMIT 8');
$recent->execute($range);
$model = $pdo->query('SELECT * FROM model_versions WHERE is_active = 1 ORDER BY id DESC LIMIT 1')->fetch();
$health = sb_ai_health();
$charts = [
    'daily' => ['labels' => array_column($dailyRows, 'd'), 'values' => array_map('intval', array_column($dailyRows, 'sales'))],
    'categories' => ['labels' => array_column($cats->fetchAll(), 'category'), 'values' => []],
];
$catRows = $pdo->prepare('SELECT p.category, SUM(oi.line_total_mmk) sales FROM order_items oi JOIN orders o ON o.id = oi.order_id JOIN products p ON p.id = oi.product_id WHERE o.created_at BETWEEN ? AND ? GROUP BY p.category ORDER BY sales DESC');
$catRows->execute($range);
$catData = $catRows->fetchAll();
$topRows = $top->fetchAll();
$charts = [
    'daily' => ['labels' => array_column($dailyRows, 'd'), 'values' => array_map('intval', array_column($dailyRows, 'sales'))],
    'categories' => ['labels' => array_column($catData, 'category'), 'values' => array_map('intval', array_column($catData, 'sales'))],
    'top' => ['labels' => array_column($topRows, 'product_name'), 'values' => array_map('intval', array_column($topRows, 'qty'))],
    'hours' => ['labels' => array_map(static fn($h) => sprintf('%02d', $h), range(0, 23)), 'values' => array_values($hourMap)],
    'guests' => ['labels' => ['New in range', 'Already known'], 'values' => [(int) $splitRow['new_c'], (int) $splitRow['returning_c']]],
    'reco' => ['labels' => ['Accepted', 'Customized', 'Rejected'], 'values' => array_values($outcomes)],
];
sb_header('Dashboard', 'owner');
?>
<section class="wrap page-intro">
  <p class="eyebrow">Business owner</p>
  <h1>How the café is doing.</h1>
  <form class="search-row" method="get">
    <label for="from">From</label>
    <input id="from" type="date" name="from" value="<?= e($from) ?>">
    <label for="to">To</label>
    <input id="to" type="date" name="to" value="<?= e($to) ?>">
    <button class="btn btn-gold" type="submit">Apply</button>
  </form>
</section>
<section class="wrap kpi-grid">
  <?php
  $cards = [
    ['Total sales', mmk($sales)],
    ['Total orders', number_format($orders)],
    ['Average order', mmk($aov)],
    ['Active customers', number_format($activeCount)],
    ['Repeat customers', number_format($repeatCount)],
    ['Points issued', number_format($pointsIssued)],
    ['Recommendation acceptance', $acceptRate . '%'],
  ];
  foreach ($cards as $card): ?>
    <article class="kpi"><p><?= e($card[0]) ?></p><strong><?= e($card[1]) ?></strong></article>
  <?php endforeach; ?>
</section>
<section class="wrap chart-grid">
  <article class="panel"><h2>Daily sales</h2><canvas id="chart-daily"></canvas></article>
  <article class="panel"><h2>Sales by category</h2><canvas id="chart-categories"></canvas></article>
  <article class="panel"><h2>Top five products</h2><canvas id="chart-top"></canvas></article>
  <article class="panel"><h2>Orders by hour</h2><canvas id="chart-hours"></canvas></article>
  <article class="panel"><h2>New and returning guests</h2><canvas id="chart-guests"></canvas></article>
  <article class="panel"><h2>Recommendation outcomes</h2><canvas id="chart-reco"></canvas></article>
</section>
<section class="wrap cart-layout">
  <article class="panel">
    <h2>Recent transactions</h2>
    <ul class="plain">
      <?php foreach ($recent as $row): ?>
        <li><span><?= e($row['display_name']) ?> · <?= e($row['order_number']) ?><?= (int) $row['is_seed'] ? '' : ' · live' ?></span><span><?= e(mmk((int) $row['total_mmk'])) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </article>
  <article class="panel">
    <h2>Model</h2>
    <?php if ($model): $metrics = json_decode((string) $model['metrics_json'], true) ?: []; ?>
      <p><strong><?= e($model['algorithm']) ?></strong></p>
      <p>Version <?= e($model['version']) ?> · trained <?= e($model['trained_at']) ?></p>
      <p>Holdout top-1 <?= e((string) ($metrics['top1'] ?? 'n/a')) ?> · top-3 <?= e((string) ($metrics['top3'] ?? 'n/a')) ?></p>
      <p>Baseline top-1 <?= e((string) ($metrics['baseline_top1'] ?? 'n/a')) ?> · baseline top-3 <?= e((string) ($metrics['baseline_top3'] ?? 'n/a')) ?></p>
      <p class="fine"><?= e((string) ($metrics['why'] ?? '')) ?></p>
    <?php else: ?>
      <p>No trained model is recorded yet. Start the Python service after training.</p>
    <?php endif; ?>
    <p class="fine"><?= !empty($health['ok']) ? 'Python service is responding.' : 'Python service is not responding. The guest screen uses the PHP fallback.' ?></p>
  </article>
</section>
<script type="application/json" id="chart-data"><?= json_encode($charts, JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php sb_footer(true);