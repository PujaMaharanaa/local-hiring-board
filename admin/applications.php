<?php
require_once __DIR__ . '/../config.php';
require_role('admin');

$statusFilter = trim($_GET['status'] ?? '');
$where = [];
$params = [];
$types = '';

if (in_array($statusFilter, ['pending', 'accepted', 'rejected'], true)) {
    $where[] = "a.status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}

$sql = "
    SELECT a.*,
           j.title AS job_title, j.id AS job_id, j.location AS job_location,
           e.business_name,
           w.name AS worker_name, w.phone AS worker_phone, w.job_category AS worker_category
    FROM `applications` a
    INNER JOIN `jobs` j ON j.id = a.job_id
    INNER JOIN `employers` e ON e.id = j.employer_id
    INNER JOIN `workers` w ON w.id = a.worker_id
";
if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY a.applied_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();
$applications = [];
while ($row = $res->fetch_assoc()) {
    $applications[] = $row;
}
$stmt->close();

$pageTitle = 'All Applications';
$adminMenuActive = 'applications';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>Platform Applications</h1>
    <p>Monitor all worker job applications and hiring outcomes across LocalHire Board.</p>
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
            <a href="<?= e(base_url('admin/applications.php')) ?>" class="btn btn-sm <?= $statusFilter === '' ? 'btn-navy' : 'btn-secondary' ?>">All</a>
            <a href="<?= e(base_url('admin/applications.php?status=pending')) ?>" class="btn btn-sm <?= $statusFilter === 'pending' ? 'btn-navy' : 'btn-secondary' ?>">Pending</a>
            <a href="<?= e(base_url('admin/applications.php?status=accepted')) ?>" class="btn btn-sm <?= $statusFilter === 'accepted' ? 'btn-navy' : 'btn-secondary' ?>">Accepted</a>
            <a href="<?= e(base_url('admin/applications.php?status=rejected')) ?>" class="btn btn-sm <?= $statusFilter === 'rejected' ? 'btn-navy' : 'btn-secondary' ?>">Rejected</a>
          </div>
        </div>

        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Worker</th>
                <th>Job &amp; Employer</th>
                <th>Cover Note</th>
                <th>Status</th>
                <th>Applied On</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($applications)): ?>
                <tr><td colspan="5" class="muted-note">No applications found.</td></tr>
              <?php else: ?>
                <?php foreach ($applications as $app): ?>
                  <?php
                  $st = $app['status'];
                  $bc = $st === 'accepted' ? 'badge-success' : ($st === 'rejected' ? 'badge-danger' : 'badge-warning');
                  ?>
                  <tr>
                    <td>
                      <strong><?= e($app['worker_name']) ?></strong><br>
                      <span class="muted-note"><?= e($app['worker_category']) ?> &bull; 📞 <?= e($app['worker_phone']) ?></span>
                    </td>
                    <td>
                      <a href="<?= e(base_url('job-details.php?id=' . (int)$app['job_id'])) ?>"><strong><?= e($app['job_title']) ?></strong></a><br>
                      <span class="muted-note"><?= e($app['business_name']) ?> (<?= e($app['job_location']) ?>)</span>
                    </td>
                    <td style="max-width:240px;"><?= e($app['cover_note']) ?></td>
                    <td><span class="badge <?= $bc ?>"><?= e(ucfirst($st)) ?></span></td>
                    <td><?= e(date('M j, Y', strtotime($app['applied_at']))) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
