<?php
require_once __DIR__ . '/config.php';

if (current_user_role()) {
    redirect(dashboard_path_for_role(current_user_role()));
}

$pageTitle = 'Employer Registration';
$activeNav = 'reg_employer';
$errors = [];

$old = [
    'business_name' => '',
    'email' => '',
    'phone' => '',
    'business_location' => '',
    'business_type' => '',
    'description' => '',
];

$businessTypes = [
    'Construction & Renovation',
    'Electrical & Plumbing Contractor',
    'Auto Workshop / Garage',
    'Transport & Logistics',
    'Facility & Cleaning Services',
    'Manufacturing / Factory',
    'Retail / Warehouse',
    'Homeowner / Individual Employer',
    'Other Local Business',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    } else {
        $old['business_name']     = trim($_POST['business_name'] ?? '');
        $old['email']             = strtolower(trim($_POST['email'] ?? ''));
        $old['phone']             = trim($_POST['phone'] ?? '');
        $password                 = $_POST['password'] ?? '';
        $confirmPassword          = $_POST['confirm_password'] ?? '';
        $old['business_location'] = trim($_POST['business_location'] ?? '');
        $old['business_type']     = trim($_POST['business_type'] ?? '');
        $old['description']       = trim($_POST['description'] ?? '');

        if ($old['business_name'] === '') $errors[] = 'Business name is required.';
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        if ($old['phone'] === '') $errors[] = 'Phone number is required.';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirmPassword) $errors[] = 'Passwords do not match.';
        if ($old['business_location'] === '') $errors[] = 'Business location is required.';
        if ($old['business_type'] === '') $errors[] = 'Business type is required.';

        if (empty($errors)) {
            $chk = $conn->prepare("SELECT id FROM `employers` WHERE email = ? LIMIT 1");
            $chk->bind_param('s', $old['email']);
            $chk->execute();
            $exists = $chk->get_result()->fetch_assoc();
            $chk->close();

            if ($exists) {
                $errors[] = 'An employer account with this email already exists. Please log in.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $conn->prepare(
                    "INSERT INTO `employers` (`business_name`, `email`, `phone`, `password`, `business_location`, `business_type`, `description`)
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                );
                $ins->bind_param(
                    'sssssss',
                    $old['business_name'],
                    $old['email'],
                    $old['phone'],
                    $hash,
                    $old['business_location'],
                    $old['business_type'],
                    $old['description']
                );
                $ins->execute();
                $newId = (int)$ins->insert_id;
                $ins->close();

                login_user('employer', $newId, $old['business_name'], $old['email']);
                set_flash('success', 'Employer account created! You can now post jobs and review applicants.');
                redirect('employer/dashboard.php');
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-head">
      <h1>Employer Registration</h1>
      <p>Register your business or contracting team to post jobs and hire local workers.</p>
    </div>
    <div class="auth-body">
      <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= e($err) ?></div>
      <?php endforeach; ?>

      <form method="post">
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="form-group">
            <label for="eBiz">Business Name *</label>
            <input type="text" id="eBiz" name="business_name" class="form-control" value="<?= e($old['business_name']) ?>" required placeholder="e.g. Metro Build Contractors">
          </div>
          <div class="form-group">
            <label for="eEmail">Business Email *</label>
            <input type="email" id="eEmail" name="email" class="form-control" value="<?= e($old['email']) ?>" required placeholder="hiring@company.com">
          </div>
          <div class="form-group">
            <label for="ePhone">Phone Number *</label>
            <input type="text" id="ePhone" name="phone" class="form-control" value="<?= e($old['phone']) ?>" required placeholder="e.g. 9876543210">
          </div>
          <div class="form-group">
            <label for="eLoc">Business Location *</label>
            <input type="text" id="eLoc" name="business_location" class="form-control" value="<?= e($old['business_location']) ?>" required placeholder="e.g. Industrial Area Phase 2">
          </div>
          <div class="form-group full">
            <label for="eType">Business Type *</label>
            <select id="eType" name="business_type" class="form-control" required>
              <option value="">-- Select Business Type --</option>
              <?php foreach ($businessTypes as $bt): ?>
                <option value="<?= e($bt) ?>" <?= $old['business_type'] === $bt ? 'selected' : '' ?>><?= e($bt) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group full">
            <label for="eDesc">About Your Business (Optional)</label>
            <textarea id="eDesc" name="description" class="form-control" placeholder="Briefly describe what your business does and the types of workers you usually hire..."><?= e($old['description']) ?></textarea>
          </div>
          <div class="form-group">
            <label for="ePass">Password *</label>
            <div class="password-wrap">
              <input type="password" id="ePass" name="password" class="form-control" required minlength="6" placeholder="Min. 6 characters">
              <button type="button" class="toggle-pass" data-target="ePass">Show</button>
            </div>
          </div>
          <div class="form-group">
            <label for="ePass2">Confirm Password *</label>
            <div class="password-wrap">
              <input type="password" id="ePass2" name="confirm_password" class="form-control" required minlength="6" placeholder="Repeat password">
              <button type="button" class="toggle-pass" data-target="ePass2">Show</button>
            </div>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block">Create Employer Account</button>
      </form>

      <p class="muted-note" style="text-align:center; margin-top:18px;">
        Already have an account? <a href="<?= e(base_url('login.php?role=employer')) ?>"><strong>Employer Login</strong></a>
        &nbsp;&bull;&nbsp;
        Looking for work? <a href="<?= e(base_url('register-worker.php')) ?>"><strong>Worker Sign Up</strong></a>
      </p>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
