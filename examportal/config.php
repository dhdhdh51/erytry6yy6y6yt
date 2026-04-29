<?php
// ============================================================
//  ExamPortal — config.php
//  Edit the values in this file before going live
// ============================================================

// ---- DATABASE  (Step 3 of README) --------------------------
define('DB_HOST', 'localhost');
define('DB_NAME', 'examportal');       // your DB name
define('DB_USER', 'root');             // your DB username
define('DB_PASS', '');                 // your DB password
define('DB_CHARSET', 'utf8mb4');

// ---- SITE ---------------------------------------------------
define('SITE_URL',  'http://localhost/examportal'); // no trailing slash
define('ADMIN_URL', SITE_URL . '/admin');          // admin panel URL
define('SITE_NAME', 'ExamPortal');
define('SITE_TAGLINE', 'India\'s #1 Competition Exam Practice Platform');

// ---- SMTP ---------------------------------------------------
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);               // 587=TLS, 465=SSL
define('SMTP_SECURE', 'tls');           // 'tls' or 'ssl'
define('SMTP_USER', 'your@gmail.com');
define('SMTP_PASS', 'your_app_password');
define('SMTP_FROM_NAME', 'ExamPortal');
define('SMTP_FROM_EMAIL', 'your@gmail.com');

// ---- PAYU PAYMENT ------------------------------------------
define('PAYU_KEY', 'your_payu_key');
define('PAYU_SALT', 'your_payu_salt');
define('PAYU_MODE', 'test');            // 'test' or 'live'
define('PAYU_TEST_URL', 'https://test.payu.in/_payment');
define('PAYU_LIVE_URL', 'https://secure.payu.in/_payment');

// ---- PATHS --------------------------------------------------
define('BASE_PATH', __DIR__);
define('UPLOADS_PATH', __DIR__ . '/uploads');

// ============================================================
// SESSION
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400 * 30,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ============================================================
// PDO CONNECTION
// ============================================================
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

// ============================================================
// SETTINGS HELPER
// ============================================================
function getSetting(string $key, string $default = ''): string {
    try {
        $db  = getDB();
        $st  = $db->prepare("SELECT sval FROM site_settings WHERE skey = ? LIMIT 1");
        $st->execute([$key]);
        $row = $st->fetch();
        return $row ? $row['sval'] : $default;
    } catch (Throwable $e) {
        return $default;
    }
}

function setSetting(string $key, string $val): void {
    $db = getDB();
    $db->prepare("INSERT INTO site_settings (skey,sval,updated_at) VALUES (?,?,NOW())
                  ON DUPLICATE KEY UPDATE sval=VALUES(sval), updated_at=NOW()")
       ->execute([$key, $val]);
}

// ============================================================
// LANGUAGE / TRANSLATION
// ============================================================
function getLang(): string {
    if (isset($_GET['lang']) && in_array($_GET['lang'], ['hi','en'])) {
        $_SESSION['lang'] = $_GET['lang'];
        setcookie('lang', $_GET['lang'], time() + 86400 * 365, '/');
    }
    if (isset($_SESSION['lang'])) return $_SESSION['lang'];
    if (isset($_COOKIE['lang'])) return $_COOKIE['lang'];
    return 'hi';
}

function t(string $key): string {
    static $strings = null;
    if ($strings === null) {
        $lang    = getLang();
        $file    = BASE_PATH . '/lang/' . $lang . '.php';
        $strings = file_exists($file) ? require $file : [];
    }
    return htmlspecialchars($strings[$key] ?? $key, ENT_QUOTES, 'UTF-8');
}

// ============================================================
// AUTH HELPERS
// ============================================================
function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function isAdminLoggedIn(): bool {
    return !empty($_SESSION['admin_id']);
}

function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        header('Location: ' . SITE_URL . '/admin/login.php');
        exit;
    }
}

function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    static $user = null;
    if ($user === null) {
        $db   = getDB();
        $st   = $db->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
        $st->execute([$_SESSION['user_id']]);
        $user = $st->fetch() ?: null;
    }
    return $user;
}

