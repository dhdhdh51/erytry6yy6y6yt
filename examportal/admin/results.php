<?php
require_once '../config.php';
requireAdmin();
$db = getDB();

$search  = trim($_GET['s'] ?? '');
$exam_id = (int)($_GET['exam_id'] ?? 0);
$page    = max(1, (int)($_GET['page'] ?? 1));
$per_page = 25;

$where = ['1=1']; $params = [];
if ($search) { $where[] = '(u.name LIKE ? OR u.email LIKE ?)'; $params = array_merge($params, ["%$search%","%$search%"]); }
if ($exam_id) { $where[] = 'a.exam_id=?'; $params[] = $exam_id; }
$where_sql = implode(' AND ', $where);

$total_cnt = $db->prepare("SELECT COUNT(*) FROM attempts a JOIN users u ON a.user_id=u.id WHERE $where_sql");
$total_cnt->execute($params); $total = $total_cnt->fetchColumn();
$pages = max(1, ceil($total / $per_page));
$offset = ($page - 1) * $per_page;

$stmt = $db->prepare("SELECT a.*, u.name user_name, u.email, e.title exam_title, e.total_marks
    FROM attempts a JOIN users u ON a.user_id=u.id JOIN exams e ON a.exam_id=e.id
    WHERE $where_sql ORDER BY a.completed_at DESC LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$results = $stmt->fetchAll();

$exams   = $db->query("SELECT id, title FROM exams ORDER BY title")->fetchAll();
$summary = $db->query("SELECT COUNT(*) total, ROUND(AVG(score/total_questions)*100,1) avg_score, SUM(status='completed') passed FROM attempts WHERE status='completed'")->fetch();
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>परीक्षा परिणाम | Admin</title>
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
  <h1 class="admin-page-title"><i class="bi bi-bar-chart"></i> परीक्षा परिणाम</h1>
</div>
<div class="admin-content">

<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1.5rem;">
  <div class="admin-stat-card"><div class="stat-icon" style="background:#e8f5e9;"><i class="bi bi-journal-check" style="color:#2e7d32;"></i></div><div><div class="stat-number"><?= number_format($summary['total']) ?></div><div class="stat-label">कुल प्रयास</div></div></div>
  <div class="admin-stat-card"><div class="stat-icon" style="background:#e3f2fd;"><i class="bi bi-graph-up" style="color:#1565c0;"></i></div><div><div class="stat-number"><?= $summary['avg_score'] ?? 0 ?>%</div><div class="stat-label">औसत स्कोर</div></div></div>
  <div class="admin-stat-card"><div class="stat-icon" style="background:#fff8e1;"><i class="bi bi-trophy" style="color:#f59e0b;"></i></div><div><div class="stat-number"><?= number_format($summary['passed']) ?></div><div class="stat-label">पास</div></div></div>
</div>

<div class="admin-card mb-3">
  <form method="get" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:center;">
    <input type="text" name="s" placeholder="यूजर नाम या ईमेल..." value="<?= h($search) ?>" class="form-input" style="flex:1;min-width:200px;">
    <select name="exam_id" class="form-input" style="width:auto;" onchange="this.form.submit()">
      <option value="">सभी परीक्षाएं</option>
      <?php foreach($exams as $e): ?><option value="<?= $e['id'] ?>" <?= $e['id']==$exam_id?'selected':'' ?>><?= h($e['title']) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-primary btn-sm">फ़िल्टर</button>
    <?php if ($search||$exam_id): ?><a href="results.php" class="btn btn-outline btn-sm">रीसेट</a><?php endif; ?>
  </form>
</div>

<div class="admin-card" style="overflow-x:auto;">
<?php if (empty($results)): ?>
<div class="text-center" style="padding:3rem;color:#888;"><i class="bi bi-inbox" style="font-size:3rem;display:block;margin-bottom:1rem;"></i>कोई परिणाम नहीं मिला।</div>
<?php else: ?>
<table class="admin-table">
<thead><tr><th>#</th><th>यूजर</th><th>परीक्षा</th><th>स्कोर</th><th>%</th><th>ग्रेड</th><th>सही/गलत/छोड़ा</th><th>समय</th><th>स्थिति</th><th>दिनांक</th><th></th></tr></thead>
<tbody>
<?php foreach($results as $i=>$r):
    $score_pct = $r['total_questions'] > 0 ? round(($r['score'] / $r['total_questions']) * 100, 1) : 0;
    $g = grade($score_pct);
?>
<tr>
  <td><?= $offset+$i+1 ?></td>
  <td><strong><?= h($r['user_name']) ?></strong><br><small style="color:#888;"><?= h($r['email']) ?></small></td>
  <td style="font-size:.85rem;"><?= h(mb_substr($r['exam_title'],0,28)) ?><?= mb_strlen($r['exam_title'])>28?'…':'' ?></td>
  <td><strong><?= $r['score'] ?>/<?= $r['total_questions'] ?></strong></td>
  <td><?= $score_pct ?>%</td>
  <td><span class="badge badge-<?= $g[1] ?>"><?= $g[0] ?></span></td>
  <td><?= $r['correct_answers'] ?>/<span style="color:#c0392b;"><?= $r['wrong_answers'] ?></span>/<span style="color:#888;"><?= $r['skipped'] ?></span></td>
  <td><?= gmdate('H:i:s', (int)$r['time_taken']) ?></td>
  <td><?= $r['status']==='completed'?'<span class="badge badge-success">पूर्ण</span>':'<span class="badge badge-warning">जारी</span>' ?></td>
  <td style="font-size:.8rem;"><?= $r['completed_at']?date('d M y H:i',strtotime($r['completed_at'])):'-' ?></td>
  <td><a href="../result.php?id=<?= $r['id'] ?>" target="_blank" class="btn btn-sm" style="background:#1e3a5f;color:#fff;"><i class="bi bi-eye"></i></a></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php if ($pages>1): ?>
<div style="display:flex;gap:.5rem;justify-content:center;padding:1rem;flex-wrap:wrap;">
  <?php for($p=1;$p<=$pages;$p++): ?>
  <a href="?s=<?= urlencode($search) ?>&exam_id=<?= $exam_id ?>&page=<?= $p ?>" class="btn btn-sm <?= $p===$page?'btn-primary':'btn-outline' ?>"><?= $p ?></a>
  <?php endfor; ?>
</div>
<p style="text-align:center;font-size:.85rem;color:#888;">कुल <?= $total ?> | पेज <?= $page ?>/<?= $pages ?></p>
<?php endif; ?>
<?php endif; ?>
</div>
</div>
</div>
<script>function toggleSidebar(){document.querySelector('.admin-sidebar').classList.toggle('open');}</script>
</body>
</html>
