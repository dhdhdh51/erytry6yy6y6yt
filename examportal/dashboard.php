<?php
require_once __DIR__ . '/config.php';
requireLogin();
$user = currentUser();
$db   = getDB();
$lang = getLang();

// Stats
$totalAttempts = $db->prepare("SELECT COUNT(*) FROM attempts WHERE user_id=? AND status='completed'");
$totalAttempts->execute([$user['id']]);
$totalAttempts = (int)$totalAttempts->fetchColumn();

$avgScore = $db->prepare("SELECT AVG((score/total_questions)*100) FROM attempts WHERE user_id=? AND status='completed' AND total_questions>0");
$avgScore->execute([$user['id']]);
$avgScore = round((float)$avgScore->fetchColumn(), 1);

$bestScore = $db->prepare("SELECT MAX((score/total_questions)*100) FROM attempts WHERE user_id=? AND status='completed' AND total_questions>0");
$bestScore->execute([$user['id']]);
$bestScore = round((float)$bestScore->fetchColumn(), 1);

// Recent attempts
$attempts = $db->prepare("SELECT a.*, e.title, e.title_en, e.total_marks, c.name as cat_name
  FROM attempts a
  JOIN exams e ON a.exam_id=e.id
  JOIN categories c ON e.category_id=c.id
  WHERE a.user_id=? AND a.status='completed'
  ORDER BY a.completed_at DESC LIMIT 20");
$attempts->execute([$user['id']]);
$attempts = $attempts->fetchAll();

$seoCfg = ['title' => getSetting('seo_dashboard_title','Dashboard'), 'url' => SITE_URL . '/dashboard.php'];
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="page-header">
  <div class="container">
    <h1><i class="bi bi-speedometer2"></i> <?= t('dash_title') ?></h1>
    <p>Welcome back, <strong><?= h($user['name']) ?></strong>!
    <?php if (!$user['is_paid'] && !$user['is_free']): ?>
    &nbsp;<a href="<?= SITE_URL ?>/payment.php" class="badge badge-warning" style="font-size:.85rem;padding:6px 12px">
      <i class="bi bi-star-fill"></i> Upgrade to Premium ₹<?= getSetting('payu_amount','9') ?>
    </a>
    <?php else: ?>
    &nbsp;<span class="badge badge-success"><i class="bi bi-patch-check-fill"></i> Premium Member</span>
    <?php endif; ?>
    </p>
  </div>
</div>

<div class="page-content">
  <div class="container">
    <!-- Stats -->
    <div class="grid-3" style="margin-bottom:28px">
      <div class="dash-stat-card">
        <div class="dash-stat-icon" style="background:var(--secondary)"><i class="bi bi-journal-check"></i></div>
        <div>
          <div class="dash-stat-num"><?= $totalAttempts ?></div>
          <div class="dash-stat-label"><?= t('total_attempts') ?></div>
        </div>
      </div>
      <div class="dash-stat-card">
        <div class="dash-stat-icon" style="background:var(--accent)"><i class="bi bi-graph-up"></i></div>
        <div>
          <div class="dash-stat-num"><?= $avgScore ?>%</div>
          <div class="dash-stat-label"><?= t('avg_score') ?></div>
        </div>
      </div>
      <div class="dash-stat-card">
        <div class="dash-stat-icon" style="background:var(--green)"><i class="bi bi-trophy-fill"></i></div>
        <div>
          <div class="dash-stat-num"><?= $bestScore ?>%</div>
          <div class="dash-stat-label"><?= t('best_score') ?></div>
        </div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:28px">
      <a href="<?= SITE_URL ?>/exams.php" class="btn btn-primary">
        <i class="bi bi-play-circle"></i> Take New Test
      </a>
      <a href="<?= SITE_URL ?>/profile.php" class="btn btn-outline">
        <i class="bi bi-person"></i> My Profile
      </a>
      <?php if (!$user['is_paid'] && !$user['is_free']): ?>
      <a href="<?= SITE_URL ?>/payment.php" class="btn btn-gold">
        <i class="bi bi-star-fill"></i> Upgrade ₹<?= getSetting('payu_amount','9') ?>
      </a>
      <?php endif; ?>
    </div>

    <!-- Attempt History -->
    <div class="table-wrap">
      <div class="table-header" style="display:flex;justify-content:space-between;align-items:center">
        <h3><i class="bi bi-clock-history"></i> <?= t('recent_attempts') ?></h3>
      </div>
      <?php if (!$attempts): ?>
      <div style="padding:40px;text-align:center;color:var(--muted)">
        <i class="bi bi-journal-x" style="font-size:2.5rem"></i>
        <p style="margin-top:12px">No attempts yet. <a href="<?= SITE_URL ?>/exams.php">Take your first test!</a></p>
      </div>
      <?php else: ?>
      <div style="overflow-x:auto">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Exam</th>
              <th>Score</th>
              <th>%</th>
              <th>Result</th>
              <th>Time Taken</th>
              <th>Date</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($attempts as $i => $a):
              $pct = $a['total_questions'] > 0 ? round(($a['score']/$a['total_questions'])*100,1) : 0;
              [$gName, $gClass] = grade($pct);
              $title = $lang==='hi' ? $a['title'] : ($a['title_en'] ?: $a['title']);
            ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td style="font-weight:600;max-width:200px">
                <div style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($title) ?></div>
                <div style="font-size:.78rem;color:var(--muted)"><?= h($a['cat_name']) ?></div>
              </td>
              <td style="font-weight:700"><?= $a['score'] ?>/<?= $a['total_questions'] ?></td>
              <td><strong><?= $pct ?>%</strong></td>
              <td><span class="badge badge-<?= $gClass ?>"><?= $gName ?></span></td>
              <td><?= formatSeconds((int)$a['time_taken']) ?></td>
              <td style="white-space:nowrap"><?= $a['completed_at'] ? date('d M Y', strtotime($a['completed_at'])) : '-' ?></td>
              <td>
                <a href="<?= SITE_URL ?>/result.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-secondary">
                  <i class="bi bi-eye"></i> <?= t('view_result') ?>
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
