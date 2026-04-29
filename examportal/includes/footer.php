<?php
// includes/footer.php
?>
<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="footer-brand"><i class="bi bi-mortarboard-fill"></i> ExamPortal</div>
        <p class="footer-desc">India's #1 platform for competition exam practice. Prepare for UP Police, SSC GD, Railway, and more in Hindi & English.</p>
      </div>
      <div>
        <div class="footer-title">Quick Links</div>
        <ul class="footer-links">
          <li><a href="<?= SITE_URL ?>/">Home</a></li>
          <li><a href="<?= SITE_URL ?>/exams.php">All Exams</a></li>
          <li><a href="<?= SITE_URL ?>/register.php">Register Free</a></li>
          <li><a href="<?= SITE_URL ?>/payment.php">Premium</a></li>
        </ul>
      </div>
      <div>
        <div class="footer-title">Exams</div>
        <ul class="footer-links">
          <li><a href="<?= SITE_URL ?>/exams.php?cat=up-police">UP Police</a></li>
          <li><a href="<?= SITE_URL ?>/exams.php?cat=up-tet">UP TET</a></li>
          <li><a href="<?= SITE_URL ?>/exams.php?cat=ssc-gd">SSC GD</a></li>
          <li><a href="<?= SITE_URL ?>/exams.php?cat=railway">Railway</a></li>
        </ul>
      </div>
      <div>
        <div class="footer-title">Support</div>
        <ul class="footer-links">
          <li><a href="mailto:support@examportal.com">Contact Us</a></li>
          <li><a href="<?= SITE_URL ?>/sitemap.php">Sitemap</a></li>
          <li><a href="#">Privacy Policy</a></li>
          <li><a href="#">Terms of Use</a></li>
        </ul>
      </div>
    </div>
  </div>
  <div class="footer-flag"></div>
  <div class="footer-bottom">
    <div class="container">&copy; <?= date('Y') ?> ExamPortal. All rights reserved.</div>
  </div>
</footer>
<?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
