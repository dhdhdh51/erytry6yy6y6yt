<?php
require_once '../config.php';
requireAdmin();
$db = getDB();

// Manual grant paid access
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf($_POST['csrf'] ?? '');
    if (isset($_POST['manual_grant'])) {
        $uid = (int)$_POST['user_id'];
        $note = h(trim($_POST['note'] ?? 'Manual grant by admin'));
        // Insert fake payment record
        $db->prepare("INSERT INTO payments (user_id,txnid,amount,status,payment_method,created_at) VALUES (?,?,?,?,?,NOW())")
           ->execute([$uid, 'MANUAL-'.time(), 9, 'success', 'manual']);
        $db->prepare("UPDATE users SET is_paid=1 WHERE id=?")->execute([$uid]);
        setFlash('success', 'प्रीमियम एक्सेस दी गई।');
    }
    if (isset($_POST['revoke_paid'])) {
        $uid = (int)$_POST['user_id'];
        $db->prepare("UPDATE users SET is_paid=0 WHERE id=?")->execute([$uid]);
        setFlash('success', 'प्रीमियम एक्सेस हटाई गई।');
    }
    redirect('payments.php');
}

$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['s'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$per_page = 25;

$where = ['1=1']; $params = [];
if ($search) { $where[] = '(u.name LIKE ? OR u.email LIKE ? OR p.txnid LIKE ?)'; $params = array_merge($params,["%$search%","%$search%","%$search%"]); }
if ($filter==='success') { $where[] = "p.status='success'"; }
if ($filter==='failed')  { $where[] = "p.status='failed'"; }
if ($filter==='manual')  { $where[] = "p.payment_method='manual'"; }
$where_sql = implode(' AND ', $where);

$total_cnt = $db->prepare("SELECT COUNT(*) FROM payments p JOIN users u ON p.user_id=u.id WHERE $where_sql");
$total_cnt->execute($params); $total = $total_cnt->fetchColumn();
$pages  = max(1, ceil($total / $per_page));
$offset = ($page - 1) * $per_page;

$stmt = $db->prepare("SELECT p.*, u.name user_name, u.email, u.is_paid FROM payments p JOIN users u ON p.user_id=u.id WHERE $where_sql ORDER BY p.created_at DESC LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Revenue stats
$rev = $db->query("SELECT SUM(amount) total_rev, COUNT(*) total_txn, SUM(status='success') success_txn FROM payments WHERE status='success'")->fetch();
// Users without payment (for manual grant dropdown)
$free_users = $db->query("SELECT id, name, email FROM users WHERE is_paid=0 AND status='active' ORDER BY name")->fetchAll();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>भुगतान प्रबंधन | Admin</title>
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
  <h1 class="admin-page-title"><i class="bi bi-credit-card"></i> भुगतान प्रबंधन</h1>
</div>
<div class="admin-content">
<?php if ($flash): ?><div class="alert alert-<?= $flash['type'] ?>"><?= h($flash['msg']) ?></div><?php endif; ?>

<!-- Revenue Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1.5rem;">
  <div class="admin-stat-card"><div class="stat-icon" style="background:#e8f5e9;"><i class="bi bi-currency-rupee" style="color:#2e7d32;"></i></div><div><div class="stat-number">₹<?= number_format($rev['total_rev'] ?? 0) ?></div><div class="stat-label">कुल राजस्व</div></div></div>
  <div class="admin-stat-card"><div class="stat-icon" style="background:#e3f2fd;"><i class="bi bi-receipt" style="color:#1565c0;"></i></div><div><div class="stat-number"><?= number_format($rev['total_txn']) ?></div><div class="stat-label">कुल लेनदेन</div></div></div>
  <div class="admin-stat-card"><div class="stat-icon" style="background:#fff8e1;"><i class="bi bi-check-circle" style="color:#f59e0b;"></i></div><div><div class="stat-number"><?= number_format($rev['success_txn']) ?></div><div class="stat-label">सफल भुगतान</div></div></div>
</div>

<!-- Manual Grant -->
<div class="admin-card mb-3">
  <h3 style="margin-bottom:1rem;"><i class="bi bi-star-fill" style="color:#f59e0b;"></i> मैनुअल प्रीमियम दें</h3>
  <form method="post" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;">
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
    <div style="flex:1;min-width:220px;">
      <label class="form-label">यूजर चुनें (फ्री यूजर)</label>
      <select name="user_id" class="form-input" required>
        <option value="">-- यूजर चुनें --</option>
        <?php foreach($free_users as $fu): ?>
        <option value="<?= $fu['id'] ?>"><?= h($fu['name']) ?> (<?= h($fu['email']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="flex:1;min-width:200px;">
      <label class="form-label">नोट (optional)</label>
      <input type="text" name="note" class="form-input" placeholder="Admin grant - reason">
    </div>
    <button name="manual_grant" class="btn btn-success"><i class="bi bi-star"></i> प्रीमियम दें</button>
  </form>
</div>

<!-- Filter -->
<div class="admin-card mb-3">
  <form method="get" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:center;">
    <input type="text" name="s" placeholder="नाम, ईमेल, TxnID..." value="<?= h($search) ?>" class="form-input" style="flex:1;min-width:200px;">
    <select name="filter" class="form-input" style="width:auto;" onchange="this.form.submit()">
      <option value="all" <?= $filter==='all'?'selected':'' ?>>सभी</option>
      <option value="success" <?= $filter==='success'?'selected':'' ?>>सफल</option>
      <option value="failed" <?= $filter==='failed'?'selected':'' ?>>असफल</option>
      <option value="manual" <?= $filter==='manual'?'selected':'' ?>>मैनुअल</option>
    </select>
    <button class="btn btn-primary btn-sm">खोजें</button>
    <?php if ($search||$filter!=='all'): ?><a href="payments.php" class="btn btn-outline btn-sm">रीसेट</a><?php endif; ?>
  </form>
</div>

<!-- Payments Table -->
<div class="admin-card" style="overflow-x:auto;">
<?php if (empty($payments)): ?>
<div class="text-center" style="padding:3rem;color:#888;"><i class="bi bi-inbox" style="font-size:3rem;display:block;margin-bottom:1rem;"></i>कोई लेनदेन नहीं मिला।</div>
<?php else: ?>
<table class="admin-table">
<thead><tr><th>#</th><th>यूजर</th><th>TxnID</th><th>राशि</th><th>तरीका</th><th>स्थिति</th><th>प्रीमियम</th><th>दिनांक</th><th></th></tr></thead>
<tbody>
<?php foreach($payments as $i=>$p): ?>
<tr>
  <td><?= $offset+$i+1 ?></td>
  <td><strong><?= h($p['user_name']) ?></strong><br><small style="color:#888;"><?= h($p['email']) ?></small></td>
  <td style="font-family:monospace;font-size:.8rem;"><?= h($p['txnid']) ?></td>
  <td><strong>₹<?= number_format($p['amount']) ?></strong></td>
  <td><?= h($p['payment_method'] ?? 'PayU') ?></td>
  <td><?= $p['status']==='success'?'<span class="badge badge-success">सफल</span>':($p['status']==='failed'?'<span class="badge badge-danger">असफल</span>':'<span class="badge">लंबित</span>') ?></td>
  <td><?= $p['is_paid']?'<span class="badge badge-warning"><i class="bi bi-star-fill"></i> हाँ</span>':'<span class="badge">नहीं</span>' ?></td>
  <td style="font-size:.8rem;"><?= date('d M y H:i', strtotime($p['created_at'])) ?></td>
  <td>
    <?php if ($p['is_paid']): ?>
    <form method="post" style="display:inline;" onsubmit="return confirm('प्रीमियम हटाएं?')">
      <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
      <input type="hidden" name="user_id" value="<?= $p['user_id'] ?>">
      <button name="revoke_paid" class="btn btn-sm btn-danger" title="प्रीमियम हटाएं"><i class="bi bi-star"></i></button>
    </form>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php if ($pages>1): ?>
<div style="display:flex;gap:.5rem;justify-content:center;padding:1rem;flex-wrap:wrap;">
  <?php for($p=1;$p<=$pages;$p++): ?>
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
