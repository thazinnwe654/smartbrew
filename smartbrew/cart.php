<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/cart.php';
$pdo = sb_db();
$customer = sb_require_customer($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sb_verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $cart = sb_cart();
    if ($action === 'remove') {
        $id = (string) ($_POST['line_id'] ?? '');
        $cart = array_values(array_filter($cart, static fn($line) => $line['line_id'] !== $id));
        sb_save_cart($cart);
    } elseif ($action === 'qty') {
        $id = (string) ($_POST['line_id'] ?? '');
        $qty = (int) ($_POST['qty'] ?? 1);
        foreach ($cart as &$line) {
            if ($line['line_id'] === $id) {
                $line['qty'] = max(1, min(6, $qty));
            }
        }
        unset($line);
        sb_save_cart($cart);
    } elseif ($action === 'reward') {
        $code = (string) ($_POST['reward_code'] ?? '');
        if ($code === '') {
            unset($_SESSION['reward_code']);
        } else {
            $stmt = $pdo->prepare('SELECT * FROM loyalty_rewards WHERE code = ?');
            $stmt->execute([$code]);
            $reward = $stmt->fetch();
            if ($reward && sb_points($pdo, (int) $customer['id']) >= (int) $reward['points_cost']) {
                $_SESSION['reward_code'] = $reward['code'];
            } else {
                sb_flash('error', 'That reward is not available on this profile.');
            }
        }
    }
    header('Location: ' . sb_url('cart.php'));
    exit;
}

$totals = sb_cart_totals($pdo, $customer);
$rewards = $pdo->query('SELECT * FROM loyalty_rewards ORDER BY sort_order')->fetchAll();
$points = sb_points($pdo, (int) $customer['id']);
sb_header('Cart', 'customer');
?>
<section class="wrap page-intro">
  <p class="eyebrow">Your tray</p>
  <h1>Review the order.</h1>
</section>
<?php if (!$totals['lines']): ?>
  <section class="wrap empty"><img src="<?= e(sb_asset('images/croissant.jpg')) ?>" alt=""><h2>The tray is empty.</h2><p>Add a drink from the menu or take the suggestion made for you.</p><a class="btn btn-gold" href="<?= e(sb_url('menu.php')) ?>">Browse the menu</a></section>
<?php else: ?>
<section class="wrap cart-layout">
  <div class="stack">
    <?php foreach ($totals['lines'] as $line): ?>
      <article class="cart-line">
        <?= sb_product_media($line['product']) ?>
        <div>
          <h2><?= e($line['product']['name']) ?></h2>
          <p><?= e(sb_option_label($line['quote'])) ?></p>
          <p class="price"><?= e(mmk((int) $line['quote']['line_total'])) ?></p>
          <div class="btn-row">
            <form method="post" class="inline">
              <input type="hidden" name="csrf" value="<?= e(sb_csrf()) ?>">
              <input type="hidden" name="action" value="qty">
              <input type="hidden" name="line_id" value="<?= e($line['line_id']) ?>">
              <label class="sr-only" for="qty-<?= e($line['line_id']) ?>">Quantity</label>
              <input id="qty-<?= e($line['line_id']) ?>" name="qty" type="number" min="1" max="6" value="<?= (int) $line['quote']['qty'] ?>">
              <button class="btn btn-line" type="submit">Update</button>
            </form>
            <a class="btn btn-line" href="<?= e(sb_url('product.php?id=' . (int) $line['product_id'] . '&line=' . rawurlencode($line['line_id']))) ?>">Edit</a>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= e(sb_csrf()) ?>">
              <input type="hidden" name="action" value="remove">
              <input type="hidden" name="line_id" value="<?= e($line['line_id']) ?>">
              <button class="btn btn-line" type="submit">Remove</button>
            </form>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <aside class="panel summary">
    <h2>Total</h2>
    <p>Items <strong><?= e(mmk($totals['subtotal'])) ?></strong></p>
    <p>Reward <strong><?= $totals['discount'] ? '−' . e(mmk($totals['discount'])) : 'None' ?></strong></p>
    <p class="total">To pay <strong><?= e(mmk($totals['total'])) ?></strong></p>
    <p class="fine">Points from this order: <?= (int) $totals['points'] ?> · You have <?= (int) $points ?> points. Prices are whole kyat.</p>
    <form method="post" class="stack">
      <input type="hidden" name="csrf" value="<?= e(sb_csrf()) ?>">
      <input type="hidden" name="action" value="reward">
      <label for="reward_code">Loyalty reward</label>
      <select id="reward_code" name="reward_code">
        <option value="">No reward this time</option>
        <?php foreach ($rewards as $reward): ?>
          <option value="<?= e($reward['code']) ?>" <?= (($_SESSION['reward_code'] ?? '') === $reward['code']) ? 'selected' : '' ?> <?= $points < (int) $reward['points_cost'] ? 'disabled' : '' ?>><?= e($reward['name']) ?> · <?= (int) $reward['points_cost'] ?> pts</option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-line" type="submit">Apply reward</button>
    </form>
    <a class="btn btn-line" href="<?= e(sb_url('menu.php')) ?>">Continue shopping</a>
    <a class="btn btn-gold" href="<?= e(sb_url('checkout.php')) ?>">Proceed to checkout</a>
  </aside>
</section>
<?php endif; ?>
<?php sb_footer();