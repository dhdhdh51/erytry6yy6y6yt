<?php
require_once __DIR__ . '/config.php';
if (isLoggedIn()) redirect(SITE_URL . '/dashboard.php');

$mode    = isset($_GET['token']) ? 'reset' : 'request';
$token   = $_GET['token'] ?? '';
$error   = '';
$success = '';

$db = getDB();

if ($mode === 'reset') {
    // Validate token
    $st = $db->prepare("SELECT * FROM password_resets WHERE token=? AND used=0 AND expires_at > NOW() LIMIT 1");
    $st->execute([$token]);
    $reset = $st->fetch();
    if (!$reset) {
        $error  = 'Invalid or expired reset link. Please request a new one.';
        $mode   = 'request';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    if ($mode === 'request') {
        $email = trim($_POST['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $st = $db->prepare("SELECT * FROM users WHERE email=? AND is_active=1 LIMIT 1");
            $st->execute([$email]);
            $user = $st->fetch();
            if ($user) {
                $tok = bin2hex(random_bytes(32));
                $db->prepare("INSERT INTO password_resets (email,token,expires_at) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 1 HOUR))")
                   ->execute([$email, $tok]);
                sendPasswordResetEmail($email, $user['name'], $tok);
            }
            // Always show success (don't reveal email existence)
            $success = 'If your email is registered, you will receive a reset link shortly.';
        }
    } else {
        // Process reset
        $pass  = $_POST['password'] ?? '';
        $pass2 = $_POST['password2'] ?? '';
        if (strlen($pass) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($pass !== $pass2) {
            $error = 'Passwords do not match.';
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $db->prepare("UPDATE users SET password=? WHERE email=?")->execute([$hash, $reset['email']]);
            $db->prepare("UPDATE password_resets SET used=1 WHERE token=?")->execute([$token]);
            setFlash('success', 'Password reset successfully! Please login.');
            redirect(SITE_URL . '/login.php');
        }
    }
}

$seoCfg = ['title' => 'Forgot Password', 'url' => SITE_URL . '/forgot-password.php'];
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-header">
      <h1><i class="bi bi-key-fill"></i> ExamPortal</h1>
      <p><?= $mode === 'reset' ? t('reset_password') : t('forgot_password') ?></p>
    </div>
    <div class="auth-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
      <?php if ($success): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>

      <?php if ($mode === 'request' && !$success): ?>
      <p style="color:var(--muted);font-size:.9rem;margin-bottom:20px">Enter your registered email and we'll send you a password reset link.</p>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="form-group">
          <label class="form-label"><i class="bi bi-envelope"></i> <?= t('email') ?></label>
          <input type="email" name="email" class="form-control" required placeholder="your@email.com">
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">
          <i class="bi bi-send"></i> <?= t('send_reset_link') ?>
        </button>
      </form>
      <?php elseif ($mode === 'reset'): ?>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="form-group">
          <label class="form-label"><i class="bi bi-lock"></i> <?= t('new_password') ?></label>
          <input type="password" name="password" class="form-control" required placeholder="Min 6 characters" minlength="6">
        </div>
        <div class="form-group">
          <label class="form-label"><i class="bi bi-lock-fill"></i> <?= t('confirm_password') ?></label>
          <input type="password" name="password2" class="form-control" required placeholder="Repeat password">
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">
          <i class="bi bi-check-circle"></i> <?= t('reset_password') ?>
        </button>
      </form>
      <?php endif; ?>
      <div class="auth-footer">
        <a href="<?= SITE_URL ?>/login.php"><i class="bi bi-arrow-left"></i> Back to Login</a>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
