<?php
require_once '../config.php';
requireAdmin();

$db = getDB();

// Get exams for dropdown
$exams = $db->query("SELECT e.id, e.title, e.title_en, c.name cat FROM exams e JOIN categories c ON e.category_id=c.id ORDER BY c.name, e.title")->fetchAll();

$exam_id = isset($_GET['exam_id']) ? (int)$_GET['exam_id'] : ($exams[0]['id'] ?? 0);
$action = $_GET['action'] ?? 'list';
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    // Add/Edit single question
    if (isset($_POST['save_question'])) {
        $data = [
            'exam_id'          => (int)$_POST['exam_id'],
            'question_text'    => trim($_POST['question_text']),
            'question_text_en' => trim($_POST['question_text_en']),
            'option_a'         => trim($_POST['option_a']),
            'option_a_en'      => trim($_POST['option_a_en']),
            'option_b'         => trim($_POST['option_b']),
            'option_b_en'      => trim($_POST['option_b_en']),
            'option_c'         => trim($_POST['option_c']),
            'option_c_en'      => trim($_POST['option_c_en']),
            'option_d'         => trim($_POST['option_d']),
            'option_d_en'      => trim($_POST['option_d_en']),
            'correct_option'   => $_POST['correct_option'],
            'explanation'      => trim($_POST['explanation']),
            'explanation_en'   => trim($_POST['explanation_en']),
            'marks'            => (int)($_POST['marks'] ?? 1),
            'sort_order'       => (int)($_POST['sort_order'] ?? 0),
        ];
        if ($edit_id) {
            $sql = "UPDATE questions SET exam_id=:exam_id,question_text=:question_text,question_text_en=:question_text_en,
                    option_a=:option_a,option_a_en=:option_a_en,option_b=:option_b,option_b_en=:option_b_en,
                    option_c=:option_c,option_c_en=:option_c_en,option_d=:option_d,option_d_en=:option_d_en,
                    correct_option=:correct_option,explanation=:explanation,explanation_en=:explanation_en,
                    marks=:marks,sort_order=:sort_order WHERE id=:id";
            $db->prepare($sql)->execute($data + ['id' => $edit_id]);
            setFlash('success', 'प्रश्न अपडेट हो गया।');
        } else {
            $sql = "INSERT INTO questions (exam_id,question_text,question_text_en,option_a,option_a_en,option_b,option_b_en,
                    option_c,option_c_en,option_d,option_d_en,correct_option,explanation,explanation_en,marks,sort_order)
                    VALUES (:exam_id,:question_text,:question_text_en,:option_a,:option_a_en,:option_b,:option_b_en,
                    :option_c,:option_c_en,:option_d,:option_d_en,:correct_option,:explanation,:explanation_en,:marks,:sort_order)";
            $db->prepare($sql)->execute($data);
            $eid = $data['exam_id'];
            $db->prepare("UPDATE exams SET total_questions=(SELECT COUNT(*) FROM questions WHERE exam_id=?) WHERE id=?")->execute([$eid, $eid]);
            setFlash('success', 'प्रश्न जोड़ा गया।');
        }
        redirect("questions.php?exam_id={$data['exam_id']}");
    }

    // JSON bulk upload
    if (isset($_POST['upload_json'])) {
        $eid = (int)$_POST['bulk_exam_id'];
        $json_text = trim($_POST['json_text']);
        try {
            $questions = json_decode($json_text, true, 512, JSON_THROW_ON_ERROR);
            $count = 0;
            $ins = $db->prepare("INSERT INTO questions (exam_id,question_text,question_text_en,option_a,option_a_en,option_b,option_b_en,
                option_c,option_c_en,option_d,option_d_en,correct_option,explanation,explanation_en,marks,sort_order)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            foreach ($questions as $q) {
                $ins->execute([
                    $eid,
                    $q['question_text'] ?? $q['question_hi'] ?? '',
                    $q['question_text_en'] ?? $q['question_en'] ?? '',
                    $q['option_a'] ?? $q['option_a_hi'] ?? '',
                    $q['option_a_en'] ?? '',
                    $q['option_b'] ?? $q['option_b_hi'] ?? '',
                    $q['option_b_en'] ?? '',
                    $q['option_c'] ?? $q['option_c_hi'] ?? '',
                    $q['option_c_en'] ?? '',
                    $q['option_d'] ?? $q['option_d_hi'] ?? '',
                    $q['option_d_en'] ?? '',
                    $q['correct_option'] ?? 'A',
                    $q['explanation'] ?? $q['explanation_hi'] ?? '',
                    $q['explanation_en'] ?? '',
                    (int)($q['marks'] ?? 1),
                    $count,
                ]);
                $count++;
            }
            $db->prepare("UPDATE exams SET total_questions=(SELECT COUNT(*) FROM questions WHERE exam_id=?) WHERE id=?")->execute([$eid, $eid]);
            setFlash('success', "$count प्रश्न अपलोड हो गए।");
        } catch(Exception $e) {
            setFlash('error', 'JSON गलत है: ' . $e->getMessage());
        }
        redirect("questions.php?exam_id=$eid&tab=json");
    }

    // Delete
    if (isset($_POST['delete_q'])) {
        $qid = (int)$_POST['delete_q'];
        $stmt = $db->prepare("SELECT exam_id FROM questions WHERE id=?");
        $stmt->execute([$qid]);
        $eid2 = $stmt->fetchColumn();
        $db->prepare("DELETE FROM questions WHERE id=?")->execute([$qid]);
        if ($eid2) {
            $db->prepare("UPDATE exams SET total_questions=(SELECT COUNT(*) FROM questions WHERE exam_id=?) WHERE id=?")->execute([$eid2, $eid2]);
        }
        setFlash('success', 'प्रश्न हटाया गया।');
        redirect("questions.php?exam_id=$eid2");
    }
}

