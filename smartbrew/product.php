<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/cart.php';
$pdo = sb_db();
$customer = sb_customer($pdo);
$product = sb_find_product($pdo, (int) ($_GET['id'] ?? 0));
if (!$product) {
    sb_flash('error', 'That item is not on the menu.');
    header('Location: ' . sb_url('menu.php'));
    exit;
}
$lineId = (string) ($_GET['line'] ?? '');
$existing = null;
if ($lineId !== '') {
    foreach (sb_cart() as $line) {
        if ($line['line_id'] === $lineId && (int) $line['product_id'] === (int) $product['id']) {
            $existing = $line;
        }
    }
}
$selected = $existing ?: sb_default_selection($product, $customer);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sb_verify_csrf();
    if (!$customer) {
        header('Location: ' . sb_url('identify.php'));
        exit;
    }
    if (!(int) $product['is_available']) {
        sb_flash('error', 'This item is not available today.');
        header('Location: ' . sb_url('menu.php'));
        exit;
    }
    $selection = [
        'size' => (string) ($_POST['size'] ?? ''),
        'temperature' => (string) ($_POST['temperature'] ?? ''),
        'sweetness' => (string) ($_POST['sweetness'] ?? ''),
        'milk' => (string) ($_POST['milk'] ?? ''),
        'shot' => isset($_POST['shot']),
        'syrup' => (string) ($_POST['syrup'] ?? 'none'),
        'whip' => isset($_POST['whip']),
        'qty' => (int) ($_POST['qty'] ?? 1),
    ];
    $quote = sb_quote($product, $selection);
    if ($quote['error']) {
        sb_flash('error', $quote['error']);
        header('Location: ' . sb_url('product.php?id=' . (int) $product['id']));
        exit;
    }
    $cart = sb_cart();
    $saved = false;
    foreach ($cart as &$line) {
        if ($lineId !== '' && $line['line_id'] === $lineId) {
            $line = ['line_id' => $lineId, 'product_id' => (int) $product['id']] + $selection;
            $saved = true;
        }
    }
    unset($line);
    if (!$saved) {
        $cart[] = ['line_id' => bin2hex(random_bytes(4)), 'product_id' => (int) $product['id']] + $selection;
    }
    sb_save_cart($cart);
    header('Location: ' . sb_url('cart.php'));
    exit;
}
$rules = sb_price_rules();
sb_header($product['name'], 'customer');
?>
<section class="wrap product-hero">
  <div class="photo large"><?= sb_product_media($product) ?></div>
  <div>
    <p class="eyebrow"><?= e($product['category']) ?> · <?= (int) $product['is_available'] ? 'Available' : 'Unavailable today' ?></p>
    <h1><?= e($product['name']) ?></h1>
    <p class="lede"><?= e($product['description']) ?></p>
    <p class="price display" id="live-price" data-base="<?= (int) $product['base_price_mmk'] ?>"><?= e(mmk((int) $product['base_price_mmk'])) ?></p>
    <?php if ((int) $product['is_available']): ?>
    <form method="post" class="stack" id="custom-form"
      data-allow-size="<?= (int) $product['allow_size'] ?>"
      data-allow-milk="<?= (int) $product['allow_milk'] ?>"
      data-allow-shot="<?= (int) $product['allow_shot'] ?>"
      data-allow-syrup="<?= (int) $product['allow_syrup'] ?>"
      data-allow-whip="<?= (int) $product['allow_whip'] ?>">
      <input type="hidden" name="csrf" value="<?= e(sb_csrf()) ?>">
      <?php if ((int) $product['allow_size']): ?>
        <fieldset><legend>Size</legend><div class="choice-row">
          <?php foreach (['S' => 'Small', 'M' => 'Medium', 'L' => 'Large'] as $value => $label): ?>
            <label class="choice"><input type="radio" name="size" value="<?= e($value) ?>" <?= $selected['size'] === $value ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
          <?php endforeach; ?>
        </div></fieldset>
      <?php endif; ?>
      <?php $temps = sb_temps($product); if ($temps): ?>
        <fieldset><legend>Temperature</legend><div class="choice-row">
          <?php foreach (['hot' => 'Hot', 'iced' => 'Iced'] as $value => $label): ?>
            <label class="choice <?= in_array($value, $temps, true) ? '' : 'is-disabled' ?>"><input type="radio" name="temperature" value="<?= e($value) ?>" <?= $selected['temperature'] === $value ? 'checked' : '' ?> <?= in_array($value, $temps, true) ? '' : 'disabled' ?>><span><?= e($label) ?></span></label>
          <?php endforeach; ?>
        </div></fieldset>
      <?php endif; ?>
      <?php if ((int) $product['allow_sweet']): ?>
        <fieldset><legend>Sweetness</legend><div class="choice-row">
          <?php foreach (SB_SWEETNESS as $value => $label): ?>
            <label class="choice"><input type="radio" name="sweetness" value="<?= e($value) ?>" <?= $selected['sweetness'] === $value ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
          <?php endforeach; ?>
        </div></fieldset>
      <?php endif; ?>
      <?php if ((int) $product['allow_milk']): ?>
        <fieldset><legend>Milk</legend><div class="choice-row">
          <?php foreach (SB_MILKS as $value => $label): ?>
            <label class="choice"><input type="radio" name="milk" value="<?= e($value) ?>" <?= $selected['milk'] === $value ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
          <?php endforeach; ?>
        </div></fieldset>
      <?php endif; ?>
      <?php if ((int) $product['allow_shot'] || (int) $product['allow_syrup'] || (int) $product['allow_whip']): ?>
        <fieldset><legend>Extras</legend><div class="choice-row">
          <?php if ((int) $product['allow_shot']): ?><label class="choice"><input type="checkbox" name="shot" value="1" <?= !empty($selected['shot']) ? 'checked' : '' ?>><span>Extra shot</span></label><?php endif; ?>
          <?php if ((int) $product['allow_whip']): ?><label class="choice"><input type="checkbox" name="whip" value="1" <?= !empty($selected['whip']) ? 'checked' : '' ?>><span>Whipped cream</span></label><?php endif; ?>
        </div>
        <?php if ((int) $product['allow_syrup']): ?>
          <label for="syrup">Syrup</label>
          <select id="syrup" name="syrup">
            <?php foreach (SB_SYRUPS as $value => $label): ?>
              <option value="<?= e($value) ?>" <?= ($selected['syrup'] ?? 'none') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
        </fieldset>
      <?php endif; ?>
      <label for="qty">Quantity</label>
      <input id="qty" name="qty" type="number" min="1" max="6" value="<?= (int) ($selected['qty'] ?? 1) ?>">
      <button class="btn btn-gold" type="submit"><?= $existing ? 'Update cup' : 'Add to cart' ?></button>
    </form>
    <?php endif; ?>
  </div>
</section>
<script>window.SB_PRICE = <?= json_encode($rules, JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<?php sb_footer();