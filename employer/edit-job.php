<?php
require_once __DIR__ . '/../config.php';
require_role('employer');

$employerId = current_user_id();
$jobId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $conn->prepare("SELECT * FROM `jobs` WHERE id = ? AND employer_id = ? LIMIT 1");
$stmt->bind_param('ii', $jobId, $employerId);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$job) {
    set_flash('warning', 'Job listing not found or access denied.');
    redirect('employer/dashboard.php');
}

$categories = get_all_categories($conn);
$jobTypes = ['Full-time', 'Part-time', 'Daily Wage', 'Contract', 'One-time Gig'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Security check failed. Please refresh and try again.';
    } else {
        $title       = trim($_POST['title'] ?? '');
        $catName     = trim($_POST['category_name'] ?? '');
        $location    = trim($_POST['location'] ?? '');
        $jobType     = trim($_POST['job_type'] ?? 'Full-time');
        $salary      = trim($_POST['salary_range'] ?? '');
        $workersNeed = max(1, (int)($_POST['workers_needed'] ?? 1));
        $expReq      = trim($_POST['experience_required'] ?? 'Entry Level');
        $phone       = trim($_POST['contact_phone'] ?? '');
        $status      = ($_POST['status'] ?? 'open') === 'closed' ? 'closed' : 'open';
        $desc        = trim($_POST['description'] ?? '');

        if ($title === '') $errors[] = 'Job title is required.';
        if ($catName === '') $errors[] = 'Job category is required.';
        if ($location === '') $errors[] = 'Location is required.';
        if (!in_array($jobType, $jobTypes, true)) $errors[] = 'Invalid job type.';
        if ($salary === '') $errors[] = 'Salary range is required.';
        if ($desc === '') $errors[] = 'Description is required.';

        if (empty($errors)) {
            $catId = null;
            foreach ($categories as $c) {
                if ($c['name'] === $catName) {
                    $catId = (int)$c['id'];
                    break;
                }
            }

            $upd = $conn->prepare(
                "UPDATE `jobs`
                 SET category_id = ?, title = ?, category_name = ?, location = ?, job_type = ?, salary_range = ?, workers_needed = ?, experience_required = ?, description = ?, contact_phone = ?, status = ?
                 WHERE id = ? AND employer_id = ?"
            );
            $upd->bind_param(
                'isssssissssii',
                $catId,
                $title,
                $catName,
                $location,
                $jobType,
                $salary,
                $workersNeed,
                $expReq,
                $desc,
                $phone,
                $status,
                $jobId,
                $employerId
            );
            $upd->execute();
            $upd->close();

            set_flash('success', 'Job listing updated successfully!');
            redirect('employer/dashboard.php');
        }

        // Preserve posted edits if validation failed
        $job['title'] = $title;
        $job['category_name'] = $catName;
        $job['location'] = $location;
        $job['job_type'] = $jobType;
        $job['salary_range'] = $salary;
        $job['workers_needed'] = $workersNeed;
        $job['experience_required'] = $expReq;
        $job['contact_phone'] = $phone;
        $job['status'] = $status;
        $job['description'] = $desc;
    }
}

$pageTitle = 'Edit Job Listing';
$employerMenuActive = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>Edit Job Listing</h1>
    <p>Update job details, wage, or close/reopen hiring.</p>
  </div>
</section>

<div class="dashboard-wrap">
  <div class="container dashboard-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>

    <main class="dash-main">
      <div class="panel-card">
        <div class="panel-head">
          <h2>Editing: <?= e($job['title']) ?></h2>
          <a href="<?= e(base_url('employer/dashboard.php')) ?>" class="btn btn-secondary btn-sm">&larr; Back</a>
        </div>

        <?php foreach ($errors as $err): ?>
          <div class="alert alert-danger"><?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="post">
          <?= csrf_field() ?>
          <div class="form-grid">
            <div class="form-group full">
              <label for="eTitle">Job Title *</label>
              <input type="text" id="eTitle" name="title" class="form-control" value="<?= e($job['title']) ?>" required>
            </div>
            <div class="form-group">
              <label for="eCategory">Job Category *</label>
              <select id="eCategory" name="category_name" class="form-control" required>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= e($cat['name']) ?>" <?= $job['category_name'] === $cat['name'] ? 'selected' : '' ?>>
                    <?= e($cat['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="eType">Job Type *</label>
              <select id="eType" name="job_type" class="form-control" required>
                <?php foreach ($jobTypes as $jt): ?>
                  <option value="<?= e($jt) ?>" <?= $job['job_type'] === $jt ? 'selected' : '' ?>><?= e($jt) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="eLocation">Location *</label>
              <input type="text" id="eLocation" name="location" class="form-control" value="<?= e($job['location']) ?>" required>
            </div>
            <div class="form-group">
              <label for="eSalary">Salary / Wage Range *</label>
              <input type="text" id="eSalary" name="salary_range" class="form-control" value="<?= e($job['salary_range']) ?>" required>
            </div>
            <div class="form-group">
              <label for="eWorkers">Workers Needed *</label>
              <input type="number" id="eWorkers" name="workers_needed" class="form-control" min="1" max="500" value="<?= (int)$job['workers_needed'] ?>" required>
            </div>
            <div class="form-group">
              <label for="eExp">Experience Required</label>
              <input type="text" id="eExp" name="experience_required" class="form-control" value="<?= e($job['experience_required']) ?>">
            </div>
            <div class="form-group">
              <label for="ePhone">Contact Phone</label>
              <input type="text" id="ePhone" name="contact_phone" class="form-control" value="<?= e($job['contact_phone']) ?>">
            </div>
            <div class="form-group">
              <label for="eStatus">Listing Status</label>
              <select id="eStatus" name="status" class="form-control">
                <option value="open" <?= $job['status'] === 'open' ? 'selected' : '' ?>>Open (Accepting Applications)</option>
                <option value="closed" <?= $job['status'] === 'closed' ? 'selected' : '' ?>>Closed (Position Filled)</option>
              </select>
            </div>
            <div class="form-group full">
              <label for="eDesc">Job Description *</label>
              <textarea id="eDesc" name="description" class="form-control" style="min-height:150px;" required><?= e($job['description']) ?></textarea>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-lg">Save Changes</button>
        </form>
      </div>
    </main>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