// Load edit question
$edit_q = null;
if ($edit_id) {
    $stmt = $db->prepare("SELECT * FROM questions WHERE id=?");
    $stmt->execute([$edit_id]);
    $edit_q = $stmt->fetch();
    if ($edit_q) $exam_id = $edit_q['exam_id'];
}

// Load questions list
$questions = [];
if ($exam_id) {
    $stmt = $db->prepare("SELECT * FROM questions WHERE exam_id=? ORDER BY sort_order,id");
    $stmt->execute([$exam_id]);
    $questions = $stmt->fetchAll();
}

$tab = $_GET['tab'] ?? 'list';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>प्रश्न प्रबंधन | Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@400;600;700&family=Hind:wght@400;500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="admin-body">
<?php include 'includes/sidebar.php'; ?>
<div class="admin-main">
<div class="admin-topbar">
  <button class="sidebar-toggle" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
  <h1 class="admin-page-title"><i class="bi bi-question-circle"></i> प्रश्न प्रबंधन</h1>
  <a href="questions.php?exam_id=<?= $exam_id ?>&action=add" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> नया प्रश्न</a>
</div>
<div class="admin-content">
<?php if ($flash): ?>
<div class="alert alert-<?= $flash['type'] ?>"><?= h($flash['msg']) ?></div>
<?php endif; ?>

<!-- Exam Selector -->
<div class="admin-card mb-3">
  <div style="display:flex;gap:1rem;align-items:center;flex-wrap:wrap;">
    <label><strong>परीक्षा चुनें:</strong></label>
    <select onchange="location='questions.php?exam_id='+this.value" style="padding:.4rem .8rem;border:1px solid #ddd;border-radius:6px;font-family:inherit;">
      <?php foreach($exams as $e): ?>
      <option value="<?= $e['id'] ?>" <?= $e['id']==$exam_id?'selected':'' ?>>[<?= h($e['cat']) ?>] <?= h($e['title']) ?></option>
      <?php endforeach; ?>
    </select>
    <span class="badge badge-primary"><?= count($questions) ?> प्रश्न</span>
  </div>
</div>

