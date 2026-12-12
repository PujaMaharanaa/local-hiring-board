<?php
$workerMenuActive = $workerMenuActive ?? 'dashboard';
?>
<aside class="dash-sidebar">
  <div class="dash-user-box">
    <span class="dash-role-pill">Worker Account</span>
    <h3><?= e(current_user_name()) ?></h3>
  </div>
  <ul class="dash-menu">
    <li><a href="<?= e(base_url('worker/dashboard.php')) ?>" class="<?= $workerMenuActive === 'dashboard' ? 'active' : '' ?>">📊 Dashboard</a></li>
    <li><a href="<?= e(base_url('jobs.php')) ?>">🔍 Search &amp; Filter Jobs</a></li>
    <li><a href="<?= e(base_url('worker/applications.php')) ?>" class="<?= $workerMenuActive === 'applications' ? 'active' : '' ?>">📋 My Applications</a></li>
    <li><a href="<?= e(base_url('worker/profile.php')) ?>" class="<?= $workerMenuActive === 'profile' ? 'active' : '' ?>">👤 Edit Profile</a></li>
    <li><a href="<?= e(base_url('logout.php')) ?>">🚪 Logout</a></li>
  </ul>
</aside>
