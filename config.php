<?php
/**
 * ============================================================================
 * Local Blue-Collar & Gig Hiring Board - Database & App Configuration
 * ============================================================================
 * Default XAMPP MySQL configuration is pre-filled below.
 * You can easily update these values if your MySQL setup uses a custom port,
 * username, or password.
 */

if (!defined('APP_NAME')) {
    define('APP_NAME', 'LocalHire Board');
}

// --- Database Settings (Easy to Change) ---
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', 'root');
if (!defined('DB_NAME')) define('DB_NAME', 'local_hiring_board');
if (!defined('DB_PORT')) define('DB_PORT', 3306);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/schema.php';
require_once __DIR__ . '/includes/functions.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = null;
$server_conn = null;
$db_state = 'unknown'; // 'connected', 'db_missing', 'server_error'
$db_error_message = '';

/**
 * Render a friendly beginner-readable error page when DB is not ready.
 */
function render_db_friendly_error(string $title, string $message, string $hint, bool $showSetupBtn = true): void
{
    $setupUrl = htmlspecialchars(base_url('setup.php'), ENT_QUOTES, 'UTF-8');
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    $safeHint = htmlspecialchars($hint, ENT_QUOTES, 'UTF-8');
    http_response_code(503);
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{$safeTitle} - LocalHire Board</title>
  <style>
    body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f9; color: #1e293b; margin: 0; padding: 32px 16px; }
    .card { max-width: 620px; margin: 40px auto; background: #fff; border-radius: 14px; box-shadow: 0 10px 30px rgba(15,36,68,0.1); overflow: hidden; border-top: 6px solid #f97316; }
    .head { background: #0f2444; color: #fff; padding: 24px 28px; }
    .head h1 { margin: 0; font-size: 22px; }
    .body { padding: 28px; line-height: 1.6; }
    .alert { background: #fff7ed; border-left: 4px solid #f97316; padding: 14px 16px; border-radius: 6px; margin-bottom: 18px; color: #9a3412; }
    .hint { background: #f8fafc; border: 1px solid #e2e8f0; padding: 14px 16px; border-radius: 8px; font-size: 14px; color: #334155; }
    .btn { display: inline-block; margin-top: 20px; background: #f97316; color: #fff; text-decoration: none; padding: 12px 22px; border-radius: 8px; font-weight: 600; }
    .btn:hover { background: #ea580c; }
    code { background: #e2e8f0; padding: 2px 6px; border-radius: 4px; font-size: 13px; }
  </style>
</head>
<body>
  <div class="card">
    <div class="head">
      <h1>LocalHire Board &mdash; Database Setup Needed</h1>
    </div>
    <div class="body">
      <div class="alert"><strong>{$safeTitle}:</strong> {$safeMessage}</div>
      <div class="hint">{$safeHint}</div>
HTML;
    if ($showSetupBtn) {
        echo '<a class="btn" href="' . $setupUrl . '">Open Guided Setup (setup.php)</a>';
    }
    echo <<<HTML
    </div>
  </div>
</body>
</html>
HTML;
    exit;
}

try {
    // 1. Connect to MySQL server first (without selecting database)
    $server_conn = new mysqli(DB_HOST, DB_USER, DB_PASS, '', DB_PORT);
    $server_conn->set_charset('utf8mb4');

    // 2. Check if target database exists
    $dbCheckStmt = $server_conn->prepare(
        "SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?"
    );
    $dbNameVar = DB_NAME;
    $dbCheckStmt->bind_param('s', $dbNameVar);
    $dbCheckStmt->execute();
    $dbResult = $dbCheckStmt->get_result();
    $dbExists = ($dbResult && $dbResult->num_rows > 0);
    $dbCheckStmt->close();

    if ($dbExists) {
        $server_conn->select_db(DB_NAME);
        $conn = $server_conn;
        $db_state = 'connected';

        // 3. Automatically create missing tables when database exists
        ensure_schema_initialized($conn, DB_NAME);
    } else {
        $db_state = 'db_missing';
        $db_error_message = "The database '" . DB_NAME . "' does not exist yet on MySQL server (" . DB_HOST . ").";

        if (!defined('SETUP_PAGE_MODE')) {
            render_db_friendly_error(
                'Database Not Created Yet',
                $db_error_message,
                'Click the button below to run the automatic setup page. It will guide you through creating the database and initializing all required tables without writing SQL manually.'
            );
        }
    }
} catch (mysqli_sql_exception $e) {
    $db_state = 'server_error';
    $code = $e->getCode();

    if ($code === 2002 || $code === 2003) {
        $db_error_message = 'Could not reach the MySQL server at ' . DB_HOST . ':' . DB_PORT . '.';
        $hint = 'Open XAMPP Control Panel and make sure both Apache and MySQL are started (green "Running" status), then refresh this page.';
    } elseif ($code === 1045) {
        $db_error_message = 'MySQL access denied for user "' . DB_USER . '".';
        $hint = 'Check DB_USER and DB_PASS in config.php. Default XAMPP settings use user "root" with an empty password "".';
    } else {
        $db_error_message = 'Database connection error (' . $code . '): ' . $e->getMessage();
        $hint = 'Verify your MySQL service in XAMPP and check settings in config.php.';
    }

    if (!defined('SETUP_PAGE_MODE')) {
        render_db_friendly_error('MySQL Connection Issue', $db_error_message, $hint);
    }
}
