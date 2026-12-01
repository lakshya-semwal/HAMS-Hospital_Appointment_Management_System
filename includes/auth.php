<?php
/**
 * includes/auth.php
 * ------------------
 * Session bootstrap + role-based access control helpers.
 *
 *   start_app_session()  - starts a hardened PHP session
 *   require_login()      - redirect to login if no session
 *   require_role($roles) - restrict access by role(s)
 *   current_user()       - returns logged-in user array or null
 *   current_user_id()   - returns current user id or 0
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    // Harden session cookie
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('HAMS_SID');
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/logger.php';

/**
 * Start / continue a session - already handled above, kept for clarity.
 */
function start_app_session(): void
{
    // no-op: session is started at file load time
}

/**
 * Fetch the currently logged-in user record (or null).
 *
 * @return array|null
 */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    try {
        $stmt = db()->prepare('SELECT id, name, email, phone, role FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $u = $stmt->fetch();
        return $u ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

function current_user_id(): int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
}

function current_role(): string
{
    return $_SESSION['role'] ?? 'guest';
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

/**
 * Require an authenticated session. Otherwise redirect to login.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ' . base_url() . 'login.php');
        exit;
    }
}

/**
 * Require one or more specific roles.
 *
 * @param string|string[] $roles
 */
function require_role($roles): void
{
    require_login();

    $roles = (array) $roles;
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        // Log unauthorised attempt
        logActivity(
            current_user_id(),
            'UNAUTHORIZED_ACCESS',
            'Attempted to access a page restricted to: ' . implode(',', $roles)
        );

        http_response_code(403);
        echo '<h2>403 - Access denied</h2>'
           . '<p>You do not have permission to view this page.</p>'
           . '<p><a href="' . htmlspecialchars(base_url() . 'logout.php') . '">Logout</a> '
           . 'or <a href="' . htmlspecialchars(base_url() . 'login.php') . '">login</a> with a different account.</p>';
        exit;
    }
}

/**
 * Compute the base URL of the PROJECT ROOT (works whether the project
 * is at the document root or in a sub-folder like /hospital-appointment-system/,
 * and no matter which sub-folder (admin/, doctor/, patient/...) the current
 * script is running from).
 *
 * @return string  e.g. http://localhost/hospital-appointment-system/
 */
function base_url(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // Absolute filesystem path of the project root
    // (auth.php lives in <project>/includes, so one level up = project root)
    $projectDir = str_replace('\\', '/', dirname(__DIR__));

    // ---- Method 1 (preferred): compare against the web server document root ----
    $docRoot  = str_replace('\\', '/', rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/'));
    $basePath = '';

    if ($docRoot !== '' && str_starts_with($projectDir, $docRoot)) {
        $basePath = rtrim(substr($projectDir, strlen($docRoot)), '/');
    } else {
        // ---- Method 2 (fallback): locate the project folder name inside SCRIPT_NAME ----
        $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        $needle = '/' . basename($projectDir) . '/';
        $pos    = strpos($script, $needle);
        if ($pos !== false) {
            $basePath = rtrim(substr($script, 0, $pos + strlen($needle) - 1), '/');
        }
    }

    $cached = $scheme . '://' . $host . $basePath . '/';
    return $cached;
}

/**
 * Convenience: redirect helper.
 */
function redirect_to(string $path): void
{
    if (preg_match('#^https?://#', $path)) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . base_url() . ltrim($path, '/'));
    }
    exit;
}
