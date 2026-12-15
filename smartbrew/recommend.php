<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/cart.php';
$pdo = sb_db();
$customer = sb_require_customer($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sb_verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'refresh') {
        unset($_SESSION['reco_' . $customer['id']]);
        header('Location: ' . sb_url('recommend.php'));
        exit;
    }
    if ($action === 'skip') {
        $eventId = (int) ($_SESSION['reco_' . $customer['id']]['payload']['event_id'] ?? 0);
        if ($eventId) {
            $pdo->prepare('UPDATE recommendation_events SET outcome = "rejected" WHERE id = ? AND customer_id = ? AND outcome = "pending"')->execute([$eventId, (int) $customer['id']]);
            unset($_SESSION['reco_' . $customer['id']]);
        }
        header('Location: ' . sb_url('menu.php'));
        exit;
    }
    if ($action === 'add') {
        $product = sb_find_product($pdo, (int) ($_POST['product_id'] ?? 0));
        if (!$product || !(int) $product['is_available']) {
            sb_flash('error', 'That drink is not available.');
            header('Location: ' . sb_url('recommend.php'));
            exit;
        }
        $selection = sb_default_selection($product, $customer);
        $quote = sb_quote($product, $selection);
        $cart = sb_cart();
        $cart[] = ['line_id' => bin2hex(random_bytes(4)), 'product_id' => (int) $product['id']] + $selection;
        sb_save_cart($cart);
        header('Location: ' . sb_url('cart.php'));
        exit;
    }
}

$payload = sb_ai_predict($pdo, $customer);
$ids = array_map(static fn($row) => (int) $row['product_id'], $payload['recommendations']);
$products = sb_load_products($pdo, $ids);
$source = (string) $payload['source'];
sb_header('For you', 'customer');
?>
<section class="wrap page-intro">
  <p class="eyebrow">Welcome back</p>
  <h1 class="rise">Welcome back, <?= e($customer['display_name']) ?>!</h1>
  <p class="lede"><?= e(sb_greeting_line()) ?></p>
  <?php if ($source === 'php_fallback'): ?>
    <p class="ai-pill">Python AI is offline. These picks use the in-store preference match.</p>
  <?php elseif ($source === 'baseline'): ?>
    <p class="ai-pill ai-on">Python service is online. This profile is using the preference baseline.</p>
  <?php else: ?>
    <p class="ai-pill ai-on"><i class="bi bi-cpu" aria-hidden="true"></i> Recommended by the local Python model <?= e((string) ($payload['model_version'] ?? '')) ?></p>
  <?php endif; ?>
</section>
<section class="wrap reco-grid">
  <?php foreach ($payload['recommendations'] as $index => $rec):
      $product = $products[(int) $rec['product_id']] ?? null;
      if (!$product) { continue; }
      $codes = $rec['explanation_codes'] ?? [];
      $scoreLabel = $source === 'ml' ? 'Model score' : 'Preference score';
  ?>
    <article class="reco-card <?= $index === 0 ? 'featured rise' : '' ?>">
      <div class="photo"><?= sb_product_media($product) ?></div>
      <div class="reco-body">
        <p class="eyebrow"><?= $index === 0 ? 'Recommended for you' : 'Also worth a look' ?></p>
        <h2><?= e($product['name']) ?></h2>
        <p><?= e(sb_explain(is_array($codes) ? $codes : [], $product, $customer)) ?></p>
        <p class="price"><?= e(mmk((int) $product['base_price_mmk'])) ?> <span>from</span></p>
        <p class="score"><?= e($scoreLabel) ?> <?= e(number_format((float) $rec['score'] * 100, 1)) ?> · not a calibrated probability</p>
        <div class="btn-row">
          <form method="post">
            <input type="hidden" name="csrf" value="<?= e(sb_csrf()) ?>">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <button class="btn btn-gold" type="submit"><?= $index === 0 ? 'Order My Favorite' : 'Add this' ?></button>
          </form>
          <a class="btn btn-line" href="<?= e(sb_url('product.php?id=' . (int) $product['id'])) ?>">Customize Drink</a>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
</section>
<section class="wrap btn-row end-row">
  <a class="btn btn-sage" href="<?= e(sb_url('menu.php')) ?>">Explore Other Drinks</a>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(sb_csrf()) ?>">
    <input type="hidden" name="action" value="skip">
    <button class="btn btn-line" type="submit">Not these — show the menu</button>
  </form>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(sb_csrf()) ?>">
    <input type="hidden" name="action" value="refresh">
    <button class="btn btn-line" type="submit">Refresh suggestion</button>
  </form>
</section>
<?php sb_footer();