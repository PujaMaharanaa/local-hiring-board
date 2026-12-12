<?php
require_once __DIR__ . '/../config.php';

if (current_user_role() === 'admin') {
    redirect('admin/dashboard.php');
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Security verification failed. Please refresh and try again.';
    } else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $errors[] = 'Please enter admin email and password.';
        } else {
            $stmt = $conn->prepare("SELECT id, name, email, password FROM `admins` WHERE email = ? LIMIT 1");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $admin = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$admin || !password_verify($password, $admin['password'])) {
                $errors[] = 'Invalid administrator credentials.';
            } else {
                login_user('admin', (int)$admin['id'], $admin['name'], $admin['email']);
                set_flash('success', 'Welcome to the Admin Control Panel.');
                redirect('admin/dashboard.php');
            }
        }
    }
}

$pageTitle = 'Admin Login';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrap">
  <div class="auth-card narrow">
    <div class="auth-head">
      <h1>Administrator Login</h1>
      <p>Sign in to manage workers, employers, jobs, and platform applications.</p>
    </div>
    <div class="auth-body">
      <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= e($err) ?></div>
      <?php endforeach; ?>

      <form method="post">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="admEmail">Admin Email</label>
          <input type="email" id="admEmail" name="email" class="form-control" value="<?= e($email) ?>" required placeholder="admin@localhire.com">
        </div>
        <div class="form-group">
          <label for="admPass">Password</label>
          <div class="password-wrap">
            <input type="password" id="admPass" name="password" class="form-control" required placeholder="Enter admin password">
            <button type="button" class="toggle-pass" data-target="admPass">Show</button>
          </div>
        </div>
        <button type="submit" class="btn btn-navy btn-lg btn-block">Sign In as Admin</button>
      </form>

      <div class="alert alert-info" style="margin-top:18px; margin-bottom:0; font-size:13px;">
        <div>
          Default setup credentials:<br>
          Email: <code>admin@localhire.com</code> &bull; Password: <code>Admin@123</code>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
