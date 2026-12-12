<?php
require_once __DIR__ . '/../config.php';
require_role('worker');

$workerId = current_user_id();
$statusFilter = trim($_GET['status'] ?? '');

$where = ["a.worker_id = ?"];
$params = [$workerId];
$types = 'i';

if (in_array($statusFilter, ['pending', 'accepted', 'rejected'], true)) {
    $where[] = "a.status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}

$sql = "
    SELECT a.*, j.title, j.location, j.salary_range, j.job_type, j.contact_phone,
           e.business_name, e.phone AS employer_phone
    FROM `applications` a
    INNER JOIN `jobs` j ON j.id = a.job_id
    INNER JOIN `employers` e ON e.id = j.employer_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY a.applied_at DESC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
$applications = [];
while ($row = $res->fetch_assoc()) {
    $applications[] = $row;
}
$stmt->close();

$pageTitle = 'My Job Applications';
$workerMenuActive = 'applications';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>My Job Applications</h1>
    <p>Track the live status of every job you applied to.</p>
  </div>
</section>

<div class="dashboard-wrap">
  <div class="container dashboard-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>

    <main class="dash-main">
      <div class="panel-card">
        <div class="panel-head">
          <h2>Applications (<?= count($applications) ?>)</h2>
          <div class="btn-row">
            <a href="<?= e(base_url('worker/applications.php')) ?>" class="btn btn-sm <?= $statusFilter === '' ? 'btn-navy' : 'btn-secondary' ?>">All</a>
            <a href="<?= e(base_url('worker/applications.php?status=pending')) ?>" class="btn btn-sm <?= $statusFilter === 'pending' ? 'btn-navy' : 'btn-secondary' ?>">Pending</a>
            <a href="<?= e(base_url('worker/applications.php?status=accepted')) ?>" class="btn btn-sm <?= $statusFilter === 'accepted' ? 'btn-navy' : 'btn-secondary' ?>">Accepted</a>
            <a href="<?= e(base_url('worker/applications.php?status=rejected')) ?>" class="btn btn-sm <?= $statusFilter === 'rejected' ? 'btn-navy' : 'btn-secondary' ?>">Rejected</a>
          </div>
        </div>

        <?php if (empty($applications)): ?>
          <p class="muted-note">No applications found for this filter. <a href="<?= e(base_url('jobs.php')) ?>">Explore open jobs</a>.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Job &amp; Employer</th>
                  <th>Pay &amp; Location</th>
                  <th>Your Note</th>
                  <th>Status</th>
                  <th>Employer Contact / Note</th>
                  <th>Applied On</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($applications as $app): ?>
                  <?php
                  $st = $app['status'];
                  $bc = $st === 'accepted' ? 'badge-success' : ($st === 'rejected' ? 'badge-danger' : 'badge-warning');
                  ?>
                  <tr>
                    <td>
                      <a href="<?= e(base_url('job-details.php?id=' . (int)$app['job_id'])) ?>"><strong><?= e($app['title']) ?></strong></a><br>
                      <span class="muted-note"><?= e($app['business_name']) ?> &bull; <?= e($app['job_type']) ?></span>
                    </td>
                    <td>
                      <strong><?= e($app['salary_range']) ?></strong><br>
                      <span class="muted-note">📍 <?= e($app['location']) ?></span>
                    </td>
                    <td style="max-width:220px;"><?= e($app['cover_note']) ?></td>
                    <td><span class="badge <?= $bc ?>"><?= e(ucfirst($st)) ?></span></td>
                    <td>
                      <div>📞 <?= e($app['contact_phone'] ?: $app['employer_phone']) ?></div>
                      <?php if (!empty($app['employer_note'])): ?>
                        <div class="muted-note" style="margin-top:4px;">Note: <?= e($app['employer_note']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td><?= e(date('M j, Y', strtotime($app['applied_at']))) ?></td>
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
