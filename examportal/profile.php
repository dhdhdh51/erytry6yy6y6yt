<?php
require_once __DIR__ . '/config.php';
requireLogin();
$user = currentUser();
$db   = getDB();
$lang = getLang();

$profileMsg = $passMsg = '';
$profileErr = $passErr = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $name  = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if (!$name) { $profileErr = 'Name is required.'; }
        elseif (strlen($phone) < 10) { $profileErr = 'Valid phone required.'; }
        else {
            $db->prepare("UPDATE users SET name=?,phone=? WHERE id=?")->execute([$name,$phone,$user['id']]);
            $_SESSION['user_name'] = $name;
            $profileMsg = 'Profile updated successfully!';
            $user = currentUser(); // refresh
        }
    } elseif ($action === 'password') {
        $old  = $_POST['old_password'] ?? '';
        $new  = $_POST['new_password'] ?? '';
        $conf = $_POST['confirm_password'] ?? '';
        if (!password_verify($old, $user['password'])) { $passErr = 'Old password is incorrect.'; }
        elseif (strlen($new) < 6) { $passErr = 'New password must be at least 6 characters.'; }
        elseif ($new !== $conf) { $passErr = 'New passwords do not match.'; }
        else {
            $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new, PASSWORD_BCRYPT), $user['id']]);
            $passMsg = 'Password changed successfully!';
        }
    }
}

$seoCfg = ['title' => 'My Profile', 'url' => SITE_URL . '/profile.php'];
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="page-header">
  <div class="container">
    <h1><i class="bi bi-person-circle"></i> <?= t('profile_title') ?></h1>
    <p><?= h($user['email']) ?></p>
  </div>
</div>

<div class="page-content">
  <div class="container" style="max-width:760px">
    <!-- Profile Info -->
    <div class="card" style="margin-bottom:24px">
      <div class="admin-card-header"><h3><i class="bi bi-person"></i> <?= t('update_profile') ?></h3></div>
      <div style="padding:28px">
        <?php if ($profileMsg): ?><div class="alert alert-success"><?= h($profileMsg) ?></div><?php endif; ?>
        <?php if ($profileErr): ?><div class="alert alert-danger"><?= h($profileErr) ?></div><?php endif; ?>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <input type="hidden" name="action" value="profile">
          <div class="form-group">
            <label class="form-label"><?= t('name') ?></label>
            <input type="text" name="name" class="form-control" value="<?= h($user['name']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label"><?= t('email') ?></label>
            <input type="email" class="form-control" value="<?= h($user['email']) ?>" disabled>
            <div class="form-hint">Email cannot be changed.</div>
          </div>
          <div class="form-group">
            <label class="form-label"><?= t('phone') ?></label>
            <input type="tel" name="phone" class="form-control" value="<?= h($user['phone']) ?>" required maxlength="12">
          </div>
          <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> <?= t('save_changes') ?></button>
        </form>
      </div>
    </div>

    <!-- Change Password -->
    <div class="card" style="margin-bottom:24px">
      <div class="admin-card-header"><h3><i class="bi bi-key"></i> <?= t('change_password') ?></h3></div>
      <div style="padding:28px">
        <?php if ($passMsg): ?><div class="alert alert-success"><?= h($passMsg) ?></div><?php endif; ?>
        <?php if ($passErr): ?><div class="alert alert-danger"><?= h($passErr) ?></div><?php endif; ?>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <input type="hidden" name="action" value="password">
          <div class="form-group">
            <label class="form-label"><?= t('old_password') ?></label>
            <input type="password" name="old_password" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label"><?= t('new_password') ?></label>
            <input type="password" name="new_password" class="form-control" required minlength="6">
          </div>
          <div class="form-group">
            <label class="form-label"><?= t('confirm_password') ?></label>
            <input type="password" name="confirm_password" class="form-control" required>
          </div>
          <button type="submit" class="btn btn-secondary"><i class="bi bi-lock"></i> Change Password</button>
        </form>
      </div>
    </div>

    <!-- Account Info -->
    <div class="card">
      <div class="admin-card-header"><h3><i class="bi bi-info-circle"></i> Account Info</h3></div>
      <div style="padding:28px">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
          <div><div style="color:var(--muted);font-size:.82rem">Member Since</div><div style="font-weight:600"><?= date('d M Y', strtotime($user['created_at'])) ?></div></div>
          <div><div style="color:var(--muted);font-size:.82rem">Account Status</div><div><span class="badge badge-<?= $user['is_active'] ? 'success' : 'danger' ?>"><?= $user['is_active'] ? 'Active' : 'Inactive' ?></span></div></div>
          <div><div style="color:var(--muted);font-size:.82rem">Premium Access</div><div>
            <?php if ($user['is_paid'] || $user['is_free']): ?>
              <span class="badge badge-success"><i class="bi bi-patch-check-fill"></i> Active</span>
            <?php else: ?>
              <span class="badge badge-warning">Not Purchased</span>
              <a href="<?= SITE_URL ?>/payment.php" class="btn btn-sm btn-gold" style="margin-left:8px">Upgrade ₹<?= getSetting('payu_amount','9') ?></a>
            <?php endif; ?>
          </div></div>
          <?php if ($user['paid_at']): ?>
          <div><div style="color:var(--muted);font-size:.82rem">Paid On</div><div style="font-weight:600"><?= date('d M Y', strtotime($user['paid_at'])) ?></div></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
