<?php
require_once __DIR__ . '/config.php';
requireLogin();
$user = currentUser();

if ($user['is_paid'] || $user['is_free']) {
    setFlash('success', 'You already have premium access!');
    redirect(SITE_URL . '/exams.php');
}

$amount     = getSetting('payu_amount', '9');
$payuKey    = getSetting('payu_key', PAYU_KEY);
$payuSalt   = getSetting('payu_salt', PAYU_SALT);
$payuMode   = getSetting('payu_mode', PAYU_MODE);
$payuUrl    = $payuMode === 'live' ? PAYU_LIVE_URL : PAYU_TEST_URL;

$txnid      = 'EP' . time() . rand(100,999);
$productinfo = 'ExamPortal Premium Access';
$firstname  = explode(' ', $user['name'])[0];

$params = [
    'key'         => $payuKey,
    'txnid'       => $txnid,
    'amount'      => number_format((float)$amount, 2, '.', ''),
    'productinfo' => $productinfo,
    'firstname'   => $firstname,
    'email'       => $user['email'],
    'phone'       => $user['phone'],
    'surl'        => SITE_URL . '/payment-callback.php',
    'furl'        => SITE_URL . '/payment-callback.php',
    'udf1'        => (string)$user['id'],
    'udf2'        => '', 'udf3'=>'', 'udf4'=>'', 'udf5'=>'',
];
$params['hash'] = payuHash($params, $payuSalt);

// Store txnid
$db = getDB();
$db->prepare("INSERT INTO payments (user_id,txnid,amount,status) VALUES (?,?,?,'pending')")
   ->execute([$user['id'], $txnid, $amount]);

$seoCfg = ['title' => 'Get Premium Access', 'url' => SITE_URL . '/payment.php'];
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="page-header">
  <div class="container">
    <h1><i class="bi bi-star-fill"></i> <?= t('payment_title') ?></h1>
    <p>One-time payment. Lifetime access to all exams.</p>
  </div>
</div>

<div class="page-content">
  <div class="container">
    <div class="payment-card" style="display:grid;grid-template-columns:1fr 1fr">
      <!-- Features -->
      <div class="payment-features">
        <h3 style="color:var(--secondary);margin-bottom:20px"><i class="bi bi-star"></i> <?= t('payment_features') ?></h3>
        <?php
        $features = [
          'Access to ALL paid mock tests',
          'UP Police, SSC GD, Railway, UP TET and more',
          'Bilingual (Hindi + English) questions',
          'Detailed explanations for every question',
          'Unlimited attempts per exam',
          'Full result analysis and history',
          'Download admit card simulation',
          'Future exam updates included',
        ];
        foreach ($features as $f): ?>
        <div class="feature-item">
          <i class="bi bi-check-circle-fill feature-icon"></i>
          <span><?= h($f) ?></span>
        </div>
        <?php endforeach; ?>
        <div style="margin-top:28px;padding:16px;background:var(--bg);border-radius:8px;font-size:.85rem;color:var(--muted)">
          <i class="bi bi-shield-lock"></i> Secure payment via PayU. Your data is protected with 256-bit encryption.
        </div>
      </div>

      <!-- Checkout -->
      <div class="payment-checkout">
        <div class="price-box">
          <div style="font-size:.9rem;opacity:.8;margin-bottom:4px">One-Time Payment</div>
          <div style="font-size:.8rem;opacity:.6;text-decoration:line-through;margin-bottom:8px">₹99</div>
          <div class="price-amount"><span class="price-currency">₹</span><?= h($amount) ?></div>
          <div class="price-desc">Lifetime Access to All Exams</div>
        </div>

        <div style="background:var(--white);border-radius:10px;padding:20px;margin-bottom:20px">
          <div style="display:flex;justify-content:space-between;margin-bottom:8px;font-size:.9rem">
            <span>ExamPortal Premium</span><span>₹<?= h($amount) ?></span>
          </div>
          <div style="display:flex;justify-content:space-between;color:var(--green);font-size:.9rem;margin-bottom:12px">
            <span>Discount (90% off)</span><span>-₹<?= 99 - (int)$amount ?></span>
          </div>
          <div style="border-top:1px solid var(--border);padding-top:12px;display:flex;justify-content:space-between;font-weight:700;font-size:1.05rem">
            <span>Total</span><span style="color:var(--primary)">₹<?= h($amount) ?></span>
          </div>
        </div>

        <?php if ($payuMode === 'test'): ?>
        <div class="alert alert-warning" style="font-size:.82rem">
          <i class="bi bi-exclamation-triangle"></i> <strong>Test Mode Active.</strong> Use test card: 4111 1111 1111 1111
        </div>
        <?php endif; ?>

        <form action="<?= h($payuUrl) ?>" method="post" id="payuForm">
          <?php foreach ($params as $k => $v): ?>
          <input type="hidden" name="<?= h($k) ?>" value="<?= h($v) ?>">
          <?php endforeach; ?>
          <button type="submit" class="btn btn-primary btn-lg btn-block">
            <i class="bi bi-credit-card"></i> <?= t('pay_now') ?> ₹<?= h($amount) ?>
          </button>
        </form>
        <div style="text-align:center;margin-top:12px;font-size:.8rem;color:var(--muted)">
          <i class="bi bi-lock-fill"></i> Secured by PayU Payment Gateway
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
