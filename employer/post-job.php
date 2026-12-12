<?php
require_once __DIR__ . '/../config.php';
require_role('employer');

$employerId = current_user_id();
$categories = get_all_categories($conn);
$jobTypes = ['Full-time', 'Part-time', 'Daily Wage', 'Contract', 'One-time Gig'];
$errors = [];

// Fetch employer defaults
$eStmt = $conn->prepare("SELECT business_location, phone FROM `employers` WHERE id = ? LIMIT 1");
$eStmt->bind_param('i', $employerId);
$eStmt->execute();
$emp = $eStmt->get_result()->fetch_assoc();
$eStmt->close();

$old = [
    'title' => '',
    'category_name' => '',
    'location' => $emp['business_location'] ?? '',
    'job_type' => 'Full-time',
    'salary_range' => '',
    'workers_needed' => 1,
    'experience_required' => '1+ Year',
    'contact_phone' => $emp['phone'] ?? '',
    'description' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Security check failed. Please refresh and try again.';
    } else {
        $old['title']               = trim($_POST['title'] ?? '');
        $old['category_name']       = trim($_POST['category_name'] ?? '');
        $old['location']            = trim($_POST['location'] ?? '');
        $old['job_type']            = trim($_POST['job_type'] ?? 'Full-time');
        $old['salary_range']        = trim($_POST['salary_range'] ?? '');
        $old['workers_needed']      = max(1, (int)($_POST['workers_needed'] ?? 1));
        $old['experience_required'] = trim($_POST['experience_required'] ?? 'Entry Level');
        $old['contact_phone']       = trim($_POST['contact_phone'] ?? '');
        $old['description']         = trim($_POST['description'] ?? '');

        if ($old['title'] === '') $errors[] = 'Job title is required.';
        if ($old['category_name'] === '') $errors[] = 'Please select a job category.';
        if ($old['location'] === '') $errors[] = 'Work location is required.';
        if (!in_array($old['job_type'], $jobTypes, true)) $errors[] = 'Invalid job type selected.';
        if ($old['salary_range'] === '') $errors[] = 'Salary / wage range is required.';
        if ($old['description'] === '') $errors[] = 'Job description is required.';

        if (empty($errors)) {
            $catId = null;
            foreach ($categories as $c) {
                if ($c['name'] === $old['category_name']) {
                    $catId = (int)$c['id'];
                    break;
                }
            }

            $ins = $conn->prepare(
                "INSERT INTO `jobs` (`employer_id`, `category_id`, `title`, `category_name`, `location`, `job_type`, `salary_range`, `workers_needed`, `experience_required`, `description`, `contact_phone`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $ins->bind_param(
                'iisssssisss',
                $employerId,
                $catId,
                $old['title'],
                $old['category_name'],
                $old['location'],
                $old['job_type'],
                $old['salary_range'],
                $old['workers_needed'],
                $old['experience_required'],
                $old['description'],
                $old['contact_phone']
            );
            $ins->execute();
            $ins->close();

            set_flash('success', 'Job posted successfully! Skilled workers can now see and apply to it.');
            redirect('employer/dashboard.php');
        }
    }
}

$pageTitle = 'Post a Job';
$activeNav = 'post_job';
$employerMenuActive = 'post_job';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>Post a New Job Opening</h1>
    <p>Reach local electricians, plumbers, drivers, technicians, helpers, and more.</p>
  </div>
</section>

<div class="dashboard-wrap">
  <div class="container dashboard-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>

    <main class="dash-main">
      <div class="panel-card">
        <div class="panel-head">
          <h2>Job Details</h2>
          <a href="<?= e(base_url('employer/dashboard.php')) ?>" class="btn btn-secondary btn-sm">&larr; Back</a>
        </div>

        <?php foreach ($errors as $err): ?>
          <div class="alert alert-danger"><?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="post">
          <?= csrf_field() ?>
          <div class="form-grid">
            <div class="form-group full">
              <label for="jTitle">Job Title *</label>
              <input type="text" id="jTitle" name="title" class="form-control" value="<?= e($old['title']) ?>" required placeholder="e.g. Experienced Residential Electrician Needed">
            </div>
            <div class="form-group">
              <label for="jCategory">Job Category *</label>
              <select id="jCategory" name="category_name" class="form-control" required>
                <option value="">-- Select Category --</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= e($cat['name']) ?>" <?= $old['category_name'] === $cat['name'] ? 'selected' : '' ?>>
                    <?= e($cat['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="jType">Job Type *</label>
              <select id="jType" name="job_type" class="form-control" required>
                <?php foreach ($jobTypes as $jt): ?>
                  <option value="<?= e($jt) ?>" <?= $old['job_type'] === $jt ? 'selected' : '' ?>><?= e($jt) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="jLocation">Work Location *</label>
              <input type="text" id="jLocation" name="location" class="form-control" value="<?= e($old['location']) ?>" required placeholder="e.g. Sector 14 / Main Market">
            </div>
            <div class="form-group">
              <label for="jSalary">Salary / Wage Range *</label>
              <input type="text" id="jSalary" name="salary_range" class="form-control" value="<?= e($old['salary_range']) ?>" required placeholder="e.g. $50 / day or $750 / month">
            </div>
            <div class="form-group">
              <label for="jWorkers">Number of Workers Needed *</label>
              <input type="number" id="jWorkers" name="workers_needed" class="form-control" min="1" max="500" value="<?= (int)$old['workers_needed'] ?>" required>
            </div>
            <div class="form-group">
              <label for="jExp">Experience Required</label>
              <input type="text" id="jExp" name="experience_required" class="form-control" value="<?= e($old['experience_required']) ?>" placeholder="e.g. Entry Level, 2+ Years">
            </div>
            <div class="form-group full">
              <label for="jPhone">Direct Contact Phone</label>
              <input type="text" id="jPhone" name="contact_phone" class="form-control" value="<?= e($old['contact_phone']) ?>" placeholder="Phone number for applicants to call">
            </div>
            <div class="form-group full">
              <label for="jDesc">Job Description &amp; Shift Details *</label>
              <textarea id="jDesc" name="description" class="form-control" style="min-height:150px;" required placeholder="Describe tasks, work timings, tools provided, and payment schedule..."><?= e($old['description']) ?></textarea>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-lg">Publish Job Listing</button>
        </form>
      </div>
    </main>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
