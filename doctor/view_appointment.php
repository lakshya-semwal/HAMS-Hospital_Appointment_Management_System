<?php
/**
 * doctor/view_appointment.php
 * --------------------------
 * Detailed view of a single appointment for a doctor.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('doctor');
require_once __DIR__ . '/../includes/functions.php';

$userId   = current_user_id();
$doctorId = doctor_id_for($userId);

$apptId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = db()->prepare(
    "SELECT a.*, u.name AS patient_name, u.email AS patient_email, u.phone AS patient_phone,
            p.gender, p.date_of_birth, p.address
     FROM appointments a
     JOIN patients p ON p.id = a.patient_id
     JOIN users u ON u.id = p.user_id
     WHERE a.id = ? AND a.doctor_id = ?"
);
$stmt->execute([$apptId, $doctorId]);
$appt = $stmt->fetch();

if (!$appt) {
    set_flash('error', 'Appointment not found or not assigned to you.');
    redirect_to('doctor/appointments.php');
}

$page_title = 'Appointment #' . $apptId;
$active = 'appointments';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <a href="<?= htmlspecialchars(base_url() . 'doctor/appointments.php') ?>" class="btn btn-sm btn-secondary">&larr; Back</a>
    <span class="badge <?= status_badge_class($appt['status']) ?>"><?= htmlspecialchars($appt['status']) ?></span>
</div>

<div class="card">
    <div class="card-title">Appointment details</div>
    <dl class="detail-grid">
        <dt>Appointment ID</dt>      <dd><?= (int) $appt['id'] ?></dd>
        <dt>Date</dt>                <dd><?= htmlspecialchars(fmt_date($appt['appointment_date'])) ?></dd>
        <dt>Time</dt>                <dd><?= htmlspecialchars(fmt_time($appt['appointment_time'])) ?></dd>
        <dt>Reason for visit</dt>    <dd><?= htmlspecialchars($appt['reason'] ?? '-') ?></dd>
        <dt>Status</dt>              <dd><?= htmlspecialchars($appt['status']) ?></dd>
        <dt>Booked on</dt>           <dd><?= htmlspecialchars(fmt_datetime($appt['created_at'])) ?></dd>
        <dt>Last updated</dt>        <dd><?= htmlspecialchars(fmt_datetime($appt['updated_at'])) ?></dd>
    </dl>
</div>

<div class="card">
    <div class="card-title">Patient information</div>
    <dl class="detail-grid">
        <dt>Name</dt>            <dd><?= htmlspecialchars($appt['patient_name']) ?></dd>
        <dt>Email</dt>           <dd><?= htmlspecialchars($appt['patient_email']) ?></dd>
        <dt>Phone</dt>           <dd><?= htmlspecialchars($appt['patient_phone'] ?? '-') ?></dd>
        <dt>Date of birth</dt>   <dd><?= htmlspecialchars(fmt_date($appt['date_of_birth'])) ?></dd>
        <dt>Gender</dt>          <dd><?= htmlspecialchars(ucfirst($appt['gender'] ?? '-')) ?></dd>
        <dt>Address</dt>         <dd><?= htmlspecialchars($appt['address'] ?? '-') ?></dd>
    </dl>
</div>

<div class="card">
    <div class="card-title">Actions</div>
    <div class="d-flex">
        <?php if ($appt['status'] === 'Pending'): ?>
            <a href="<?= htmlspecialchars(base_url() . 'doctor/appointments.php?action=approve&id=' . (int)$appt['id']) ?>"
               class="btn btn-success"
               data-confirm="Approve this appointment?">Approve appointment</a>
        <?php endif; ?>
        <?php if (in_array($appt['status'], ['Pending','Approved'], true)): ?>
            <a href="<?= htmlspecialchars(base_url() . 'doctor/appointments.php?action=cancel&id=' . (int)$appt['id']) ?>"
               class="btn btn-danger"
               data-confirm="Cancel this appointment?">Cancel appointment</a>
        <?php endif; ?>
        <?php if ($appt['status'] === 'Approved'): ?>
            <a href="<?= htmlspecialchars(base_url() . 'doctor/appointments.php?action=complete&id=' . (int)$appt['id']) ?>"
               class="btn btn-warning"
               data-confirm="Mark as completed?">Mark as completed</a>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
