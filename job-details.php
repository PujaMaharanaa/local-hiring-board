<?php
require_once __DIR__ . '/config.php';

$jobId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($jobId <= 0) {
    set_flash('warning', 'Invalid job listing selected.');
    redirect('jobs.php');
}

$stmt = $conn->prepare("
    SELECT j.*, e.business_name, e.business_type, e.business_location, e.phone AS employer_phone, e.email AS employer_email, e.description AS employer_desc
    FROM `jobs` j
    INNER JOIN `employers` e ON e.id = j.employer_id
    WHERE j.id = ?
    LIMIT 1
");
$stmt->bind_param('i', $jobId);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$job) {
    set_flash('warning', 'Job listing not found.');
    redirect('jobs.php');
}

$role = current_user_role();
$userId = current_user_id();
$existingApp = null;

if ($role === 'worker' && $userId) {
    $appStmt = $conn->prepare("SELECT * FROM `applications` WHERE job_id = ? AND worker_id = ? LIMIT 1");
    $appStmt->bind_param('ii', $jobId, $userId);
    $appStmt->execute();
    $existingApp = $appStmt->get_result()->fetch_assoc();
    $appStmt->close();
}

// Handle job application submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'worker' && $userId) {
    if (!verify_csrf()) {
        set_flash('danger', 'Security check failed. Please try again.');
        redirect('job-details.php?id=' . $jobId);
    }

    if ($job['status'] !== 'open') {
        set_flash('warning', 'This job is currently closed for new applications.');
        redirect('job-details.php?id=' . $jobId);
    }

    if ($existingApp) {
        set_flash('info', 'You have already applied for this job.');
        redirect('job-details.php?id=' . $jobId);
    }

    $coverNote = trim($_POST['cover_note'] ?? '');
    if ($coverNote === '') {
        $coverNote = 'Interested in this position and available to discuss work details.';
    }

    $ins = $conn->prepare("INSERT INTO `applications` (`job_id`, `worker_id`, `cover_note`, `status`) VALUES (?, ?, ?, 'pending')");
    $ins->bind_param('iis', $jobId, $userId, $coverNote);
    $ins->execute();
    $ins->close();

    set_flash('success', 'Your application has been submitted! You can track its status from your dashboard.');
    redirect('job-details.php?id=' . $jobId);
}

