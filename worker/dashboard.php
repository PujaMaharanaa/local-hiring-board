<?php
require_once __DIR__ . '/../config.php';
require_role('worker');

$workerId = current_user_id();

$wStmt = $conn->prepare("SELECT * FROM `workers` WHERE id = ? LIMIT 1");
$wStmt->bind_param('i', $workerId);
$wStmt->execute();
$worker = $wStmt->get_result()->fetch_assoc();
$wStmt->close();

if (!$worker) {
    redirect('logout.php');
}

// Application counts
$counts = ['total' => 0, 'pending' => 0, 'accepted' => 0];
$cStmt = $conn->prepare("
    SELECT
      COUNT(*) AS total,
      SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
      SUM(CASE WHEN status = 'accepted' THEN 1 ELSE 0 END) AS accepted
    FROM `applications`
    WHERE worker_id = ?
");
$cStmt->bind_param('i', $workerId);
$cStmt->execute();
$cRow = $cStmt->get_result()->fetch_assoc();
$cStmt->close();
if ($cRow) {
    $counts['total'] = (int)$cRow['total'];
    $counts['pending'] = (int)($cRow['pending'] ?? 0);
    $counts['accepted'] = (int)($cRow['accepted'] ?? 0);
}

// Recent applications
$recentApps = [];
$aStmt = $conn->prepare("
    SELECT a.*, j.title, j.location, j.salary_range, j.job_type, e.business_name
    FROM `applications` a
    INNER JOIN `jobs` j ON j.id = a.job_id
    INNER JOIN `employers` e ON e.id = j.employer_id
    WHERE a.worker_id = ?
    ORDER BY a.applied_at DESC
    LIMIT 5
");
$aStmt->bind_param('i', $workerId);
$aStmt->execute();
$aRes = $aStmt->get_result();
while ($row = $aRes->fetch_assoc()) {
    $recentApps[] = $row;
}
$aStmt->close();

// Matching recommended jobs
$recommended = [];
$rStmt = $conn->prepare("
    SELECT j.*, e.business_name
    FROM `jobs` j
    INNER JOIN `employers` e ON e.id = j.employer_id
    WHERE j.status = 'open'
      AND (j.category_name = ? OR j.location LIKE ?)
    ORDER BY (j.category_name = ?) DESC, j.created_at DESC
    LIMIT 4
");
$locPattern = '%' . $worker['location'] . '%';
$rStmt->bind_param('sss', $worker['job_category'], $locPattern, $worker['job_category']);
$rStmt->execute();
$rRes = $rStmt->get_result();
while ($row = $rRes->fetch_assoc()) {
    $recommended[] = $row;
}
$rStmt->close();

// Employer messages
$inbox = [];
$mStmt = $conn->prepare("
    SELECT m.*, e.business_name, e.phone AS employer_phone, j.title AS job_title
    FROM `messages` m
    INNER JOIN `employers` e ON e.id = m.employer_id
    LEFT JOIN `jobs` j ON j.id = m.job_id
    WHERE m.worker_id = ?
    ORDER BY m.created_at DESC
    LIMIT 5
");
$mStmt->bind_param('i', $workerId);
$mStmt->execute();
$mRes = $mStmt->get_result();
while ($row = $mRes->fetch_assoc()) {
    $inbox[] = $row;
}
$mStmt->close();

$pageTitle = 'Worker Dashboard';
$workerMenuActive = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>Worker Dashboard</h1>
    <p>Trade: <?= e($worker['job_category']) ?> &bull; Location: <?= e($worker['location']) ?> &bull; Status: <?= e($worker['availability']) ?></p>
  </div>
</section>

<div class="dashboard-wrap">
  <div class="container dashboard-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>

    <main class="dash-main">
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-label">Total Applications</div>
          <div class="stat-value"><?= $counts['total'] ?></div>
        </div>
        <div class="stat-card orange">
          <div class="stat-label">Pending Review</div>
          <div class="stat-value"><?= $counts['pending'] ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Accepted Offers</div>
          <div class="stat-value"><?= $counts['accepted'] ?></div>
        </div>
        <div class="stat-card orange">
          <div class="stat-label">Employer Messages</div>
          <div class="stat-value"><?= count($inbox) ?></div>
        </div>
      </div>

      <!-- Quick Search -->
      <div class="panel-card">
        <div class="panel-head">
          <h3>Quick Job Search</h3>
        </div>
        <form action="<?= e(base_url('jobs.php')) ?>" method="get" class="btn-row">
          <input type="text" name="q" class="form-control" style="flex:1; min-width:200px;" placeholder="Search jobs by skill or title...">
          <input type="text" name="location" class="form-control" style="flex:1; min-width:160px;" value="<?= e($worker['location']) ?>" placeholder="Location">
          <button type="submit" class="btn btn-primary">Search Jobs</button>
        </form>
      </div>

      <!-- Recommended Jobs -->
      <div class="panel-card">
        <div class="panel-head">
          <h3>Recommended Jobs for You (<?= e($worker['job_category']) ?>)</h3>
          <a href="<?= e(base_url('jobs.php?category=' . urlencode($worker['job_category']))) ?>" class="btn btn-outline btn-sm">See More</a>
        </div>
        <?php if (empty($recommended)): ?>
          <p class="muted-note">No exact matches right now. <a href="<?= e(base_url('jobs.php')) ?>">Browse all open jobs</a>.</p>
        <?php else: ?>
          <div class="jobs-grid">
            <?php foreach ($recommended as $job): ?>
              <div class="job-card" style="padding:16px;">
                <div>
                  <div class="job-card-top">
                    <h4 class="job-title" style="font-size:16px;">
                      <a href="<?= e(base_url('job-details.php?id=' . (int)$job['id'])) ?>"><?= e($job['title']) ?></a>
                    </h4>
                    <span class="badge badge-orange"><?= e($job['job_type']) ?></span>
                  </div>
                  <div class="job-company"><?= e($job['business_name']) ?></div>
                  <div class="job-meta" style="margin:8px 0;">
                    <span>📍 <?= e($job['location']) ?></span>
                    <span>💰 <?= e($job['salary_range']) ?></span>
                  </div>
                </div>
                <div class="job-card-foot">
                  <span class="job-time"><?= e(time_ago($job['created_at'])) ?></span>
                  <a href="<?= e(base_url('job-details.php?id=' . (int)$job['id'])) ?>" class="btn btn-primary btn-sm">View Job</a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Recent Applications -->
      <div class="panel-card">
        <div class="panel-head">
          <h3>Recent Applications</h3>
          <a href="<?= e(base_url('worker/applications.php')) ?>" class="btn btn-navy btn-sm">View All</a>
        </div>
        <?php if (empty($recentApps)): ?>
          <p class="muted-note">You haven&apos;t applied to any jobs yet. <a href="<?= e(base_url('jobs.php')) ?>">Find jobs now</a>.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Job Title</th>
                  <th>Employer</th>
                  <th>Location</th>
                  <th>Status</th>
                  <th>Applied</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recentApps as $app): ?>
                  <?php
                  $st = $app['status'];
                  $bc = $st === 'accepted' ? 'badge-success' : ($st === 'rejected' ? 'badge-danger' : 'badge-warning');
                  ?>
                  <tr>
                    <td><a href="<?= e(base_url('job-details.php?id=' . (int)$app['job_id'])) ?>"><strong><?= e($app['title']) ?></strong></a></td>
                    <td><?= e($app['business_name']) ?></td>
                    <td><?= e($app['location']) ?></td>
                    <td><span class="badge <?= $bc ?>"><?= e(ucfirst($st)) ?></span></td>
                    <td><?= e(date('M j, Y', strtotime($app['applied_at']))) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <!-- Messages from Employers -->
      <div class="panel-card">
        <div class="panel-head">
          <h3>Messages from Employers</h3>
        </div>
        <?php if (empty($inbox)): ?>
          <p class="muted-note">No messages from employers yet. When an employer contacts you about an application, their message will appear here.</p>
        <?php else: ?>
          <div style="display:flex; flex-direction:column; gap:12px;">
            <?php foreach ($inbox as $msg): ?>
              <div style="border:1px solid var(--border); border-radius:10px; padding:14px; background:var(--bg-soft);">
                <div style="display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap;">
                  <strong><?= e($msg['subject']) ?></strong>
                  <span class="muted-note"><?= e(time_ago($msg['created_at'])) ?></span>
                </div>
                <div class="muted-note" style="margin:4px 0 8px;">
                  From: <strong><?= e($msg['business_name']) ?></strong> (📞 <?= e($msg['employer_phone']) ?>)
                  <?php if (!empty($msg['job_title'])): ?>
                    &bull; Job: <?= e($msg['job_title']) ?>
                  <?php endif; ?>
                </div>
                <p style="margin:0; font-size:14px;"><?= nl2br(e($msg['message'])) ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </main>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
