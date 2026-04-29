<?php
require_once __DIR__.'/../config.php';
$admin = requireAdmin();

$msg=$err='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    verifyCsrf();
    $action=$_POST['action']??'';

    if($action==='save_general'){
        $keys=['site_name','site_tagline','site_description','site_phone','site_email_display','site_address'];
        foreach($keys as $k) setSetting($k,trim($_POST[$k]??''));
        $msg='General settings saved.';
    }

    if($action==='save_smtp'){
        $keys=['smtp_host','smtp_port','smtp_user','smtp_pass','smtp_from_email','smtp_from_name','smtp_secure'];
        foreach($keys as $k) setSetting($k,trim($_POST[$k]??''));
        $msg='SMTP settings saved.';
    }

    if($action==='test_smtp'){
        $to=trim($_POST['test_email']??'');
        if($to && filter_var($to,FILTER_VALIDATE_EMAIL)){
            $result=sendMail($to,'Test User','Test Email – ExamPortal','<h2>Test Email</h2><p>If you see this, SMTP is working correctly.</p>');
            if($result===true) $msg='Test email sent to '.$to;
            else $err='SMTP Error: '.$result;
        } else { $err='Enter valid email.'; }
    }

    if($action==='save_payu'){
        $keys=['payu_key','payu_salt','payu_mode','payu_amount','payu_product_info'];
        foreach($keys as $k) setSetting($k,trim($_POST[$k]??''));
        $msg='PayU settings saved.';
    }

    if($action==='save_seo'){
        $pages=['home','login','register','exams','dashboard','profile','payment'];
        foreach($pages as $pg){
            setSetting("seo_{$pg}_title",trim($_POST["seo_{$pg}_title"]??''));
            setSetting("seo_{$pg}_desc",trim($_POST["seo_{$pg}_desc"]??''));
            setSetting("seo_{$pg}_kw",trim($_POST["seo_{$pg}_kw"]??''));
        }
        $msg='SEO settings saved.';
    }

    if($action==='save_admin_pass'){
        $old=$_POST['old_pass']??'';
        $new=$_POST['new_pass']??'';
        $conf=$_POST['conf_pass']??'';
        $db  = getDB();
        $adm = $db->prepare("SELECT * FROM admins WHERE id=?");$adm->execute([$admin['id']]);$adm=$adm->fetch();
        if(!password_verify($old,$adm['password'])) $err='Current password is wrong.';
        elseif(strlen($new)<6) $err='New password must be at least 6 characters.';
        elseif($new!==$conf) $err='Passwords do not match.';
        else {
            $db->prepare("UPDATE admins SET password=? WHERE id=?")->execute([password_hash($new,PASSWORD_DEFAULT),$admin['id']]);
            $msg='Admin password changed.';
        }
    }

    if($action==='gen_sitemap'){
        ob_start();
        require __DIR__.'/../sitemap.php';
        ob_end_clean();
        $msg='Sitemap generated at '.SITE_URL.'/sitemap.php';
    }
}

