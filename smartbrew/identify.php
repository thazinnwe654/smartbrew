<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
$pdo = sb_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sb_verify_csrf();
    $attempts = (int) ($_SESSION['id_attempts'] ?? 0);
    if ($attempts > 40) {
        sb_flash('error', 'Too many lookups. Ask the presenter to reset this browser session.');
        header('Location: ' . sb_url('identify.php'));
        exit;
    }
    $_SESSION['id_attempts'] = $attempts + 1;
    $token = strtolower(preg_replace('/[^a-f0-9]/', '', (string) ($_POST['token'] ?? '')) ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        sb_flash('error', 'Enter the full guest pass code, or scan the QR code.');
        header('Location: ' . sb_url('identify.php'));
        exit;
    }
    $stmt = $pdo->prepare('SELECT id, display_name FROM customers WHERE qr_token = ?');
    $stmt->execute([$token]);
    $row = $stmt->fetch();
    if (!$row) {
        sb_flash('error', 'That guest pass was not recognized.');
        header('Location: ' . sb_url('identify.php'));
        exit;
    }
    $_SESSION['customer_id'] = (int) $row['id'];
    unset($_SESSION['cart'], $_SESSION['reward_code'], $_SESSION['id_attempts']);
    header('Location: ' . sb_url('recommend.php'));
    exit;
}

sb_header('Find your visit', 'customer');
?>
<section class="wrap narrow page-intro">
  <p class="eyebrow">Step 2 · Guest pass</p>
  <h1>Welcome back, or start fresh.</h1>
  <p>Scan a SmartBrew guest pass. Nothing here uses a face, a phone number, or an email address.</p>
</section>
<section class="wrap split">
  <article class="panel">
    <h2>Scan a pass</h2>
    <div id="qr-reader" data-scan="1"></div>
    <form method="post" id="scan-form" class="stack">
      <input type="hidden" name="csrf" value="<?= e(sb_csrf()) ?>">
      <label for="token">Or type the pass code</label>
      <input id="token" name="token" autocomplete="off" inputmode="text" placeholder="64-character code" required>
      <button class="btn btn-gold" type="submit">Find my profile</button>
    </form>
  </article>
  <article class="panel quiet">
    <h2>New at the café?</h2>
    <p>Tell us a display name and how you like your drink. We will make a guest pass you can reuse today.</p>
    <a class="btn btn-sage" href="<?= e(sb_url('register.php')) ?>">Create a guest profile</a>
    <p class="fine">Demonstration profiles are opened from the presenter screen so the guest flow stays uncluttered.</p>
  </article>
</section>
<?php
sb_footer(false, '<script src="' . e(sb_asset('vendor/html5-qrcode.min.js')) . '"></script>');
