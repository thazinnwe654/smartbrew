<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
$pdo = sb_db();
$q = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$categories = $pdo->query('SELECT DISTINCT category FROM products ORDER BY FIELD(category, "Espresso","Americano","Latte","Cappuccino","Mocha","Cold Brew","Frappé","Tea & cocoa","Bakery")')->fetchAll(PDO::FETCH_COLUMN);
$sql = 'SELECT * FROM products WHERE 1=1';
$params = [];
if ($category !== '') {
    $sql .= ' AND category = ?';
    $params[] = $category;
}
if ($q !== '') {
    $sql .= ' AND (name LIKE ? OR description LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$sql .= ' ORDER BY is_featured DESC, category, name';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
sb_header('Menu', 'customer');
?>
<section class="wrap page-intro">
  <p class="eyebrow">The menu</p>
  <h1>Twenty-three cups and a small bakery.</h1>
  <form class="search-row" method="get">
    <label class="sr-only" for="q">Search the menu</label>
    <input id="q" name="q" value="<?= e($q) ?>" placeholder="Search drinks or bakery">
    <?php if ($category !== ''): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
    <button class="btn btn-gold" type="submit">Search</button>
  </form>
  <div class="chips" role="list">
    <a class="chip <?= $category === '' ? 'on' : '' ?>" href="<?= e(sb_url('menu.php')) ?>">All</a>
    <?php foreach ($categories as $cat): ?>
      <a class="chip <?= $category === $cat ? 'on' : '' ?>" href="<?= e(sb_url('menu.php?category=' . rawurlencode($cat))) ?>"><?= e($cat) ?></a>
    <?php endforeach; ?>
  </div>
</section>
<section class="wrap product-grid">
  <?php if (!$products): ?>
    <div class="empty"><img src="<?= e(sb_asset('images/mark.jpg')) ?>" alt=""><h2>Nothing matches that search.</h2><p>Try another word, or browse all categories.</p></div>
  <?php endif; ?>
  <?php foreach ($products as $product): ?>
    <article class="product-card">
      <a href="<?= e(sb_url('product.php?id=' . (int) $product['id'])) ?>"><?= sb_product_media($product) ?></a>
      <div class="product-copy">
        <p class="eyebrow"><?= e($product['category']) ?> · <?= (int) $product['is_available'] ? 'Available' : 'Unavailable' ?></p>
        <h2><a href="<?= e(sb_url('product.php?id=' . (int) $product['id'])) ?>"><?= e($product['name']) ?></a></h2>
        <p><?= e($product['description']) ?></p>
        <div class="product-foot">
          <strong><?= e(mmk((int) $product['base_price_mmk'])) ?></strong>
          <?php if ((int) $product['is_available']): ?>
            <a class="btn btn-line" href="<?= e(sb_url('product.php?id=' . (int) $product['id'])) ?>">Customize</a>
          <?php else: ?>
            <span class="fine">Not served today</span>
          <?php endif; ?>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
</section>
<?php sb_footer();