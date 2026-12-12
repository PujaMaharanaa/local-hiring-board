<?php
$pageTitle = $pageTitle ?? 'Local Blue-Collar & Gig Hiring Board';
$activeNav = $activeNav ?? '';
$role = current_user_role();
$userName = current_user_name();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> | LocalHire Board</title>
  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
  <header class="site-header">
    <div class="container nav-container">
      <a href="<?= e(base_url('index.php')) ?>" class="brand">
        <span class="brand-icon">🛠️</span>
        <span class="brand-text">Local<span>Hire</span></span>
      </a>

      <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>

      <nav class="main-nav" id="mainNav">
        <ul class="nav-links">
          <li><a href="<?= e(base_url('index.php')) ?>" class="<?= $activeNav === 'home' ? 'active' : '' ?>">Home</a></li>
          <li><a href="<?= e(base_url('jobs.php')) ?>" class="<?= $activeNav === 'jobs' ? 'active' : '' ?>">Find Jobs</a></li>
          <?php if (!$role): ?>
            <li><a href="<?= e(base_url('register-worker.php')) ?>" class="<?= $activeNav === 'reg_worker' ? 'active' : '' ?>">Worker Sign Up</a></li>
            <li><a href="<?= e(base_url('register-employer.php')) ?>" class="<?= $activeNav === 'reg_employer' ? 'active' : '' ?>">Hire Workers</a></li>
          <?php elseif ($role === 'employer'): ?>
            <li><a href="<?= e(base_url('employer/post-job.php')) ?>" class="<?= $activeNav === 'post_job' ? 'active' : '' ?>">Post a Job</a></li>
          <?php endif; ?>
        </ul>

        <div class="nav-actions">
          <?php if ($role): ?>
            <a href="<?= e(base_url(dashboard_path_for_role($role))) ?>" class="btn btn-primary btn-sm">
              Dashboard (<?= e(ucfirst($role)) ?>)
            </a>
            <span class="nav-user" title="<?= e($userName) ?>"><?= e($userName) ?></span>
            <a href="<?= e(base_url('logout.php')) ?>" class="btn btn-outline-light btn-sm">Logout</a>
          <?php else: ?>
            <a href="<?= e(base_url('login.php')) ?>" class="btn btn-outline-light btn-sm">Login</a>
            <a href="<?= e(base_url('register-employer.php')) ?>" class="btn btn-primary btn-sm">Post a Job</a>
          <?php endif; ?>
        </div>
      </nav>
    </div>
  </header>

  <?php if ($flash): ?>
    <div class="container flash-wrap">
      <div class="alert alert-<?= e($flash['type']) ?> dismissible" data-auto-dismiss="5000">
        <span><?= e($flash['message']) ?></span>
        <button type="button" class="alert-close" aria-label="Close">&times;</button>
      </div>
    </div>
  <?php endif; ?>
