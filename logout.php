<?php
/**
 * logout.php
 * -----------
 * Logs a LOGOUT activity, destroys the PHP session, and redirects to login.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/logger.php';

if (is_logged_in()) {
    logActivity(current_user_id(), 'LOGOUT', 'User logged out');
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $p['path'],
        $p['domain'] ?? '',
        $p['secure'] ?? false,
        $p['httponly'] ?? true
    );
}

session_destroy();

redirect_to('login.php');
