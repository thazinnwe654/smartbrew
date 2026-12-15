<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
$pdo = sb_db();
$categories = $pdo->query('SELECT DISTINCT category FROM products ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
if (!$categories) {
    sb_fail('The menu is empty. Run scripts/init.php to load the exhibition data.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sb_verify_csrf();
    $name = trim((string) ($_POST['display_name'] ?? ''));
    $category = (string) ($_POST['category'] ?? '');
    $temperature = (string) ($_POST['temperature'] ?? 'either');
    $sweetness = (string) ($_POST['sweetness'] ?? 'medium');
    $milk = (string) ($_POST['milk'] ?? 'dairy');
    if (!preg_match('/^[\p{L}\p{M} .\'-]{2,40}$/u', $name)) {
        sb_flash('error', 'Use a display name of 2–40 letters.');
        header('Location: ' . sb_url('register.php'));
        exit;
    }
    if (!in_array($category, $categories, true) || !isset(SB_SWEETNESS[$sweetness]) || !in_array($temperature, ['hot', 'iced', 'either'], true) || !isset(SB_MILKS[$milk])) {
        sb_flash('error', 'Choose a preference from the list.');
        header('Location: ' . sb_url('register.php'));
        exit;
    }
    $token = bin2hex(random_bytes(32));
    $pdo->beginTransaction();
    $pdo->prepare('INSERT INTO customers (display_name, qr_token, is_demo, is_seed, created_at) VALUES (?, ?, 0, 0, NOW())')->execute([$name, $token]);
    $id = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO customer_preferences (customer_id, category, temperature, sweetness, milk) VALUES (?, ?, ?, ?, ?)')->execute([$id, $category, $temperature, $sweetness, $milk]);
    $pdo->commit();
    $_SESSION['customer_id'] = $id;
    unset($_SESSION['cart'], $_SESSION['reward_code']);
    header('Location: ' . sb_url('pass.php'));
    exit;
}

sb_header('New guest', 'customer');
?>
<section class="wrap narrow page-intro">
  <p class="eyebrow">New guest</p>
  <h1>How should we make the first cup?</h1>
  <p>This profile stays on this computer. No email or phone number is collected.</p>
</section>
<form class="wrap panel form-grid" method="post">
  <input type="hidden" name="csrf" value="<?= e(sb_csrf()) ?>">
  <label for="display_name">Display name</label>
  <input id="display_name" name="display_name" required maxlength="40" placeholder="Alex">
  <fieldset>
    <legend>Preferred category</legend>
    <div class="choice-row">
      <?php foreach ($categories as $i => $category): ?>
        <label class="choice"><input type="radio" name="category" value="<?= e($category) ?>" <?= $i === 0 ? 'required' : '' ?>><span><?= e($category) ?></span></label>
      <?php endforeach; ?>
    </div>
  </fieldset>
  <fieldset>
    <legend>Temperature</legend>
    <div class="choice-row">
      <?php foreach (['hot' => 'Hot', 'iced' => 'Iced', 'either' => 'Either'] as $value => $label): ?>
        <label class="choice"><input type="radio" name="temperature" value="<?= e($value) ?>" <?= $value === 'either' ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
      <?php endforeach; ?>
    </div>
  </fieldset>
  <fieldset>
    <legend>Sweetness</legend>
    <div class="choice-row">
      <?php foreach (SB_SWEETNESS as $value => $label): ?>
        <label class="choice"><input type="radio" name="sweetness" value="<?= e($value) ?>" <?= $value === 'medium' ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
      <?php endforeach; ?>
    </div>
  </fieldset>
  <fieldset>
    <legend>Milk</legend>
    <div class="choice-row">
      <?php foreach (SB_MILKS as $value => $label): ?>
        <label class="choice"><input type="radio" name="milk" value="<?= e($value) ?>" <?= $value === 'dairy' ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
      <?php endforeach; ?>
    </div>
  </fieldset>
  <button class="btn btn-gold" type="submit">Create my guest pass</button>
</form>
<?php sb_footer();