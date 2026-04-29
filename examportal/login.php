<?php
require_once __DIR__ . '/config.php';
if (isLoggedIn()) redirect(SITE_URL . '/dashboard.php');

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Email and password are required.';
    } else {
        $db = getDB();
        $st = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $st->execute([$email]);
        $user = $st->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if (!$user['is_active']) {
                $error = 'Your account has been deactivated. Contact support.';
            } else {
                $_SESSION['user_id'] = $user['id'];
                $redirect = $_GET['redirect'] ?? SITE_URL . '/dashboard.php';
                redirect($redirect);
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$seoCfg = ['title' => getSetting('seo_login_title', 'Login'), 'url' => SITE_URL . '/login.php'];
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-header">
      <h1><i class="bi bi-mortarboard-fill"></i> ExamPortal</h1>
      <p><?= t('login_title') ?></p>
    </div>
    <div class="auth-body">
      <?php if ($error): ?>
        <div class="alert alert-danger"><?= h($error) ?></div>
      <?php endif; ?>
      <form method="post" id="loginForm">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="form-group">
          <label class="form-label"><i class="bi bi-envelope"></i> <?= t('email') ?></label>
          <input type="email" name="email" class="form-control" value="<?= h($email) ?>" required placeholder="your@email.com">
        </div>
        <div class="form-group">
          <label class="form-label"><i class="bi bi-lock"></i> <?= t('password') ?></label>
          <input type="password" name="password" class="form-control" required placeholder="••••••••">
        </div>
        <div style="text-align:right;margin-bottom:16px">
          <a href="<?= SITE_URL ?>/forgot-password.php" style="font-size:.88rem"><?= t('forgot_password') ?></a>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" id="loginBtn">
          <i class="bi bi-box-arrow-in-right"></i> <?= t('login_btn') ?>
        </button>
      </form>
      <div class="auth-footer">
        <?= t('no_account') ?> <a href="<?= SITE_URL ?>/register.php"><strong><?= t('register_btn') ?></strong></a>
      </div>
    </div>
  </div>
</div>

<?php
$extraScripts = '<script>
document.getElementById("loginForm").addEventListener("submit", function(){
  const btn = document.getElementById("loginBtn");
  btn.classList.add("btn-loading");
});
</script>';
require_once __DIR__ . '/includes/footer.php';
?>
