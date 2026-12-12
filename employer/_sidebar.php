<?php
$employerMenuActive = $employerMenuActive ?? 'dashboard';
?>
<aside class="dash-sidebar">
  <div class="dash-user-box">
    <span class="dash-role-pill">Employer Account</span>
    <h3><?= e(current_user_name()) ?></h3>
  </div>
  <ul class="dash-menu">
    <li><a href="<?= e(base_url('employer/dashboard.php')) ?>" class="<?= $employerMenuActive === 'dashboard' ? 'active' : '' ?>">📊 Dashboard</a></li>
    <li><a href="<?= e(base_url('employer/post-job.php')) ?>" class="<?= $employerMenuActive === 'post_job' ? 'active' : '' ?>">➕ Post a Job</a></li>
    <li><a href="<?= e(base_url('employer/applicants.php')) ?>" class="<?= $employerMenuActive === 'applicants' ? 'active' : '' ?>">👥 Applicants</a></li>
    <li><a href="<?= e(base_url('employer/messages.php')) ?>" class="<?= $employerMenuActive === 'messages' ? 'active' : '' ?>">💬 Contact Workers</a></li>
    <li><a href="<?= e(base_url('jobs.php')) ?>">🌐 Public Job Board</a></li>
    <li><a href="<?= e(base_url('logout.php')) ?>">🚪 Logout</a></li>
  </ul>
</aside>
