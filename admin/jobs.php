<?php
require_once __DIR__ . '/../config.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Security verification failed.');
        redirect('admin/jobs.php');
    }

    $jobId = isset($_POST['job_id']) ? (int)$_POST['job_id'] : 0;
    $action = $_POST['action'] ?? '';

    if ($jobId > 0) {
        if ($action === 'toggle_status') {
            $newStatus = ($_POST['new_status'] ?? 'open') === 'closed' ? 'closed' : 'open';
            $upd = $conn->prepare("UPDATE `jobs` SET status = ? WHERE id = ?");
            $upd->bind_param('si', $newStatus, $jobId);
            $upd->execute();
            $upd->close();
            set_flash('success', 'Job status updated to ' . $newStatus . '.');
        } elseif ($action === 'delete') {
            $del = $conn->prepare("DELETE FROM `jobs` WHERE id = ?");
            $del->bind_param('i', $jobId);
            $del->execute();
            $del->close();
            set_flash('success', 'Job listing deleted.');
        }
    }
    redirect('admin/jobs.php');
}

$q = trim($_GET['q'] ?? '');
$jobs = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = $conn->prepare("
        SELECT j.*, e.business_name, COUNT(a.id) AS app_count
        FROM `jobs` j
        INNER JOIN `employers` e ON e.id = j.employer_id
        LEFT JOIN `applications` a ON a.job_id = j.id
        WHERE j.title LIKE ? OR j.location LIKE ? OR j.category_name LIKE ? OR e.business_name LIKE ?
        GROUP BY j.id
        ORDER BY j.created_at DESC
    ");
    $stmt->bind_param('ssss', $like, $like, $like, $like);
} else {
    $stmt = $conn->prepare("
        SELECT j.*, e.business_name, COUNT(a.id) AS app_count
        FROM `jobs` j
        INNER JOIN `employers` e ON e.id = j.employer_id
        LEFT JOIN `applications` a ON a.job_id = j.id
        GROUP BY j.id
        ORDER BY j.created_at DESC
    ");
}
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $jobs[] = $row;
}
$stmt->close();

$pageTitle = 'Manage Jobs';
$adminMenuActive = 'jobs';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>Manage Job Listings</h1>
    <p>Moderate all jobs posted across the marketplace.</p>
  </div>
</section>

<div class="dashboard-wrap">
  <div class="container dashboard-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>

    <main class="dash-main">
      <div class="panel-card">
        <div class="panel-head">
          <h2>All Jobs (<?= count($jobs) ?>)</h2>
          <form method="get" class="btn-row">
            <input type="text" name="q" class="form-control" style="width:230px;" value="<?= e($q) ?>" placeholder="Search title, employer, area">
            <button type="submit" class="btn btn-navy btn-sm">Search</button>
            <?php if ($q !== ''): ?>
              <a href="<?= e(base_url('admin/jobs.php')) ?>" class="btn btn-secondary btn-sm">Reset</a>
            <?php endif; ?>
          </form>
        </div>

        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Job Title &amp; Employer</th>
                <th>Category &amp; Type</th>
                <th>Location &amp; Pay</th>
                <th>Apps</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($jobs)): ?>
                <tr><td colspan="6" class="muted-note">No jobs found.</td></tr>
              <?php else: ?>
                <?php foreach ($jobs as $j): ?>
                  <tr>
                    <td>
                      <a href="<?= e(base_url('job-details.php?id=' . (int)$j['id'])) ?>"><strong><?= e($j['title']) ?></strong></a><br>
                      <span class="muted-note"><?= e($j['business_name']) ?> &bull; <?= e(time_ago($j['created_at'])) ?></span>
                    </td>
                    <td>
                      <?= e($j['category_name']) ?><br>
                      <span class="badge badge-navy"><?= e($j['job_type']) ?></span>
                    </td>
                    <td>
                      <?= e($j['location']) ?><br>
                      <span class="muted-note"><?= e($j['salary_range']) ?></span>
                    </td>
                    <td><?= (int)$j['app_count'] ?></td>
                    <td>
                      <span class="badge <?= $j['status'] === 'open' ? 'badge-success' : 'badge-muted' ?>">
                        <?= e(ucfirst($j['status'])) ?>
                      </span>
                    </td>
                    <td>
                      <div class="btn-row">
                        <form method="post" style="display:inline;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="job_id" value="<?= (int)$j['id'] ?>">
                          <input type="hidden" name="action" value="toggle_status">
                          <input type="hidden" name="new_status" value="<?= $j['status'] === 'open' ? 'closed' : 'open' ?>">
                          <button type="submit" class="btn btn-sm <?= $j['status'] === 'open' ? 'btn-secondary' : 'btn-success' ?>">
                            <?= $j['status'] === 'open' ? 'Close' : 'Reopen' ?>
                          </button>
                        </form>
                        <form method="post" style="display:inline;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="job_id" value="<?= (int)$j['id'] ?>">
                          <input type="hidden" name="action" value="delete">
                          <button type="submit" class="btn btn-sm btn-danger" data-confirm="Delete this job permanently?">Delete</button>
                        </form>
                      </div>
                    </td>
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