$pageTitle = $job['title'];
$activeNav = 'jobs';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap;">
      <div>
        <span class="badge badge-orange" style="margin-bottom:8px;"><?= e($job['category_name']) ?> &bull; <?= e($job['job_type']) ?></span>
        <h1><?= e($job['title']) ?></h1>
        <p><?= e($job['business_name']) ?> &bull; 📍 <?= e($job['location']) ?> &bull; Posted <?= e(time_ago($job['created_at'])) ?></p>
      </div>
      <div>
        <a href="<?= e(base_url('jobs.php')) ?>" class="btn btn-outline-light btn-sm">&larr; Back to Jobs</a>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container job-detail-grid">
    <div style="display:flex; flex-direction:column; gap:20px;">
      <div class="panel-card">
        <div class="panel-head">
          <h2>Job Overview &amp; Requirements</h2>
          <?php if ($job['status'] === 'open'): ?>
            <span class="badge badge-success">Open for Applications</span>
          <?php else: ?>
            <span class="badge badge-danger">Closed</span>
          <?php endif; ?>
        </div>

        <div class="job-meta" style="margin-bottom:18px; padding-bottom:16px; border-bottom:1px solid var(--border);">
          <span>💰 <strong>Pay:</strong> <?= e($job['salary_range']) ?></span>
          <span>👥 <strong>Vacancies:</strong> <?= (int)$job['workers_needed'] ?></span>
          <span>🎓 <strong>Experience:</strong> <?= e($job['experience_required']) ?></span>
          <span>📍 <strong>Work Location:</strong> <?= e($job['location']) ?></span>
        </div>

        <h3 style="margin-top:0; color:var(--navy-800);">Job Description</h3>
        <div class="detail-description"><?= e($job['description']) ?></div>
      </div>

      <!-- Application Box -->
      <div class="panel-card">
        <h3>Apply for This Job</h3>
        <?php if ($role === 'worker'): ?>
          <?php if ($existingApp): ?>
            <div class="alert alert-info" style="margin-bottom:0;">
              <div>
                <strong>Already Applied</strong> (<?= e(date('M j, Y', strtotime($existingApp['applied_at']))) ?>)<br>
                Current Status:
                <?php
                $st = $existingApp['status'];
                $badgeClass = $st === 'accepted' ? 'badge-success' : ($st === 'rejected' ? 'badge-danger' : 'badge-warning');
                ?>
                <span class="badge <?= $badgeClass ?>"><?= e(ucfirst($st)) ?></span>
                <?php if (!empty($existingApp['employer_note'])): ?>
                  <div style="margin-top:6px; font-size:13px;">Employer note: <?= e($existingApp['employer_note']) ?></div>
                <?php endif; ?>
              </div>
              <a href="<?= e(base_url('worker/applications.php')) ?>" class="btn btn-navy btn-sm">My Applications</a>
            </div>
          <?php elseif ($job['status'] !== 'open'): ?>
            <div class="alert alert-warning">This job posting is closed and is no longer accepting applications.</div>
          <?php else: ?>
            <form method="post">
              <?= csrf_field() ?>
              <div class="form-group">
                <label for="coverNote">Short Note to Employer (Experience / Availability)</label>
                <textarea id="coverNote" name="cover_note" class="form-control" placeholder="Tell the employer about your relevant experience, tools you have, and when you can start..."></textarea>
              </div>
              <button type="submit" class="btn btn-primary btn-lg">Submit Application</button>
            </form>
          <?php endif; ?>
        <?php elseif ($role === 'employer'): ?>
          <?php if ((int)$job['employer_id'] === $userId): ?>
            <p class="muted-note">You posted this job.</p>
            <div class="btn-row">
              <a href="<?= e(base_url('employer/edit-job.php?id=' . $jobId)) ?>" class="btn btn-navy btn-sm">Edit Job</a>
              <a href="<?= e(base_url('employer/applicants.php?job_id=' . $jobId)) ?>" class="btn btn-primary btn-sm">View Applicants</a>
            </div>
          <?php else: ?>
            <p class="muted-note">You are signed in as an employer. Only worker accounts can apply to jobs.</p>
          <?php endif; ?>
        <?php elseif ($role === 'admin'): ?>
          <p class="muted-note">Signed in as Administrator. <a href="<?= e(base_url('admin/jobs.php')) ?>">Manage all jobs in Admin Panel</a>.</p>
        <?php else: ?>
          <p>Sign in or create a free worker account to apply directly with one click.</p>
          <div class="btn-row">
            <a href="<?= e(base_url('login.php?role=worker')) ?>" class="btn btn-primary">Worker Login to Apply</a>
            <a href="<?= e(base_url('register-worker.php')) ?>" class="btn btn-outline">New Worker? Register Free</a>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <aside style="display:flex; flex-direction:column; gap:20px;">
      <div class="panel-card">
        <h3 style="margin-top:0; color:var(--navy-800);">Employer Information</h3>
        <p style="font-size:17px; font-weight:700; margin:0 0 6px; color:var(--navy-800);"><?= e($job['business_name']) ?></p>
        <p class="muted-note" style="margin:0 0 14px;"><?= e($job['business_type']) ?></p>

        <p style="margin:8px 0; font-size:14px;"><strong>📍 Business Area:</strong><br><?= e($job['business_location']) ?></p>
        <p style="margin:8px 0; font-size:14px;"><strong>📞 Contact Phone:</strong><br>
          <?= e($job['contact_phone'] ?: $job['employer_phone']) ?>
        </p>
        <?php if (!empty($job['employer_desc'])): ?>
          <p style="margin:12px 0 0; font-size:13.5px; color:var(--text-muted);"><?= e($job['employer_desc']) ?></p>
        <?php endif; ?>
      </div>

      <div class="panel-card" style="background:var(--orange-50); border-color:#fed7aa;">
        <h4 style="margin:0 0 8px; color:#9a3412;">Safety &amp; Hiring Tip</h4>
        <p style="margin:0; font-size:13.5px; color:#7c2d12;">
          Never pay registration fees to apply for jobs on LocalHire Board. Always confirm work location, daily/monthly pay, and shift timings directly with the employer.
        </p>
      </div>
    </aside>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