// Load settings for display
$s=[];
$rows=getDB()->query("SELECT skey,sval FROM site_settings")->fetchAll();
foreach($rows as $r) $s[$r['skey']]=$r['sval'];
$sg=fn($k,$d='')=>$s[$k]??$d;
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Settings – Admin | ExamPortal</title>
<meta name="robots" content="noindex">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>
<?php require __DIR__.'/includes/sidebar.php'; ?>
<div class="admin-main">
    <div class="page-header">
        <h2>Settings</h2>
        <p>Site configuration manage करें</p>
    </div>

    <?php if($msg): ?><div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> <?= h($msg) ?></div><?php endif; ?>
    <?php if($err): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> <?= h($err) ?></div><?php endif; ?>

    <div class="admin-tabs">
        <button class="admin-tab active" onclick="switchTab('general',this)">⚙️ General</button>
        <button class="admin-tab" onclick="switchTab('smtp',this)">📧 SMTP</button>
        <button class="admin-tab" onclick="switchTab('payu',this)">💳 PayU</button>
        <button class="admin-tab" onclick="switchTab('seo',this)">🔍 SEO</button>
        <button class="admin-tab" onclick="switchTab('examseo',this)">📄 Exam SEO</button>
        <button class="admin-tab" onclick="switchTab('adminpass',this)">🔒 Admin Password</button>
        <button class="admin-tab" onclick="switchTab('tools',this)">🛠️ Tools</button>
    </div>

    <!-- General -->
    <div class="tab-content active" id="tab-general">
        <div class="panel">
            <div class="panel-head"><h3>General Settings</h3></div>
            <div class="panel-body">
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="save_general">
                    <div class="form-row form-row-2">
                        <div class="form-group"><label>Site Name</label><input type="text" name="site_name" class="form-control" value="<?= h($sg('site_name','ExamPortal')) ?>"></div>
                        <div class="form-group"><label>Tagline</label><input type="text" name="site_tagline" class="form-control" value="<?= h($sg('site_tagline','Competition Exam Mock Tests')) ?>"></div>
                    </div>
                    <div class="form-group"><label>Site Description</label><textarea name="site_description" class="form-control" rows="2"><?= h($sg('site_description')) ?></textarea></div>
                    <div class="form-row form-row-2">
                        <div class="form-group"><label>Contact Phone</label><input type="text" name="site_phone" class="form-control" value="<?= h($sg('site_phone')) ?>"></div>
                        <div class="form-group"><label>Display Email</label><input type="email" name="site_email_display" class="form-control" value="<?= h($sg('site_email_display')) ?>"></div>
                    </div>
                    <div class="form-group"><label>Address</label><input type="text" name="site_address" class="form-control" value="<?= h($sg('site_address')) ?>"></div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Save General Settings</button>
                </form>
            </div>
        </div>
    </div>

    <!-- SMTP -->
    <div class="tab-content" id="tab-smtp">
        <div class="panel">
            <div class="panel-head"><h3>SMTP Settings</h3></div>
            <div class="panel-body">
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="save_smtp">
                    <div class="form-row form-row-3">
                        <div class="form-group"><label>SMTP Host</label><input type="text" name="smtp_host" class="form-control" placeholder="smtp.gmail.com" value="<?= h($sg('smtp_host')) ?>"></div>
                        <div class="form-group"><label>Port</label><input type="number" name="smtp_port" class="form-control" placeholder="587" value="<?= h($sg('smtp_port','587')) ?>"></div>
                        <div class="form-group">
                            <label>Encryption</label>
                            <select name="smtp_secure" class="form-control">
                                <option value="tls" <?= $sg('smtp_secure','tls')==='tls'?'selected':'' ?>>TLS (port 587)</option>
                                <option value="ssl" <?= $sg('smtp_secure')==='ssl'?'selected':'' ?>>SSL (port 465)</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row form-row-2">
                        <div class="form-group"><label>SMTP Username</label><input type="text" name="smtp_user" class="form-control" placeholder="your@gmail.com" value="<?= h($sg('smtp_user')) ?>"></div>
                        <div class="form-group"><label>SMTP Password / App Password</label><input type="password" name="smtp_pass" class="form-control" placeholder="••••••••" value="<?= h($sg('smtp_pass')) ?>"></div>
                    </div>
                    <div class="form-row form-row-2">
                        <div class="form-group"><label>From Email</label><input type="email" name="smtp_from_email" class="form-control" value="<?= h($sg('smtp_from_email')) ?>"></div>
                        <div class="form-group"><label>From Name</label><input type="text" name="smtp_from_name" class="form-control" placeholder="ExamPortal" value="<?= h($sg('smtp_from_name','ExamPortal')) ?>"></div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Save SMTP Settings</button>
                </form>

                <hr style="margin:20px 0;border-color:#eee">

                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="test_smtp">
                    <div class="form-row" style="grid-template-columns:1fr auto;align-items:flex-end;gap:10px">
                        <div class="form-group" style="margin:0">
                            <label>Send Test Email To</label>
                            <input type="email" name="test_email" class="form-control" placeholder="test@example.com">
                        </div>
                        <button type="submit" class="btn btn-success"><i class="bi bi-send"></i> Send Test Email</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- PayU -->
    <div class="tab-content" id="tab-payu">
        <div class="panel">
            <div class="panel-head"><h3>PayU Settings</h3></div>
            <div class="panel-body">
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="save_payu">
                    <div class="form-group">
                        <label>Mode</label>
                        <select name="payu_mode" class="form-control" style="max-width:200px">
                            <option value="test" <?= $sg('payu_mode','test')==='test'?'selected':'' ?>>Test Mode</option>
                            <option value="live" <?= $sg('payu_mode')==='live'?'selected':'' ?>>Live Mode</option>
                        </select>
                    </div>
                    <div class="form-row form-row-2">
                        <div class="form-group"><label>PayU Merchant Key</label><input type="text" name="payu_key" class="form-control" placeholder="gtKFFx (test key)" value="<?= h($sg('payu_key')) ?>"></div>
                        <div class="form-group"><label>PayU Salt</label><input type="text" name="payu_salt" class="form-control" placeholder="eCwWELxi (test salt)" value="<?= h($sg('payu_salt')) ?>"></div>
                    </div>
                    <div class="form-row form-row-2">
                        <div class="form-group"><label>Amount (₹)</label><input type="number" name="payu_amount" class="form-control" step="0.01" min="1" value="<?= h($sg('payu_amount','9')) ?>"></div>
                        <div class="form-group"><label>Product Info</label><input type="text" name="payu_product_info" class="form-control" placeholder="ExamPortal Full Access" value="<?= h($sg('payu_product_info','ExamPortal Full Access')) ?>"></div>
                    </div>
                    <div class="alert alert-info" style="font-size:13px"><i class="bi bi-info-circle"></i> PayU test credentials: Key = <strong>gtKFFx</strong>, Salt = <strong>eCwWELxi</strong>. Test card: 5123456789012346, CVV 123, Expiry 05/26</div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Save PayU Settings</button>
                </form>
            </div>
        </div>
    </div>

    <!-- SEO -->
    <div class="tab-content" id="tab-seo">
        <div class="panel">
            <div class="panel-head"><h3>Page SEO Settings</h3></div>
            <div class="panel-body">
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="save_seo">
                    <?php $pages2=['home'=>'Homepage','login'=>'Login Page','register'=>'Register Page','exams'=>'Exams List','dashboard'=>'Dashboard','profile'=>'Profile','payment'=>'Payment Page']; ?>
                    <?php foreach($pages2 as $pg=>$lbl): ?>
                    <div style="border:1px solid #eee;border-radius:8px;padding:14px;margin-bottom:12px">
                        <div style="font-weight:700;font-size:13px;color:#1e3a5f;margin-bottom:10px"><?= $lbl ?></div>
                        <div class="form-group"><label style="font-size:12px">Meta Title</label><input type="text" name="seo_<?= $pg ?>_title" class="form-control" value="<?= h($sg("seo_{$pg}_title")) ?>"></div>
                        <div class="form-row form-row-2">
                            <div class="form-group"><label style="font-size:12px">Meta Description</label><textarea name="seo_<?= $pg ?>_desc" class="form-control" rows="2"><?= h($sg("seo_{$pg}_desc")) ?></textarea></div>
                            <div class="form-group"><label style="font-size:12px">Keywords</label><textarea name="seo_<?= $pg ?>_kw" class="form-control" rows="2"><?= h($sg("seo_{$pg}_kw")) ?></textarea></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Save SEO Settings</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Exam SEO -->
    <div class="tab-content" id="tab-examseo">
        <div class="panel">
            <div class="panel-head"><h3>Exam SEO Fields</h3></div>
            <div class="panel-body">
                <p style="color:#666;font-size:14px">Exam-specific SEO fields are managed from the <a href="exams.php" style="color:#c0392b">Exams page</a> — edit any exam to set its Meta Title, Description, and Keywords.</p>
            </div>
        </div>
    </div>

    <!-- Admin Password -->
    <div class="tab-content" id="tab-adminpass">
        <div class="panel">
            <div class="panel-head"><h3>Change Admin Password</h3></div>
            <div class="panel-body">
                <form method="post" style="max-width:400px">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="save_admin_pass">
                    <div class="form-group"><label>Current Password</label><input type="password" name="old_pass" class="form-control" required></div>
                    <div class="form-group"><label>New Password</label><input type="password" name="new_pass" class="form-control" required minlength="6"></div>
                    <div class="form-group"><label>Confirm New Password</label><input type="password" name="conf_pass" class="form-control" required minlength="6"></div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-lock"></i> Change Password</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Tools -->
    <div class="tab-content" id="tab-tools">
        <div class="panel">
            <div class="panel-head"><h3>Site Tools</h3></div>
            <div class="panel-body">
                <div style="display:flex;flex-direction:column;gap:16px;max-width:400px">
                    <div>
                        <h4 style="font-size:14px;font-weight:700;margin-bottom:6px">XML Sitemap</h4>
                        <p style="font-size:13px;color:#666;margin-bottom:8px">Regenerate sitemap.xml for search engines. Auto-includes all active exams.</p>
                        <form method="post" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="action" value="gen_sitemap">
                            <button type="submit" class="btn btn-success"><i class="bi bi-diagram-3"></i> Generate Sitemap</button>
                        </form>
                        <a href="<?= SITE_URL ?>/sitemap.php" target="_blank" class="btn btn-outline" style="margin-left:8px"><i class="bi bi-box-arrow-up-right"></i> View Sitemap</a>
                    </div>
                    <div>
                        <h4 style="font-size:14px;font-weight:700;margin-bottom:6px">Site URL</h4>
                        <p style="font-size:13px;color:#666;margin-bottom:4px">Currently configured as:</p>
                        <code style="background:#f8f9fa;padding:6px 10px;border-radius:6px;font-size:13px"><?= SITE_URL ?></code>
                        <p class="form-hint">Change SITE_URL in config.php to update.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function switchTab(name,el){
    document.querySelectorAll('.tab-content').forEach(t=>t.classList.remove('active'));
    document.querySelectorAll('.admin-tab').forEach(t=>t.classList.remove('active'));
    document.getElementById('tab-'+name).classList.add('active');
    el.classList.add('active');
}
</script>
</body>
</html>
