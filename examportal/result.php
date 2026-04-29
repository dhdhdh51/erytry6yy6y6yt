<?php
require_once __DIR__ . '/config.php';
requireLogin();
$user = currentUser();
$db   = getDB();
$lang = getLang();

$attemptId = (int)($_GET['id'] ?? 0);
if (!$attemptId) redirect(SITE_URL . '/dashboard.php');

// Load attempt
$att = $db->prepare("SELECT a.*, e.title, e.title_en, e.total_marks, e.pass_marks, e.show_explanation,
  e.duration_minutes, c.name as cat_name
  FROM attempts a
  JOIN exams e ON a.exam_id = e.id
  JOIN categories c ON e.category_id = c.id
  WHERE a.id=? AND a.user_id=? AND a.status='completed' LIMIT 1");
$att->execute([$attemptId, $user['id']]);
$attempt = $att->fetch();
if (!$attempt) { setFlash('danger','Result not found.'); redirect(SITE_URL . '/dashboard.php'); }

// Load questions with answers
$qs = $db->prepare("
  SELECT q.*, aa.selected_option, aa.is_correct
  FROM questions q
  LEFT JOIN attempt_answers aa ON aa.question_id=q.id AND aa.attempt_id=?
  WHERE q.exam_id=?
  ORDER BY q.sort_order, q.id
");
$qs->execute([$attemptId, $attempt['exam_id']]);
$questions = $qs->fetchAll();

$pct   = $attempt['total_questions'] > 0 ? round(($attempt['score'] / $attempt['total_questions']) * 100, 1) : 0;
[$gradeName, $gradeClass] = grade($pct);
$passed = $attempt['score'] >= $attempt['pass_marks'];
$title  = $lang==='hi' ? $attempt['title'] : ($attempt['title_en'] ?: $attempt['title']);

$seoCfg = ['title' => 'Result – ' . $title, 'robots' => 'noindex', 'url' => SITE_URL . '/result.php?id=' . $attemptId];
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="page-header">
  <div class="container">
    <h1><i class="bi bi-trophy"></i> <?= t('result_title') ?></h1>
    <p><?= h($title) ?></p>
  </div>
</div>

<div class="page-content">
  <div class="container">
    <!-- Score Card -->
    <div class="score-card">
      <div style="display:grid;grid-template-columns:auto 1fr;gap:40px;align-items:center;max-width:700px;margin:0 auto">
        <div class="score-circle" style="border-color:<?= $passed ? 'var(--green)' : 'var(--primary)' ?>">
          <div class="score-num" style="color:<?= $passed ? 'var(--green)' : 'var(--primary)' ?>"><?= $attempt['score'] ?></div>
          <div class="score-total">/ <?= $attempt['total_questions'] ?></div>
        </div>
        <div style="text-align:left">
          <h2 style="font-size:2rem;margin-bottom:8px"><?= h($user['name']) ?></h2>
          <div style="margin-bottom:12px">
            <span class="grade-badge badge-<?= $gradeClass ?>" style="font-size:1.1rem"><?= $gradeName ?></span>
            &nbsp;
            <span class="badge <?= $passed ? 'badge-success' : 'badge-danger' ?>" style="font-size:.95rem;padding:6px 16px">
              <?= $passed ? '✓ ' . t('pass') : '✗ ' . t('fail') ?>
            </span>
          </div>
          <div style="font-size:1.3rem;font-weight:800;color:var(--secondary)"><?= $pct ?>%</div>
          <div style="color:var(--muted);font-size:.9rem">Pass marks: <?= $attempt['pass_marks'] ?>/<?= $attempt['total_questions'] ?></div>
        </div>
      </div>

      <div class="result-stats" style="max-width:700px;margin:24px auto 0">
        <div class="rs-item">
          <div class="rs-num" style="color:var(--green)"><?= $attempt['correct_answers'] ?></div>
          <div class="rs-label"><?= t('correct') ?></div>
        </div>
        <div class="rs-item">
          <div class="rs-num" style="color:var(--primary)"><?= $attempt['wrong_answers'] ?></div>
          <div class="rs-label"><?= t('wrong') ?></div>
        </div>
        <div class="rs-item">
          <div class="rs-num" style="color:var(--muted)"><?= $attempt['skipped'] ?></div>
          <div class="rs-label"><?= t('skipped') ?></div>
        </div>
        <div class="rs-item">
          <div class="rs-num" style="font-size:1.2rem;color:var(--secondary)"><?= formatSeconds((int)$attempt['time_taken']) ?></div>
          <div class="rs-label"><?= t('time_taken') ?></div>
        </div>
      </div>

      <div style="display:flex;gap:12px;justify-content:center;margin-top:28px;flex-wrap:wrap">
        <a href="<?= SITE_URL ?>/exam.php?id=<?= $attempt['exam_id'] ?>" class="btn btn-primary">
          <i class="bi bi-arrow-repeat"></i> <?= t('retake') ?>
        </a>
        <a href="<?= SITE_URL ?>/exams.php" class="btn btn-outline">
          <i class="bi bi-grid"></i> All Exams
        </a>
        <a href="<?= SITE_URL ?>/dashboard.php" class="btn btn-secondary">
          <i class="bi bi-speedometer2"></i> Dashboard
        </a>
      </div>
    </div>

    <!-- Performance progress bars -->
    <div class="card" style="padding:28px;margin-bottom:28px">
      <h3 style="color:var(--secondary);margin-bottom:20px"><i class="bi bi-bar-chart"></i> Performance</h3>
      <div style="margin-bottom:16px">
        <div style="display:flex;justify-content:space-between;margin-bottom:4px">
          <span>Correct</span><span style="color:var(--green);font-weight:700"><?= $attempt['correct_answers'] ?>/<?= $attempt['total_questions'] ?></span>
        </div>
        <div class="progress"><div class="progress-fill" style="width:<?= $attempt['total_questions'] > 0 ? round($attempt['correct_answers']/$attempt['total_questions']*100) : 0 ?>%;background:var(--green)"></div></div>
      </div>
      <div style="margin-bottom:16px">
        <div style="display:flex;justify-content:space-between;margin-bottom:4px">
          <span>Wrong</span><span style="color:var(--primary);font-weight:700"><?= $attempt['wrong_answers'] ?>/<?= $attempt['total_questions'] ?></span>
        </div>
        <div class="progress"><div class="progress-fill" style="width:<?= $attempt['total_questions'] > 0 ? round($attempt['wrong_answers']/$attempt['total_questions']*100) : 0 ?>%;background:var(--primary)"></div></div>
      </div>
      <div>
        <div style="display:flex;justify-content:space-between;margin-bottom:4px">
          <span>Skipped</span><span style="color:var(--muted);font-weight:700"><?= $attempt['skipped'] ?>/<?= $attempt['total_questions'] ?></span>
        </div>
        <div class="progress"><div class="progress-fill" style="width:<?= $attempt['total_questions'] > 0 ? round($attempt['skipped']/$attempt['total_questions']*100) : 0 ?>%;background:var(--muted)"></div></div>
      </div>
    </div>

    <!-- Question Review -->
    <div class="card" style="padding:28px">
      <h3 style="color:var(--secondary);margin-bottom:24px"><i class="bi bi-list-check"></i> <?= t('review_answers') ?></h3>
      <?php foreach ($questions as $i => $q):
        $qText    = $lang==='hi' ? $q['question_text'] : ($q['question_text_en'] ?: $q['question_text']);
        $exp      = $lang==='hi' ? ($q['explanation'] ?? '') : ($q['explanation_en'] ?: ($q['explanation'] ?? ''));
        $selOpt   = $q['selected_option'] ?? '';
        $corrOpt  = $q['correct_option'];
        $status   = !$selOpt ? 'skipped' : ($q['is_correct'] ? 'correct' : 'wrong');
        $colors   = ['correct'=>'var(--green)','wrong'=>'var(--primary)','skipped'=>'var(--muted)'];
        $icons    = ['correct'=>'bi-check-circle-fill','wrong'=>'bi-x-circle-fill','skipped'=>'bi-dash-circle'];
        $optKeys  = ['A','B','C','D'];
        $optLabels = [
          'A' => $lang==='hi' ? $q['option_a'] : ($q['option_a_en'] ?: $q['option_a']),
          'B' => $lang==='hi' ? $q['option_b'] : ($q['option_b_en'] ?: $q['option_b']),
          'C' => $lang==='hi' ? $q['option_c'] : ($q['option_c_en'] ?: $q['option_c']),
          'D' => $lang==='hi' ? $q['option_d'] : ($q['option_d_en'] ?: $q['option_d']),
        ];
      ?>
      <div style="margin-bottom:28px;padding-bottom:28px;border-bottom:1px solid var(--border)">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px">
          <div style="font-weight:700;color:var(--secondary)">Q<?= $i+1 ?>. <?= h($qText) ?></div>
          <span style="color:<?= $colors[$status] ?>;white-space:nowrap;margin-left:12px">
            <i class="bi <?= $icons[$status] ?>"></i>
            <?= ucfirst($status) ?>
          </span>
        </div>
        <div style="display:flex;flex-direction:column;gap:8px">
          <?php foreach ($optKeys as $k):
            $cls = '';
            if ($k === $corrOpt) $cls = 'correct';
            if ($k === $selOpt && $k !== $corrOpt) $cls = 'wrong';
          ?>
          <div class="option-label <?= $cls ?>" style="cursor:default;padding:10px 14px">
            <span class="option-key"><?= $k ?></span>
            <?= h($optLabels[$k]) ?>
            <?php if ($k === $corrOpt): ?><i class="bi bi-check-lg" style="color:var(--green);margin-left:auto"></i><?php endif; ?>
            <?php if ($k === $selOpt && !$q['is_correct'] && $selOpt): ?><i class="bi bi-x-lg" style="color:var(--primary);margin-left:auto"></i><?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
        <?php if ($attempt['show_explanation'] && $exp): ?>
        <div class="explanation-box show" style="margin-top:12px">
          <strong><i class="bi bi-lightbulb-fill" style="color:var(--accent)"></i> Explanation:</strong>
          <?= h($exp) ?>
        </div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
