<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/cart.php';
$pdo = sb_db();
$customer = sb_require_customer($pdo);
$totals = sb_cart_totals($pdo, $customer);
if (!$totals['lines']) {
    header('Location: ' . sb_url('cart.php'));
    exit;
}
if (empty($_SESSION['checkout_key'])) {
    $_SESSION['checkout_key'] = bin2hex(random_bytes(16));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sb_verify_csrf();
    try {
        $order = sb_place_order($pdo, $customer, (string) ($_POST['method'] ?? ''), (string) ($_POST['idem'] ?? ''));
        $_SESSION['confirmation_id'] = (int) $order['id'];
        header('Location: ' . sb_url('confirmation.php'));
        exit;
    } catch (Throwable $e) {
        sb_log('checkout ' . $e->getMessage());
        $safe = $e instanceof RuntimeException ? $e->getMessage() : 'The order could not be saved. Please try once more.';
        sb_flash('error', $safe);
        header('Location: ' . sb_url('checkout.php'));
        exit;
    }
}
$points = sb_points($pdo, (int) $customer['id']);
sb_header('Checkout', 'customer');
?>
<section class="wrap page-intro">
  <p class="eyebrow">Simulated checkout</p>
  <h1>No real payment is taken.</h1>
  <p>Cash, card, and QR below are demonstration buttons for the exhibition.</p>
</section>
<section class="wrap cart-layout">
  <article class="panel">
    <h2><?= e($customer['display_name']) ?></h2>
    <ul class="plain">
      <?php foreach ($totals['lines'] as $line): ?>
        <li><span><?= (int) $line['quote']['qty'] ?> × <?= e($line['product']['name']) ?></span><span><?= e(mmk((int) $line['quote']['line_total'])) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <p>Subtotal <strong><?= e(mmk($totals['subtotal'])) ?></strong></p>
    <p>Reward <strong><?= $totals['discount'] ? e(mmk($totals['discount'])) : 'None' ?></strong></p>
    <p class="total">Total <strong><?= e(mmk($totals['total'])) ?></strong></p>
    <p class="fine">This order earns <?= (int) $totals['points'] ?> points. Current balance <?= (int) $points ?>.</p>
  </article>
  <form class="panel stack" method="post" data-once="1">
    <input type="hidden" name="csrf" value="<?= e(sb_csrf()) ?>">
    <input type="hidden" name="idem" value="<?= e($_SESSION['checkout_key']) ?>">
    <fieldset>
      <legend>Simulated payment</legend>
      <label class="choice"><input type="radio" name="method" value="demo_cash" checked required><span>Demo Cash</span></label>
      <label class="choice"><input type="radio" name="method" value="demo_card"><span>Demo Card</span></label>
      <label class="choice"><input type="radio" name="method" value="demo_qr"><span>Demo QR Payment</span></label>
    </fieldset>
    <button class="btn btn-gold" type="submit">Place simulated order</button>
    <a class="btn btn-line" href="<?= e(sb_url('cart.php')) ?>">Back to cart</a>
  </form>
</section>
<?php sb_footer();