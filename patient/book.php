<?php
/**
 * patient/book.php
 * ---------------
 * Patient: book a new appointment with a doctor.
 * - Validates date, time, doctor existence, and prevents duplicate slots.
 * - Stores new appointment as 'Pending'.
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

$doctorId = isset($_GET['doctor_id']) ? (int) $_GET['doctor_id'] : 0;

// Validate doctor
$stmt = db()->prepare(
    'SELECT d.id, u.name, d.specialization, d.qualification, d.experience,
            d.consultation_fee, d.availability
     FROM doctors d JOIN users u ON u.id = d.user_id
     WHERE d.id = ?'
);
$stmt->execute([$doctorId]);
$doctor = $stmt->fetch();

if (!$doctor) {
    set_flash('error', 'Please select a doctor first.');
    redirect_to('patient/doctors.php');
}

$errors = [];
$old = ['date' => '', 'time' => '', 'reason' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctorId = (int) ($_POST['doctor_id'] ?? 0);
    $old['date']   = clean($_POST['appointment_date'] ?? '');
    $old['time']   = clean($_POST['appointment_time'] ?? '');
    $old['reason'] = clean($_POST['reason'] ?? '');

    if ($old['date'] === '') $errors['date'] = 'Please choose a date.';
    elseif (!valid_date($old['date'])) $errors['date'] = 'Invalid date.';
    elseif ($old['date'] < date('Y-m-d')) $errors['date'] = 'Date cannot be in the past.';

    if ($old['time'] === '') $errors['time'] = 'Please choose a time.';
    elseif (!valid_time($old['time'])) $errors['time'] = 'Invalid time format (use HH:MM).';

    if ($old['reason'] === '') $errors['reason'] = 'Please describe the reason for your visit.';

    // Verify doctor still exists
    $chk = db()->prepare('SELECT id FROM doctors WHERE id = ?');
    $chk->execute([$doctorId]);
    if (!$chk->fetch()) $errors['general'] = 'The selected doctor no longer exists.';

    // Prevent duplicate booking for the same doctor/date/time
    if (empty($errors)) {
        $chk = db()->prepare(
            "SELECT id FROM appointments
             WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ?
               AND status IN ('Pending','Approved')"
        );
        $chk->execute([$doctorId, $old['date'], $old['time']]);
        if ($chk->fetch()) {
            $errors['general'] = 'This slot is already booked. Please pick a different date or time.';
        }
    }

    if (empty($errors)) {
        try {
            $stmt = db()->prepare(
                "INSERT INTO appointments
                 (patient_id, doctor_id, appointment_date, appointment_time, reason, status)
                 VALUES (?, ?, ?, ?, ?, 'Pending')"
            );
            $stmt->execute([
                $patientId,
                $doctorId,
                $old['date'],
                $old['time'],
                $old['reason'],
            ]);

            $apptId = (int) db()->lastInsertId();
            logActivity($userId, 'BOOK_APPOINTMENT',
                'Patient booked appointment #' . $apptId . ' with ' . $doctor['name']);

            set_flash('success', 'Appointment booked successfully. It is now pending doctor approval.');
            redirect_to('patient/appointments.php');
        } catch (Throwable $e) {
            error_log('[BOOK APPOINTMENT] ' . $e->getMessage());
            $errors['general'] = 'Could not book your appointment. Please try again.';
        }
    }
}

$page_title = 'Book Appointment';
$active = 'doctors';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <a href="<?= htmlspecialchars(base_url() . 'patient/doctors.php') ?>" class="btn btn-sm btn-secondary">&larr; Back to doctors</a>
</div>

<?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error"><?= htmlspecialchars($errors['general']) ?></div>
<?php endif; ?>

<div class="card" style="max-width: 700px;">
    <div class="card-title">Doctor</div>
    <dl class="detail-grid">
        <dt>Name</dt>           <dd><?= htmlspecialchars($doctor['name']) ?></dd>
        <dt>Specialization</dt> <dd><?= htmlspecialchars($doctor['specialization']) ?></dd>
        <dt>Qualification</dt>  <dd><?= htmlspecialchars($doctor['qualification'] ?? '-') ?></dd>
        <dt>Experience</dt>     <dd><?= (int)$doctor['experience'] ?> years</dd>
        <dt>Fee</dt>            <dd><?= htmlspecialchars(number_format((float)$doctor['consultation_fee'], 2)) ?></dd>
        <dt>Availability</dt>   <dd><?= htmlspecialchars($doctor['availability'] ?? '-') ?></dd>
    </dl>
</div>

<div class="card" style="max-width: 700px;">
    <div class="card-title">Appointment details</div>
    <form method="POST" action="" data-validate novalidate>
        <input type="hidden" name="doctor_id" value="<?= (int)$doctorId ?>">

        <div class="form-row">
            <div class="form-group">
                <label for="appointment_date">Date *</label>
                <input type="date" id="appointment_date" name="appointment_date" required
                       data-future-only
                       value="<?= htmlspecialchars($old['date']) ?>">
                <?php if (!empty($errors['date'])): ?><div class="error"><?= htmlspecialchars($errors['date']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="appointment_time">Time *</label>
                <input type="time" id="appointment_time" name="appointment_time" required
                       value="<?= htmlspecialchars($old['time']) ?>">
                <?php if (!empty($errors['time'])): ?><div class="error"><?= htmlspecialchars($errors['time']) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="reason">Reason for visit *</label>
            <textarea id="reason" name="reason" required><?= htmlspecialchars($old['reason']) ?></textarea>
            <?php if (!empty($errors['reason'])): ?><div class="error"><?= htmlspecialchars($errors['reason']) ?></div><?php endif; ?>
        </div>

        <button type="submit" class="btn">Confirm Booking</button>
        <a href="<?= htmlspecialchars(base_url() . 'patient/doctors.php') ?>" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
