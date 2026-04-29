<?php
require_once __DIR__ . '/config.php';
$status = $_GET['status'] ?? '';
$txnid  = $_GET['txnid'] ?? '';
$msg    = $_GET['msg'] ?? '';
$seoCfg = ['title' => 'Payment ' . ucfirst($status), 'robots' => 'noindex'];
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="page-header">
  <div class="container">
    <h1>Payment <?= ucfirst(h($status)) ?></h1>
  </div>
</div>

<div class="page-content">
  <div class="container" style="max-width:600px">
    <div class="card" style="padding:48px;text-align:center">
      <?php if ($status === 'success'): ?>
      <i class="bi bi-check-circle-fill" style="font-size:4rem;color:var(--green)"></i>
      <h2 style="margin:20px 0 8px;color:var(--green)">Payment Successful!</h2>
      <p style="color:var(--muted)">Your premium access has been activated. You can now access all paid exams.</p>
      <?php if ($txnid): ?><p style="font-size:.85rem;color:var(--muted)">Transaction ID: <strong><?= h($txnid) ?></strong></p><?php endif; ?>
      <div style="display:flex;gap:12px;justify-content:center;margin-top:28px;flex-wrap:wrap">
        <a href="<?= SITE_URL ?>/exams.php" class="btn btn-primary btn-lg">
          <i class="bi bi-journals"></i> Browse All Exams
        </a>
        <a href="<?= SITE_URL ?>/dashboard.php" class="btn btn-outline">
          <i class="bi bi-speedometer2"></i> Dashboard
        </a>
      </div>
      <?php elseif ($status === 'failed'): ?>
      <i class="bi bi-x-circle-fill" style="font-size:4rem;color:var(--primary)"></i>
      <h2 style="margin:20px 0 8px;color:var(--primary)">Payment Failed</h2>
      <?php if ($msg): ?><p style="color:var(--muted)"><?= h($msg) ?></p><?php endif; ?>
      <div style="display:flex;gap:12px;justify-content:center;margin-top:28px;flex-wrap:wrap">
        <a href="<?= SITE_URL ?>/payment.php" class="btn btn-primary btn-lg">
          <i class="bi bi-arrow-repeat"></i> Try Again
        </a>
        <a href="<?= SITE_URL ?>/exams.php" class="btn btn-outline">Browse Free Exams</a>
      </div>
      <?php else: ?>
      <i class="bi bi-exclamation-circle" style="font-size:4rem;color:var(--accent)"></i>
      <h2 style="margin:20px 0 8px">Something Went Wrong</h2>
      <p style="color:var(--muted)">If your payment was deducted, contact support with your transaction details.</p>
      <a href="<?= SITE_URL ?>/" class="btn btn-primary btn-lg" style="margin-top:24px">Go Home</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
