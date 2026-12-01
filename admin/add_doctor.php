<?php
/**
 * admin/add_doctor.php
 * --------------------
 * Admin form to add a new doctor (creates users + doctors rows).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/logger.php';

$errors = [];
$old = [
    'name' => '', 'email' => '', 'phone' => '',
    'specialization' => '', 'qualification' => '',
    'experience' => '', 'consultation_fee' => '',
    'availability' => '',
];
$password = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($old) as $k) {
        $old[$k] = clean($_POST[$k] ?? '');
    }
    $password = $_POST['password'] ?? '';

    if ($old['name'] === '')            $errors['name'] = 'Name is required.';
    if ($old['email'] === '')           $errors['email'] = 'Email is required.';
    elseif (!valid_email($old['email'])) $errors['email'] = 'Invalid email format.';
    else {
        $chk = db()->prepare('SELECT id FROM users WHERE email = ?');
        $chk->execute([$old['email']]);
        if ($chk->fetch()) $errors['email'] = 'Email already in use.';
    }
    if ($old['phone'] !== '' && !valid_phone($old['phone'])) $errors['phone'] = 'Phone must be 10-15 digits.';
    if ($old['specialization'] === '')  $errors['specialization'] = 'Specialization is required.';
    if (strlen($password) < 8)          $errors['password'] = 'Password must be at least 8 characters.';
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors['password'] = 'Password must contain letters and numbers.';
    }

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
                'doctor',
            ]);
            $userId = (int) db()->lastInsertId();

            $stmt = db()->prepare(
                'INSERT INTO doctors
                 (user_id, specialization, qualification, experience, consultation_fee, availability)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId,
                $old['specialization'],
                $old['qualification'] ?: null,
                (int) ($old['experience'] ?: 0),
                (float) ($old['consultation_fee'] ?: 0),
                $old['availability'] ?: null,
            ]);

            db()->commit();
            logActivity(current_user_id(), 'CREATE_DOCTOR', 'Admin created doctor: ' . $old['email']);
            set_flash('success', 'Doctor added successfully.');
            redirect_to('admin/doctors.php');
        } catch (Throwable $e) {
            if (db()->inTransaction()) db()->rollBack();
            error_log('[ADD DOCTOR] ' . $e->getMessage());
            $errors['general'] = 'Could not create doctor. Please try again.';
        }
    }
}

$page_title = 'Add Doctor';
$active = 'doctors';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <h2 style="font-size:18px;">Add a new doctor</h2>
    <a href="<?= htmlspecialchars(base_url() . 'admin/doctors.php') ?>" class="btn btn-sm btn-secondary">&larr; Back to doctors</a>
</div>

<?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= htmlspecialchars($errors['general']) ?></div>
<?php endif; ?>

<div class="card" style="max-width: 720px;">
    <form method="POST" action="" data-validate novalidate>
        <div class="form-row">
            <div class="form-group">
                <label for="name">Full name *</label>
                <input type="text" id="name" name="name" required value="<?= htmlspecialchars($old['name']) ?>">
                <?php if (!empty($errors['name'])): ?><div class="error"><?= htmlspecialchars($errors['name']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" required data-email value="<?= htmlspecialchars($old['email']) ?>">
                <?php if (!empty($errors['email'])): ?><div class="error"><?= htmlspecialchars($errors['email']) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="phone" data-phone value="<?= htmlspecialchars($old['phone']) ?>">
            </div>
            <div class="form-group">
                <label for="password">Password *</label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" required data-pw-strength
                           value="<?= htmlspecialchars($password) ?>">
                    <button type="button" class="pw-toggle" data-pw-toggle="password">Show</button>
                </div>
                <?php if (!empty($errors['password'])): ?><div class="error"><?= htmlspecialchars($errors['password']) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="specialization">Specialization *</label>
                <input type="text" id="specialization" name="specialization" required value="<?= htmlspecialchars($old['specialization']) ?>">
                <?php if (!empty($errors['specialization'])): ?><div class="error"><?= htmlspecialchars($errors['specialization']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="qualification">Qualification</label>
                <input type="text" id="qualification" name="qualification" value="<?= htmlspecialchars($old['qualification']) ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="experience">Experience (years)</label>
                <input type="number" min="0" id="experience" name="experience" value="<?= htmlspecialchars($old['experience']) ?>">
            </div>
            <div class="form-group">
                <label for="consultation_fee">Consultation fee</label>
                <input type="number" min="0" step="0.01" id="consultation_fee" name="consultation_fee" value="<?= htmlspecialchars($old['consultation_fee']) ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="availability">Availability</label>
            <input type="text" id="availability" name="availability" value="<?= htmlspecialchars($old['availability']) ?>"
                   placeholder="e.g. Mon-Fri 09:00-14:00">
        </div>

        <button type="submit" class="btn">Save doctor</button>
        <a href="<?= htmlspecialchars(base_url() . 'admin/doctors.php') ?>" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
