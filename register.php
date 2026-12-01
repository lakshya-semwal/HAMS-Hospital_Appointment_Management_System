<?php
/**
 * register.php
 * -------------
 * Patient self-registration. Validates all fields, hashes password with
 * password_hash(), inserts a users row + patients row in a single transaction.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/logger.php';

// Already logged in -> send to dashboard
if (is_logged_in()) {
    redirect_to(current_role() . '/dashboard.php');
}

$errors = [];
$old = [
    'name' => '', 'email' => '', 'phone' => '',
    'dob'  => '', 'gender' => '', 'address' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($old) as $k) {
        $old[$k] = clean($_POST[$k] ?? '');
    }
    $password         =        $_POST['password']         ?? '';
    $confirm_password =        $_POST['confirm_password'] ?? '';

    // --- Validation ---
    if ($old['name'] === '')       $errors['name'] = 'Full name is required.';
    if ($old['email'] === '')      $errors['email'] = 'Email is required.';
    elseif (!valid_email($old['email'])) $errors['email'] = 'Please enter a valid email.';
    else {
        // unique check
        $chk = db()->prepare('SELECT id FROM users WHERE email = ?');
        $chk->execute([$old['email']]);
        if ($chk->fetch()) $errors['email'] = 'An account with this email already exists.';
    }

    if ($old['phone'] !== '' && !valid_phone($old['phone'])) {
        $errors['phone'] = 'Phone must be 10-15 digits.';
    }
    if ($old['dob'] === '') $errors['dob'] = 'Date of birth is required.';
    elseif (!valid_date($old['dob'])) $errors['dob'] = 'Please enter a valid date.';

    if (!in_array($old['gender'], ['male','female','other'], true)) {
        $errors['gender'] = 'Please select a gender.';
    }
    if ($old['address'] === '') $errors['address'] = 'Address is required.';

    if (strlen($password) < 8) $errors['password'] = 'Password must be at least 8 characters.';
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors['password'] = 'Password must contain both letters and numbers.';
    }
    if ($password !== $confirm_password) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    // --- Insert if no errors ---
    if (empty($errors)) {
        try {
            db()->beginTransaction();

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = db()->prepare(
                'INSERT INTO users (name, email, phone, password, role)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $old['name'],
                $old['email'],
                $old['phone'] ?: null,
                $hash,
                'patient',
            ]);
            $userId = (int) db()->lastInsertId();

            $stmt = db()->prepare(
                'INSERT INTO patients (user_id, date_of_birth, gender, address)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId,
                $old['dob'],
                $old['gender'],
                $old['address'],
            ]);

            db()->commit();

            logActivity($userId, 'REGISTER', 'Patient registered: ' . $old['email']);
            set_flash('success', 'Registration successful. Please login.');
            redirect_to('login.php');
        } catch (Throwable $e) {
            if (db()->inTransaction()) db()->rollBack();
            error_log('[REGISTER ERROR] ' . $e->getMessage());
            $errors['general'] = 'A problem occurred while creating your account. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Hospital Appointment System</title>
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
            <h2>Become a patient.</h2>
            <p class="lead">Register to book appointments with our doctors, view your appointment history, and manage your profile.</p>
            <div class="demo-box">
                <h4>Already have an account?</h4>
                <p>Use the <strong>Sign in</strong> link to continue.</p>
            </div>
        </div>
        <small>&copy; <?= date('Y') ?> HAMS - For academic use only.</small>
    </aside>

    <main class="auth-main">
        <div class="auth-card">
            <h1>Patient registration</h1>
            <p class="subtle">Create your account to start booking appointments.</p>

            <?php if (!empty($errors['general'])): ?>
                <div class="alert alert-error"><?= htmlspecialchars($errors['general']) ?></div>
            <?php endif; ?>

            <form method="POST" action="" data-validate novalidate>
                <div class="form-group">
                    <label for="name">Full name *</label>
                    <input type="text" id="name" name="name" required
                           value="<?= htmlspecialchars($old['name']) ?>">
                    <?php if (!empty($errors['name'])): ?>
                        <div class="error"><?= htmlspecialchars($errors['name']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required data-email
                               value="<?= htmlspecialchars($old['email']) ?>">
                        <?php if (!empty($errors['email'])): ?>
                            <div class="error"><?= htmlspecialchars($errors['email']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="text" id="phone" name="phone" data-phone
                               value="<?= htmlspecialchars($old['phone']) ?>"
                               placeholder="+91XXXXXXXXXX">
                        <?php if (!empty($errors['phone'])): ?>
                            <div class="error"><?= htmlspecialchars($errors['phone']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="dob">Date of birth *</label>
                        <input type="date" id="dob" name="dob" required
                               value="<?= htmlspecialchars($old['dob']) ?>">
                        <?php if (!empty($errors['dob'])): ?>
                            <div class="error"><?= htmlspecialchars($errors['dob']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="gender">Gender *</label>
                        <select id="gender" name="gender" required>
                            <option value="">-- Select --</option>
                            <option value="male"   <?= $old['gender'] === 'male'   ? 'selected' : '' ?>>Male</option>
                            <option value="female" <?= $old['gender'] === 'female' ? 'selected' : '' ?>>Female</option>
                            <option value="other"  <?= $old['gender'] === 'other'  ? 'selected' : '' ?>>Other</option>
                        </select>
                        <?php if (!empty($errors['gender'])): ?>
                            <div class="error"><?= htmlspecialchars($errors['gender']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="address">Address *</label>
                    <textarea id="address" name="address" required><?= htmlspecialchars($old['address']) ?></textarea>
                    <?php if (!empty($errors['address'])): ?>
                        <div class="error"><?= htmlspecialchars($errors['address']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password *</label>
                        <div class="password-wrap">
                            <input type="password" id="password" name="password" required
                                   data-pw-strength data-pw-match-source
                                   placeholder="Min 8 chars, letters + numbers">
                            <button type="button" class="pw-toggle" data-pw-toggle="password">Show</button>
                        </div>
                        <?php if (!empty($errors['password'])): ?>
                            <div class="error"><?= htmlspecialchars($errors['password']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm password *</label>
                        <div class="password-wrap">
                            <input type="password" id="confirm_password" name="confirm_password" required
                                   data-pw-match-target>
                            <button type="button" class="pw-toggle" data-pw-toggle="confirm_password">Show</button>
                        </div>
                        <?php if (!empty($errors['confirm_password'])): ?>
                            <div class="error"><?= htmlspecialchars($errors['confirm_password']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <button type="submit" class="btn btn-block">Create account</button>
            </form>

            <p class="mt-2 small text-center">
                Already registered?
                <a href="<?= htmlspecialchars(base_url() . 'login.php') ?>">Sign in instead</a>
            </p>
        </div>
    </main>
</div>

<script src="<?= htmlspecialchars(base_url() . 'assets/js/script.js') ?>"></script>
</body>
</html>
