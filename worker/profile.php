<?php
require_once __DIR__ . '/../config.php';
require_role('worker');

$workerId = current_user_id();
$categories = get_all_categories($conn);
$errors = [];

$stmt = $conn->prepare("SELECT * FROM `workers` WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $workerId);
$stmt->execute();
$worker = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$worker) {
    redirect('logout.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Invalid form token. Please refresh and try again.';
    } else {
        $name         = trim($_POST['name'] ?? '');
        $phone        = trim($_POST['phone'] ?? '');
        $location     = trim($_POST['location'] ?? '');
        $skills       = trim($_POST['skills'] ?? '');
        $experience   = trim($_POST['experience'] ?? '');
        $jobCategory  = trim($_POST['job_category'] ?? '');
        $availability = $_POST['availability'] ?? 'Available';
        $bio          = trim($_POST['bio'] ?? '');
        $newPassword  = $_POST['new_password'] ?? '';

        if ($name === '') $errors[] = 'Name is required.';
        if ($phone === '') $errors[] = 'Phone number is required.';
        if ($location === '') $errors[] = 'Location is required.';
        if ($skills === '') $errors[] = 'Skills are required.';
        if ($experience === '') $errors[] = 'Experience is required.';
        if ($jobCategory === '') $errors[] = 'Job category is required.';
        if (!in_array($availability, ['Available', 'Busy', 'Part-Time'], true)) {
            $availability = 'Available';
        }
        if ($newPassword !== '' && strlen($newPassword) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        }

        if (empty($errors)) {
            $catId = null;
            foreach ($categories as $c) {
                if ($c['name'] === $jobCategory) {
                    $catId = (int)$c['id'];
                    break;
                }
            }

            if ($newPassword !== '') {
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                $upd = $conn->prepare(
                    "UPDATE `workers`
                     SET name = ?, phone = ?, location = ?, skills = ?, experience = ?, category_id = ?, job_category = ?, availability = ?, bio = ?, password = ?
                     WHERE id = ?"
                );
                $upd->bind_param('sssssissssi', $name, $phone, $location, $skills, $experience, $catId, $jobCategory, $availability, $bio, $hash, $workerId);
            } else {
                $upd = $conn->prepare(
                    "UPDATE `workers`
                     SET name = ?, phone = ?, location = ?, skills = ?, experience = ?, category_id = ?, job_category = ?, availability = ?, bio = ?
                     WHERE id = ?"
                );
                $upd->bind_param('sssssisssi', $name, $phone, $location, $skills, $experience, $catId, $jobCategory, $availability, $bio, $workerId);
            }
            $upd->execute();
            $upd->close();

            $_SESSION['user_name'] = $name;
            set_flash('success', 'Your worker profile has been updated!');
            redirect('worker/profile.php');
        }
    }
}

$pageTitle = 'Edit Worker Profile';
$workerMenuActive = 'profile';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>Edit Worker Profile</h1>
    <p>Keep your skills, experience, and availability up to date so employers can hire you faster.</p>
  </div>
</section>

<div class="dashboard-wrap">
  <div class="container dashboard-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>

    <main class="dash-main">
      <div class="panel-card">
        <div class="panel-head">
          <h2>Profile Details</h2>
        </div>

        <?php foreach ($errors as $err): ?>
          <div class="alert alert-danger"><?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="post">
          <?= csrf_field() ?>
          <div class="form-grid">
            <div class="form-group">
              <label for="pName">Full Name *</label>
              <input type="text" id="pName" name="name" class="form-control" value="<?= e($worker['name']) ?>" required>
            </div>
            <div class="form-group">
              <label for="pEmail">Email Address</label>
              <input type="email" id="pEmail" class="form-control" value="<?= e($worker['email']) ?>" disabled>
            </div>
            <div class="form-group">
              <label for="pPhone">Phone Number *</label>
              <input type="text" id="pPhone" name="phone" class="form-control" value="<?= e($worker['phone']) ?>" required>
            </div>
            <div class="form-group">
              <label for="pLoc">Location *</label>
              <input type="text" id="pLoc" name="location" class="form-control" value="<?= e($worker['location']) ?>" required>
            </div>
            <div class="form-group">
              <label for="pCat">Primary Job Category *</label>
              <select id="pCat" name="job_category" class="form-control" required>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= e($cat['name']) ?>" <?= $worker['job_category'] === $cat['name'] ? 'selected' : '' ?>>
                    <?= e($cat['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="pExp">Experience *</label>
              <input type="text" id="pExp" name="experience" class="form-control" value="<?= e($worker['experience']) ?>" required>
            </div>
            <div class="form-group">
              <label for="pAvail">Availability</label>
              <select id="pAvail" name="availability" class="form-control">
                <?php foreach (['Available', 'Part-Time', 'Busy'] as $av): ?>
                  <option value="<?= e($av) ?>" <?= $worker['availability'] === $av ? 'selected' : '' ?>><?= e($av) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="pNewPass">New Password (Optional)</label>
              <div class="password-wrap">
                <input type="password" id="pNewPass" name="new_password" class="form-control" placeholder="Leave blank to keep current">
                <button type="button" class="toggle-pass" data-target="pNewPass">Show</button>
              </div>
            </div>
            <div class="form-group full">
              <label for="pSkills">Skills &amp; Tools *</label>
              <textarea id="pSkills" name="skills" class="form-control" required><?= e($worker['skills']) ?></textarea>
            </div>
            <div class="form-group full">
              <label for="pBio">Short Bio / Work Summary</label>
              <textarea id="pBio" name="bio" class="form-control" placeholder="Share certifications, licenses, or past projects..."><?= e($worker['bio']) ?></textarea>
            </div>
          </div>

          <button type="submit" class="btn btn-primary">Save Profile Changes</button>
        </form>
      </div>
    </main>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
