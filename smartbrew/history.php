<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
$pdo = sb_db();
$customer = sb_require_customer($pdo);
$stmt = $pdo->prepare('SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC LIMIT 20');
$stmt->execute([(int) $customer['id']]);
$orders = $stmt->fetchAll();
sb_header('Orders', 'customer');
?>
<section class="wrap page-intro">
  <p class="eyebrow"><?= e($customer['display_name']) ?></p>
  <h1>Recent orders</h1>
</section>
<section class="wrap stack">
  <?php if (!$orders): ?>
    <div class="empty"><h2>No orders yet.</h2><a class="btn btn-gold" href="<?= e(sb_url('menu.php')) ?>">Order the first cup</a></div>
  <?php endif; ?>
  <?php foreach ($orders as $order):
      $items = $pdo->prepare('SELECT product_name, qty FROM order_items WHERE order_id = ?');
      $items->execute([(int) $order['id']]);
  ?>
    <article class="panel">
      <p class="eyebrow"><?= e($order['order_number']) ?> · <?= e(date('j M Y, H:i', strtotime($order['created_at']))) ?> · <?= (int) $order['is_seed'] ? 'Sample history' : 'This exhibition' ?></p>
      <h2><?= e(mmk((int) $order['total_mmk'])) ?></h2>
      <p><?php
        $bits = [];
        foreach ($items as $item) { $bits[] = (int) $item['qty'] . ' × ' . $item['product_name']; }
        echo e(implode(', ', $bits));
      ?></p>
    </article>
  <?php endforeach; ?>
</section>
<?php sb_footer();