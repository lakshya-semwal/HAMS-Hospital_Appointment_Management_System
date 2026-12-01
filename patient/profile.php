<?php
/**
 * patient/profile.php
 * ------------------
 * Patient: view and edit their own profile (name, phone, address, DOB,
 * gender, password).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('patient');
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/logger.php';

$userId    = current_user_id();
$patientId = patient_id_for($userId);

if (!$patientId) {
    set_flash('error', 'Patient profile not found.');
    redirect_to('logout.php');
}

// Load current data
$stmt = db()->prepare(
    'SELECT u.name, u.email, u.phone, p.date_of_birth, p.gender, p.address
     FROM users u JOIN patients p ON p.user_id = u.id
     WHERE u.id = ?'
);
$stmt->execute([$userId]);
$current = $stmt->fetch();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = clean($_POST['name'] ?? '');
    $phone    = clean($_POST['phone'] ?? '');
    $dob      = clean($_POST['date_of_birth'] ?? '');
    $gender   = clean($_POST['gender'] ?? '');
    $address  = clean($_POST['address'] ?? '');
    $new_pw   = $_POST['new_password'] ?? '';

    if ($name === '')   $errors['name']    = 'Name is required.';
    if ($phone !== '' && !valid_phone($phone)) $errors['phone'] = 'Phone must be 10-15 digits.';
    if ($dob !== '' && !valid_date($dob)) $errors['dob'] = 'Invalid date.';
    if ($gender !== '' && !in_array($gender, ['male','female','other'], true)) {
        $errors['gender'] = 'Invalid gender.';
    }
    if ($new_pw !== '' && strlen($new_pw) < 8) $errors['password'] = 'Password must be at least 8 chars.';

    if (empty($errors)) {
        try {
            db()->beginTransaction();
            if ($new_pw !== '') {
                $hash = password_hash($new_pw, PASSWORD_DEFAULT);
                $stmt = db()->prepare(
                    'UPDATE users SET name=?, phone=?, password=? WHERE id=?'
                );
                $stmt->execute([$name, $phone ?: null, $hash, $userId]);
            } else {
                $stmt = db()->prepare(
                    'UPDATE users SET name=?, phone=? WHERE id=?'
                );
                $stmt->execute([$name, $phone ?: null, $userId]);
            }

            $stmt = db()->prepare(
                'UPDATE patients SET date_of_birth=?, gender=?, address=? WHERE id=?'
            );
            $stmt->execute([
                $dob ?: null,
                $gender ?: null,
                $address,
                $patientId,
            ]);

            db()->commit();
            logActivity($userId, 'UPDATE_PROFILE', 'Patient updated profile');
            set_flash('success', 'Profile updated successfully.');
            redirect_to('patient/profile.php');
        } catch (Throwable $e) {
            if (db()->inTransaction()) db()->rollBack();
            error_log('[PATIENT PROFILE] ' . $e->getMessage());
            $errors['general'] = 'Could not update profile.';
        }
    }
    // Refill values for the form
    $current = ['name' => $name, 'email' => $current['email'],
                 'phone' => $phone, 'date_of_birth' => $dob,
                 'gender' => $gender, 'address' => $address];
}

$page_title = 'My Profile';
$active = 'profile';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= htmlspecialchars($errors['general']) ?></div>
<?php endif; ?>

<div class="card" style="max-width: 720px;">
    <div class="card-title">Profile details</div>
    <form method="POST" action="" data-validate novalidate>
        <div class="form-row">
            <div class="form-group">
                <label for="name">Full name *</label>
                <input type="text" id="name" name="name" required value="<?= htmlspecialchars($current['name']) ?>">
                <?php if (!empty($errors['name'])): ?><div class="error"><?= htmlspecialchars($errors['name']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="email">Email (read only)</label>
                <input type="email" id="email" value="<?= htmlspecialchars($current['email']) ?>" disabled>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="phone" data-phone value="<?= htmlspecialchars($current['phone'] ?? '') ?>">
                <?php if (!empty($errors['phone'])): ?><div class="error"><?= htmlspecialchars($errors['phone']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="date_of_birth">Date of birth</label>
                <input type="date" id="date_of_birth" name="date_of_birth" value="<?= htmlspecialchars($current['date_of_birth'] ?? '') ?>">
                <?php if (!empty($errors['dob'])): ?><div class="error"><?= htmlspecialchars($errors['dob']) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="gender">Gender</label>
                <select id="gender" name="gender">
                    <option value="">-- Select --</option>
                    <option value="male"   <?= ($current['gender'] ?? '') === 'male'   ? 'selected' : '' ?>>Male</option>
                    <option value="female" <?= ($current['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                    <option value="other"  <?= ($current['gender'] ?? '') === 'other'  ? 'selected' : '' ?>>Other</option>
                </select>
            </div>
            <div class="form-group">
                <label for="new_password">New password</label>
                <div class="password-wrap">
                    <input type="password" id="new_password" name="new_password" placeholder="Leave blank to keep current">
                    <button type="button" class="pw-toggle" data-pw-toggle="new_password">Show</button>
                </div>
                <?php if (!empty($errors['password'])): ?><div class="error"><?= htmlspecialchars($errors['password']) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="address">Address</label>
            <textarea id="address" name="address"><?= htmlspecialchars($current['address'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn">Save changes</button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
