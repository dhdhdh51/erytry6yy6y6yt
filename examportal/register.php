<?php
require_once __DIR__ . '/config.php';
if (isLoggedIn()) redirect(SITE_URL . '/dashboard.php');

$errors = [];
$data   = ['name'=>'','email'=>'','phone'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $data['name']  = trim($_POST['name'] ?? '');
    $data['email'] = trim($_POST['email'] ?? '');
    $data['phone'] = trim($_POST['phone'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (!$data['name'])           $errors[] = 'Full name is required.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (strlen($data['phone']) < 10) $errors[] = 'Valid 10-digit mobile number required.';
    if (strlen($pass) < 6)        $errors[] = 'Password must be at least 6 characters.';
    if ($pass !== $pass2)         $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $db = getDB();
        $st = $db->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
        $st->execute([$data['email']]);
        if ($st->fetch()) {
            $errors[] = 'Email already registered. Please login.';
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $db->prepare("INSERT INTO users (name,email,phone,password) VALUES (?,?,?,?)")
               ->execute([$data['name'], $data['email'], $data['phone'], $hash]);
            $userId = $db->lastInsertId();
            $_SESSION['user_id'] = $userId;
            sendWelcomeEmail($data['email'], $data['name']);
            setFlash('success', 'Registration successful! Welcome to ExamPortal.');
            redirect(SITE_URL . '/dashboard.php');
        }
    }
}

$seoCfg = ['title' => getSetting('seo_register_title', 'Register'), 'url' => SITE_URL . '/register.php'];
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="auth-wrap">
  <div class="auth-card" style="max-width:480px">
    <div class="auth-header">
      <h1><i class="bi bi-person-plus-fill"></i> ExamPortal</h1>
      <p><?= t('register_title') ?></p>
    </div>
    <div class="auth-body">
      <?php foreach ($errors as $e): ?>
        <div class="alert alert-danger"><?= h($e) ?></div>
      <?php endforeach; ?>
      <form method="post" id="regForm">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="form-group">
          <label class="form-label"><i class="bi bi-person"></i> <?= t('name') ?></label>
          <input type="text" name="name" class="form-control" value="<?= h($data['name']) ?>" required placeholder="Ramesh Kumar">
        </div>
        <div class="form-group">
          <label class="form-label"><i class="bi bi-envelope"></i> <?= t('email') ?></label>
          <input type="email" name="email" class="form-control" value="<?= h($data['email']) ?>" required placeholder="ramesh@email.com">
        </div>
        <div class="form-group">
          <label class="form-label"><i class="bi bi-phone"></i> <?= t('phone') ?></label>
          <input type="tel" name="phone" class="form-control" value="<?= h($data['phone']) ?>" required placeholder="9876543210" maxlength="12">
        </div>
        <div class="form-group">
          <label class="form-label"><i class="bi bi-lock"></i> <?= t('password') ?></label>
          <input type="password" name="password" class="form-control" required placeholder="Min 6 characters" minlength="6">
        </div>
        <div class="form-group">
          <label class="form-label"><i class="bi bi-lock-fill"></i> <?= t('confirm_password') ?></label>
          <input type="password" name="password2" class="form-control" required placeholder="Repeat password">
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" id="regBtn">
          <i class="bi bi-person-check"></i> <?= t('register_btn') ?>
        </button>
      </form>
      <div class="auth-footer">
        <?= t('already_account') ?> <a href="<?= SITE_URL ?>/login.php"><strong><?= t('login_btn') ?></strong></a>
      </div>
    </div>
  </div>
</div>

<?php
$extraScripts = '<script>
document.getElementById("regForm").addEventListener("submit", function(){
  document.getElementById("regBtn").classList.add("btn-loading");
});
</script>';
require_once __DIR__ . '/includes/footer.php';
?>
