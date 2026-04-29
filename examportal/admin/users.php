<?php
require_once '../config.php';
requireAdmin();

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (isset($_POST['toggle_status'])) {
        $uid = (int)$_POST['user_id'];
        $db->prepare("UPDATE users SET is_active=IF(is_active=1,0,1) WHERE id=?")->execute([$uid]);
        setFlash('success', 'यूजर स्टेटस बदला गया।');
    }
    if (isset($_POST['toggle_paid'])) {
        $uid = (int)$_POST['user_id'];
        $db->prepare("UPDATE users SET is_paid=IF(is_paid=1,0,1) WHERE id=?")->execute([$uid]);
        setFlash('success', 'प्रीमियम एक्सेस अपडेट हुआ।');
    }
    if (isset($_POST['reset_password'])) {
        $uid = (int)$_POST['user_id'];
        $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash('reset1234', PASSWORD_BCRYPT), $uid]);
        setFlash('success', 'पासवर्ड reset1234 पर रीसेट हुआ।');
    }
    redirect('users.php' . (isset($_GET['page']) ? '?page='.(int)$_GET['page'] : ''));
}

$search = trim($_GET['s'] ?? '');
$filter = $_GET['filter'] ?? 'all';
$page   = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;

$where  = ['1=1']; $params = [];
if ($search) { $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)'; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }
if ($filter === 'paid')    $where[] = 'u.is_paid=1';
if ($filter === 'free')    $where[] = 'u.is_paid=0';
if ($filter === 'blocked') $where[] = "u.is_active=0";
$where_sql = implode(' AND ', $where);

$total = $db->prepare("SELECT COUNT(*) FROM users u WHERE $where_sql");
$total->execute($params); $total = $total->fetchColumn();
$pages  = max(1, ceil($total / $per_page));
$offset = ($page - 1) * $per_page;

