<?php
/**
 * Shared Helper Functions: URLs, Escaping, Auth, CSRF, Flash Messages
 */

if (!function_exists('base_url')) {
    function base_url(string $path = ''): string
    {
        static $base = null;
        if ($base === null) {
            $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
            $appRoot = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: '');

            if ($docRoot !== '' && $appRoot !== '' && stripos($appRoot, $docRoot) === 0) {
                $rel = substr($appRoot, strlen($docRoot));
                $base = '/' . trim($rel, '/');
                if ($base === '/') {
                    $base = '';
                }
            } else {
                $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
                $base = rtrim($scriptDir, '/');
                foreach (['/worker', '/employer', '/admin'] as $sub) {
                    if (substr($base, -strlen($sub)) === $sub) {
                        $base = substr($base, 0, -strlen($sub));
                        break;
                    }
                }
                if ($base === '/') {
                    $base = '';
                }
            }
        }

        $clean = ltrim($path, '/');
        if ($clean === '') {
            return $base === '' ? '/' : $base . '/';
        }
        return $base . '/' . $clean;
    }
}

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path): void
    {
        header('Location: ' . base_url($path));
        exit;
    }
}

if (!function_exists('set_flash')) {
    function set_flash(string $type, string $message): void
    {
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }
}

if (!function_exists('get_flash')) {
    function get_flash(): ?array
    {
        if (!empty($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('verify_csrf')) {
    function verify_csrf(): bool
    {
        $token = $_POST['csrf_token'] ?? '';
        return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}

if (!function_exists('current_user_role')) {
    function current_user_role(): ?string
    {
        return $_SESSION['user_role'] ?? null;
    }
}

if (!function_exists('current_user_id')) {
    function current_user_id(): ?int
    {
        return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    }
}

if (!function_exists('current_user_name')) {
    function current_user_name(): ?string
    {
        return $_SESSION['user_name'] ?? null;
    }
}

if (!function_exists('login_user')) {
    function login_user(string $role, int $id, string $name, string $email): void
    {
        session_regenerate_id(true);
        $_SESSION['user_role'] = $role;
        $_SESSION['user_id'] = $id;
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
    }
}

if (!function_exists('require_role')) {
    function require_role(string $role): void
    {
        if (current_user_role() !== $role || !current_user_id()) {
            set_flash('warning', 'Please log in as ' . ucfirst($role) . ' to access that page.');
            if ($role === 'admin') {
                redirect('admin/login.php');
            }
            redirect('login.php?role=' . urlencode($role));
        }
    }
}

if (!function_exists('get_all_categories')) {
    function get_all_categories(mysqli $conn): array
    {
        $list = [];
        $res = $conn->query("SELECT id, name, slug, icon, description FROM `categories` ORDER BY name ASC");
        while ($res && $row = $res->fetch_assoc()) {
            $list[] = $row;
        }
        return $list;
    }
}

if (!function_exists('time_ago')) {
    function time_ago(string $datetime): string
    {
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }
        $diff = time() - $ts;
        if ($diff < 60) {
            return 'Just now';
        }
        if ($diff < 3600) {
            $m = (int)floor($diff / 60);
            return $m . ' min' . ($m > 1 ? 's' : '') . ' ago';
        }
        if ($diff < 86400) {
            $h = (int)floor($diff / 3600);
            return $h . ' hour' . ($h > 1 ? 's' : '') . ' ago';
        }
        $d = (int)floor($diff / 86400);
        if ($d < 30) {
            return $d . ' day' . ($d > 1 ? 's' : '') . ' ago';
        }
        return date('M j, Y', $ts);
    }
}

if (!function_exists('dashboard_path_for_role')) {
    function dashboard_path_for_role(?string $role): string
    {
        switch ($role) {
            case 'worker':
                return 'worker/dashboard.php';
            case 'employer':
                return 'employer/dashboard.php';
            case 'admin':
                return 'admin/dashboard.php';
            default:
                return 'login.php';
        }
    }
}
