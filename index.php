<?php
/**
 * index.php
 * ----------
 * Landing page: redirects logged-in users to their dashboard,
 * guests to the login page.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    $role = current_role();
    redirect_to($role . '/dashboard.php');
}

redirect_to('login.php');
