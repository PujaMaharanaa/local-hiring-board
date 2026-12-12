<?php
require_once __DIR__ . '/../config.php';
require_role('employer');

$employerId = current_user_id();

$eStmt = $conn->prepare("SELECT * FROM `employers` WHERE id = ? LIMIT 1");
$eStmt->bind_param('i', $employerId);
$eStmt->execute();
$employer = $eStmt->get_result()->fetch_assoc();
$eStmt->close();

if (!$employer) {
    redirect('logout.php');
}

// Metrics
$metrics = ['total_jobs' => 0, 'open_jobs' => 0, 'total_apps' => 0, 'accepted_apps' => 0];
$m1 = $conn->prepare("
    SELECT COUNT(*) AS total_jobs,
           SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) AS open_jobs
    FROM `jobs`
    WHERE employer_id = ?
");
$m1->bind_param('i', $employerId);
$m1->execute();
$r1 = $m1->get_result()->fetch_assoc();
$m1->close();
if ($r1) {
    $metrics['total_jobs'] = (int)$r1['total_jobs'];
    $metrics['open_jobs'] = (int)($r1['open_jobs'] ?? 0);
}

$m2 = $conn->prepare("
    SELECT COUNT(*) AS total_apps,
           SUM(CASE WHEN a.status = 'accepted' THEN 1 ELSE 0 END) AS accepted_apps
    FROM `applications` a
    INNER JOIN `jobs` j ON j.id = a.job_id
    WHERE j.employer_id = ?
");
$m2->bind_param('i', $employerId);
$m2->execute();
$r2 = $m2->get_result()->fetch_assoc();
$m2->close();
if ($r2) {
    $metrics['total_apps'] = (int)$r2['total_apps'];
    $metrics['accepted_apps'] = (int)($r2['accepted_apps'] ?? 0);
}

// Employer's posted jobs with applicant count
$jobs = [];
$jStmt = $conn->prepare("
    SELECT j.*, COUNT(a.id) AS applicant_count
    FROM `jobs` j
    LEFT JOIN `applications` a ON a.job_id = j.id
    WHERE j.employer_id = ?
    GROUP BY j.id
    ORDER BY j.created_at DESC
");
$jStmt->bind_param('i', $employerId);
$jStmt->execute();
$jRes = $jStmt->get_result();
while ($row = $jRes->fetch_assoc()) {
    $jobs[] = $row;
}
$jStmt->close();

$pageTitle = 'Employer Dashboard';
$employerMenuActive = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>Employer Dashboard</h1>
    <p><?= e($employer['business_name']) ?> &bull; <?= e($employer['business_type']) ?> &bull; 📍 <?= e($employer['business_location']) ?></p>
  </div>
</section>

<div class="dashboard-wrap">
  <div class="container dashboard-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>

    <main class="dash-main">
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-label">Total Posted Jobs</div>
          <div class="stat-value"><?= $metrics['total_jobs'] ?></div>
        </div>
        <div class="stat-card orange">
          <div class="stat-label">Active Open Jobs</div>
          <div class="stat-value"><?= $metrics['open_jobs'] ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Total Applicants</div>
          <div class="stat-value"><?= $metrics['total_apps'] ?></div>
        </div>
        <div class="stat-card orange">
          <div class="stat-label">Accepted Hires</div>
          <div class="stat-value"><?= $metrics['accepted_apps'] ?></div>
        </div>
      </div>

      <div class="panel-card">
        <div class="panel-head">
          <h2>My Posted Jobs</h2>
          <a href="<?= e(base_url('employer/post-job.php')) ?>" class="btn btn-primary btn-sm">+ Post New Job</a>
        </div>

        <?php if (empty($jobs)): ?>
          <p class="muted-note">You haven&apos;t posted any jobs yet. Click <strong>Post New Job</strong> to start hiring.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Job Title &amp; Category</th>
                  <th>Location &amp; Type</th>
                  <th>Pay</th>
                  <th>Applicants</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($jobs as $job): ?>
                  <tr>
                    <td>
                      <a href="<?= e(base_url('job-details.php?id=' . (int)$job['id'])) ?>"><strong><?= e($job['title']) ?></strong></a><br>
                      <span class="muted-note"><?= e($job['category_name']) ?> &bull; <?= e(time_ago($job['created_at'])) ?></span>
                    </td>
                    <td>
                      <?= e($job['location']) ?><br>
                      <span class="badge badge-navy"><?= e($job['job_type']) ?></span>
                    </td>
                    <td><?= e($job['salary_range']) ?></td>
                    <td>
                      <a href="<?= e(base_url('employer/applicants.php?job_id=' . (int)$job['id'])) ?>" class="badge badge-orange">
                        <?= (int)$job['applicant_count'] ?> applicant<?= (int)$job['applicant_count'] === 1 ? '' : 's' ?>
                      </a>
                    </td>
                    <td>
                      <?php if ($job['status'] === 'open'): ?>
                        <span class="badge badge-success">Open</span>
                      <?php else: ?>
                        <span class="badge badge-muted">Closed</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <div class="btn-row">
                        <a href="<?= e(base_url('employer/applicants.php?job_id=' . (int)$job['id'])) ?>" class="btn btn-sm btn-navy">Applicants</a>
                        <a href="<?= e(base_url('employer/edit-job.php?id=' . (int)$job['id'])) ?>" class="btn btn-sm btn-secondary">Edit</a>
                        <form method="post" action="<?= e(base_url('employer/delete-job.php')) ?>" style="display:inline;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="job_id" value="<?= (int)$job['id'] ?>">
                          <button type="submit" class="btn btn-sm btn-danger" data-confirm="Delete this job listing and its applications permanently?">Delete</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </main>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