<!-- Tabs -->
<div class="admin-tabs">
  <a href="questions.php?exam_id=<?= $exam_id ?>&tab=list" class="admin-tab <?= $tab==='list'?'active':'' ?>"><i class="bi bi-list-ul"></i> प्रश्न सूची</a>
  <a href="questions.php?exam_id=<?= $exam_id ?>&tab=add<?= $edit_id?"&edit=$edit_id":'' ?>" class="admin-tab <?= ($tab==='add'||$edit_id)?'active':'' ?>"><i class="bi bi-pencil"></i> <?= $edit_id?'प्रश्न सम्पादन':'नया प्रश्न' ?></a>
  <a href="questions.php?exam_id=<?= $exam_id ?>&tab=json" class="admin-tab <?= $tab==='json'?'active':'' ?>"><i class="bi bi-filetype-json"></i> JSON अपलोड</a>
  <a href="questions.php?exam_id=<?= $exam_id ?>&tab=format" class="admin-tab <?= $tab==='format'?'active':'' ?>"><i class="bi bi-info-circle"></i> फॉर्मेट गाइड</a>
</div>

<?php if ($tab === 'list'): ?>
<!-- Question List -->
<?php if (empty($questions)): ?>
<div class="admin-card text-center" style="padding:3rem;">
  <i class="bi bi-inbox" style="font-size:3rem;color:#ccc;"></i>
  <p style="color:#888;margin-top:1rem;">इस परीक्षा में अभी कोई प्रश्न नहीं है।</p>
  <a href="questions.php?exam_id=<?= $exam_id ?>&tab=add" class="btn btn-primary">पहला प्रश्न जोड़ें</a>
</div>
<?php else: ?>
<div class="admin-card" style="overflow-x:auto;">
<table class="admin-table">
<thead><tr><th>#</th><th>प्रश्न (हिंदी)</th><th>सही उत्तर</th><th>अंक</th><th>क्रम</th><th>कार्रवाई</th></tr></thead>
<tbody>
<?php foreach($questions as $i=>$q): ?>
<tr>
  <td><?= $i+1 ?></td>
  <td style="max-width:350px;"><div style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= h(mb_substr($q['question_text'],0,80)) ?>...</div></td>
  <td><span class="badge badge-success"><?= h($q['correct_option']) ?></span></td>
  <td><?= $q['marks'] ?></td>
  <td><?= $q['sort_order'] ?></td>
  <td>
    <a href="questions.php?exam_id=<?= $exam_id ?>&tab=add&edit=<?= $q['id'] ?>" class="btn btn-sm" style="background:#1e3a5f;color:#fff;"><i class="bi bi-pencil"></i></a>
    <form method="post" style="display:inline;" onsubmit="return confirm('प्रश्न हटाएं?')">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="delete_q" value="<?= $q['id'] ?>">
      <button class="btn btn-sm" style="background:#c0392b;color:#fff;"><i class="bi bi-trash"></i></button>
    </form>
  </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php endif; ?>

<?php elseif ($tab === 'add' || $edit_id): ?>
<!-- Add/Edit Form -->
<div class="admin-card">
<h3 style="margin-bottom:1.5rem;"><?= $edit_id ? 'प्रश्न सम्पादन करें' : 'नया प्रश्न जोड़ें' ?></h3>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
<input type="hidden" name="save_question" value="1">
<input type="hidden" name="exam_id" value="<?= $exam_id ?>">

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.5rem;">
  <div>
    <label class="form-label">प्रश्न (हिंदी) *</label>
    <textarea name="question_text" class="form-input" rows="4" required><?= h($edit_q['question_text']??'') ?></textarea>
  </div>
  <div>
    <label class="form-label">Question (English)</label>
    <textarea name="question_text_en" class="form-input" rows="4"><?= h($edit_q['question_text_en']??'') ?></textarea>
  </div>
</div>

<?php foreach(['a'=>'A','b'=>'B','c'=>'C','d'=>'D'] as $opt=>$lbl): ?>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
  <div>
    <label class="form-label">विकल्प <?= $lbl ?> (हिंदी) *</label>
    <input type="text" name="option_<?= $opt ?>" class="form-input" required value="<?= h($edit_q["option_{$opt}"]??'') ?>">
  </div>
  <div>
    <label class="form-label">Option <?= $lbl ?> (English)</label>
    <input type="text" name="option_<?= $opt ?>_en" class="form-input" value="<?= h($edit_q["option_{$opt}_en"]??'') ?>">
  </div>
</div>
<?php endforeach; ?>

