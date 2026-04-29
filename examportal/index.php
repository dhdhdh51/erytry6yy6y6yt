<?php
require_once __DIR__ . '/config.php';
$lang = getLang();
$seoCfg = [
    'title'    => getSetting('seo_home_title', SITE_NAME . ' – Mock Tests for Competition Exams'),
    'desc'     => getSetting('seo_home_desc', SITE_TAGLINE),
    'keywords' => getSetting('seo_home_kw', ''),
    'url'      => SITE_URL . '/',
];
$db = getDB();
// Stats
$totalStudents = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalExams    = $db->query("SELECT COUNT(*) FROM exams WHERE is_active=1")->fetchColumn();
$totalQues     = $db->query("SELECT COUNT(*) FROM questions")->fetchColumn();
// Categories
$cats = $db->query("SELECT c.*, (SELECT COUNT(*) FROM exams e WHERE e.category_id=c.id AND e.is_active=1) as exam_count FROM categories c WHERE c.is_active=1 ORDER BY c.id")->fetchAll();
// Featured exams
$exams = $db->query("SELECT e.*, c.name as cat_name, c.name_en as cat_name_en, c.color as cat_color,
  (SELECT COUNT(*) FROM questions q WHERE q.exam_id=e.id) as q_count
  FROM exams e JOIN categories c ON e.category_id=c.id WHERE e.is_active=1 ORDER BY e.id LIMIT 6")->fetchAll();
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- HERO -->
<section class="hero">
  <div class="hero-flag-bar"></div>
  <div class="hero-content">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:40px;align-items:center">
      <div>
        <div style="background:rgba(245,158,11,.15);color:var(--accent);padding:6px 16px;border-radius:20px;font-size:.85rem;font-weight:700;display:inline-flex;gap:8px;align-items:center;margin-bottom:20px;border:1px solid rgba(245,158,11,.3)">
          <i class="bi bi-lightning-fill"></i> India's Top Exam Platform
        </div>
        <h1><?= t('hero_title') ?></h1>
        <p><?= t('hero_subtitle') ?></p>
        <div class="hero-ctas">
          <a href="<?= SITE_URL ?>/exams.php" class="btn-hero-primary"><i class="bi bi-play-circle"></i> <?= t('hero_cta_free') ?></a>
          <a href="<?= SITE_URL ?>/register.php" class="btn-hero-outline"><i class="bi bi-person-plus"></i> <?= t('hero_cta_register') ?></a>
        </div>
      </div>
      <div style="display:flex;justify-content:center">
        <!-- Decorative exam card illustration -->
        <div style="background:rgba(255,255,255,.08);backdrop-filter:blur(10px);border:1px solid rgba(255,255,255,.15);border-radius:16px;padding:24px;max-width:320px;width:100%">
          <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px">
            <div style="width:40px;height:40px;background:var(--primary);border-radius:10px;display:flex;align-items:center;justify-content:center"><i class="bi bi-shield-fill" style="color:#fff;font-size:1.1rem"></i></div>
            <div><div style="font-weight:700;font-size:.95rem">UP Police Mock Test</div><div style="font-size:.8rem;opacity:.7">100 Questions • 90 min</div></div>
          </div>
          <?php for ($i = 1; $i <= 4; $i++): $w = [72, 45, 88, 60][$i-1]; $c = ['#22c55e','#ef4444','#22c55e','#6b7280'][$i-1]; ?>
          <div style="margin-bottom:12px">
            <div style="display:flex;justify-content:space-between;font-size:.8rem;opacity:.8;margin-bottom:4px"><span>Section <?= $i ?></span><span style="color:<?= $c ?>"><?= $w ?>%</span></div>
            <div style="background:rgba(255,255,255,.1);border-radius:4px;height:6px"><div style="width:<?= $w ?>%;height:100%;background:<?= $c ?>;border-radius:4px"></div></div>
          </div>
          <?php endfor; ?>
          <div style="margin-top:20px;background:var(--primary);color:#fff;text-align:center;padding:10px;border-radius:8px;font-weight:700;font-size:.9rem">Score: 72/100 – Good</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- STATS -->
<div class="container" style="margin-top:0">
  <div class="stats-bar" style="margin-top:-32px">
    <div class="stat-item">
      <div class="stat-number"><?= number_format((int)$totalStudents + 12500) ?>+</div>
      <div class="stat-label"><?= t('stat_students') ?></div>
    </div>
    <div class="stat-item">
      <div class="stat-number"><?= number_format((int)$totalExams + 50) ?>+</div>
      <div class="stat-label"><?= t('stat_tests') ?></div>
    </div>
    <div class="stat-item">
      <div class="stat-number"><?= number_format((int)$totalQues + 5000) ?>+</div>
      <div class="stat-label"><?= t('stat_questions') ?></div>
    </div>
  </div>
</div>

<!-- CATEGORIES -->
<section class="section">
  <div class="container">
    <div class="section-title"><?= t('sec_categories') ?></div>
    <div class="title-line"></div>
    <div class="grid-4">
      <?php foreach ($cats as $cat): ?>
      <a href="<?= SITE_URL ?>/exams.php?cat=<?= h($cat['slug']) ?>" style="text-decoration:none">
        <div class="card cat-card" style="--color:<?= h($cat['color']) ?>">
          <div class="cat-icon" style="background:<?= h($cat['color']) ?>">
            <i class="bi <?= h($cat['icon']) ?>"></i>
          </div>
          <div class="cat-name"><?= h($lang==='hi' ? $cat['name'] : ($cat['name_en'] ?: $cat['name'])) ?></div>
          <div class="cat-count"><?= $cat['exam_count'] ?> <?= t('nav_exams') ?></div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- EXAMS -->
<section class="section section-alt">
  <div class="container">
    <div class="section-title"><?= t('sec_exams') ?></div>
    <div class="title-line"></div>
    <div class="grid-3">
      <?php foreach ($exams as $e): ?>
      <div class="card exam-card">
        <div class="exam-card-body">
          <div class="exam-badge <?= $e['is_free'] ? 'badge-free' : 'badge-paid' ?>">
            <i class="bi <?= $e['is_free'] ? 'bi-unlock-fill' : 'bi-lock-fill' ?>"></i>
            <?= $e['is_free'] ? t('free_tag') : t('paid_tag') ?>
          </div>
          <div class="exam-title"><?= h($lang==='hi' ? $e['title'] : ($e['title_en'] ?: $e['title'])) ?></div>
          <div style="font-size:.82rem;color:var(--muted);margin-bottom:12px"><?= h($lang==='hi' ? $e['cat_name'] : ($e['cat_name_en'] ?: $e['cat_name'])) ?></div>
          <div class="exam-meta">
            <span><i class="bi bi-question-circle"></i> <?= $e['q_count'] ?> <?= t('questions_count') ?></span>
            <span><i class="bi bi-clock"></i> <?= $e['duration_minutes'] ?> <?= t('minutes') ?></span>
            <span><i class="bi bi-award"></i> <?= $e['total_marks'] ?> <?= t('marks') ?></span>
          </div>
        </div>
        <div class="exam-card-footer">
          <a href="<?= SITE_URL ?>/exam.php?id=<?= $e['id'] ?>" class="btn btn-primary btn-sm btn-block">
            <?= $e['is_free'] ? '<i class="bi bi-play-fill"></i> ' . t('start_test') : '<i class="bi bi-lock-fill"></i> ' . t('locked') ?>
          </a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="text-align:center;margin-top:32px">
      <a href="<?= SITE_URL ?>/exams.php" class="btn btn-outline btn-lg">
        <i class="bi bi-grid"></i> View All Exams
      </a>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="section">
  <div class="container">
    <div class="section-title"><?= t('sec_how') ?></div>
    <div class="title-line"></div>
    <div class="steps-grid">
      <div class="card step-card">
        <div class="step-num">1</div>
        <div class="step-title">Register Free</div>
        <div class="step-desc">Create your free account in seconds with just your name, email, and phone number.</div>
      </div>
      <div class="card step-card">
        <div class="step-num">2</div>
        <div class="step-title">Choose Exam</div>
        <div class="step-desc">Browse exams by category. Free exams available to all. Unlock premium for ₹9.</div>
      </div>
      <div class="card step-card">
        <div class="step-num">3</div>
        <div class="step-title">Give Mock Test</div>
        <div class="step-desc">Take timed tests with Hindi/English questions. Navigate questions easily with the question grid.</div>
      </div>
      <div class="card step-card">
        <div class="step-num">4</div>
        <div class="step-title">Review & Improve</div>
        <div class="step-desc">Get detailed results with explanations. Review all answers to understand your mistakes.</div>
      </div>
    </div>
  </div>
</section>

<!-- TESTIMONIALS -->
<section class="section section-alt">
  <div class="container">
    <div class="section-title"><?= t('sec_testimonials') ?></div>
    <div class="title-line"></div>
    <div class="grid-3">
      <?php
      $testimonials = [
        ['name'=>'Rajesh Kumar','role'=>'UP Police 2023 Selected','text'=>'ExamPortal के mock tests से मेरी तैयारी बहुत अच्छी हो गई। हिंदी में प्रश्न होने से समझना आसान रहा। Highly recommended!','init'=>'R'],
        ['name'=>'Priya Sharma','role'=>'SSC GD Aspirant','text'=>'The timed tests really helped me manage my exam pressure. The detailed explanations for each question are gold!','init'=>'P'],
        ['name'=>'Amit Singh','role'=>'Railway RRB Selected','text'=>'सिर्फ ₹9 में इतना अच्छा content! मैंने 200+ mock tests दिए और selection मिल गई। Thank you ExamPortal!','init'=>'A'],
      ];
      foreach ($testimonials as $t2): ?>
      <div class="card testi-card">
        <div class="stars">★★★★★</div>
        <p class="testi-text">"<?= h($t2['text']) ?>"</p>
        <div class="testi-author">
          <div class="testi-avatar"><?= $t2['init'] ?></div>
          <div>
            <div class="testi-name"><?= h($t2['name']) ?></div>
            <div class="testi-role"><?= h($t2['role']) ?></div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- FAQ -->
<section class="section">
  <div class="container" style="max-width:800px">
    <div class="section-title"><?= t('sec_faq') ?></div>
    <div class="title-line"></div>
    <?php
    $faqs = [
      ['q'=>'क्या ExamPortal पर free exam दे सकते हैं?','a'=>'हाँ! ExamPortal पर कई निःशुल्क mock tests उपलब्ध हैं। रजिस्टर करें और फ्री exams तुरंत शुरू करें।'],
      ['q'=>'Premium access के लिए कितना pay करना होगा?','a'=>'केवल ₹9 की एकमुश्त payment से आप सभी paid exams का lifetime access पा सकते हैं।'],
      ['q'=>'क्या exams हिंदी में हैं?','a'=>'हाँ! सभी प्रश्न हिंदी और अंग्रेजी दोनों में उपलब्ध हैं। आप navbar से भाषा बदल सकते हैं।'],
      ['q'=>'Payment secure है?','a'=>'बिल्कुल! हम PayU payment gateway का उपयोग करते हैं जो 100% secure और trusted है।'],
      ['q'=>'क्या past attempts review कर सकते हैं?','a'=>'हाँ! Dashboard में सभी past attempts का record रहता है। किसी भी attempt पर क्लिक करके detailed review देख सकते हैं।'],
    ];
    foreach ($faqs as $i => $faq): ?>
    <div class="faq-item">
      <button class="faq-q" onclick="toggleFaq(<?= $i ?>)">
        <?= h($faq['q']) ?>
        <span class="faq-icon">+</span>
      </button>
      <div class="faq-a" id="faq-<?= $i ?>"><?= h($faq['a']) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- CTA -->
<section class="cta-section">
  <div class="container">
    <h2>अभी तैयारी शुरू करें!</h2>
    <p>हजारों students पहले से ExamPortal पर practice कर रहे हैं</p>
    <a href="<?= SITE_URL ?>/register.php" class="btn btn-lg" style="background:#fff;color:var(--primary)">
      <i class="bi bi-person-plus-fill"></i> Free Register करें
    </a>
  </div>
</section>

<?php
$extraScripts = <<<JS
<script>
function toggleFaq(i) {
  const a = document.getElementById('faq-'+i);
  const btn = a.previousElementSibling;
  a.classList.toggle('open');
  btn.classList.toggle('open');
}
</script>
JS;
require_once __DIR__ . '/includes/footer.php';
?>
