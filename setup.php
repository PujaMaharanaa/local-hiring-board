<?php
define('SETUP_PAGE_MODE', true);
require_once __DIR__ . '/config.php';

$messages = [];
$errors = [];
$permissionHelpNeeded = false;

// Handle POST setup actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $includeDemo = isset($_POST['include_demo']) && $_POST['include_demo'] === '1';

        if ($action === 'save_db_config') {
            $newHost = trim($_POST['db_host'] ?? 'localhost');
            $newUser = trim($_POST['db_user'] ?? 'root');
            $newPass = $_POST['db_pass'] ?? '';
            $newName = trim($_POST['db_name'] ?? 'local_hiring_board');
            $newPort = (int)($_POST['db_port'] ?? 3306);
            if ($newPort <= 0) {
                $newPort = 3306;
            }

            if ($newHost === '' || $newUser === '' || $newName === '') {
                $errors[] = 'Host, Username, and Database Name are required.';
            } else {
                try {
                    $testConn = new mysqli($newHost, $newUser, $newPass, '', $newPort);
                    $testConn->set_charset('utf8mb4');
                    $testConn->close();

                    $configPath = __DIR__ . '/config.php';
                    $cfgContent = file_get_contents($configPath);
                    if ($cfgContent === false) {
                        $errors[] = 'Could not read config.php for updating.';
                    } else {
                        $replacements = [
                            "/define\('DB_HOST',\s*[^)]*\);/" => "define('DB_HOST', " . var_export($newHost, true) . ");",
                            "/define\('DB_USER',\s*[^)]*\);/" => "define('DB_USER', " . var_export($newUser, true) . ");",
                            "/define\('DB_PASS',\s*[^)]*\);/" => "define('DB_PASS', " . var_export($newPass, true) . ");",
                            "/define\('DB_NAME',\s*[^)]*\);/" => "define('DB_NAME', " . var_export($newName, true) . ");",
                            "/define\('DB_PORT',\s*[^)]*\);/" => "define('DB_PORT', " . $newPort . ");",
                        ];
                        foreach ($replacements as $pattern => $rep) {
                            $cfgContent = preg_replace($pattern, $rep, $cfgContent, 1);
                        }
                        if (file_put_contents($configPath, $cfgContent) !== false) {
                            set_flash('success', 'MySQL connection verified and saved to config.php!');
                            redirect('setup.php');
                        } else {
                            $errors[] = 'Connection succeeded, but PHP could not write to config.php. Please update config.php manually.';
                        }
                    }
                } catch (mysqli_sql_exception $e) {
                    $errors[] = 'Connection test failed (' . $e->getCode() . '): ' . $e->getMessage();
                }
            }
        } elseif ($db_state === 'server_error' || !$server_conn) {
            $errors[] = 'Cannot run setup because MySQL server is not reachable. Please start MySQL in XAMPP Control Panel or update your MySQL credentials below.';
        } elseif ($action === 'initialize') {
            try {
                // Attempt to create the database if missing
                if ($db_state === 'db_missing') {
                    $dbEscaped = str_replace('`', '``', DB_NAME);
                    $server_conn->query(
                        "CREATE DATABASE IF NOT EXISTS `{$dbEscaped}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
                    );
                    $server_conn->select_db(DB_NAME);
                    $conn = $server_conn;
                    $db_state = 'connected';
                    $messages[] = 'Database "' . DB_NAME . '" created successfully.';
                }

                if ($db_state === 'connected' && $conn) {
                    $createdTables = ensure_schema_initialized($conn, DB_NAME);
                    if (!empty($createdTables)) {
                        $messages[] = 'Created missing tables: ' . implode(', ', $createdTables) . '.';
                    } else {
                        $messages[] = 'All required tables already exist and are verified.';
                    }

                    if ($includeDemo) {
                        $seeded = seed_sample_data($conn);
                        if ($seeded) {
                            $messages[] = 'Sample jobs, employers, and workers were loaded for instant testing.';
                        } else {
                            $messages[] = 'Existing job records detected; sample data was skipped to protect your data.';
                        }
                    }
                }
            } catch (mysqli_sql_exception $e) {
                $code = $e->getCode();
                if ($code === 1044 || $code === 1045 || stripos($e->getMessage(), 'denied') !== false) {
                    $permissionHelpNeeded = true;
                    $errors[] = 'Your MySQL user ("' . DB_USER . '") does not have permission to create a new database automatically.';
                } else {
                    $errors[] = 'Setup error (' . $code . '): ' . $e->getMessage();
                }
            }
        } elseif ($action === 'seed_demo') {
            if ($db_state === 'connected' && $conn) {
                try {
                    ensure_schema_initialized($conn, DB_NAME);
                    if (seed_sample_data($conn)) {
                        $messages[] = 'Sample jobs and demo accounts loaded successfully!';
                    } else {
                        $messages[] = 'Sample data is already present (jobs table is not empty).';
                    }
                } catch (mysqli_sql_exception $e) {
                    $errors[] = 'Could not load sample data: ' . $e->getMessage();
                }
            } else {
                $errors[] = 'Please create and connect the database first.';
            }
        }
    }
}

