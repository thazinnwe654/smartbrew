<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
$pdo = sb_db();
$customer = sb_require_customer($pdo);
$id = (int) ($_SESSION['confirmation_id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND customer_id = ?');
$stmt->execute([$id, (int) $customer['id']]);
$order = $stmt->fetch();
if (!$order) {
    header('Location: ' . sb_url('history.php'));
    exit;
}
$items = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$items->execute([(int) $order['id']]);
$points = sb_points($pdo, (int) $customer['id']);
sb_header('Order confirmed', 'customer');
?>
<section class="wrap confirm">
  <div class="check-pop" aria-hidden="true"><i class="bi bi-check-lg"></i></div>
  <p class="eyebrow">Order <?= e($order['order_number']) ?></p>
  <h1>Your cup is on the board, <?= e($customer['display_name']) ?>.</h1>
  <p class="lede">Illustrative preparation time: about <?= (int) $order['prep_minutes'] ?> minutes. This is a demonstration, not a live kitchen timer.</p>
  <article class="panel">
    <ul class="plain">
      <?php foreach ($items as $item): ?>
        <li><span><?= (int) $item['qty'] ?> × <?= e($item['product_name']) ?></span><span><?= e(mmk((int) $item['line_total_mmk'])) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <p class="total">Total <strong><?= e(mmk((int) $order['total_mmk'])) ?></strong></p>
    <p>Points earned <strong><?= (int) $order['points_earned'] ?></strong></p>
    <p>Loyalty balance <strong><?= (int) $points ?></strong></p>
  </article>
  <div class="btn-row">
    <a class="btn btn-gold" href="<?= e(sb_url('menu.php')) ?>">Start Another Order</a>
    <a class="btn btn-sage" href="<?= e(sb_url('rewards.php')) ?>">View My Rewards</a>
    <a class="btn btn-line" href="<?= e(sb_url('index.php?finish=1')) ?>">Finish Demo</a>
  </div>
</section>
<?php sb_footer();