// ============================================================
// SEO HELPER
// ============================================================
function seoMeta(array $opts = []): void {
    $title    = htmlspecialchars($opts['title']    ?? getSetting('seo_home_title', SITE_NAME), ENT_QUOTES);
    $desc     = htmlspecialchars($opts['desc']     ?? getSetting('seo_home_desc', SITE_TAGLINE), ENT_QUOTES);
    $keywords = htmlspecialchars($opts['keywords'] ?? getSetting('seo_home_kw', ''), ENT_QUOTES);
    $url      = htmlspecialchars($opts['url']      ?? SITE_URL, ENT_QUOTES);
    $robots   = $opts['robots'] ?? 'index,follow';
    echo "<title>$title | " . SITE_NAME . "</title>\n";
    echo "<meta name=\"description\" content=\"$desc\">\n";
    echo "<meta name=\"keywords\" content=\"$keywords\">\n";
    echo "<meta name=\"robots\" content=\"$robots\">\n";
    echo "<link rel=\"canonical\" href=\"$url\">\n";
    echo "<meta property=\"og:title\" content=\"$title\">\n";
    echo "<meta property=\"og:description\" content=\"$desc\">\n";
    echo "<meta property=\"og:url\" content=\"$url\">\n";
    echo "<meta property=\"og:type\" content=\"website\">\n";
}

// ============================================================
// CSRF
// ============================================================
function csrfToken(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }
}

// ============================================================
// FLASH MESSAGES
// ============================================================
function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ============================================================
// NATIVE SMTP MAILER
// ============================================================
function sendMail(string $to, string $subject, string $htmlBody): bool {
    $host   = getSetting('smtp_host', SMTP_HOST);
    $port   = (int)getSetting('smtp_port', (string)SMTP_PORT);
    $secure = getSetting('smtp_secure', SMTP_SECURE);
    $user   = getSetting('smtp_user', SMTP_USER);
    $pass   = getSetting('smtp_pass', SMTP_PASS);
    $from   = getSetting('smtp_from_email', SMTP_FROM_EMAIL);
    $fname  = getSetting('smtp_from_name', SMTP_FROM_NAME);

    $boundary = md5(uniqid('ep', true));
    $headers  = [
        "MIME-Version: 1.0",
        "Content-Type: multipart/alternative; boundary=\"$boundary\"",
        "From: $fname <$from>",
        "Reply-To: $from",
        "X-Mailer: ExamPortal",
    ];

    $msg  = "--$boundary\r\n";
    $msg .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
    $msg .= strip_tags($htmlBody) . "\r\n";
    $msg .= "--$boundary\r\n";
    $msg .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
    $msg .= $htmlBody . "\r\n";
    $msg .= "--$boundary--";

    try {
        $ctx = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);

        if ($secure === 'ssl') {
            $conn = stream_socket_client("ssl://$host:$port", $errno, $errstr, 30, STREAM_CLIENT_CONNECT, $ctx);
        } else {
            $conn = stream_socket_client("tcp://$host:$port", $errno, $errstr, 30);
        }
        if (!$conn) throw new RuntimeException("Connect failed: $errstr");

        $r = function() use ($conn) { return fgets($conn, 515); };
        $w = function(string $cmd) use ($conn) { fwrite($conn, $cmd . "\r\n"); };

        $r(); // greeting
        $w("EHLO " . gethostname()); $r(); $r(); $r(); $r(); $r(); $r(); $r(); $r();

        if ($secure === 'tls') {
            $w("STARTTLS"); $r();
            stream_socket_enable_crypto($conn, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $w("EHLO " . gethostname()); $r(); $r(); $r(); $r(); $r(); $r(); $r(); $r();
        }

        $w("AUTH LOGIN"); $r();
        $w(base64_encode($user)); $r();
        $w(base64_encode($pass)); $r();
        $w("MAIL FROM:<$from>"); $r();
        $w("RCPT TO:<$to>"); $r();
        $w("DATA"); $r();
        $w(implode("\r\n", $headers) . "\r\nSubject: $subject\r\n\r\n" . $msg . "\r\n."); $r();
        $w("QUIT");
        fclose($conn);
        return true;
    } catch (Throwable $e) {
        error_log("SMTP Error: " . $e->getMessage());
        return false;
    }
}

