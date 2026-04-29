<?php
require_once __DIR__.'/../config.php';
$admin = requireAdmin();
$db = getDB();

// Stats
$totalUsers    = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$paidUsers     = $db->query("SELECT COUNT(*) FROM users WHERE is_paid=1")->fetchColumn();
$totalExams    = $db->query("SELECT COUNT(*) FROM exams WHERE is_active=1")->fetchColumn();
$totalQuestions= $db->query("SELECT COUNT(*) FROM questions")->fetchColumn();
$totalAttempts = $db->query("SELECT COUNT(*) FROM attempts WHERE status='completed'")->fetchColumn();
$totalRevenue  = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='success'")->fetchColumn();

// Revenue last 7 days
$revDays = [];
for($i=6;$i>=0;$i--){
    $date = date('Y-m-d', strtotime("-$i days"));
    $amt  = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='success' AND DATE(created_at)=?");
    $amt->execute([$date]);
    $revDays[] = ['date'=>date('d M',strtotime($date)), 'amount'=>(float)$amt->fetchColumn()];
}

// Recent attempts
$recentAttempts = $db->query("
    SELECT a.*,u.name as uname,u.email as uemail,e.title as etitle
    FROM attempts a JOIN users u ON a.user_id=u.id JOIN exams e ON a.exam_id=e.id
    WHERE a.status='completed' ORDER BY a.completed_at DESC LIMIT 10
")->fetchAll();

// Recent payments
$recentPayments = $db->query("
    SELECT p.*,u.name as uname,u.email as uemail
    FROM payments p JOIN users u ON p.user_id=u.id
    ORDER BY p.created_at DESC LIMIT 10
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard – Admin | ExamPortal</title>
<meta name="robots" content="noindex">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<?php require __DIR__.'/includes/sidebar.php'; ?>
<div class="admin-main">
    <div class="page-header">
        <h2>Dashboard</h2>
        <p>ExamPortal का सारांश</p>
    </div>

    <!-- Stat Cards -->
    <div class="stat-cards">
        <div class="stat-card">
            <div class="sc-icon" style="background:#fff0e6"><i class="bi bi-people-fill" style="color:#c0392b"></i></div>
            <div class="sc-val"><?= number_format($totalUsers) ?></div>
            <div class="sc-lbl">Total Users</div>
        </div>
        <div class="stat-card">
            <div class="sc-icon" style="background:#e8f5e9"><i class="bi bi-patch-check-fill" style="color:#138a4f"></i></div>
            <div class="sc-val"><?= number_format($paidUsers) ?></div>
            <div class="sc-lbl">Paid Users</div>
        </div>
        <div class="stat-card">
            <div class="sc-icon" style="background:#e3f2fd"><i class="bi bi-journal-text" style="color:#1e3a5f"></i></div>
            <div class="sc-val"><?= number_format($totalExams) ?></div>
            <div class="sc-lbl">Active Exams</div>
        </div>
        <div class="stat-card">
            <div class="sc-icon" style="background:#f3e5f5"><i class="bi bi-question-circle-fill" style="color:#7b1fa2"></i></div>
            <div class="sc-val"><?= number_format($totalQuestions) ?></div>
            <div class="sc-lbl">Questions</div>
        </div>
        <div class="stat-card">
            <div class="sc-icon" style="background:#e0f7fa"><i class="bi bi-bar-chart-fill" style="color:#00838f"></i></div>
            <div class="sc-val"><?= number_format($totalAttempts) ?></div>
            <div class="sc-lbl">Attempts</div>
        </div>
        <div class="stat-card">
            <div class="sc-icon" style="background:#fff9c4"><i class="bi bi-currency-rupee" style="color:#f59e0b"></i></div>
            <div class="sc-val">₹<?= number_format($totalRevenue,0) ?></div>
            <div class="sc-lbl">Revenue</div>
        </div>
    </div>

    <!-- Revenue Chart -->
    <div class="panel">
        <div class="panel-head"><h3><i class="bi bi-graph-up-arrow"></i> Revenue – Last 7 Days</h3></div>
        <div class="panel-body" style="height:260px">
            <canvas id="revChart"></canvas>
        </div>
    </div>

    <!-- Recent tables side by side -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px" class="dual-panel">
        <!-- Recent Attempts -->
        <div class="panel">
            <div class="panel-head">
                <h3><i class="bi bi-clock-history"></i> Recent Attempts</h3>
                <a href="<?= ADMIN_URL ?>/results.php" class="btn btn-sm btn-outline">View All</a>
            </div>
            <div class="panel-body" style="padding:0">
                <table class="admin-table">
                    <thead><tr><th>User</th><th>Exam</th><th>Score</th></tr></thead>
                    <tbody>
                    <?php foreach($recentAttempts as $a): ?>
                    <tr>
                        <td><?= h($a['uname']) ?><br><small style="color:#888"><?= h($a['uemail']) ?></small></td>
                        <td style="max-width:120px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($a['etitle']) ?></td>
                        <td><strong><?= $a['score'] ?>/<?= $a['total_questions'] ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(!$recentAttempts): ?><tr><td colspan="3" style="text-align:center;color:#aaa;padding:20px">No attempts yet</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Payments -->
        <div class="panel">
            <div class="panel-head">
                <h3><i class="bi bi-credit-card"></i> Recent Payments</h3>
                <a href="<?= ADMIN_URL ?>/payments.php" class="btn btn-sm btn-outline">View All</a>
            </div>
            <div class="panel-body" style="padding:0">
                <table class="admin-table">
                    <thead><tr><th>User</th><th>Amount</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach($recentPayments as $p): ?>
                    <tr>
                        <td><?= h($p['uname']) ?><br><small style="color:#888"><?= h($p['uemail']) ?></small></td>
                        <td>₹<?= number_format($p['amount'],0) ?></td>
                        <td>
                            <?php if($p['status']==='success'): ?>
                                <span class="badge badge-success">Success</span>
                            <?php elseif($p['status']==='failed'): ?>
                                <span class="badge badge-danger">Failed</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Pending</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(!$recentPayments): ?><tr><td colspan="3" style="text-align:center;color:#aaa;padding:20px">No payments yet</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
const revData = <?= json_encode($revDays) ?>;
const ctx = document.getElementById('revChart').getContext('2d');
new Chart(ctx,{
    type:'bar',
    data:{
        labels: revData.map(d=>d.date),
        datasets:[{
            label:'Revenue (₹)',
            data: revData.map(d=>d.amount),
            backgroundColor:'rgba(192,57,43,0.15)',
            borderColor:'#c0392b',
            borderWidth:2,
            borderRadius:6,
            fill:true
        }]
    },
    options:{
        responsive:true,maintainAspectRatio:false,
        plugins:{legend:{display:false}},
        scales:{
            y:{beginAtZero:true,grid:{color:'#f0f0f0'},ticks:{callback:v=>'₹'+v}},
            x:{grid:{display:false}}
        }
    }
});
</script>
<style>
@media(max-width:768px){.dual-panel{grid-template-columns:1fr!important}}
</style>
</body>
</html>
