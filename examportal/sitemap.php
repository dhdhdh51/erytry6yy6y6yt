<?php
require_once __DIR__ . '/config.php';
header('Content-Type: text/xml; charset=utf-8');
$db = getDB();
$exams = $db->query("SELECT slug, created_at FROM exams WHERE is_active=1")->fetchAll();
?>
<?= '<?xml version="1.0" encoding="UTF-8"?>' ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url><loc><?= SITE_URL ?>/</loc><changefreq>daily</changefreq><priority>1.0</priority></url>
  <url><loc><?= SITE_URL ?>/exams.php</loc><changefreq>daily</changefreq><priority>0.9</priority></url>
  <url><loc><?= SITE_URL ?>/register.php</loc><changefreq>monthly</changefreq><priority>0.7</priority></url>
  <url><loc><?= SITE_URL ?>/login.php</loc><changefreq>monthly</changefreq><priority>0.5</priority></url>
  <?php foreach ($exams as $e): ?>
  <url>
    <loc><?= SITE_URL ?>/exam.php?id=<?= urlencode($e['slug']) ?></loc>
    <lastmod><?= date('Y-m-d', strtotime($e['created_at'])) ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.8</priority>
  </url>
  <?php endforeach; ?>
</urlset>
