  <footer class="site-footer">
    <div class="container footer-grid">
      <div class="footer-col">
        <a href="<?= e(base_url('index.php')) ?>" class="brand footer-brand">
          <span class="brand-icon">🛠️</span>
          <span class="brand-text">Local<span>Hire</span></span>
        </a>
        <p class="footer-desc">
          Connecting skilled local tradespeople, technicians, drivers, and gig workers directly with nearby businesses and contractors.
        </p>
      </div>

      <div class="footer-col">
        <h4>For Workers</h4>
        <ul>
          <li><a href="<?= e(base_url('jobs.php')) ?>">Browse Local Jobs</a></li>
          <li><a href="<?= e(base_url('register-worker.php')) ?>">Create Worker Profile</a></li>
          <li><a href="<?= e(base_url('login.php?role=worker')) ?>">Worker Login</a></li>
          <li><a href="<?= e(base_url('worker/applications.php')) ?>">Track Applications</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>For Employers</h4>
        <ul>
          <li><a href="<?= e(base_url('register-employer.php')) ?>">Employer Registration</a></li>
          <li><a href="<?= e(base_url('employer/post-job.php')) ?>">Post a Job Opening</a></li>
          <li><a href="<?= e(base_url('login.php?role=employer')) ?>">Employer Login</a></li>
          <li><a href="<?= e(base_url('employer/applicants.php')) ?>">Manage Applicants</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Platform</h4>
        <ul>
          <li><a href="<?= e(base_url('admin/login.php')) ?>">Admin Portal</a></li>
          <li><a href="<?= e(base_url('setup.php')) ?>">Database Setup &amp; Status</a></li>
          <li><a href="<?= e(base_url('jobs.php?job_type=Daily+Wage')) ?>">Daily Wage Gigs</a></li>
          <li><a href="<?= e(base_url('jobs.php?job_type=Full-time')) ?>">Full-Time Trades</a></li>
        </ul>
      </div>
    </div>

    <div class="footer-bottom">
      <div class="container footer-bottom-inner">
        <p>&copy; <?= date('Y') ?> Local Blue-Collar &amp; Gig Hiring Board. Built for local communities.</p>
        <p class="footer-note">Core PHP &amp; MySQL Marketplace</p>
      </div>
    </div>
  </footer>

  <script src="<?= e(base_url('assets/js/main.js')) ?>"></script>
</body>
</html>
