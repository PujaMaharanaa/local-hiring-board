<?php
require_once __DIR__ . '/../config.php';
require_role('employer');

$employerId = current_user_id();
$filterJobId = isset($_GET['job_id']) ? (int)$_GET['job_id'] : 0;

// Handle Accept / Reject application
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Security verification failed.');
        redirect('employer/applicants.php' . ($filterJobId ? '?job_id=' . $filterJobId : ''));
    }

    $appId = isset($_POST['application_id']) ? (int)$_POST['application_id'] : 0;
    $newStatus = $_POST['decision'] ?? '';
    $note = trim($_POST['employer_note'] ?? '');

    if ($appId > 0 && in_array($newStatus, ['accepted', 'rejected', 'pending'], true)) {
        $upd = $conn->prepare("
            UPDATE `applications` a
            INNER JOIN `jobs` j ON j.id = a.job_id
            SET a.status = ?, a.employer_note = ?
            WHERE a.id = ? AND j.employer_id = ?
        ");
        $upd->bind_param('ssii', $newStatus, $note, $appId, $employerId);
        $upd->execute();
        $upd->close();

        set_flash('success', 'Application marked as ' . ucfirst($newStatus) . '.');
    }
    redirect('employer/applicants.php' . ($filterJobId ? '?job_id=' . $filterJobId : ''));
}

// Fetch employer's jobs for filter dropdown
$myJobs = [];
$mjStmt = $conn->prepare("SELECT id, title FROM `jobs` WHERE employer_id = ? ORDER BY created_at DESC");
$mjStmt->bind_param('i', $employerId);
$mjStmt->execute();
$mjRes = $mjStmt->get_result();
while ($row = $mjRes->fetch_assoc()) {
    $myJobs[] = $row;
}
$mjStmt->close();

// Fetch applicants
$where = ["j.employer_id = ?"];
$params = [$employerId];
$types = 'i';

if ($filterJobId > 0) {
    $where[] = "j.id = ?";
    $params[] = $filterJobId;
    $types .= 'i';
}

$sql = "
    SELECT a.*, j.title AS job_title, j.id AS job_id,
           w.id AS worker_id, w.name AS worker_name, w.email AS worker_email, w.phone AS worker_phone,
           w.location AS worker_location, w.skills AS worker_skills, w.experience AS worker_experience, w.job_category AS worker_category
    FROM `applications` a
    INNER JOIN `jobs` j ON j.id = a.job_id
    INNER JOIN `workers` w ON w.id = a.worker_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY FIELD(a.status, 'pending', 'accepted', 'rejected'), a.applied_at DESC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
$applicants = [];
while ($row = $res->fetch_assoc()) {
    $applicants[] = $row;
}
$stmt->close();

$pageTitle = 'Review Applicants';
$employerMenuActive = 'applicants';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>Manage Applicants</h1>
    <p>Review worker profiles, accept or reject applications, and contact candidates directly.</p>
  </div>
</section>

<div class="dashboard-wrap">
  <div class="container dashboard-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>

    <main class="dash-main">
      <div class="panel-card">
        <div class="panel-head">
          <h2>Applicants (<?= count($applicants) ?>)</h2>
          <form method="get" class="btn-row">
            <select name="job_id" class="form-control" style="width:auto; min-width:220px;" onchange="this.form.submit()">
              <option value="0">All Posted Jobs</option>
              <?php foreach ($myJobs as $mj): ?>
                <option value="<?= (int)$mj['id'] ?>" <?= $filterJobId === (int)$mj['id'] ? 'selected' : '' ?>>
                  <?= e($mj['title']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </form>
        </div>

        <?php if (empty($applicants)): ?>
          <p class="muted-note">No applicants yet for the selected job.</p>
        <?php else: ?>
          <div style="display:flex; flex-direction:column; gap:16px;">
            <?php foreach ($applicants as $app): ?>
              <?php
              $st = $app['status'];
              $bc = $st === 'accepted' ? 'badge-success' : ($st === 'rejected' ? 'badge-danger' : 'badge-warning');
              ?>
              <div style="border:1px solid var(--border); border-radius:12px; padding:18px; background:var(--bg-soft);">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap;">
                  <div>
                    <h3 style="margin:0 0 4px; color:var(--navy-800);"><?= e($app['worker_name']) ?></h3>
                    <div class="muted-note">
                      Applied for <strong><?= e($app['job_title']) ?></strong> &bull; <?= e(time_ago($app['applied_at'])) ?>
                    </div>
                  </div>
                  <span class="badge <?= $bc ?>"><?= e(ucfirst($st)) ?></span>
                </div>

                <div class="job-meta" style="margin:12px 0;">
                  <span>🛠️ <?= e($app['worker_category']) ?></span>
                  <span>🎓 <?= e($app['worker_experience']) ?></span>
                  <span>📍 <?= e($app['worker_location']) ?></span>
                  <span>📞 <a href="tel:<?= e($app['worker_phone']) ?>"><?= e($app['worker_phone']) ?></a></span>
                  <span>✉️ <a href="mailto:<?= e($app['worker_email']) ?>"><?= e($app['worker_email']) ?></a></span>
                </div>

                <p style="margin:6px 0; font-size:13.5px;"><strong>Skills:</strong> <?= e($app['worker_skills']) ?></p>
                <p style="margin:6px 0 12px; font-size:13.5px;"><strong>Worker Note:</strong> <?= e($app['cover_note']) ?></p>

                <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; padding-top:12px; border-top:1px solid var(--border);">
                  <form method="post" class="btn-row" style="flex:1;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="application_id" value="<?= (int)$app['id'] ?>">
                    <input type="text" name="employer_note" class="form-control" style="max-width:280px;" value="<?= e($app['employer_note']) ?>" placeholder="Optional note (e.g. Call at 9 AM)">
                    <button type="submit" name="decision" value="accepted" class="btn btn-sm btn-success">Accept</button>
                    <button type="submit" name="decision" value="rejected" class="btn btn-sm btn-danger">Reject</button>
                  </form>
                  <a href="<?= e(base_url('employer/messages.php?worker_id=' . (int)$app['worker_id'] . '&job_id=' . (int)$app['job_id'])) ?>" class="btn btn-sm btn-navy">
                    💬 Message Worker
                  </a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </main>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