// Inspect current table status if connected
$tableStats = [];
$missingTables = get_required_tables();
$jobsCount = 0;

if ($db_state === 'connected' && $conn) {
    $missingTables = get_missing_tables($conn, DB_NAME);
    foreach (get_required_tables() as $tbl) {
        if (!in_array($tbl, $missingTables, true)) {
            $res = $conn->query("SELECT COUNT(*) AS cnt FROM `{$tbl}`");
            $row = $res ? $res->fetch_assoc() : ['cnt' => 0];
            $cnt = (int)($row['cnt'] ?? 0);
            $tableStats[$tbl] = ['exists' => true, 'count' => $cnt];
            if ($tbl === 'jobs') {
                $jobsCount = $cnt;
            }
        } else {
            $tableStats[$tbl] = ['exists' => false, 'count' => 0];
        }
    }
}

$isFullyReady = ($db_state === 'connected' && empty($missingTables));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Automatic Setup - LocalHire Board</title>
  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body class="setup-body">
  <div class="setup-shell">
    <div class="setup-header">
      <div>
        <span class="setup-badge">XAMPP &amp; MySQL Installer</span>
        <h1>LocalHire Board &mdash; Guided Setup</h1>
        <p>Automatically initialize <code><?= e(DB_NAME) ?></code>, create all tables &amp; relationships, and get ready in seconds.</p>
      </div>
      <a href="<?= e(base_url('index.php')) ?>" class="btn btn-outline-light">Go to Website &rarr;</a>
    </div>

    <div class="setup-content">
      <?php $setupFlash = get_flash(); ?>
      <?php if ($setupFlash): ?>
        <div class="alert alert-<?= e($setupFlash['type']) ?>"><?= e($setupFlash['message']) ?></div>
      <?php endif; ?>

      <?php foreach ($messages as $msg): ?>
        <div class="alert alert-success"><?= e($msg) ?></div>
      <?php endforeach; ?>

      <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= e($err) ?></div>
      <?php endforeach; ?>

      <!-- Step 1: System & Connection Diagnostics -->
      <div class="setup-card">
        <h2>1. Environment &amp; Connection Status</h2>
        <div class="status-grid">
          <div class="status-item <?= version_compare(PHP_VERSION, '7.4.0', '>=') ? 'ok' : 'fail' ?>">
            <strong>PHP Version</strong>
            <span><?= e(PHP_VERSION) ?> (Supported)</span>
          </div>
          <div class="status-item <?= $db_state !== 'server_error' ? 'ok' : 'fail' ?>">
            <strong>MySQL Server</strong>
            <span>
              <?php if ($db_state !== 'server_error'): ?>
                Connected to <?= e(DB_HOST) ?>:<?= e((string)DB_PORT) ?> (User: <?= e(DB_USER) ?>)
              <?php else: ?>
                Not reachable &mdash; Start MySQL in XAMPP
              <?php endif; ?>
            </span>
          </div>
          <div class="status-item <?= $db_state === 'connected' ? 'ok' : 'warn' ?>">
            <strong>Database: <code><?= e(DB_NAME) ?></code></strong>
            <span>
              <?php if ($db_state === 'connected'): ?>
                Found &amp; Connected
              <?php elseif ($db_state === 'db_missing'): ?>
                Not created yet
              <?php else: ?>
                Waiting for MySQL server
              <?php endif; ?>
            </span>
          </div>
          <div class="status-item <?= $isFullyReady ? 'ok' : 'warn' ?>">
            <strong>Database Tables</strong>
            <span>
              <?= $isFullyReady ? 'All 7 tables ready' : count($missingTables) . ' table(s) need initialization' ?>
            </span>
          </div>
        </div>

        <?php if ($db_state === 'server_error'): ?>
          <div class="alert alert-warning" style="margin-top:16px;">
            <div>
              <strong>How to fix MySQL connection:</strong><br>
              1. Open <strong>XAMPP Control Panel</strong> and make sure <strong>Apache</strong> and <strong>MySQL</strong> are started.<br>
              2. If your MySQL <code>root</code> user has a password (or uses a custom port), enter it below to test and save automatically into <code>config.php</code>:
            </div>
          </div>
          <form method="post" style="background:#fff; border:1px solid var(--border); border-radius:10px; padding:16px; margin-top:12px;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_db_config">
            <div class="form-grid">
              <div class="form-group">
                <label for="cfgHost">MySQL Host</label>
                <input type="text" id="cfgHost" name="db_host" class="form-control" value="<?= e(DB_HOST) ?>" required>
              </div>
              <div class="form-group">
                <label for="cfgPort">MySQL Port</label>
                <input type="number" id="cfgPort" name="db_port" class="form-control" value="<?= (int)DB_PORT ?>" required>
              </div>
              <div class="form-group">
                <label for="cfgUser">MySQL Username</label>
                <input type="text" id="cfgUser" name="db_user" class="form-control" value="<?= e(DB_USER) ?>" required>
              </div>
              <div class="form-group">
                <label for="cfgPass">MySQL Password</label>
                <input type="password" id="cfgPass" name="db_pass" class="form-control" placeholder="Leave empty for default XAMPP">
              </div>
              <div class="form-group full">
                <label for="cfgName">Database Name</label>
                <input type="text" id="cfgName" name="db_name" class="form-control" value="<?= e(DB_NAME) ?>" required>
              </div>
            </div>
            <button type="submit" class="btn btn-navy">Test Connection &amp; Save to config.php</button>
          </form>
        <?php endif; ?>
      </div>

      <!-- Step 2: One-Click Database & Table Initialization -->
      <div class="setup-card">
        <h2>2. Initialize Database &amp; Tables</h2>
        <?php if ($isFullyReady): ?>
          <div class="alert alert-success">
            <strong>Everything is set up!</strong> Database <code><?= e(DB_NAME) ?></code> and all 7 relational tables are installed and working.
          </div>
        <?php else: ?>
          <p>Click the button below to automatically create the database (if MySQL permissions allow) and initialize all tables, primary keys, foreign keys, default categories, and the admin account.</p>
        <?php endif; ?>

        <?php if ($db_state !== 'server_error'): ?>
          <form method="post" class="setup-actions">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="initialize">
            <?php if (!$isFullyReady || $jobsCount === 0): ?>
              <label class="checkbox-row">
                <input type="checkbox" name="include_demo" value="1" checked>
                <span>Also load sample jobs, demo worker, and demo employer accounts (recommended for beginners)</span>
              </label>
            <?php endif; ?>
            <div class="btn-row">
              <button type="submit" class="btn btn-primary">
                <?= $isFullyReady ? 'Re-Verify Tables &amp; Defaults' : 'Run Automatic Setup Now' ?>
              </button>
              <?php if ($isFullyReady && $jobsCount === 0): ?>
                <button type="submit" name="action" value="seed_demo" class="btn btn-secondary">
                  Load Sample Jobs &amp; Demo Accounts
                </button>
              <?php endif; ?>
            </div>
          </form>
        <?php endif; ?>

        <?php if ($permissionHelpNeeded || $db_state === 'db_missing'): ?>
          <div class="manual-fallback">
            <h3>Need Manual Database Creation Help? (If MySQL restricts <code>CREATE DATABASE</code>)</h3>
            <p>If your MySQL account does not allow creating databases from PHP, follow these 3 quick steps:</p>
            <ol>
              <li>Open <a href="http://localhost/phpmyadmin" target="_blank" rel="noopener">phpMyAdmin (http://localhost/phpmyadmin)</a>.</li>
              <li>Click <strong>New</strong> on the left sidebar, type <code><?= e(DB_NAME) ?></code>, and click <strong>Create</strong> (or run the SQL below in the <strong>SQL</strong> tab).</li>
              <li>Return here and click <strong>Run Automatic Setup Now</strong> &mdash; PHP will automatically create all tables inside <code><?= e(DB_NAME) ?></code>.</li>
            </ol>
            <pre class="sql-box">CREATE DATABASE IF NOT EXISTS `<?= e(DB_NAME) ?>` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;</pre>
            <p class="muted-note">A complete standalone SQL backup file is also saved at <code>database/local_hiring_board.sql</code>.</p>
          </div>
        <?php endif; ?>
      </div>

      <!-- Step 3: Table Overview -->
      <?php if ($db_state === 'connected'): ?>
      <div class="setup-card">
        <h2>3. Database Tables &amp; Row Counts</h2>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Table Name</th>
                <th>Purpose</th>
                <th>Status</th>
                <th>Records</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $purposes = [
                  'categories'   => 'Job trade categories (Electrician, Plumber, Driver, etc.)',
                  'workers'      => 'Registered skilled workers & profiles',
                  'employers'    => 'Registered local businesses & employers',
                  'admins'       => 'Platform administrator accounts',
                  'jobs'         => 'Posted local jobs & gig listings (FK -> employers, categories)',
                  'applications' => 'Worker job applications & status (FK -> jobs, workers)',
                  'messages'     => 'Direct employer-worker messages (FK -> employers, workers, jobs)',
              ];
              foreach (get_required_tables() as $tbl):
                  $info = $tableStats[$tbl] ?? ['exists' => false, 'count' => 0];
              ?>
              <tr>
                <td><code><?= e($tbl) ?></code></td>
                <td><?= e($purposes[$tbl] ?? '') ?></td>
                <td>
                  <?php if ($info['exists']): ?>
                    <span class="badge badge-success">Ready</span>
                  <?php else: ?>
                    <span class="badge badge-warning">Missing</span>
                  <?php endif; ?>
                </td>
                <td><?= (int)$info['count'] ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>

      <!-- Step 4: Demo Accounts & Next Links -->
      <div class="setup-card">
        <h2>4. Ready-to-Use Accounts &amp; Quick Links</h2>
        <div class="credentials-grid">
          <div class="cred-box">
            <h4>Admin Account</h4>
            <p><strong>Email:</strong> <code>admin@localhire.com</code></p>
            <p><strong>Password:</strong> <code>Admin@123</code></p>
            <a href="<?= e(base_url('admin/login.php')) ?>" class="btn btn-sm btn-navy">Admin Login</a>
          </div>
          <div class="cred-box">
            <h4>Demo Employer</h4>
            <p><strong>Email:</strong> <code>employer@localhire.com</code></p>
            <p><strong>Password:</strong> <code>Demo@123</code></p>
            <a href="<?= e(base_url('login.php?role=employer')) ?>" class="btn btn-sm btn-primary">Employer Login</a>
          </div>
          <div class="cred-box">
            <h4>Demo Worker</h4>
            <p><strong>Email:</strong> <code>worker@localhire.com</code></p>
            <p><strong>Password:</strong> <code>Demo@123</code></p>
            <a href="<?= e(base_url('login.php?role=worker')) ?>" class="btn btn-sm btn-secondary">Worker Login</a>
          </div>
        </div>
        <div class="btn-row" style="margin-top:20px;">
          <a href="<?= e(base_url('index.php')) ?>" class="btn btn-primary">Open Homepage</a>
          <a href="<?= e(base_url('jobs.php')) ?>" class="btn btn-navy">Browse Jobs</a>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