$stmt = $db->prepare("SELECT u.*, (SELECT COUNT(*) FROM attempts a WHERE a.user_id=u.id) attempts_count
    FROM users u WHERE $where_sql ORDER BY u.created_at DESC LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$users = $stmt->fetchAll();

$stats = $db->query("SELECT COUNT(*) total, SUM(is_paid) paid, SUM(is_active=0) blocked FROM users")->fetch();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>यूजर प्रबंधन | Admin</title>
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
  <h1 class="admin-page-title"><i class="bi bi-people"></i> यूजर प्रबंधन</h1>
</div>
<div class="admin-content">
<?php if ($flash): ?><div class="alert alert-<?= $flash['type'] ?>"><?= h($flash['msg']) ?></div><?php endif; ?>

<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1.5rem;">
  <div class="admin-stat-card"><div class="stat-icon" style="background:#e3f2fd;"><i class="bi bi-people" style="color:#1565c0;"></i></div><div><div class="stat-number"><?= number_format($stats['total']) ?></div><div class="stat-label">कुल यूजर</div></div></div>
  <div class="admin-stat-card"><div class="stat-icon" style="background:#fff8e1;"><i class="bi bi-star-fill" style="color:#f59e0b;"></i></div><div><div class="stat-number"><?= number_format($stats['paid']) ?></div><div class="stat-label">प्रीमियम</div></div></div>
  <div class="admin-stat-card"><div class="stat-icon" style="background:#ffebee;"><i class="bi bi-slash-circle" style="color:#c62828;"></i></div><div><div class="stat-number"><?= number_format($stats['blocked']) ?></div><div class="stat-label">ब्लॉक्ड</div></div></div>
</div>

<div class="admin-card mb-3">
  <form method="get" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:center;">
    <input type="text" name="s" placeholder="नाम, ईमेल, फोन..." value="<?= h($search) ?>" class="form-input" style="flex:1;min-width:200px;">
    <select name="filter" class="form-input" style="width:auto;" onchange="this.form.submit()">
      <option value="all" <?= $filter==='all'?'selected':'' ?>>सभी</option>
      <option value="paid" <?= $filter==='paid'?'selected':'' ?>>प्रीमियम</option>
      <option value="free" <?= $filter==='free'?'selected':'' ?>>फ्री</option>
      <option value="blocked" <?= $filter==='blocked'?'selected':'' ?>>ब्लॉक्ड</option>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">खोजें</button>
    <?php if ($search || $filter!=='all'): ?><a href="users.php" class="btn btn-outline btn-sm">रीसेट</a><?php endif; ?>
  </form>
</div>

<div class="admin-card" style="overflow-x:auto;">
<?php if (empty($users)): ?>
<div class="text-center" style="padding:3rem;color:#888;"><i class="bi bi-inbox" style="font-size:3rem;display:block;margin-bottom:1rem;"></i>कोई यूजर नहीं मिला।</div>
<?php else: ?>
<table class="admin-table">
<thead><tr><th>#</th><th>नाम</th><th>ईमेल / फोन</th><th>प्रकार</th><th>स्टेटस</th><th>प्रयास</th><th>जुड़ा</th><th>कार्रवाई</th></tr></thead>
<tbody>
<?php foreach($users as $i=>$u): ?>
<tr>
  <td><?= $offset+$i+1 ?></td>
  <td><strong><?= h($u['name']) ?></strong></td>
  <td style="font-size:.85rem;"><?= h($u['email']) ?><br><small><?= h($u['phone']) ?></small></td>
  <td><?= $u['is_paid'] ? '<span class="badge badge-warning"><i class="bi bi-star-fill"></i> प्रीमियम</span>' : '<span class="badge">फ्री</span>' ?></td>
  <td><?= $u['is_active']==1 ? '<span class="badge badge-success">सक्रिय</span>' : '<span class="badge badge-danger">ब्लॉक्ड</span>' ?></td>
  <td><?= $u['attempts_count'] ?></td>
  <td style="font-size:.8rem;"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
  <td><div style="display:flex;gap:.3rem;">
    <form method="post" style="display:inline;"><input type="hidden" name="csrf_token" value="<?= csrfToken() ?>"><input type="hidden" name="user_id" value="<?= $u['id'] ?>">
      <button name="toggle_status" class="btn btn-sm <?= $u['is_active']==1?'btn-danger':'btn-success' ?>" title="<?= $u['is_active']==1?'ब्लॉक':'अनब्लॉक' ?>"><i class="bi bi-<?= $u['is_active']==1?'slash-circle':'check-circle' ?>"></i></button>
    </form>
    <form method="post" style="display:inline;"><input type="hidden" name="csrf_token" value="<?= csrfToken() ?>"><input type="hidden" name="user_id" value="<?= $u['id'] ?>">
      <button name="toggle_paid" class="btn btn-sm" style="background:<?= $u['is_paid']?'#888':'#f59e0b' ?>;color:#fff;" title="<?= $u['is_paid']?'प्रीमियम हटाएं':'प्रीमियम दें' ?>"><i class="bi bi-star<?= $u['is_paid']?'-fill':'' ?>"></i></button>
    </form>
    <form method="post" style="display:inline;" onsubmit="return confirm('पासवर्ड reset1234 पर रीसेट करें?')"><input type="hidden" name="csrf_token" value="<?= csrfToken() ?>"><input type="hidden" name="user_id" value="<?= $u['id'] ?>">
      <button name="reset_password" class="btn btn-sm" style="background:#1e3a5f;color:#fff;" title="पासवर्ड रीसेट"><i class="bi bi-key"></i></button>
    </form>
  </div></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php if ($pages > 1): ?>
<div style="display:flex;gap:.5rem;justify-content:center;padding:1rem;flex-wrap:wrap;">
  <?php for ($p=1;$p<=$pages;$p++): ?>
  <a href="?s=<?= urlencode($search) ?>&filter=<?= $filter ?>&page=<?= $p ?>" class="btn btn-sm <?= $p===$page?'btn-primary':'btn-outline' ?>"><?= $p ?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>
<?php endif; ?>
</div>
</div>
</div>
<script>function toggleSidebar(){document.querySelector('.admin-sidebar').classList.toggle('open');}</script>
</body>
</html>
