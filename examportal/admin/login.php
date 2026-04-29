<?php
require_once __DIR__.'/../config.php';
if(isAdminLoggedIn()) { redirect(ADMIN_URL.'/dashboard.php'); }

$error = '';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verifyCsrf();
    $email = trim($_POST['email']??'');
    $password = $_POST['password']??'';
    if($email && $password){
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM admins WHERE email=? LIMIT 1");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();
        if($admin && password_verify($password,$admin['password'])){
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            $_SESSION['admin_email'] = $admin['email'];
            redirect(ADMIN_URL.'/dashboard.php');
        } else {
            $error = 'गलत ईमेल या पासवर्ड।';
        }
    } else {
        $error = 'सभी फील्ड भरें।';
    }
}
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Login – ExamPortal</title>
<meta name="robots" content="noindex,nofollow">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Baloo 2',sans-serif;background:linear-gradient(135deg,#1e3a5f 0%,#0d2137 100%);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.login-card{background:#fff;border-radius:16px;padding:40px 36px;width:100%;max-width:400px;box-shadow:0 20px 60px rgba(0,0,0,.3)}
.login-logo{text-align:center;margin-bottom:28px}
.login-logo i{font-size:48px;color:#c0392b}
.login-logo h1{font-size:24px;font-weight:800;color:#1e3a5f;margin-top:8px}
.login-logo p{font-size:13px;color:#888;margin-top:2px}
.alert{padding:11px 14px;border-radius:8px;font-size:13px;margin-bottom:16px;background:#f8d7da;color:#721c24;border:1px solid #f5c6cb}
.form-group{margin-bottom:16px}
.form-group label{display:block;font-size:13px;font-weight:600;color:#444;margin-bottom:6px}
.input-wrap{position:relative}
.input-wrap i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#aaa;font-size:16px}
.form-control{width:100%;padding:10px 12px 10px 38px;border:1.5px solid #ddd;border-radius:8px;font-size:14px;font-family:inherit;transition:.2s;background:#fff}
.form-control:focus{border-color:#c0392b;outline:none;box-shadow:0 0 0 3px rgba(192,57,43,.1)}
.btn-login{width:100%;padding:12px;background:#c0392b;color:#fff;border:none;border-radius:10px;font-size:16px;font-weight:700;cursor:pointer;font-family:inherit;transition:.2s;margin-top:4px}
.btn-login:hover{background:#a93226}
.back-link{display:block;text-align:center;margin-top:20px;font-size:13px;color:#888;text-decoration:none}
.back-link:hover{color:#c0392b}
</style>
</head>
<body>
<div class="login-card">
    <div class="login-logo">
        <i class="bi bi-shield-lock-fill"></i>
        <h1>Admin Panel</h1>
        <p>ExamPortal Management</p>
    </div>
    <?php if($error): ?><div class="alert"><i class="bi bi-exclamation-triangle-fill"></i> <?= h($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="form-group">
            <label>Admin Email</label>
            <div class="input-wrap">
                <i class="bi bi-envelope"></i>
                <input type="email" name="email" class="form-control" required placeholder="admin@example.com" value="<?= h($_POST['email']??'') ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Password</label>
            <div class="input-wrap">
                <i class="bi bi-lock"></i>
                <input type="password" name="password" class="form-control" required placeholder="••••••••">
            </div>
        </div>
        <button type="submit" class="btn-login"><i class="bi bi-box-arrow-in-right"></i> Login</button>
    </form>
    <a href="<?= SITE_URL ?>" class="back-link"><i class="bi bi-arrow-left"></i> Back to Site</a>
</div>
</body>
</html>
