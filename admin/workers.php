<?php
require_once __DIR__ . '/../config.php';
require_role('admin');

// Handle status toggle / delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Security verification failed.');
        redirect('admin/workers.php');
    }

    $workerId = isset($_POST['worker_id']) ? (int)$_POST['worker_id'] : 0;
    $action = $_POST['action'] ?? '';

    if ($workerId > 0) {
        if ($action === 'toggle_status') {
            $newStatus = ($_POST['new_status'] ?? 'active') === 'suspended' ? 'suspended' : 'active';
            $upd = $conn->prepare("UPDATE `workers` SET status = ? WHERE id = ?");
            $upd->bind_param('si', $newStatus, $workerId);
            $upd->execute();
            $upd->close();
            set_flash('success', 'Worker status updated to ' . $newStatus . '.');
        } elseif ($action === 'delete') {
            $del = $conn->prepare("DELETE FROM `workers` WHERE id = ?");
            $del->bind_param('i', $workerId);
            $del->execute();
            $del->close();
            set_flash('success', 'Worker account deleted.');
        }
    }
    redirect('admin/workers.php');
}

$q = trim($_GET['q'] ?? '');
$workers = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = $conn->prepare("
        SELECT w.*, COUNT(a.id) AS app_count
        FROM `workers` w
        LEFT JOIN `applications` a ON a.worker_id = w.id
        WHERE w.name LIKE ? OR w.email LIKE ? OR w.location LIKE ? OR w.job_category LIKE ?
        GROUP BY w.id
        ORDER BY w.created_at DESC
    ");
    $stmt->bind_param('ssss', $like, $like, $like, $like);
} else {
    $stmt = $conn->prepare("
        SELECT w.*, COUNT(a.id) AS app_count
        FROM `workers` w
        LEFT JOIN `applications` a ON a.worker_id = w.id
        GROUP BY w.id
        ORDER BY w.created_at DESC
    ");
}
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $workers[] = $row;
}
$stmt->close();

$pageTitle = 'Manage Workers';
$adminMenuActive = 'workers';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>Manage Workers</h1>
    <p>View registered workers, suspend/activate accounts, or remove profiles.</p>
  </div>
</section>

<div class="dashboard-wrap">
  <div class="container dashboard-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>

    <main class="dash-main">
      <div class="panel-card">
        <div class="panel-head">
          <h2>Workers (<?= count($workers) ?>)</h2>
          <form method="get" class="btn-row">
            <input type="text" name="q" class="form-control" style="width:230px;" value="<?= e($q) ?>" placeholder="Search name, skill, location">
            <button type="submit" class="btn btn-navy btn-sm">Search</button>
            <?php if ($q !== ''): ?>
              <a href="<?= e(base_url('admin/workers.php')) ?>" class="btn btn-secondary btn-sm">Reset</a>
            <?php endif; ?>
          </form>
        </div>

        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Worker</th>
                <th>Category &amp; Exp</th>
                <th>Location &amp; Skills</th>
                <th>Apps</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($workers)): ?>
                <tr><td colspan="6" class="muted-note">No workers found.</td></tr>
              <?php else: ?>
                <?php foreach ($workers as $w): ?>
                  <tr>
                    <td>
                      <strong><?= e($w['name']) ?></strong><br>
                      <span class="muted-note"><?= e($w['email']) ?><br>📞 <?= e($w['phone']) ?></span>
                    </td>
                    <td>
                      <?= e($w['job_category']) ?><br>
                      <span class="muted-note"><?= e($w['experience']) ?></span>
                    </td>
                    <td style="max-width:240px;">
                      <strong><?= e($w['location']) ?></strong><br>
                      <span class="muted-note"><?= e($w['skills']) ?></span>
                    </td>
                    <td><?= (int)$w['app_count'] ?></td>
                    <td>
                      <span class="badge <?= $w['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>">
                        <?= e(ucfirst($w['status'])) ?>
                      </span>
                    </td>
                    <td>
                      <div class="btn-row">
                        <form method="post" style="display:inline;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="worker_id" value="<?= (int)$w['id'] ?>">
                          <input type="hidden" name="action" value="toggle_status">
                          <input type="hidden" name="new_status" value="<?= $w['status'] === 'active' ? 'suspended' : 'active' ?>">
                          <button type="submit" class="btn btn-sm <?= $w['status'] === 'active' ? 'btn-secondary' : 'btn-success' ?>">
                            <?= $w['status'] === 'active' ? 'Suspend' : 'Activate' ?>
                          </button>
                        </form>
                        <form method="post" style="display:inline;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="worker_id" value="<?= (int)$w['id'] ?>">
                          <input type="hidden" name="action" value="delete">
                          <button type="submit" class="btn btn-sm btn-danger" data-confirm="Delete this worker permanently?">Delete</button>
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
