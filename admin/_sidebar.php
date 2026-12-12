<?php
$adminMenuActive = $adminMenuActive ?? 'dashboard';
?>
<aside class="dash-sidebar">
  <div class="dash-user-box">
    <span class="dash-role-pill">Administrator</span>
    <h3><?= e(current_user_name()) ?></h3>
  </div>
  <ul class="dash-menu">
    <li><a href="<?= e(base_url('admin/dashboard.php')) ?>" class="<?= $adminMenuActive === 'dashboard' ? 'active' : '' ?>">📊 Admin Dashboard</a></li>
    <li><a href="<?= e(base_url('admin/workers.php')) ?>" class="<?= $adminMenuActive === 'workers' ? 'active' : '' ?>">👷 Manage Workers</a></li>
    <li><a href="<?= e(base_url('admin/employers.php')) ?>" class="<?= $adminMenuActive === 'employers' ? 'active' : '' ?>">🏢 Manage Employers</a></li>
    <li><a href="<?= e(base_url('admin/jobs.php')) ?>" class="<?= $adminMenuActive === 'jobs' ? 'active' : '' ?>">💼 Manage Jobs</a></li>
    <li><a href="<?= e(base_url('admin/applications.php')) ?>" class="<?= $adminMenuActive === 'applications' ? 'active' : '' ?>">📋 View Applications</a></li>
    <li><a href="<?= e(base_url('setup.php')) ?>">⚙️ Setup &amp; DB Status</a></li>
    <li><a href="<?= e(base_url('logout.php')) ?>">🚪 Logout</a></li>
  </ul>
</aside>
