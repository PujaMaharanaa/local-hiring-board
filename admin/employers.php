<?php
require_once __DIR__ . '/../config.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Security verification failed.');
        redirect('admin/employers.php');
    }

    $employerId = isset($_POST['employer_id']) ? (int)$_POST['employer_id'] : 0;
    $action = $_POST['action'] ?? '';

    if ($employerId > 0) {
        if ($action === 'toggle_status') {
            $newStatus = ($_POST['new_status'] ?? 'active') === 'suspended' ? 'suspended' : 'active';
            $upd = $conn->prepare("UPDATE `employers` SET status = ? WHERE id = ?");
            $upd->bind_param('si', $newStatus, $employerId);
            $upd->execute();
            $upd->close();
            set_flash('success', 'Employer status updated to ' . $newStatus . '.');
        } elseif ($action === 'delete') {
            $del = $conn->prepare("DELETE FROM `employers` WHERE id = ?");
            $del->bind_param('i', $employerId);
            $del->execute();
            $del->close();
            set_flash('success', 'Employer and their job listings were deleted.');
        }
    }
    redirect('admin/employers.php');
}

$q = trim($_GET['q'] ?? '');
$employers = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = $conn->prepare("
        SELECT e.*, COUNT(j.id) AS job_count
        FROM `employers` e
        LEFT JOIN `jobs` j ON j.employer_id = e.id
        WHERE e.business_name LIKE ? OR e.email LIKE ? OR e.business_location LIKE ? OR e.business_type LIKE ?
        GROUP BY e.id
        ORDER BY e.created_at DESC
    ");
    $stmt->bind_param('ssss', $like, $like, $like, $like);
} else {
    $stmt = $conn->prepare("
        SELECT e.*, COUNT(j.id) AS job_count
        FROM `employers` e
        LEFT JOIN `jobs` j ON j.employer_id = e.id
        GROUP BY e.id
        ORDER BY e.created_at DESC
    ");
}
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $employers[] = $row;
}
$stmt->close();

$pageTitle = 'Manage Employers';
$adminMenuActive = 'employers';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>Manage Employers</h1>
    <p>Inspect local business accounts, suspend/activate employers, or delete accounts.</p>
  </div>
</section>

<div class="dashboard-wrap">
  <div class="container dashboard-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>

    <main class="dash-main">
      <div class="panel-card">
        <div class="panel-head">
          <h2>Employers (<?= count($employers) ?>)</h2>
          <form method="get" class="btn-row">
            <input type="text" name="q" class="form-control" style="width:230px;" value="<?= e($q) ?>" placeholder="Search business, location">
            <button type="submit" class="btn btn-navy btn-sm">Search</button>
            <?php if ($q !== ''): ?>
              <a href="<?= e(base_url('admin/employers.php')) ?>" class="btn btn-secondary btn-sm">Reset</a>
            <?php endif; ?>
          </form>
        </div>

        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Business</th>
                <th>Type &amp; Location</th>
                <th>Jobs Posted</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($employers)): ?>
                <tr><td colspan="5" class="muted-note">No employers found.</td></tr>
              <?php else: ?>
                <?php foreach ($employers as $emp): ?>
                  <tr>
                    <td>
                      <strong><?= e($emp['business_name']) ?></strong><br>
                      <span class="muted-note"><?= e($emp['email']) ?><br>📞 <?= e($emp['phone']) ?></span>
                    </td>
                    <td>
                      <?= e($emp['business_type']) ?><br>
                      <span class="muted-note">📍 <?= e($emp['business_location']) ?></span>
                    </td>
                    <td><?= (int)$emp['job_count'] ?></td>
                    <td>
                      <span class="badge <?= $emp['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>">
                        <?= e(ucfirst($emp['status'])) ?>
                      </span>
                    </td>
                    <td>
                      <div class="btn-row">
                        <form method="post" style="display:inline;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="employer_id" value="<?= (int)$emp['id'] ?>">
                          <input type="hidden" name="action" value="toggle_status">
                          <input type="hidden" name="new_status" value="<?= $emp['status'] === 'active' ? 'suspended' : 'active' ?>">
                          <button type="submit" class="btn btn-sm <?= $emp['status'] === 'active' ? 'btn-secondary' : 'btn-success' ?>">
                            <?= $emp['status'] === 'active' ? 'Suspend' : 'Activate' ?>
                          </button>
                        </form>
                        <form method="post" style="display:inline;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="employer_id" value="<?= (int)$emp['id'] ?>">
                          <input type="hidden" name="action" value="delete">
                          <button type="submit" class="btn btn-sm btn-danger" data-confirm="Delete this employer and all their posted jobs?">Delete</button>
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
