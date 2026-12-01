<?php
/**
 * login.php
 * ----------
 * Authenticates a user with email + password using password_verify().
 * On success, creates a session and redirects to the role dashboard.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/logger.php';

// If already logged in, redirect
if (is_logged_in()) {
    $role = current_role();
    redirect_to($role . '/dashboard.php');
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = clean($_POST['email']    ?? '');
    $password =        $_POST['password'] ?? '';

    if (!$email || !$password) {
        $errors[] = 'Please enter both email and password.';
    } elseif (!valid_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    } else {
        try {
            $stmt = db()->prepare('SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password'])) {
                $errors[] = 'Invalid email or password.';
            } else {
                // Regenerate session id to prevent fixation
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['role']    = $user['role'];
                $_SESSION['name']    = $user['name'];

                logActivity((int) $user['id'], 'LOGIN', 'User logged in successfully');

                set_flash('success', 'Welcome back, ' . $user['name'] . '!');

                redirect_to($user['role'] . '/dashboard.php');
            }
        } catch (Throwable $e) {
            error_log('[LOGIN ERROR] ' . $e->getMessage());
            $errors[] = 'A problem occurred while logging in. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Hospital Appointment System</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(base_url() . 'assets/css/style.css') ?>">
</head>
<body>
<div class="auth-wrap">
    <aside class="auth-aside">
        <div class="brand">
            <span class="brand-mark">+</span>
            <span>Hospital Appointment System</span>
        </div>
        <div>
            <h2>Manage appointments, securely.</h2>
            <p class="lead">A complete system for administrators, doctors and patients to coordinate hospital appointments with role-based access, activity logs and database backup/restore.</p>
            <div class="demo-box">
                <h4>Demo accounts</h4>
                <p><strong>Admin:</strong> <code>admin@hospital.com</code> / <code>Admin@123</code></p>
                <p><strong>Doctor:</strong> <code>doctor@hospital.com</code> / <code>Doctor@123</code></p>
                <p><strong>Patient:</strong> <code>patient@hospital.com</code> / <code>Patient@123</code></p>
            </div>
        </div>
        <small>&copy; <?= date('Y') ?> HAMS - For academic use only.</small>
    </aside>

    <main class="auth-main">
        <div class="auth-card">
            <h1>Welcome back</h1>
            <p class="subtle">Please login to your account to continue.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul style="margin: 0; padding-left: 18px;">
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php
            $flash = get_flash();
            if ($flash): ?>
                <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>">
                    <?= htmlspecialchars($flash['message']) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" data-validate novalidate>
                <div class="form-group">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" required
                           value="<?= htmlspecialchars($email) ?>"
                           placeholder="you@example.com" data-email>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-wrap">
                        <input type="password" id="password" name="password" required
                               placeholder="Your password">
                        <button type="button" class="pw-toggle" data-pw-toggle="password">Show</button>
                    </div>
                </div>
                <button type="submit" class="btn btn-block">Sign in</button>
            </form>

            <p class="mt-2 small text-center">
                Don't have an account?
                <a href="<?= htmlspecialchars(base_url() . 'register.php') ?>">Register as patient</a>
            </p>
        </div>
    </main>
</div>

<script src="<?= htmlspecialchars(base_url() . 'assets/js/script.js') ?>"></script>
</body>
</html>
