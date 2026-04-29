<?php
// Admin sidebar – included by every admin page
// Requires $admin to be set (from requireAdmin())
$currentPage = basename($_SERVER['PHP_SELF']);
function adminNavLink($href, $icon, $label, $current) {
    $active = (basename($href) === $current) ? ' active' : '';
    return "<a href=\"{$href}\" class=\"nav-link{$active}\"><i class=\"{$icon}\"></i> {$label}</a>";
}
?>
<!-- Admin Topbar -->
<div class="admin-topbar">
    <button class="sidebar-toggle" id="sidebarToggle" onclick="document.getElementById('adminSidebar').classList.toggle('open')">
        <i class="bi bi-list"></i>
    </button>
    <div class="topbar-brand">
        <i class="bi bi-shield-check text-saffron"></i>
        <span>ExamPortal Admin</span>
    </div>
    <div class="topbar-right">
        <span class="admin-name"><i class="bi bi-person-circle"></i> <?= h($admin['name']) ?></span>
        <a href="<?= ADMIN_URL ?>/logout.php" class="btn-logout"><i class="bi bi-box-arrow-right"></i> Logout</a>
    </div>
</div>

<!-- Admin Sidebar -->
<div class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <i class="bi bi-mortarboard-fill"></i>
            <span>ExamPortal</span>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section">Main</div>
        <?= adminNavLink(ADMIN_URL.'/dashboard.php', 'bi bi-speedometer2', 'Dashboard', $currentPage) ?>
        <?= adminNavLink(ADMIN_URL.'/categories.php', 'bi bi-grid-3x3-gap', 'Categories', $currentPage) ?>
        <?= adminNavLink(ADMIN_URL.'/exams.php', 'bi bi-journal-text', 'Exams', $currentPage) ?>
        <?= adminNavLink(ADMIN_URL.'/questions.php', 'bi bi-question-circle', 'Questions', $currentPage) ?>

        <div class="nav-section">Users & Finance</div>
        <?= adminNavLink(ADMIN_URL.'/users.php', 'bi bi-people', 'Users', $currentPage) ?>
        <?= adminNavLink(ADMIN_URL.'/payments.php', 'bi bi-credit-card', 'Payments', $currentPage) ?>
        <?= adminNavLink(ADMIN_URL.'/results.php', 'bi bi-bar-chart', 'Results', $currentPage) ?>

        <div class="nav-section">System</div>
        <?= adminNavLink(ADMIN_URL.'/settings.php', 'bi bi-gear', 'Settings', $currentPage) ?>
        <a href="<?= SITE_URL ?>" class="nav-link" target="_blank"><i class="bi bi-house"></i> View Site</a>
    </nav>
</div>

<!-- Overlay for mobile -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="document.getElementById('adminSidebar').classList.remove('open');this.classList.remove('active')"></div>

<style>
:root{
    --admin-sidebar-w:240px;
    --admin-topbar-h:56px;
    --saffron:#FF9933;
}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Baloo 2',sans-serif;background:#f0f2f5;color:#222}
.text-saffron{color:var(--saffron)}

