<?php
/**
 * Session, Authentication, CSRF & Helper Utilities
 */

require_once __DIR__ . '/../config/db.php';

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

start_secure_session();

/**
 * HTML-escape output safely.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect and terminate execution.
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Store a one-time flash message in session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type, // success, error, warning, info
        'message' => $message,
    ];
}

/**
 * Retrieve and clear flash message.
 */
function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Generate or retrieve CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render hidden CSRF input field.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Validate submitted CSRF token.
 */
function verify_csrf(?string $token = null): bool
{
    $submitted = $token ?? ($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !is_string($submitted)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $submitted);
}

/**
 * Check if a user is logged in.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

/**
 * Check if logged-in user is an administrator.
 */
function is_admin(): bool
{
    return is_logged_in() && (($_SESSION['user_role'] ?? '') === 'admin');
}

/**
 * Fetch fresh current user record from database (or null).
 */
function current_user(): ?array
{
    static $cached = false;

    if ($cached !== false) {
        return $cached;
    }

    if (!is_logged_in()) {
        $cached = null;
        return null;
    }

    $stmt = db()->prepare(
        'SELECT id, full_name, email, phone, country, address, role, status, avatar, created_at
         FROM users WHERE id = ? LIMIT 1'
    );
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'active') {
        logout_user();
        $cached = null;
        return null;
    }

    $cached = $user;
    return $user;
}

/**
 * Log in user and regenerate session ID to prevent fixation.
 */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['full_name'];
}

/**
 * Destroy session cleanly.
 */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

/**
 * Protect user pages.
 */
function require_user(): array
{
    $user = current_user();
    if (!$user) {
        $next = $_SERVER['REQUEST_URI'] ?? 'dashboard.php';
        set_flash('warning', 'Please log in to continue.');
        redirect('login.php?next=' . urlencode($next));
    }
    if ($user['role'] === 'admin') {
        redirect('admin-dashboard.php');
    }
    return $user;
}

/**
 * Protect admin pages strictly for administrators.
 */
function require_admin(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Please log in to access the admin dashboard.');
        redirect('login.php');
    }
    if ($user['role'] !== 'admin') {
        set_flash('error', 'Access denied. Administrator privileges are required.');
        redirect('dashboard.php');
    }
    return $user;
}

/**
 * Fetch site settings as associative array.
 */
function get_site_settings(): array
{
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }
    $settings = [];
    try {
        foreach (db()->query('SELECT setting_key, setting_value FROM site_settings') as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable $e) {
        error_log('Settings load failed: ' . $e->getMessage());
    }
    return $settings;
}

/**
 * Format currency in LKR.
 */
function format_lkr(float|int|string $amount): string
{
    return 'LKR ' . number_format((float) $amount, 2);
}
