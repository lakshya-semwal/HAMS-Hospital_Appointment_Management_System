<?php
/**
 * admin/edit_doctor.php
 * --------------------
 * Admin form to edit an existing doctor's profile and credentials.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/logger.php';

$doctorId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = db()->prepare(
    'SELECT d.*, u.name, u.email, u.phone, u.password
     FROM doctors d JOIN users u ON u.id = d.user_id
     WHERE d.id = ?'
);
$stmt->execute([$doctorId]);
$doctor = $stmt->fetch();

if (!$doctor) {
    set_flash('error', 'Doctor not found.');
    redirect_to('admin/doctors.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name               = clean($_POST['name'] ?? '');
    $email              = clean($_POST['email'] ?? '');
    $phone              = clean($_POST['phone'] ?? '');
    $specialization     = clean($_POST['specialization'] ?? '');
    $qualification      = clean($_POST['qualification'] ?? '');
    $experience         = (int) clean($_POST['experience'] ?? '0');
    $consultation_fee   = (float) clean($_POST['consultation_fee'] ?? '0');
    $availability       = clean($_POST['availability'] ?? '');
    $new_password       = $_POST['password'] ?? '';

    if ($name === '')           $errors['name'] = 'Name is required.';
    if ($email === '')          $errors['email'] = 'Email is required.';
    elseif (!valid_email($email)) $errors['email'] = 'Invalid email.';
    else {
        $chk = db()->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $chk->execute([$email, $doctor['user_id']]);
        if ($chk->fetch()) $errors['email'] = 'Email is used by another account.';
    }
    if ($phone !== '' && !valid_phone($phone)) $errors['phone'] = 'Phone must be 10-15 digits.';
    if ($specialization === '') $errors['specialization'] = 'Specialization is required.';
    if ($new_password !== '' && strlen($new_password) < 8) $errors['password'] = 'New password must be at least 8 chars.';

    if (empty($errors)) {
        try {
            db()->beginTransaction();

            if ($new_password !== '') {
                $hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = db()->prepare(
                    'UPDATE users SET name=?, email=?, phone=?, password=? WHERE id=?'
                );
                $stmt->execute([$name, $email, $phone ?: null, $hash, $doctor['user_id']]);
            } else {
                $stmt = db()->prepare(
                    'UPDATE users SET name=?, email=?, phone=? WHERE id=?'
                );
                $stmt->execute([$name, $email, $phone ?: null, $doctor['user_id']]);
            }

            $stmt = db()->prepare(
                'UPDATE doctors
                 SET specialization=?, qualification=?, experience=?, consultation_fee=?, availability=?
                 WHERE id=?'
            );
            $stmt->execute([
                $specialization,
                $qualification ?: null,
                $experience,
                $consultation_fee,
                $availability ?: null,
                $doctorId,
            ]);

            db()->commit();
            logActivity(current_user_id(), 'EDIT_DOCTOR', 'Admin updated doctor #' . $doctorId);
            set_flash('success', 'Doctor updated.');
            redirect_to('admin/doctors.php');
        } catch (Throwable $e) {
            if (db()->inTransaction()) db()->rollBack();
            error_log('[EDIT DOCTOR] ' . $e->getMessage());
            $errors['general'] = 'Could not update doctor.';
        }
    }
} else {
    $name             = $doctor['name'];
    $email            = $doctor['email'];
    $phone            = $doctor['phone'] ?? '';
    $specialization   = $doctor['specialization'];
    $qualification    = $doctor['qualification'] ?? '';
    $experience       = $doctor['experience'];
    $consultation_fee = $doctor['consultation_fee'];
    $availability     = $doctor['availability'] ?? '';
}

$page_title = 'Edit Doctor';
$active = 'doctors';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <h2 style="font-size:18px;">Edit doctor: <?= htmlspecialchars($name) ?></h2>
    <a href="<?= htmlspecialchars(base_url() . 'admin/doctors.php') ?>" class="btn btn-sm btn-secondary">&larr; Back</a>
</div>

<?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= htmlspecialchars($errors['general']) ?></div>
<?php endif; ?>

<div class="card" style="max-width: 720px;">
    <form method="POST" action="" data-validate novalidate>
        <div class="form-row">
            <div class="form-group">
                <label for="name">Full name *</label>
                <input type="text" id="name" name="name" required value="<?= htmlspecialchars($name) ?>">
                <?php if (!empty($errors['name'])): ?><div class="error"><?= htmlspecialchars($errors['name']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" required data-email value="<?= htmlspecialchars($email) ?>">
                <?php if (!empty($errors['email'])): ?><div class="error"><?= htmlspecialchars($errors['email']) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="phone" data-phone value="<?= htmlspecialchars($phone) ?>">
            </div>
            <div class="form-group">
                <label for="password">New password</label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password"
                           placeholder="Leave blank to keep current">
                    <button type="button" class="pw-toggle" data-pw-toggle="password">Show</button>
                </div>
                <?php if (!empty($errors['password'])): ?><div class="error"><?= htmlspecialchars($errors['password']) ?></div><?php endif; ?>
                <div class="hint">Leave blank to keep the existing password.</div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="specialization">Specialization *</label>
                <input type="text" id="specialization" name="specialization" required value="<?= htmlspecialchars($specialization) ?>">
                <?php if (!empty($errors['specialization'])): ?><div class="error"><?= htmlspecialchars($errors['specialization']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="qualification">Qualification</label>
                <input type="text" id="qualification" name="qualification" value="<?= htmlspecialchars($qualification) ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="experience">Experience (years)</label>
                <input type="number" min="0" id="experience" name="experience" value="<?= htmlspecialchars($experience) ?>">
            </div>
            <div class="form-group">
                <label for="consultation_fee">Consultation fee</label>
                <input type="number" min="0" step="0.01" id="consultation_fee" name="consultation_fee" value="<?= htmlspecialchars($consultation_fee) ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="availability">Availability</label>
            <input type="text" id="availability" name="availability" value="<?= htmlspecialchars($availability) ?>">
        </div>

        <button type="submit" class="btn">Save changes</button>
        <a href="<?= htmlspecialchars(base_url() . 'admin/doctors.php') ?>" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
