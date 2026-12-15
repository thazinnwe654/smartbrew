<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/src/seed.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sb_verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'login') {
        $password = (string) ($_POST['password'] ?? '');
        if (hash_equals((string) sb_config()['presenter_password'], $password)) {
            session_regenerate_id(true);
            $_SESSION['presenter_ok'] = true;
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        } else {
            sb_flash('error', 'That presenter password was not accepted.');
        }
        header('Location: ' . sb_url('presenter.php'));
        exit;
    }
    sb_require_presenter();
    if ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . sb_url('presenter.php'));
        exit;
    }
    if ($action === 'select') {
        $key = (string) ($_POST['demo_key'] ?? '');
        $stmt = sb_db()->prepare('SELECT id FROM customers WHERE demo_key = ? AND is_demo = 1');
        $stmt->execute([$key]);
        $id = (int) $stmt->fetchColumn();
        if ($id < 1) {
            sb_flash('error', 'That demonstration guest is not in the database.');
        } else {
            $_SESSION['customer_id'] = $id;
            unset($_SESSION['cart'], $_SESSION['reward_code'], $_SESSION['checkout_key']);
            header('Location: ' . sb_url('recommend.php'));
            exit;
        }
    }
    if ($action === 'fresh') {
        unset($_SESSION['customer_id'], $_SESSION['cart'], $_SESSION['reward_code'], $_SESSION['checkout_key'], $_SESSION['confirmation_id']);
        header('Location: ' . sb_url('register.php'));
        exit;
    }
    if ($action === 'welcome' || $action === 'reset_session') {
        foreach (array_keys($_SESSION) as $key) {
            if ($key === 'presenter_ok' || $key === 'csrf') {
                continue;
            }
            unset($_SESSION[$key]);
        }
        if ($action === 'reset_session') {
            sb_db()->exec('INSERT INTO demo_sessions (started_at, note) VALUES (NOW(), "Visitor session reset")');
        }
        header('Location: ' . sb_url('index.php'));
        exit;
    }
    if ($action === 'new_session') {
        foreach (array_keys($_SESSION) as $key) {
            if ($key === 'presenter_ok' || $key === 'csrf') {
                continue;
            }
            unset($_SESSION[$key]);
        }
        sb_db()->exec('INSERT INTO demo_sessions (started_at, note) VALUES (NOW(), "New exhibition session")');
        header('Location: ' . sb_url('index.php'));
        exit;
    }
    if ($action === 'restore') {
        if (($_POST['confirm'] ?? '') !== 'RESTORE') {
            sb_flash('error', 'Type RESTORE to confirm. Nothing was deleted.');
            header('Location: ' . sb_url('presenter.php'));
            exit;
        }
        set_time_limit(180);
        $stats = sb_seed(sb_db());
        sb_flash('success', 'Demonstration data restored. ' . (int) $stats['orders'] . ' historical orders are back. Live exhibition orders were removed.');
        header('Location: ' . sb_url('presenter.php'));
        exit;
    }
}

$logged = sb_presenter();
$health = $logged ? sb_ai_health() : ['ok' => false];
$demos = [];
$dbOk = false;
$model = null;
if ($logged) {
    try {
        $demos = sb_db()->query('SELECT id, display_name, demo_key, qr_token FROM customers WHERE is_demo = 1 ORDER BY id')->fetchAll();
        $dbOk = true;
        $model = sb_db()->query('SELECT version, algorithm, trained_at FROM model_versions WHERE is_active = 1 ORDER BY id DESC LIMIT 1')->fetch();
    } catch (Throwable $e) {
        sb_log($e->getMessage());
    }
}
sb_header('Presenter', 'owner');
?>
<section class="wrap page-intro">
  <p class="eyebrow">Exhibition control</p>
  <h1>Run the demonstration from here.</h1>
  <p>Guests never see this page from the café navigation. Keep this browser tab for yourself.</p>
</section>
<?php if (!$logged): ?>
  <form class="wrap panel narrow stack" method="post">
    <input type="hidden" name="csrf" value="<?= e(sb_csrf()) ?>">
    <input type="hidden" name="action" value="login">
    <label for="password">Presenter password</label>
    <input id="password" name="password" type="password" required autocomplete="current-password">
    <button class="btn btn-gold" type="submit">Unlock controls</button>
    <p class="fine">The password is in the installation guide and in config/settings.json on this computer.</p>
  </form>
