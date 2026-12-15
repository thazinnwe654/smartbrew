<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
$pdo = sb_db();
$customer = sb_require_customer($pdo);
sb_header('Your guest pass', 'customer');
?>
<section class="wrap narrow page-intro">
  <p class="eyebrow">Guest pass</p>
  <h1><?= e($customer['display_name']) ?>, this pass brings you back.</h1>
  <p>Show this code on a return visit. It is a random token, not a face scan and not a payment code.</p>
</section>
<section class="wrap panel pass-card">
  <div id="guest-qr" data-qr="<?= e($customer['qr_token']) ?>"></div>
  <p class="token" aria-label="Guest pass code"><?= e(trim(chunk_split($customer['qr_token'], 4, ' '))) ?></p>
  <a class="btn btn-gold" href="<?= e(sb_url('recommend.php')) ?>">See my recommendation</a>
</section>
<?php sb_footer(false, '<script src="' . e(sb_asset('vendor/qrcode.min.js')) . '"></script>');