/* Topbar */
.admin-topbar{
    position:fixed;top:0;left:0;right:0;height:var(--admin-topbar-h);
    background:#1e3a5f;color:#fff;
    display:flex;align-items:center;gap:12px;
    padding:0 16px;z-index:1000;box-shadow:0 2px 8px rgba(0,0,0,.3)
}
.sidebar-toggle{background:none;border:none;color:#fff;font-size:22px;cursor:pointer;padding:4px;line-height:1}
.topbar-brand{font-size:18px;font-weight:700;flex:1}
.topbar-right{display:flex;align-items:center;gap:12px;font-size:14px}
.admin-name{opacity:.85}
.btn-logout{color:#fff;text-decoration:none;background:rgba(255,255,255,.15);padding:5px 12px;border-radius:6px;font-size:13px;transition:.2s}
.btn-logout:hover{background:rgba(255,255,255,.25)}

/* Sidebar */
.admin-sidebar{
    position:fixed;top:var(--admin-topbar-h);left:0;bottom:0;
    width:var(--admin-sidebar-w);background:#1e3a5f;
    overflow-y:auto;z-index:999;transition:transform .25s;
}
.sidebar-header{padding:16px 20px;border-bottom:1px solid rgba(255,255,255,.1)}
.sidebar-logo{display:flex;align-items:center;gap:8px;color:#fff;font-size:17px;font-weight:700}
.sidebar-logo i{font-size:22px;color:var(--saffron)}
.sidebar-nav{padding:8px 0}
.nav-section{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:rgba(255,255,255,.4);padding:14px 20px 6px}
.nav-link{
    display:flex;align-items:center;gap:10px;
    padding:10px 20px;color:rgba(255,255,255,.75);
    text-decoration:none;font-size:14px;transition:.2s;
}
.nav-link:hover{background:rgba(255,255,255,.08);color:#fff}
.nav-link.active{background:rgba(255,153,51,.2);color:var(--saffron);border-right:3px solid var(--saffron)}
.nav-link i{font-size:16px;width:18px}

/* Main content offset */
.admin-main{
    margin-left:var(--admin-sidebar-w);
    margin-top:var(--admin-topbar-h);
    padding:24px;min-height:calc(100vh - var(--admin-topbar-h));
}
.page-header{margin-bottom:20px}
.page-header h2{font-size:22px;font-weight:700;color:#1e3a5f}
.page-header p{font-size:14px;color:#666;margin-top:2px}

/* Cards */
.stat-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:16px;margin-bottom:24px}
.stat-card{background:#fff;border-radius:12px;padding:18px;box-shadow:0 2px 8px rgba(0,0,0,.06);display:flex;flex-direction:column;gap:6px}
.stat-card .sc-icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:4px}
.stat-card .sc-val{font-size:26px;font-weight:800;color:#1e3a5f;line-height:1}
.stat-card .sc-lbl{font-size:12px;color:#888}

/* Panels */
.panel{background:#fff;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,.06);margin-bottom:24px;overflow:hidden}
.panel-head{padding:14px 20px;border-bottom:1px solid #eee;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px}
.panel-head h3{font-size:16px;font-weight:700;color:#1e3a5f}
.panel-body{padding:20px}

/* Tables */
.admin-table{width:100%;border-collapse:collapse;font-size:14px}
.admin-table th{background:#f8f9fa;font-weight:600;color:#444;padding:10px 14px;text-align:left;border-bottom:2px solid #eee}
.admin-table td{padding:10px 14px;border-bottom:1px solid #f0f0f0;vertical-align:middle}
.admin-table tr:last-child td{border-bottom:none}
.admin-table tr:hover td{background:#fafafa}

/* Badges */
.badge{display:inline-block;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:600}
.badge-success{background:#d4edda;color:#155724}
.badge-danger{background:#f8d7da;color:#721c24}
.badge-warning{background:#fff3cd;color:#856404}
.badge-info{background:#d1ecf1;color:#0c5460}
.badge-secondary{background:#e2e3e5;color:#383d41}

/* Buttons */
.btn{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;text-decoration:none;border:none;transition:.2s;line-height:1}
.btn-primary{background:#c0392b;color:#fff}.btn-primary:hover{background:#a93226}
.btn-success{background:#138a4f;color:#fff}.btn-success:hover{background:#0f6e3e}
.btn-warning{background:#f59e0b;color:#fff}.btn-warning:hover{background:#d97706}
.btn-danger{background:#dc3545;color:#fff}.btn-danger:hover{background:#b02a37}
.btn-secondary{background:#6c757d;color:#fff}.btn-secondary:hover{background:#5a6268}
.btn-outline{background:#fff;color:#c0392b;border:2px solid #c0392b}.btn-outline:hover{background:#c0392b;color:#fff}
.btn-sm{padding:5px 10px;font-size:12px}

/* Forms */
.form-group{margin-bottom:16px}
.form-group label{display:block;font-size:13px;font-weight:600;margin-bottom:6px;color:#444}
.form-control{width:100%;padding:9px 12px;border:1.5px solid #ddd;border-radius:8px;font-size:14px;font-family:inherit;transition:.2s;background:#fff}
.form-control:focus{border-color:#c0392b;outline:none;box-shadow:0 0 0 3px rgba(192,57,43,.1)}
select.form-control{appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23666' d='M6 8L1 3h10z'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center}
textarea.form-control{resize:vertical;min-height:80px}
.form-row{display:grid;gap:14px}
.form-row-2{grid-template-columns:1fr 1fr}
.form-row-3{grid-template-columns:1fr 1fr 1fr}
.form-hint{font-size:11px;color:#888;margin-top:4px}

/* Alerts */
.alert{padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:14px;display:flex;align-items:center;gap:8px}
.alert-success{background:#d4edda;color:#155724;border:1px solid #c3e6cb}
.alert-danger{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb}
.alert-info{background:#d1ecf1;color:#0c5460;border:1px solid #bee5eb}
.alert-warning{background:#fff3cd;color:#856404;border:1px solid #ffeeba}

/* Tabs */
.admin-tabs{display:flex;gap:4px;border-bottom:2px solid #eee;margin-bottom:20px;overflow-x:auto}
.admin-tab{padding:10px 16px;border:none;background:none;font-size:14px;font-weight:600;color:#888;cursor:pointer;border-bottom:3px solid transparent;margin-bottom:-2px;white-space:nowrap;transition:.15s}
.admin-tab.active{color:#c0392b;border-bottom-color:#c0392b}
.tab-content{display:none}.tab-content.active{display:block}

/* Search box */
.search-box{position:relative;max-width:260px}
.search-box input{padding-left:36px}
.search-box i{position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#aaa}

/* Modal */
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:2000;display:none;align-items:center;justify-content:center}
.modal-overlay.open{display:flex}
.modal-box{background:#fff;border-radius:14px;padding:28px;max-width:460px;width:90%;box-shadow:0 20px 60px rgba(0,0,0,.2)}
.modal-box h3{font-size:18px;font-weight:700;margin-bottom:8px;color:#1e3a5f}
.modal-box p{font-size:14px;color:#555;margin-bottom:20px}
.modal-actions{display:flex;gap:10px;justify-content:flex-end}

/* Overlay */
.sidebar-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:998}

/* Pagination */
.pagination{display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin-top:16px}
.page-btn{padding:6px 12px;border:1.5px solid #ddd;border-radius:6px;font-size:13px;cursor:pointer;background:#fff;color:#444;text-decoration:none;transition:.15s}
.page-btn:hover,.page-btn.active{background:#c0392b;color:#fff;border-color:#c0392b}

/* Color picker inline */
.color-swatches{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}
.color-swatch{width:28px;height:28px;border-radius:6px;cursor:pointer;border:3px solid transparent;transition:.15s}
.color-swatch.selected{border-color:#333}

/* Responsive */
@media(max-width:768px){
    .admin-sidebar{transform:translateX(-100%)}
    .admin-sidebar.open{transform:translateX(0)}
    .admin-main{margin-left:0}
    .sidebar-overlay.active{display:block}
    .form-row-2,.form-row-3{grid-template-columns:1fr}
    .stat-cards{grid-template-columns:repeat(2,1fr)}
    .topbar-brand{font-size:15px}
    #sidebarToggle~#sidebarOverlay{}
}
</style>
<script>
document.getElementById('sidebarToggle').addEventListener('click',function(){
    var overlay=document.getElementById('sidebarOverlay');
    overlay.classList.toggle('active');
});
</script>