<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem;margin-bottom:1.5rem;">
  <div>
    <label class="form-label">सही उत्तर *</label>
    <select name="correct_option" class="form-input" required>
      <?php foreach(['A','B','C','D'] as $o): ?>
      <option value="<?= $o ?>" <?= ($edit_q['correct_option']??'A')===$o?'selected':'' ?>><?= $o ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label class="form-label">अंक</label>
    <input type="number" name="marks" class="form-input" value="<?= $edit_q['marks']??1 ?>" min="1" max="10">
  </div>
  <div>
    <label class="form-label">क्रम</label>
    <input type="number" name="sort_order" class="form-input" value="<?= $edit_q['sort_order']??0 ?>" min="0">
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.5rem;">
  <div>
    <label class="form-label">व्याख्या (हिंदी)</label>
    <textarea name="explanation" class="form-input" rows="3"><?= h($edit_q['explanation']??'') ?></textarea>
  </div>
  <div>
    <label class="form-label">Explanation (English)</label>
    <textarea name="explanation_en" class="form-input" rows="3"><?= h($edit_q['explanation_en']??'') ?></textarea>
  </div>
</div>

<div style="display:flex;gap:1rem;">
  <button type="submit" class="btn btn-primary"><?= $edit_id ? '<i class="bi bi-check2"></i> अपडेट करें' : '<i class="bi bi-plus-lg"></i> प्रश्न जोड़ें' ?></button>
  <a href="questions.php?exam_id=<?= $exam_id ?>" class="btn btn-outline">रद्द करें</a>
</div>
</form>
</div>

<?php elseif ($tab === 'json'): ?>
<!-- JSON Upload -->
<div class="admin-card">
<h3 style="margin-bottom:1rem;"><i class="bi bi-filetype-json"></i> JSON से प्रश्न अपलोड करें</h3>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
<input type="hidden" name="upload_json" value="1">
<div style="margin-bottom:1rem;">
  <label class="form-label">परीक्षा चुनें</label>
  <select name="bulk_exam_id" class="form-input">
    <?php foreach($exams as $e): ?>
    <option value="<?= $e['id'] ?>" <?= $e['id']==$exam_id?'selected':'' ?>>[<?= h($e['cat']) ?>] <?= h($e['title']) ?></option>
    <?php endforeach; ?>
  </select>
</div>
<div style="margin-bottom:1rem;">
  <label class="form-label">JSON पेस्ट करें</label>
  <textarea name="json_text" class="form-input" rows="16" placeholder='[{"question_text":"...","option_a":"...","correct_option":"A",...}]' style="font-family:monospace;font-size:.85rem;"></textarea>
</div>
<button type="submit" class="btn btn-primary"><i class="bi bi-cloud-upload"></i> अपलोड करें</button>
</form>
</div>

<?php elseif ($tab === 'format'): ?>
<!-- Format Guide -->
<div class="admin-card">
<h3><i class="bi bi-info-circle"></i> JSON फॉर्मेट गाइड</h3>
<p style="margin:1rem 0;">JSON एक array होना चाहिए जिसमें objects हों। हर object में ये fields हो सकते हैं:</p>
<pre style="background:#f4f4f4;padding:1.5rem;border-radius:8px;overflow-x:auto;font-size:.85rem;">[
  {
    "question_text": "भारत की राजधानी क्या है?",
    "question_text_en": "What is the capital of India?",
    "option_a": "मुंबई",
    "option_a_en": "Mumbai",
    "option_b": "दिल्ली",
    "option_b_en": "Delhi",
    "option_c": "कोलकाता",
    "option_c_en": "Kolkata",
    "option_d": "चेन्नई",
    "option_d_en": "Chennai",
    "correct_option": "B",
    "explanation": "नई दिल्ली भारत की राजधानी है।",
    "explanation_en": "New Delhi is the capital of India.",
    "marks": 1
  }
]</pre>
<div class="alert alert-info" style="margin-top:1rem;">
  <strong>नोट:</strong> English fields optional हैं। <code>correct_option</code> में A, B, C, या D होना चाहिए।
</div>
</div>
<?php endif; ?>

</div>
</div>
<script>
function toggleSidebar(){document.querySelector('.admin-sidebar').classList.toggle('open');}
</script>
</body>
</html>