<?php else: ?>
<section class="wrap kpi-grid">
  <article class="kpi"><p>Database</p><strong><?= $dbOk ? 'Ready' : 'Not ready' ?></strong></article>
  <article class="kpi"><p>Python service</p><strong><?= !empty($health['ok']) ? 'Online' : 'Offline' ?></strong></article>
  <article class="kpi"><p>Model</p><strong><?= e($model['version'] ?? 'Not recorded') ?></strong></article>
</section>
<section class="wrap presenter-grid">
  <article class="panel">
    <h2>Open a guest story</h2>
    <div class="stack">
      <?php foreach ($demos as $demo): ?>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(sb_csrf()) ?>">
          <input type="hidden" name="action" value="select">
          <input type="hidden" name="demo_key" value="<?= e($demo['demo_key']) ?>">
          <button class="btn btn-gold wide" type="submit"><?= e($demo['display_name']) ?> · <?= e($demo['demo_key']) ?></button>
        </form>
      <?php endforeach; ?>
      <form method="post"><input type="hidden" name="csrf" value="<?= e(sb_csrf()) ?>"><input type="hidden" name="action" value="fresh"><button class="btn btn-sage wide" type="submit">Create a fresh visitor</button></form>
    </div>
  </article>
  <article class="panel">
    <h2>Session</h2>
    <div class="stack">
      <form method="post"><input type="hidden" name="csrf" value="<?= e(sb_csrf()) ?>"><input type="hidden" name="action" value="welcome"><button class="btn btn-line wide" type="submit">Return to welcome screen</button></form>
      <form method="post"><input type="hidden" name="csrf" value="<?= e(sb_csrf()) ?>"><input type="hidden" name="action" value="new_session"><button class="btn btn-line wide" type="submit">Start a new demo session</button></form>
      <form method="post"><input type="hidden" name="csrf" value="<?= e(sb_csrf()) ?>"><input type="hidden" name="action" value="reset_session"><button class="btn btn-line wide" type="submit">Reset current visitor session</button></form>
      <a class="btn btn-line wide" href="<?= e(sb_url('index.php')) ?>">Launch visitor experience</a>
      <p class="fine">Reset clears this browser’s guest, cart, and recommendation cache. Completed orders stay in the database.</p>
    </div>
  </article>
  <article class="panel">
    <h2>Guest passes</h2>
    <?php foreach ($demos as $demo): ?>
      <p><strong><?= e($demo['display_name']) ?></strong><br><span class="token small"><?= e($demo['qr_token']) ?></span></p>
      <div class="mini-qr" data-qr="<?= e($demo['qr_token']) ?>"></div>
    <?php endforeach; ?>
  </article>
  <article class="panel danger-zone">
    <h2>Restore demonstration data</h2>
    <p>This reloads the original 100 guests and historical orders. Orders placed during the exhibition are removed. Source code, the Python model, and settings stay in place.</p>
    <form method="post" class="stack" data-once="1">
      <input type="hidden" name="csrf" value="<?= e(sb_csrf()) ?>">
      <input type="hidden" name="action" value="restore">
      <label for="confirm">Type RESTORE to confirm</label>
      <input id="confirm" name="confirm" autocomplete="off" required>
      <button class="btn btn-gold" type="submit">Restore seeded dataset</button>
    </form>
    <form method="post"><input type="hidden" name="csrf" value="<?= e(sb_csrf()) ?>"><input type="hidden" name="action" value="logout"><button class="btn btn-line" type="submit">Lock presenter screen</button></form>
  </article>
</section>
<section class="wrap panel guide">
  <h2>One-minute story</h2>
  <ol>
    <li>Open Maya, the afternoon iced-latte guest, and read the recommendation aloud.</li>
    <li>Order the suggested drink, or customize it, then use Demo Card at checkout.</li>
    <li>Show the loyalty balance, then open the dashboard for real totals.</li>
    <li>Create a fresh visitor with no history and compare the colder recommendation.</li>
    <li>If Python is stopped, refresh the suggestion and point out the offline message.</li>
  </ol>
</section>
<?php sb_footer(false, '<script src="' . e(sb_asset('vendor/qrcode.min.js')) . '"></script>'); endif; if (!$logged) { sb_footer(); }