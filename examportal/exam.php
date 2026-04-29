<?php
require_once __DIR__ . '/config.php';
requireLogin();
$user = currentUser();
$db   = getDB();
$lang = getLang();

$examId = (int)($_GET['id'] ?? 0);
if (!$examId) { setFlash('danger','Invalid exam.'); redirect(SITE_URL . '/exams.php'); }

// Load exam
$exam = $db->prepare("SELECT e.*, c.name as cat_name FROM exams e JOIN categories c ON e.category_id=c.id WHERE e.id=? AND e.is_active=1 LIMIT 1");
$exam->execute([$examId]);
$exam = $exam->fetch();
if (!$exam) { setFlash('danger','Exam not found.'); redirect(SITE_URL . '/exams.php'); }

// Check access
if (!$exam['is_free'] && !$user['is_paid'] && !$user['is_free']) {
    setFlash('warning', 'This is a paid exam. Please upgrade to access.');
    redirect(SITE_URL . '/payment.php');
}

// Handle submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit') {
    verifyCsrf();
    $attemptId  = (int)$_POST['attempt_id'];
    $timeTaken  = (int)$_POST['time_taken'];
    $answersRaw = json_decode($_POST['answers'] ?? '{}', true) ?: [];

    // Verify attempt belongs to user and is in_progress
    $att = $db->prepare("SELECT * FROM attempts WHERE id=? AND user_id=? AND status='in_progress' LIMIT 1");
    $att->execute([$attemptId, $user['id']]);
    $att = $att->fetch();
    if (!$att) { redirect(SITE_URL . '/exams.php'); }

    // Load questions
    $qs = $db->prepare("SELECT * FROM questions WHERE exam_id=? ORDER BY sort_order,id");
    $qs->execute([$examId]);
    $qs = $qs->fetchAll();

    $correct = 0; $wrong = 0; $skipped = 0; $score = 0;
    foreach ($qs as $q) {
        $sel = $answersRaw[$q['id']] ?? '';
        $isCorrect = ($sel && $sel === $q['correct_option']) ? 1 : 0;
        if (!$sel) { $skipped++; }
        elseif ($isCorrect) { $correct++; $score += $q['marks']; }
        else { $wrong++; }

        $db->prepare("INSERT INTO attempt_answers (attempt_id,question_id,selected_option,is_correct) VALUES (?,?,?,?)
                      ON DUPLICATE KEY UPDATE selected_option=VALUES(selected_option),is_correct=VALUES(is_correct)")
           ->execute([$attemptId, $q['id'], $sel, $isCorrect]);
    }

    $db->prepare("UPDATE attempts SET score=?,total_questions=?,correct_answers=?,wrong_answers=?,skipped=?,time_taken=?,status='completed',completed_at=NOW() WHERE id=?")
       ->execute([$score, count($qs), $correct, $wrong, $skipped, $timeTaken, $attemptId]);

    redirect(SITE_URL . '/result.php?id=' . $attemptId);
}

// Show instructions or start
$step = $_GET['step'] ?? 'instructions';

