<?php
require_once __DIR__ . '/config.php';

if (current_user_role()) {
    redirect(dashboard_path_for_role(current_user_role()));
}

$pageTitle = 'Worker Registration';
$activeNav = 'reg_worker';
$categories = get_all_categories($conn);
$errors = [];

$old = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'location' => '',
    'skills' => '',
    'experience' => '',
    'job_category' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    } else {
        $old['name']         = trim($_POST['name'] ?? '');
        $old['email']        = strtolower(trim($_POST['email'] ?? ''));
        $old['phone']        = trim($_POST['phone'] ?? '');
        $password            = $_POST['password'] ?? '';
        $confirmPassword     = $_POST['confirm_password'] ?? '';
        $old['location']     = trim($_POST['location'] ?? '');
        $old['skills']       = trim($_POST['skills'] ?? '');
        $old['experience']   = trim($_POST['experience'] ?? '');
        $old['job_category'] = trim($_POST['job_category'] ?? '');

        if ($old['name'] === '') $errors[] = 'Full name is required.';
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        if ($old['phone'] === '') $errors[] = 'Phone number is required.';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirmPassword) $errors[] = 'Passwords do not match.';
        if ($old['location'] === '') $errors[] = 'Location is required.';
        if ($old['skills'] === '') $errors[] = 'Please list your skills.';
        if ($old['experience'] === '') $errors[] = 'Experience is required.';
        if ($old['job_category'] === '') $errors[] = 'Please select a job category.';

        if (empty($errors)) {
            $chk = $conn->prepare("SELECT id FROM `workers` WHERE email = ? LIMIT 1");
            $chk->bind_param('s', $old['email']);
            $chk->execute();
            $exists = $chk->get_result()->fetch_assoc();
            $chk->close();

            if ($exists) {
                $errors[] = 'An account with this email already exists. Please log in instead.';
            } else {
                // Find category_id matching job_category
                $catId = null;
                foreach ($categories as $cat) {
                    if ($cat['name'] === $old['job_category']) {
                        $catId = (int)$cat['id'];
                        break;
                    }
                }

                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $conn->prepare(
                    "INSERT INTO `workers` (`name`, `email`, `phone`, `password`, `location`, `skills`, `experience`, `category_id`, `job_category`)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $ins->bind_param(
                    'sssssssis',
                    $old['name'],
                    $old['email'],
                    $old['phone'],
                    $hash,
                    $old['location'],
                    $old['skills'],
                    $old['experience'],
                    $catId,
                    $old['job_category']
                );
                $ins->execute();
                $newId = (int)$ins->insert_id;
                $ins->close();

                login_user('worker', $newId, $old['name'], $old['email']);
                set_flash('success', 'Welcome to LocalHire Board! Your worker profile is ready.');
                redirect('worker/dashboard.php');
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-head">
      <h1>Worker Registration</h1>
      <p>Create your free skilled worker account and start applying for local jobs.</p>
    </div>
    <div class="auth-body">
      <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= e($err) ?></div>
      <?php endforeach; ?>

      <form method="post">
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="form-group">
            <label for="wName">Full Name *</label>
            <input type="text" id="wName" name="name" class="form-control" value="<?= e($old['name']) ?>" required placeholder="e.g. Rajesh Kumar">
          </div>
          <div class="form-group">
            <label for="wEmail">Email Address *</label>
            <input type="email" id="wEmail" name="email" class="form-control" value="<?= e($old['email']) ?>" required placeholder="you@example.com">
          </div>
          <div class="form-group">
            <label for="wPhone">Phone Number *</label>
            <input type="text" id="wPhone" name="phone" class="form-control" value="<?= e($old['phone']) ?>" required placeholder="e.g. 9876543210">
          </div>
          <div class="form-group">
            <label for="wLocation">Location / Area *</label>
            <input type="text" id="wLocation" name="location" class="form-control" value="<?= e($old['location']) ?>" required placeholder="e.g. Downtown / Sector 14">
          </div>
          <div class="form-group">
            <label for="wCategory">Job Category *</label>
            <select id="wCategory" name="job_category" class="form-control" required>
              <option value="">-- Select Trade Category --</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= e($cat['name']) ?>" <?= $old['job_category'] === $cat['name'] ? 'selected' : '' ?>>
                  <?= e($cat['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="wExperience">Experience *</label>
            <input type="text" id="wExperience" name="experience" class="form-control" value="<?= e($old['experience']) ?>" required placeholder="e.g. 3 Years, Fresher">
          </div>
          <div class="form-group full">
            <label for="wSkills">Skills &amp; Tools Known *</label>
            <textarea id="wSkills" name="skills" class="form-control" required placeholder="e.g. House wiring, MCB panel fitting, inverter setup, fault repair"><?= e($old['skills']) ?></textarea>
          </div>
          <div class="form-group">
            <label for="wPass">Password *</label>
            <div class="password-wrap">
              <input type="password" id="wPass" name="password" class="form-control" required minlength="6" placeholder="Min. 6 characters">
              <button type="button" class="toggle-pass" data-target="wPass">Show</button>
            </div>
          </div>
          <div class="form-group">
            <label for="wPass2">Confirm Password *</label>
            <div class="password-wrap">
              <input type="password" id="wPass2" name="confirm_password" class="form-control" required minlength="6" placeholder="Repeat password">
              <button type="button" class="toggle-pass" data-target="wPass2">Show</button>
            </div>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block">Create Worker Account</button>
      </form>

      <p class="muted-note" style="text-align:center; margin-top:18px;">
        Already registered? <a href="<?= e(base_url('login.php?role=worker')) ?>"><strong>Worker Login</strong></a>
        &nbsp;&bull;&nbsp;
        Hiring workers? <a href="<?= e(base_url('register-employer.php')) ?>"><strong>Employer Sign Up</strong></a>
      </p>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
