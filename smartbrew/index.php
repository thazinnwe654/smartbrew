<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
if (isset($_GET['finish'])) {
    $presenter = !empty($_SESSION['presenter_ok']);
    $csrf = $_SESSION['csrf'] ?? bin2hex(random_bytes(32));
    $_SESSION = ['csrf' => $csrf];
    if ($presenter) {
        $_SESSION['presenter_ok'] = true;
    }
    header('Location: ' . sb_url('index.php'));
    exit;
}
$health = sb_ai_health();
sb_header('Welcome', 'customer');
?>
<section class="hero">
  <img class="hero-photo" src="<?= e(sb_asset('images/hero-coffee.jpg')) ?>" alt="A cup of coffee on the SmartBrew bar">
  <div class="hero-shade"></div>
  <div class="hero-copy">
    <p class="eyebrow light">SmartBrew AI</p>
    <h1>Your Coffee. Your Preferences. Smarter Service.</h1>
    <p class="lede">A small café can remember how you like to drink, suggest the next cup, and keep the visit personal — without a camera and without a cloud account.</p>
    <div class="hero-actions">
      <a class="btn btn-gold" href="<?= e(sb_url('identify.php')) ?>">Start Your Coffee Experience</a>
      <a class="btn btn-ghost" href="<?= e(sb_url('register.php')) ?>">Explore as New Customer</a>
    </div>
    <?php if (!empty($health['ok']) && !empty($health['model_loaded'])): ?>
      <p class="ai-pill ai-on"><i class="bi bi-cpu" aria-hidden="true"></i> Powered by Python AI</p>
    <?php elseif (!empty($health['ok'])): ?>
      <p class="ai-pill">Python service online · model not loaded</p>
    <?php else: ?>
      <p class="ai-pill">Python AI offline · ordering still works with in-store preferences</p>
    <?php endif; ?>
  </div>
</section>
<section class="wrap promise">
  <article><i class="bi bi-person-heart" aria-hidden="true"></i><h2>Recognize returning guests</h2><p>A private QR pass brings back a name, a usual order, and loyalty points.</p></article>
  <article><i class="bi bi-stars" aria-hidden="true"></i><h2>Suggest the next drink</h2><p>A local model ranks three cups. Guests can ignore every suggestion.</p></article>
  <article><i class="bi bi-bar-chart" aria-hidden="true"></i><h2>Show the café the pattern</h2><p>Sales, loyalty, and whether recommendations were actually ordered.</p></article>
</section>
<?php sb_footer();