if ($step === 'start') {
    // Check/create in-progress attempt
    $att = $db->prepare("SELECT * FROM attempts WHERE user_id=? AND exam_id=? AND status='in_progress' ORDER BY id DESC LIMIT 1");
    $att->execute([$user['id'], $examId]);
    $att = $att->fetch();

    if (!$att) {
        $db->prepare("INSERT INTO attempts (user_id,exam_id,status,started_at) VALUES (?,?,'in_progress',NOW())")
           ->execute([$user['id'], $examId]);
        $attemptId = (int)$db->lastInsertId();
    } else {
        $attemptId = (int)$att['id'];
    }

    // Load questions and existing answers
    $questions = $db->prepare("SELECT * FROM questions WHERE exam_id=? ORDER BY sort_order,id");
    $questions->execute([$examId]);
    $questions = $questions->fetchAll();

    $existing = $db->prepare("SELECT question_id, selected_option FROM attempt_answers WHERE attempt_id=?");
    $existing->execute([$attemptId]);
    $savedAnswers = [];
    foreach ($existing->fetchAll() as $a) { $savedAnswers[$a['question_id']] = $a['selected_option']; }

    $totalSecs = $exam['duration_minutes'] * 60;
    $title = $lang==='hi' ? $exam['title'] : ($exam['title_en'] ?: $exam['title']);
} else {
    $questions = $db->prepare("SELECT * FROM questions WHERE exam_id=? ORDER BY sort_order,id");
    $questions->execute([$examId]);
    $questions = $questions->fetchAll();
    $title = $lang==='hi' ? $exam['title'] : ($exam['title_en'] ?: $exam['title']);
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?> | ExamPortal</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
  <meta name="robots" content="noindex">
</head>
<body>

<?php if ($step !== 'start'): ?>
<!-- ── INSTRUCTIONS ────────────────────────────── -->
<?php require_once __DIR__ . '/includes/navbar.php'; ?>
<div class="page-header">
  <div class="container"><h1><?= h($title) ?></h1><p><?= t('exam_instructions') ?></p></div>
</div>
<div class="page-content">
  <div class="container" style="max-width:760px">
    <div class="card" style="padding:32px;margin-bottom:24px">
      <h3 style="color:var(--secondary);margin-bottom:20px"><i class="bi bi-info-circle"></i> Instructions</h3>
      <ul style="color:var(--text);line-height:2;padding-left:20px">
        <li>Total Questions: <strong><?= count($questions) ?></strong></li>
        <li>Duration: <strong><?= $exam['duration_minutes'] ?> minutes</strong></li>
        <li>Total Marks: <strong><?= $exam['total_marks'] ?></strong></li>
        <li>Passing Marks: <strong><?= $exam['pass_marks'] ?></strong></li>
        <li>Each question carries <strong>1 mark</strong>. No negative marking.</li>
        <li>You can navigate between questions freely.</li>
        <li>Exam auto-submits when timer reaches 0.</li>
        <li>You can deselect an option by clicking it again.</li>
        <?php if ($exam['show_explanation']): ?><li>Explanations visible after submission.</li><?php endif; ?>
      </ul>
      <div style="margin-top:24px;padding:16px;background:#fef3c7;border-radius:8px;border-left:4px solid var(--accent)">
        <i class="bi bi-exclamation-triangle-fill" style="color:var(--accent)"></i>
        <strong>Do not refresh the page</strong> during the exam. Your progress is auto-saved.
      </div>
    </div>
    <a href="<?= SITE_URL ?>/exam.php?id=<?= $examId ?>&step=start" class="btn btn-primary btn-lg btn-block">
      <i class="bi bi-play-fill"></i> <?= t('start_exam') ?>
    </a>
    <div style="text-align:center;margin-top:12px"><a href="<?= SITE_URL ?>/exams.php" class="btn btn-outline"><i class="bi bi-arrow-left"></i> Back</a></div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php else: ?>
<!-- ── EXAM TAKING ─────────────────────────────── -->
<div id="examApp">
  <!-- Top bar -->
  <div class="exam-topbar">
    <div style="font-weight:700;font-size:.9rem;color:rgba(255,255,255,.8);max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
      <?= h($title) ?>
    </div>
    <div class="exam-progress-bar"><div class="exam-progress-fill" id="progressFill" style="width:0%"></div></div>
    <div style="font-size:.82rem;color:rgba(255,255,255,.7)" id="progressText">0/<?= count($questions) ?></div>
    <div style="display:flex;align-items:center;gap:6px"><i class="bi bi-clock" style="color:rgba(255,255,255,.7)"></i>
      <div class="exam-timer" id="timerDisplay">00:00:00</div>
    </div>
    <button class="btn btn-sm" style="background:var(--primary);color:#fff;white-space:nowrap" onclick="confirmSubmit()">
      <i class="bi bi-send"></i> Submit
    </button>
    <!-- Mobile Q nav toggle -->
    <button class="btn btn-sm" style="background:rgba(255,255,255,.1);color:#fff" id="qNavToggle" onclick="toggleQNav()">
      <i class="bi bi-grid-3x3"></i>
    </button>
  </div>

  <!-- Layout -->
  <div class="exam-layout">
    <div class="exam-main">
      <div id="questionContainer">
        <!-- Questions rendered by JS -->
      </div>
      <div class="exam-nav-btns">
        <button class="btn btn-outline btn-lg" id="prevBtn" onclick="navQ(-1)"><i class="bi bi-chevron-left"></i> <?= t('prev') ?></button>
        <button class="btn btn-primary btn-lg" id="nextBtn" onclick="navQ(1)"><?= t('next') ?> <i class="bi bi-chevron-right"></i></button>
      </div>
    </div>

    <!-- Sidebar -->
    <div class="exam-sidebar" id="qSidebar">
      <div style="font-weight:700;color:var(--secondary);margin-bottom:12px;font-size:.9rem">
        <i class="bi bi-grid-3x3"></i> Question Navigator
      </div>
      <div class="q-grid" id="qGrid"></div>
      <div style="font-size:.75rem;color:var(--muted)">
        <span style="display:inline-block;width:12px;height:12px;background:var(--green);border-radius:3px;margin-right:4px"></span>Answered<br>
        <span style="display:inline-block;width:12px;height:12px;background:var(--primary);border-radius:3px;margin-right:4px;margin-top:4px"></span>Active<br>
        <span style="display:inline-block;width:12px;height:12px;background:var(--border);border-radius:3px;margin-right:4px;margin-top:4px"></span>Not Answered
      </div>
      <button class="btn btn-primary btn-block" style="margin-top:20px" onclick="confirmSubmit()">
        <i class="bi bi-send"></i> Submit Exam
      </button>
    </div>
  </div>
</div>

<!-- Confirm Modal -->
<div class="modal-overlay" id="confirmModal">
  <div class="modal">
    <h3><i class="bi bi-send-check"></i> Submit Exam?</h3>
    <p id="confirmMsg">Are you sure you want to submit the exam?</p>
    <div class="modal-btns">
      <button class="btn btn-outline" onclick="document.getElementById('confirmModal').classList.remove('open')">Cancel</button>
      <button class="btn btn-primary" onclick="submitExam()">Submit</button>
    </div>
  </div>
</div>

<form id="submitForm" method="post">
  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
  <input type="hidden" name="action" value="submit">
  <input type="hidden" name="attempt_id" value="<?= $attemptId ?>">
  <input type="hidden" name="time_taken" id="timeTaken" value="0">
  <input type="hidden" name="answers" id="answersField" value="{}">
</form>

<script>
const QUESTIONS = <?= json_encode(array_map(function($q) use ($lang) {
    return [
        'id'   => $q['id'],
        'text' => $lang==='hi' ? $q['question_text'] : ($q['question_text_en'] ?: $q['question_text']),
        'opts' => [
            'A' => $lang==='hi' ? $q['option_a'] : ($q['option_a_en'] ?: $q['option_a']),
            'B' => $lang==='hi' ? $q['option_b'] : ($q['option_b_en'] ?: $q['option_b']),
            'C' => $lang==='hi' ? $q['option_c'] : ($q['option_c_en'] ?: $q['option_c']),
            'D' => $lang==='hi' ? $q['option_d'] : ($q['option_d_en'] ?: $q['option_d']),
        ],
        'exp'  => $lang==='hi' ? ($q['explanation'] ?? '') : ($q['explanation_en'] ?: ($q['explanation'] ?? '')),
        'show_exp' => true,
    ];
}, $questions)) ?>;

const SAVED = <?= json_encode($savedAnswers) ?>;
const TOTAL_SECS = <?= $totalSecs ?>;
const SHOW_EXP   = <?= $exam['show_explanation'] ? 'true' : 'false' ?>;

let current  = 0;
let answers  = {};
let timeLeft = TOTAL_SECS;
let timerInterval;

// Pre-fill saved answers
Object.assign(answers, SAVED);

function init() {
    buildQGrid();
    renderQ(0);
    startTimer();
}

function startTimer() {
    timerInterval = setInterval(() => {
        timeLeft--;
        document.getElementById('timeTaken').value = TOTAL_SECS - timeLeft;
        updateTimer();
        if (timeLeft <= 0) { clearInterval(timerInterval); submitExam(); }
    }, 1000);
}

function updateTimer() {
    const h = String(Math.floor(timeLeft/3600)).padStart(2,'0');
    const m = String(Math.floor((timeLeft%3600)/60)).padStart(2,'0');
    const s = String(timeLeft%60).padStart(2,'0');
    const el = document.getElementById('timerDisplay');
    el.textContent = `${h}:${m}:${s}`;
    el.classList.toggle('danger', timeLeft <= 60);
}

function buildQGrid() {
    const grid = document.getElementById('qGrid');
    grid.innerHTML = '';
    QUESTIONS.forEach((q,i) => {
        const btn = document.createElement('button');
        btn.className = 'q-btn' + (answers[q.id] ? ' answered' : '') + (i===current ? ' active' : '');
        btn.textContent = i+1;
        btn.onclick = () => goToQ(i);
        grid.appendChild(btn);
    });
}

function updateQGrid() {
    const btns = document.querySelectorAll('.q-btn');
    btns.forEach((btn,i) => {
        btn.className = 'q-btn' + (answers[QUESTIONS[i].id] ? ' answered' : '') + (i===current ? ' active' : '');
    });
    const answered = Object.keys(answers).filter(k=>answers[k]).length;
    const pct = (answered / QUESTIONS.length) * 100;
    document.getElementById('progressFill').style.width = pct + '%';
    document.getElementById('progressText').textContent = answered + '/' + QUESTIONS.length;
}

function renderQ(idx) {
    const q = QUESTIONS[idx];
    const sel = answers[q.id] || '';
    const html = `
<div class="question-card">
  <div class="question-num">Question ${idx+1} of ${QUESTIONS.length}</div>
  <div class="question-text">${q.text}</div>
  <ul class="option-list">
    ${['A','B','C','D'].map(k => `
    <li class="option-item">
      <label class="option-label ${sel===k?'selected':''}" onclick="selectOpt('${q.id}','${k}',this)">
        <span class="option-key">${k}</span>
        ${q.opts[k]}
      </label>
    </li>`).join('')}
  </ul>
  ${SHOW_EXP && q.exp ? `
  <button class="btn btn-sm btn-outline" style="margin-top:16px" onclick="toggleExp()">
    <i class="bi bi-lightbulb"></i> Show Explanation
  </button>
  <div class="explanation-box" id="expBox"><strong>Explanation:</strong> ${q.exp}</div>
  ` : ''}
</div>`;
    document.getElementById('questionContainer').innerHTML = html;
    document.getElementById('prevBtn').disabled = idx === 0;
    document.getElementById('nextBtn').textContent = idx === QUESTIONS.length-1 ? 'Submit' : 'Next ›';
    document.getElementById('nextBtn').onclick = idx === QUESTIONS.length-1 ? confirmSubmit : () => navQ(1);
}

function selectOpt(qid, opt, label) {
    const current_q = QUESTIONS[current];
    if (answers[qid] === opt) {
        delete answers[qid];
    } else {
        answers[qid] = opt;
    }
    renderQ(current);
    updateQGrid();
}

function navQ(dir) {
    goToQ(current + dir);
}

function goToQ(idx) {
    if (idx < 0 || idx >= QUESTIONS.length) return;
    current = idx;
    renderQ(idx);
    updateQGrid();
    window.scrollTo(0,0);
}

function toggleExp() {
    const box = document.getElementById('expBox');
    box.classList.toggle('show');
    event.target.innerHTML = box.classList.contains('show')
      ? '<i class="bi bi-eye-slash"></i> Hide Explanation'
      : '<i class="bi bi-lightbulb"></i> Show Explanation';
}

function toggleQNav() {
    document.getElementById('qSidebar').classList.toggle('open');
    document.getElementById('qSidebar').style.display =
      document.getElementById('qSidebar').style.display === 'block' ? 'none' : 'block';
}

function confirmSubmit() {
    const answered = Object.keys(answers).filter(k=>answers[k]).length;
    const skipped  = QUESTIONS.length - answered;
    document.getElementById('confirmMsg').textContent =
      `You have answered ${answered} of ${QUESTIONS.length} questions (${skipped} skipped). Submit?`;
    document.getElementById('confirmModal').classList.add('open');
}

function submitExam() {
    clearInterval(timerInterval);
    document.getElementById('answersField').value = JSON.stringify(answers);
    document.getElementById('timeTaken').value = TOTAL_SECS - timeLeft;
    document.getElementById('submitForm').submit();
}

init();
</script>
<?php endif; ?>
</body>
</html>