// ============================================================
// EMAIL TEMPLATES
// ============================================================
function emailTemplate(string $title, string $body): string {
    $site = SITE_NAME;
    return <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><style>
  body{font-family:Arial,sans-serif;background:#f5f5f5;margin:0;padding:20px}
  .wrap{max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden}
  .head{background:linear-gradient(135deg,#c0392b,#1e3a5f);padding:30px;text-align:center;color:#fff}
  .head h1{margin:0;font-size:24px}
  .body{padding:30px;color:#333;line-height:1.6}
  .btn{display:inline-block;background:#c0392b;color:#fff;padding:12px 30px;border-radius:6px;text-decoration:none;font-weight:bold;margin:20px 0}
  .foot{background:#f0f0f0;padding:15px;text-align:center;font-size:12px;color:#888}
</style></head>
<body>
<div class="wrap">
  <div class="head"><h1>$site</h1><p style="margin:5px 0;opacity:.8">$title</p></div>
  <div class="body">$body</div>
  <div class="foot">&copy; {year} $site. All rights reserved.</div>
</div>
</body></html>
HTML;
}

function sendWelcomeEmail(string $to, string $name): bool {
    $body = emailTemplate('Welcome!', "<p>Dear <strong>$name</strong>,</p>
    <p>Welcome to " . SITE_NAME . "! Your account has been created successfully.</p>
    <p>Start practicing with our free exams today and ace your competition exams.</p>
    <a href='" . SITE_URL . "/exams.php' class='btn'>Browse Exams</a>
    <p>Best of luck!</p>");
    $body = str_replace('{year}', date('Y'), $body);
    return sendMail($to, 'Welcome to ' . SITE_NAME, $body);
}

function sendPasswordResetEmail(string $to, string $name, string $token): bool {
    $link = SITE_URL . '/forgot-password.php?token=' . $token;
    $body = emailTemplate('Password Reset', "<p>Dear <strong>$name</strong>,</p>
    <p>We received a request to reset your password. Click the button below:</p>
    <a href='$link' class='btn'>Reset Password</a>
    <p>This link expires in 1 hour. If you did not request this, ignore this email.</p>");
    $body = str_replace('{year}', date('Y'), $body);
    return sendMail($to, 'Reset Your Password – ' . SITE_NAME, $body);
}

function sendPaymentSuccessEmail(string $to, string $name, string $txnid, string $amount): bool {
    $body = emailTemplate('Payment Successful', "<p>Dear <strong>$name</strong>,</p>
    <p>Your payment of <strong>₹$amount</strong> has been received successfully!</p>
    <p>Transaction ID: <strong>$txnid</strong></p>
    <p>You now have full access to all paid exams.</p>
    <a href='" . SITE_URL . "/exams.php' class='btn'>Start Practicing</a>");
    $body = str_replace('{year}', date('Y'), $body);
    return sendMail($to, 'Payment Confirmed – ' . SITE_NAME, $body);
}

// ============================================================
// PAYU HASH
// ============================================================
function payuHash(array $params, string $salt): string {
    $str = implode('|', [
        $params['key'], $params['txnid'], $params['amount'],
        $params['productinfo'], $params['firstname'], $params['email'],
        $params['udf1'] ?? '', $params['udf2'] ?? '', $params['udf3'] ?? '',
        $params['udf4'] ?? '', $params['udf5'] ?? '', '', '', '', '', $salt,
    ]);
    return hash('sha512', $str);
}

function verifyPayuHash(array $post, string $salt): bool {
    $str = implode('|', [
        $salt, $post['status'], '', '', '', '', '',
        $post['udf5'] ?? '', $post['udf4'] ?? '', $post['udf3'] ?? '',
        $post['udf2'] ?? '', $post['udf1'] ?? '',
        $post['email'], $post['firstname'], $post['productinfo'],
        $post['amount'], $post['txnid'], $post['key'],
    ]);
    return hash('sha512', $str) === $post['hash'];
}

// ============================================================
// MISC HELPERS
// ============================================================
function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function slug(string $s): string {
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim($s, '-');
}

function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff/60) . ' min ago';
    if ($diff < 86400) return floor($diff/3600) . ' hr ago';
    return floor($diff/86400) . ' days ago';
}

function formatSeconds(int $secs): string {
    $h = floor($secs / 3600);
    $m = floor(($secs % 3600) / 60);
    $s = $secs % 60;
    return sprintf('%02d:%02d:%02d', $h, $m, $s);
}

function grade(float $pct): array {
    if ($pct >= 90) return ['Excellent', 'success'];
    if ($pct >= 75) return ['Good', 'info'];
    if ($pct >= 50) return ['Average', 'warning'];
    return ['Fail', 'danger'];
}
