# ExamPortal – Competition Exam Mock Test Platform

**PHP 8+ | MySQL | No Composer | Mobile-First | Bilingual Hindi/English**

---

## 🚀 Installation – 3 Steps

### Step 1: Upload Files
Upload the entire `examportal/` folder to your server:
- **cPanel hosting:** Upload to `public_html/examportal/`
- **Root domain:** Upload contents directly to `public_html/`
- **Subdomain:** Upload to subdomain's document root

Make sure `uploads/` directory has write permission (755).

---

### Step 2: Import Database
1. Open **phpMyAdmin**
2. Create a new database (e.g., `examportal_db`)
3. Select the database → click **Import**
4. Choose `database.sql` → click **Go**

This creates all 10 tables and seeds:
- Admin account
- 5 exam categories (UP Police, UP Home Guard, UP TET, SSC GD, Railway)
- 2 sample exams (1 free demo, 1 paid full)
- 10 sample questions with Hindi + English

---

### Step 3: Edit config.php

Open `config.php` and update these values:

```php
// ── SITE URL ──────────────────────────────────────
define('SITE_URL',  'https://yourdomain.com/examportal');
define('ADMIN_URL', SITE_URL . '/admin');

// ── DATABASE ──────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'examportal_db');    // your database name
define('DB_USER', 'db_username');      // your DB username
define('DB_PASS', 'db_password');      // your DB password

// ── SMTP EMAIL ────────────────────────────────────
define('SMTP_HOST',       'smtp.gmail.com');
define('SMTP_PORT',       587);
define('SMTP_USER',       'your@gmail.com');
define('SMTP_PASS',       'your-app-password');   // Gmail App Password
define('SMTP_FROM_EMAIL', 'your@gmail.com');
define('SMTP_FROM_NAME',  'ExamPortal');
define('SMTP_SECURE',     'tls');                 // 'tls' or 'ssl'

// ── PAYU PAYMENT ─────────────────────────────────
define('PAYU_KEY',   'your_payu_merchant_key');
define('PAYU_SALT',  'your_payu_salt');
define('PAYU_MODE',  'test');                     // 'test' or 'live'
```

---

## 🔐 Default Admin Login

| Field    | Value                    |
|----------|--------------------------|
| URL      | `/admin/login.php`       |
| Email    | `admin@examportal.com`   |
| Password | `admin123`               |

⚠️ **Change the admin password** immediately after first login via: Admin → Settings → Admin Password tab.

---

## 📁 File Structure

```
examportal/
├── config.php              ← Edit this with your credentials
├── database.sql            ← Import this in phpMyAdmin
├── index.php               ← Landing page
├── login.php / register.php / logout.php
├── forgot-password.php     ← Password reset via email
├── exams.php               ← Browse exams by category
├── exam.php                ← Exam taking page
├── result.php              ← Results & review page
├── dashboard.php           ← User dashboard
├── profile.php             ← Profile & password change
├── payment.php             ← PayU payment page
├── payment-callback.php    ← PayU success/failure handler
├── payment-result.php      ← Payment result display
├── sitemap.php             ← Auto XML sitemap
├── lang/hi.php             ← Hindi language strings
├── lang/en.php             ← English language strings
├── includes/navbar.php     ← Site header/navigation
├── includes/footer.php     ← Site footer
├── assets/css/style.css    ← All styles (no Bootstrap)
├── uploads/.htaccess       ← Blocks PHP in uploads
├── admin/                  ← Admin panel
│   ├── login.php           ← Admin login
│   ├── dashboard.php       ← Stats, charts
│   ├── categories.php      ← Exam categories
│   ├── exams.php           ← Create/edit exams
│   ├── questions.php       ← Question management (6 tabs)
│   ├── users.php           ← User management
│   ├── results.php         ← View all attempts
│   ├── payments.php        ← Transactions & revenue
│   └── settings.php        ← SMTP, PayU, SEO config
└── README.md
```

---

## 💳 PayU Payment Setup

**Test Mode (default):**
- Key: `gtKFFx`
- Salt: `eCwWELxi`
- Test Card: `5123456789012346`, CVV: `123`, Expiry: `05/26`

**For Live Mode:**
1. Login to PayU dashboard → get Merchant Key & Salt
2. In Admin → Settings → PayU: switch mode to **Live**
3. Update Key and Salt
4. Set correct **SITE_URL** (PayU requires real domain for live)

---

## 📧 Gmail SMTP Setup

1. Enable 2-Step Verification on your Google account
2. Go to: Google Account → Security → App Passwords
3. Generate app password for "Mail"
4. Use that 16-char password as `SMTP_PASS` in config.php

---

## 🌐 Features

- **Bilingual:** Hindi (default) + English, toggle in navbar
- **Free & Paid exams:** Configure per exam
- **Question formats:** Manual entry, JSON upload, CSV upload, HTML parse
- **Timer:** Countdown with auto-submit
- **Results:** Full review with correct/wrong highlighting
- **PayU:** SHA512 verified, test + live mode
- **SMTP:** Native socket (no library), TLS/SSL support
- **SEO:** Meta tags, Open Graph, Canonical, per-exam SEO
- **Admin:** Full management dashboard with charts

---

## 🔧 Adding Questions via Claude AI

Use these prompts in Claude to generate questions:

**JSON format (best for bilingual):**
```
Generate 20 MCQ questions for UP Police Constable exam in Hindi.
Return ONLY JSON array with keys:
q (Hindi question), qe (English), o (4 Hindi options array),
oe (4 English options array), a (correct 1-4), v (Hindi explanation), ve (English explanation)
```

Then upload the JSON in Admin → Questions → JSON Upload tab.

---

## 📞 Configuration Reference

| Setting | Location | Description |
|---------|----------|-------------|
| Site URL | config.php | Must match your actual domain |
| DB credentials | config.php | From cPanel or hosting |
| SMTP | config.php or Admin→Settings | For emails |
| PayU | config.php or Admin→Settings | Payment gateway |
| Exam price | Admin → Settings → PayU | Default: ₹9 |

---

*Built with PHP 8+, PDO MySQL, native SMTP, PayU integration. No Composer, no framework.*
