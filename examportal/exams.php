<?php
require_once __DIR__ . '/config.php';
$lang  = getLang();
$user  = currentUser();
$db    = getDB();

$catSlug = $_GET['cat'] ?? '';
$search  = trim($_GET['q'] ?? '');

// Load categories
$cats = $db->query("SELECT * FROM categories WHERE is_active=1 ORDER BY id")->fetchAll();

// Build query
$where  = ['e.is_active=1'];
$params = [];
if ($catSlug) {
    $where[] = 'c.slug=?'; $params[] = $catSlug;
}
if ($search) {
    $where[] = '(e.title LIKE ? OR e.title_en LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%";
}
$wStr = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$exams = $db->prepare("SELECT e.*, c.name as cat_name, c.name_en as cat_name_en, c.color as cat_color, c.slug as cat_slug,
  (SELECT COUNT(*) FROM questions q WHERE q.exam_id=e.id) as q_count
  FROM exams e JOIN categories c ON e.category_id=c.id $wStr ORDER BY e.is_free DESC, e.id");
$exams->execute($params);
$exams = $exams->fetchAll();

$activeCat = '';
foreach ($cats as $c) { if ($c['slug'] === $catSlug) { $activeCat = $lang==='hi' ? $c['name'] : ($c['name_en'] ?: $c['name']); break; } }

$seoCfg = ['title' => getSetting('seo_exams_title', 'Browse Exams'), 'url' => SITE_URL . '/exams.php'];
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="page-header">
  <div class="container">
    <h1><i class="bi bi-journals"></i> <?= t('nav_exams') ?></h1>
    <p><?= $activeCat ? h($activeCat) . ' Exams' : 'All Available Mock Tests' ?></p>
  </div>
</div>

<div class="page-content">
  <div class="container">
    <!-- Filters -->
    <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;margin-bottom:28px">
      <form method="get" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
        <div class="search-box" style="flex:1;min-width:200px">
          <i class="bi bi-search search-icon"></i>
          <input type="text" name="q" class="form-control" placeholder="<?= t('search_exams') ?>" value="<?= h($search) ?>">
        </div>
        <select name="cat" class="form-control form-select" style="max-width:220px" onchange="this.form.submit()">
          <option value=""><?= t('all_categories') ?></option>
          <?php foreach ($cats as $c): ?>
          <option value="<?= h($c['slug']) ?>" <?= $c['slug']===$catSlug ? 'selected' : '' ?>>
            <?= h($lang==='hi' ? $c['name'] : ($c['name_en'] ?: $c['name'])) ?>
          </option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-secondary"><i class="bi bi-search"></i> Search</button>
        <?php if ($catSlug || $search): ?>
        <a href="<?= SITE_URL ?>/exams.php" class="btn btn-outline"><i class="bi bi-x-circle"></i> Clear</a>
        <?php endif; ?>
      </form>
    </div>

    <!-- Category pills -->
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:24px">
      <a href="<?= SITE_URL ?>/exams.php" class="badge <?= !$catSlug ? 'badge-info' : 'badge-secondary' ?>" style="padding:8px 16px;font-size:.85rem;text-decoration:none">
        All
      </a>
      <?php foreach ($cats as $c): ?>
      <a href="<?= SITE_URL ?>/exams.php?cat=<?= h($c['slug']) ?>" class="badge <?= $c['slug']===$catSlug ? 'badge-info' : 'badge-secondary' ?>" style="padding:8px 16px;font-size:.85rem;text-decoration:none;background:<?= $c['slug']===$catSlug ? h($c['color']) : '' ?>;color:<?= $c['slug']===$catSlug ? '#fff' : '' ?>">
        <?= h($lang==='hi' ? $c['name'] : ($c['name_en'] ?: $c['name'])) ?>
      </a>
      <?php endforeach; ?>
    </div>

    <!-- Exam Cards -->
    <?php if (!$exams): ?>
    <div style="text-align:center;padding:60px;background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow)">
      <i class="bi bi-journal-x" style="font-size:3rem;color:var(--muted)"></i>
      <p style="color:var(--muted);margin-top:12px"><?= t('no_exams') ?></p>
    </div>
    <?php else: ?>
    <div class="grid-3">
      <?php foreach ($exams as $e):
        $hasPaid = $user && ($user['is_paid'] || $user['is_free']);
        $canTake = $e['is_free'] || $hasPaid;
        $title   = $lang==='hi' ? $e['title'] : ($e['title_en'] ?: $e['title']);
        $cat     = $lang==='hi' ? $e['cat_name'] : ($e['cat_name_en'] ?: $e['cat_name']);
      ?>
      <div class="card exam-card">
        <div style="height:4px;background:<?= h($e['cat_color']) ?>"></div>
        <div class="exam-card-body">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px">
            <div class="exam-badge <?= $e['is_free'] ? 'badge-free' : 'badge-paid' ?>">
              <i class="bi <?= $e['is_free'] ? 'bi-unlock-fill' : 'bi-lock-fill' ?>"></i>
              <?= $e['is_free'] ? t('free_tag') : t('paid_tag') ?>
            </div>
            <?php if (!$canTake && !$e['is_free']): ?>
            <span class="badge badge-warning"><i class="bi bi-lock"></i> <?= t('locked') ?></span>
            <?php endif; ?>
          </div>
          <div class="exam-title"><?= h($title) ?></div>
          <div style="font-size:.82rem;color:var(--muted);margin-bottom:12px">
            <i class="bi bi-grid" style="color:<?= h($e['cat_color']) ?>"></i> <?= h($cat) ?>
          </div>
          <div class="exam-meta">
            <span><i class="bi bi-question-circle"></i> <?= $e['q_count'] ?> Q</span>
            <span><i class="bi bi-clock"></i> <?= $e['duration_minutes'] ?> min</span>
            <span><i class="bi bi-award"></i> <?= $e['total_marks'] ?> marks</span>
            <span><i class="bi bi-patch-check" style="color:var(--green)"></i> Pass: <?= $e['pass_marks'] ?></span>
          </div>
        </div>
        <div class="exam-card-footer">
          <?php if ($canTake): ?>
            <a href="<?= SITE_URL ?>/exam.php?id=<?= $e['id'] ?>" class="btn btn-primary btn-sm btn-block">
              <i class="bi bi-play-fill"></i> <?= t('start_test') ?>
            </a>
          <?php elseif (!isLoggedIn()): ?>
            <a href="<?= SITE_URL ?>/login.php" class="btn btn-secondary btn-sm btn-block">
              <i class="bi bi-person"></i> Login to Access
            </a>
          <?php else: ?>
            <a href="<?= SITE_URL ?>/payment.php" class="btn btn-gold btn-sm btn-block">
              <i class="bi bi-star-fill"></i> Upgrade for ₹<?= getSetting('payu_amount','9') ?>
            </a>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
