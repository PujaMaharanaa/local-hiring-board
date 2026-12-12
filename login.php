<?php
require_once __DIR__ . '/config.php';

if (current_user_role()) {
    redirect(dashboard_path_for_role(current_user_role()));
}

$selectedRole = $_GET['role'] ?? 'worker';
if (!in_array($selectedRole, ['worker', 'employer', 'admin'], true)) {
    $selectedRole = 'worker';
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Invalid request token. Please refresh and try again.';
    } else {
        $selectedRole = $_POST['role'] ?? 'worker';
        if (!in_array($selectedRole, ['worker', 'employer', 'admin'], true)) {
            $selectedRole = 'worker';
        }
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $errors[] = 'Please enter both email and password.';
        } else {
            if ($selectedRole === 'worker') {
                $stmt = $conn->prepare("SELECT id, name, email, password, status FROM `workers` WHERE email = ? LIMIT 1");
                $stmt->bind_param('s', $email);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$user || !password_verify($password, $user['password'])) {
                    $errors[] = 'Invalid worker email or password.';
                } elseif ($user['status'] !== 'active') {
                    $errors[] = 'Your worker account is currently suspended. Contact administrator.';
                } else {
                    login_user('worker', (int)$user['id'], $user['name'], $user['email']);
                    set_flash('success', 'Welcome back, ' . $user['name'] . '!');
                    redirect('worker/dashboard.php');
                }
            } elseif ($selectedRole === 'employer') {
                $stmt = $conn->prepare("SELECT id, business_name, email, password, status FROM `employers` WHERE email = ? LIMIT 1");
                $stmt->bind_param('s', $email);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$user || !password_verify($password, $user['password'])) {
                    $errors[] = 'Invalid employer email or password.';
                } elseif ($user['status'] !== 'active') {
                    $errors[] = 'Your employer account is currently suspended. Contact administrator.';
                } else {
                    login_user('employer', (int)$user['id'], $user['business_name'], $user['email']);
                    set_flash('success', 'Welcome back, ' . $user['business_name'] . '!');
                    redirect('employer/dashboard.php');
                }
            } else {
                $stmt = $conn->prepare("SELECT id, name, email, password FROM `admins` WHERE email = ? LIMIT 1");
                $stmt->bind_param('s', $email);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$user || !password_verify($password, $user['password'])) {
                    $errors[] = 'Invalid admin email or password.';
                } else {
                    login_user('admin', (int)$user['id'], $user['name'], $user['email']);
                    set_flash('success', 'Signed in to Admin Dashboard.');
                    redirect('admin/dashboard.php');
                }
            }
        }
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
  <div class="auth-card narrow">
    <div class="auth-head">
      <h1>Sign In to LocalHire</h1>
      <p>Choose your account type below and enter your credentials.</p>
    </div>
    <div class="auth-body">
      <div class="role-tabs">
        <button type="button" class="role-tab <?= $selectedRole === 'worker' ? 'active' : '' ?>" data-role="worker">Worker</button>
        <button type="button" class="role-tab <?= $selectedRole === 'employer' ? 'active' : '' ?>" data-role="employer">Employer</button>
        <button type="button" class="role-tab <?= $selectedRole === 'admin' ? 'active' : '' ?>" data-role="admin">Admin</button>
      </div>

      <p id="loginRoleHint" class="muted-note" style="margin-top:-8px; margin-bottom:16px;">
        <?php
        if ($selectedRole === 'employer') {
            echo 'Sign in as a local employer to post jobs, review applicants, and hire workers.';
        } elseif ($selectedRole === 'admin') {
            echo 'Sign in as platform administrator to manage workers, employers, and job listings.';
        } else {
            echo 'Sign in as a skilled worker to search jobs, apply, and track application status.';
        }
        ?>
      </p>

      <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= e($err) ?></div>
      <?php endforeach; ?>

      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="role" id="loginRoleInput" value="<?= e($selectedRole) ?>">

        <div class="form-group">
          <label for="loginEmail">Email Address</label>
          <input type="email" id="loginEmail" name="email" class="form-control" value="<?= e($email) ?>" required placeholder="you@example.com">
        </div>

        <div class="form-group">
          <label for="loginPass">Password</label>
          <div class="password-wrap">
            <input type="password" id="loginPass" name="password" class="form-control" required placeholder="Enter your password">
            <button type="button" class="toggle-pass" data-target="loginPass">Show</button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block">Sign In</button>
      </form>

      <div style="margin-top:20px; padding-top:16px; border-top:1px solid var(--border); font-size:13px; color:var(--text-muted); text-align:center;">
        Don&apos;t have an account?<br>
        <a href="<?= e(base_url('register-worker.php')) ?>"><strong>Register as Worker</strong></a>
        &nbsp;&bull;&nbsp;
        <a href="<?= e(base_url('register-employer.php')) ?>"><strong>Register as Employer</strong></a>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
