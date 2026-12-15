<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
$pdo = sb_db();
$customer = sb_require_customer($pdo);
$points = sb_points($pdo, (int) $customer['id']);
$rewards = $pdo->query('SELECT * FROM loyalty_rewards ORDER BY sort_order')->fetchAll();
$next = null;
foreach ($rewards as $reward) {
    if ((int) $reward['points_cost'] > $points) {
        $next = $reward;
        break;
    }
}
$goal = $next ? (int) $next['points_cost'] : 50;
$progress = min(100, (int) round($points / max(1, $goal) * 100));
$ledger = $pdo->prepare('SELECT * FROM loyalty_transactions WHERE customer_id = ? ORDER BY id DESC LIMIT 12');
$ledger->execute([(int) $customer['id']]);
sb_header('Rewards', 'customer');
?>
<section class="rewards-hero">
  <div class="wrap">
    <p class="eyebrow light">Loyalty</p>
    <h1><?= (int) $points ?> points</h1>
    <p>Earn 1 point for every 1,000 MMK on a simulated order. Points live in a ledger, so a reward cannot be spent twice.</p>
    <div class="progress" role="progressbar" aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100">
      <span style="width:<?= $progress ?>%"></span>
    </div>
    <p><?= $next ? e($next['points_cost'] - $points) . ' points to ' . e($next['name']) : 'Every listed reward is unlocked.' ?></p>
  </div>
</section>
<section class="wrap reward-grid">
  <?php foreach ($rewards as $reward): $ready = $points >= (int) $reward['points_cost']; ?>
    <article class="panel reward-card <?= $ready ? 'ready' : '' ?>">
      <p class="eyebrow"><?= (int) $reward['points_cost'] ?> points</p>
      <h2><?= e($reward['name']) ?></h2>
      <p><?= e($reward['description']) ?></p>
      <p class="fine"><?= $ready ? 'Available at checkout' : 'Keep visiting to unlock' ?></p>
    </article>
  <?php endforeach; ?>
</section>
<section class="wrap panel">
  <h2>Recent loyalty activity</h2>
  <?php if (!$ledger->rowCount() && $points === 0): ?>
    <p>No points yet. Your first simulated order starts the ledger.</p>
  <?php else: ?>
    <ul class="plain">
      <?php foreach ($ledger as $row): ?>
        <li><span><?= e($row['note'] ?: $row['reason']) ?> · <?= e(date('j M Y', strtotime($row['created_at']))) ?></span><span><?= (int) $row['points_delta'] > 0 ? '+' : '' ?><?= (int) $row['points_delta'] ?></span></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <a class="btn btn-line" href="<?= e(sb_url('pass.php')) ?>">Show my guest pass</a>
</section>
<?php sb_footer();