<?php
require_once __DIR__ . '/../config.php';
require_role('employer');

$employerId = current_user_id();
$preWorkerId = isset($_GET['worker_id']) ? (int)$_GET['worker_id'] : 0;
$preJobId = isset($_GET['job_id']) ? (int)$_GET['job_id'] : 0;
$errors = [];

// Handle send message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Security verification failed.';
    } else {
        $workerId = isset($_POST['worker_id']) ? (int)$_POST['worker_id'] : 0;
        $jobId = isset($_POST['job_id']) && (int)$_POST['job_id'] > 0 ? (int)$_POST['job_id'] : null;
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($workerId <= 0) $errors[] = 'Please select a worker to contact.';
        if ($subject === '') $errors[] = 'Subject is required.';
        if ($message === '') $errors[] = 'Message content is required.';

        if (empty($errors)) {
            $ins = $conn->prepare("
                INSERT INTO `messages` (`employer_id`, `worker_id`, `job_id`, `sender_role`, `subject`, `message`)
                VALUES (?, ?, ?, 'employer', ?, ?)
            ");
            $ins->bind_param('iiiss', $employerId, $workerId, $jobId, $subject, $message);
            $ins->execute();
            $ins->close();

            set_flash('success', 'Message sent to worker! They will see it on their dashboard.');
            redirect('employer/messages.php');
        }
    }
}

// Available workers (all active workers so employer can contact applicants or skilled workers directly)
$workersList = [];
$wRes = $conn->query("SELECT id, name, phone, email, job_category, location, availability FROM `workers` WHERE status = 'active' ORDER BY name ASC");
while ($wRes && $row = $wRes->fetch_assoc()) {
    $workersList[] = $row;
}

// Employer's jobs
$jobsList = [];
$jStmt = $conn->prepare("SELECT id, title FROM `jobs` WHERE employer_id = ? ORDER BY created_at DESC");
$jStmt->bind_param('i', $employerId);
$jStmt->execute();
$jRes = $jStmt->get_result();
while ($row = $jRes->fetch_assoc()) {
    $jobsList[] = $row;
}
$jStmt->close();

// Sent messages history
$sentMessages = [];
$mStmt = $conn->prepare("
    SELECT m.*, w.name AS worker_name, w.phone AS worker_phone, j.title AS job_title
    FROM `messages` m
    INNER JOIN `workers` w ON w.id = m.worker_id
    LEFT JOIN `jobs` j ON j.id = m.job_id
    WHERE m.employer_id = ?
    ORDER BY m.created_at DESC
");
$mStmt->bind_param('i', $employerId);
$mStmt->execute();
$mRes = $mStmt->get_result();
while ($row = $mRes->fetch_assoc()) {
    $sentMessages[] = $row;
}
$mStmt->close();

$pageTitle = 'Contact Workers';
$employerMenuActive = 'messages';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>Contact Workers</h1>
    <p>Send direct interview or shift details to applicants and local skilled workers.</p>
  </div>
</section>

<div class="dashboard-wrap">
  <div class="container dashboard-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>

    <main class="dash-main">
      <div class="panel-card">
        <div class="panel-head">
          <h2>Send a Direct Message</h2>
        </div>

        <?php foreach ($errors as $err): ?>
          <div class="alert alert-danger"><?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="post">
          <?= csrf_field() ?>
          <div class="form-grid">
            <div class="form-group">
              <label for="mWorker">Select Worker *</label>
              <select id="mWorker" name="worker_id" class="form-control" required>
                <option value="">-- Choose Worker --</option>
                <?php foreach ($workersList as $w): ?>
                  <option value="<?= (int)$w['id'] ?>" <?= $preWorkerId === (int)$w['id'] ? 'selected' : '' ?>>
                    <?= e($w['name']) ?> (<?= e($w['job_category']) ?> &bull; <?= e($w['location']) ?> &bull; 📞 <?= e($w['phone']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="mJob">Related Job (Optional)</label>
              <select id="mJob" name="job_id" class="form-control">
                <option value="0">-- General Inquiry --</option>
                <?php foreach ($jobsList as $j): ?>
                  <option value="<?= (int)$j['id'] ?>" <?= $preJobId === (int)$j['id'] ? 'selected' : '' ?>>
                    <?= e($j['title']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group full">
              <label for="mSubject">Subject *</label>
              <input type="text" id="mSubject" name="subject" class="form-control" required placeholder="e.g. Site visit tomorrow at 9:30 AM">
            </div>
            <div class="form-group full">
              <label for="mBody">Message *</label>
              <textarea id="mBody" name="message" class="form-control" required placeholder="Include work site address, pay confirmation, and timing..."></textarea>
            </div>
          </div>
          <button type="submit" class="btn btn-primary">Send Message</button>
        </form>
      </div>

      <div class="panel-card">
        <div class="panel-head">
          <h3>Sent Messages (<?= count($sentMessages) ?>)</h3>
        </div>
        <?php if (empty($sentMessages)): ?>
          <p class="muted-note">You haven&apos;t sent any messages yet.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Worker</th>
                  <th>Job</th>
                  <th>Subject &amp; Message</th>
                  <th>Sent</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($sentMessages as $sm): ?>
                  <tr>
                    <td>
                      <strong><?= e($sm['worker_name']) ?></strong><br>
                      <span class="muted-note">📞 <?= e($sm['worker_phone']) ?></span>
                    </td>
                    <td><?= e($sm['job_title'] ?: 'General') ?></td>
                    <td>
                      <strong><?= e($sm['subject']) ?></strong><br>
                      <span class="muted-note"><?= e($sm['message']) ?></span>
                    </td>
                    <td><?= e(time_ago($sm['created_at'])) ?></td>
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
