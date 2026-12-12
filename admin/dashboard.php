<?php
require_once __DIR__ . '/../config.php';
require_role('admin');

$stats = [
    'workers'      => (int)$conn->query("SELECT COUNT(*) AS c FROM `workers`")->fetch_assoc()['c'],
    'employers'    => (int)$conn->query("SELECT COUNT(*) AS c FROM `employers`")->fetch_assoc()['c'],
    'jobs'         => (int)$conn->query("SELECT COUNT(*) AS c FROM `jobs`")->fetch_assoc()['c'],
    'open_jobs'    => (int)$conn->query("SELECT COUNT(*) AS c FROM `jobs` WHERE status = 'open'")->fetch_assoc()['c'],
    'applications' => (int)$conn->query("SELECT COUNT(*) AS c FROM `applications`")->fetch_assoc()['c'],
    'accepted'     => (int)$conn->query("SELECT COUNT(*) AS c FROM `applications` WHERE status = 'accepted'")->fetch_assoc()['c'],
];

$recentJobs = [];
$jRes = $conn->query("
    SELECT j.*, e.business_name
    FROM `jobs` j
    INNER JOIN `employers` e ON e.id = j.employer_id
    ORDER BY j.created_at DESC
    LIMIT 6
");
while ($jRes && $row = $jRes->fetch_assoc()) {
    $recentJobs[] = $row;
}

$recentWorkers = [];
$wRes = $conn->query("SELECT id, name, email, job_category, location, status, created_at FROM `workers` ORDER BY created_at DESC LIMIT 5");
while ($wRes && $row = $wRes->fetch_assoc()) {
    $recentWorkers[] = $row;
}

$pageTitle = 'Admin Dashboard';
$adminMenuActive = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>Admin Control Panel</h1>
    <p>Monitor platform activity and manage workers, employers, jobs, and applications.</p>
  </div>
</section>

<div class="dashboard-wrap">
  <div class="container dashboard-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>

    <main class="dash-main">
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-label">Registered Workers</div>
          <div class="stat-value"><?= $stats['workers'] ?></div>
        </div>
        <div class="stat-card orange">
          <div class="stat-label">Registered Employers</div>
          <div class="stat-value"><?= $stats['employers'] ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Total Jobs (<?= $stats['open_jobs'] ?> Open)</div>
          <div class="stat-value"><?= $stats['jobs'] ?></div>
        </div>
        <div class="stat-card orange">
          <div class="stat-label">Applications (<?= $stats['accepted'] ?> Accepted)</div>
          <div class="stat-value"><?= $stats['applications'] ?></div>
        </div>
      </div>

      <div class="panel-card">
        <div class="panel-head">
          <h3>Latest Posted Jobs</h3>
          <a href="<?= e(base_url('admin/jobs.php')) ?>" class="btn btn-navy btn-sm">Manage All Jobs</a>
        </div>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Title</th>
                <th>Employer</th>
                <th>Category</th>
                <th>Location</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentJobs as $job): ?>
                <tr>
                  <td><a href="<?= e(base_url('job-details.php?id=' . (int)$job['id'])) ?>"><strong><?= e($job['title']) ?></strong></a></td>
                  <td><?= e($job['business_name']) ?></td>
                  <td><?= e($job['category_name']) ?></td>
                  <td><?= e($job['location']) ?></td>
                  <td>
                    <span class="badge <?= $job['status'] === 'open' ? 'badge-success' : 'badge-muted' ?>">
                      <?= e(ucfirst($job['status'])) ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="panel-card">
        <div class="panel-head">
          <h3>Newest Registered Workers</h3>
          <a href="<?= e(base_url('admin/workers.php')) ?>" class="btn btn-primary btn-sm">Manage Workers</a>
        </div>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Name</th>
                <th>Category</th>
                <th>Location</th>
                <th>Status</th>
                <th>Joined</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentWorkers as $w): ?>
                <tr>
                  <td><strong><?= e($w['name']) ?></strong><br><span class="muted-note"><?= e($w['email']) ?></span></td>
                  <td><?= e($w['job_category']) ?></td>
                  <td><?= e($w['location']) ?></td>
                  <td>
                    <span class="badge <?= $w['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>">
                      <?= e(ucfirst($w['status'])) ?>
                    </span>
                  </td>
                  <td><?= e(date('M j, Y', strtotime($w['created_at']))) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
