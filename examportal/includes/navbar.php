<?php
// includes/navbar.php
if (!defined('SITE_URL')) require_once __DIR__ . '/../config.php';
$lang   = getLang();
$user   = currentUser();
$langOther = ($lang === 'hi') ? 'en' : 'hi';
$langLabel = ($lang === 'hi') ? 'English' : 'हिंदी';
$currentUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="ltr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php seoMeta($seoCfg ?? []); ?>
  <link rel="icon" href="<?= SITE_URL ?>/assets/img/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
  <?php if (!empty($extraHead)) echo $extraHead; ?>
</head>
<body>

<?php if ($flash): ?>
<div class="container" style="padding-top:12px">
  <div class="alert alert-<?= h($flash['type']) ?>">
    <?= h($flash['msg']) ?>
  </div>
</div>
<?php endif; ?>

<nav class="navbar">
  <a href="<?= SITE_URL ?>/" class="navbar-brand">
    <i class="bi bi-mortarboard-fill"></i>
    Exam<span>Portal</span>
  </a>

  <button class="hamburger" id="hamburger" aria-label="Menu">
    <i class="bi bi-list"></i>
  </button>

  <ul class="navbar-nav">
    <li><a href="<?= SITE_URL ?>/" class="nav-link<?= ($currentUri === '/' || str_ends_with($currentUri, 'index.php')) ? ' active' : '' ?>"><?= t('nav_home') ?></a></li>
    <li><a href="<?= SITE_URL ?>/exams.php" class="nav-link<?= str_contains($currentUri, 'exams') ? ' active' : '' ?>"><?= t('nav_exams') ?></a></li>
    <?php if ($user): ?>
    <li><a href="<?= SITE_URL ?>/dashboard.php" class="nav-link"><?= t('nav_dashboard') ?></a></li>
    <li><a href="<?= SITE_URL ?>/profile.php" class="nav-link"><?= t('nav_profile') ?></a></li>
    <?php if (!$user['is_paid'] && !$user['is_free']): ?>
    <li><a href="<?= SITE_URL ?>/payment.php" class="nav-link nav-btn btn-gold"><?= t('nav_upgrade') ?></a></li>
    <?php endif; ?>
    <li><a href="<?= SITE_URL ?>/logout.php" class="nav-link"><?= t('nav_logout') ?></a></li>
    <?php else: ?>
    <li><a href="<?= SITE_URL ?>/login.php" class="nav-link"><?= t('nav_login') ?></a></li>
    <li><a href="<?= SITE_URL ?>/register.php" class="nav-link nav-btn"><?= t('nav_register') ?></a></li>
    <?php endif; ?>
    <li>
      <a href="?lang=<?= $langOther ?>" class="nav-link lang-btn">
        <i class="bi bi-translate"></i> <?= $langLabel ?>
      </a>
    </li>
  </ul>
</nav>

<!-- Mobile menu -->
<div class="mobile-menu" id="mobileMenu">
  <a href="<?= SITE_URL ?>/" class="nav-link"><i class="bi bi-house me-2"></i><?= t('nav_home') ?></a>
  <a href="<?= SITE_URL ?>/exams.php" class="nav-link"><i class="bi bi-journals me-2"></i><?= t('nav_exams') ?></a>
  <?php if ($user): ?>
  <a href="<?= SITE_URL ?>/dashboard.php" class="nav-link"><i class="bi bi-speedometer2 me-2"></i><?= t('nav_dashboard') ?></a>
  <a href="<?= SITE_URL ?>/profile.php" class="nav-link"><i class="bi bi-person me-2"></i><?= t('nav_profile') ?></a>
  <?php if (!$user['is_paid'] && !$user['is_free']): ?>
  <a href="<?= SITE_URL ?>/payment.php" class="nav-link" style="color:var(--accent);font-weight:700"><i class="bi bi-star-fill me-2"></i><?= t('nav_upgrade') ?></a>
  <?php endif; ?>
  <a href="<?= SITE_URL ?>/logout.php" class="nav-link"><i class="bi bi-box-arrow-right me-2"></i><?= t('nav_logout') ?></a>
  <?php else: ?>
  <a href="<?= SITE_URL ?>/login.php" class="nav-link"><i class="bi bi-person me-2"></i><?= t('nav_login') ?></a>
  <a href="<?= SITE_URL ?>/register.php" class="nav-link"><i class="bi bi-person-plus me-2"></i><?= t('nav_register') ?></a>
  <?php endif; ?>
  <a href="?lang=<?= $langOther ?>" class="nav-link"><i class="bi bi-translate me-2"></i><?= $langLabel ?></a>
</div>

<script>
document.getElementById('hamburger').addEventListener('click', function(){
  document.getElementById('mobileMenu').classList.toggle('open');
  this.innerHTML = document.getElementById('mobileMenu').classList.contains('open')
    ? '<i class="bi bi-x-lg"></i>' : '<i class="bi bi-list"></i>';
});
</script>
