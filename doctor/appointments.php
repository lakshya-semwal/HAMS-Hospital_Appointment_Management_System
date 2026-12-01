<?php
/**
 * doctor/appointments.php
 * ----------------------
 * Doctor's appointment list with status filter + approve/cancel/complete actions.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('doctor');
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/logger.php';

$userId   = current_user_id();
$doctorId = doctor_id_for($userId);

if (!$doctorId) {
    set_flash('error', 'Your account is not linked to a doctor profile.');
    redirect_to('logout.php');
}

// Handle actions
if (isset($_GET['action'], $_GET['id']) && is_numeric($_GET['id'])) {
    $apptId = (int) $_GET['id'];
    $action = $_GET['action'];

    // Verify this appointment belongs to the doctor
    $stmt = db()->prepare('SELECT * FROM appointments WHERE id = ? AND doctor_id = ?');
    $stmt->execute([$apptId, $doctorId]);
    $appt = $stmt->fetch();

    if (!$appt) {
        set_flash('error', 'Appointment not found or not assigned to you.');
    } else {
        try {
            if ($action === 'approve' && $appt['status'] === 'Pending') {
                $stmt = db()->prepare("UPDATE appointments SET status='Approved' WHERE id=?");
                $stmt->execute([$apptId]);
                logActivity($userId, 'APPROVE_APPOINTMENT', 'Doctor approved appointment #' . $apptId);
                set_flash('success', 'Appointment approved.');
            } elseif ($action === 'cancel' && in_array($appt['status'], ['Pending','Approved'], true)) {
                $stmt = db()->prepare("UPDATE appointments SET status='Cancelled' WHERE id=?");
                $stmt->execute([$apptId]);
                logActivity($userId, 'CANCEL_APPOINTMENT', 'Doctor cancelled appointment #' . $apptId);
                set_flash('success', 'Appointment cancelled.');
            } elseif ($action === 'complete' && $appt['status'] === 'Approved') {
                $stmt = db()->prepare("UPDATE appointments SET status='Completed' WHERE id=?");
                $stmt->execute([$apptId]);
                logActivity($userId, 'COMPLETE_APPOINTMENT', 'Doctor completed appointment #' . $apptId);
                set_flash('success', 'Appointment marked completed.');
            } else {
                set_flash('error', 'Action not allowed for the current status.');
            }
        } catch (Throwable $e) {
            error_log('[DOCTOR APPT ACTION] ' . $e->getMessage());
            set_flash('error', 'Could not update appointment.');
        }
    }
    redirect_to('doctor/appointments.php?status=' . urlencode($_GET['status'] ?? 'all'));
}

$statusFilter = clean($_GET['status'] ?? 'all');
$allowedFilters = ['all','Pending','Approved','Cancelled','Completed'];
if (!in_array($statusFilter, $allowedFilters, true)) $statusFilter = 'all';

$appts = appointments_for_doctor($doctorId, $statusFilter);

$page_title = 'My Appointments';
$active = 'appointments';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <div class="filters">
        <a href="<?= htmlspecialchars(base_url() . 'doctor/appointments.php?status=all') ?>"
           class="btn btn-sm <?= $statusFilter === 'all' ? '' : 'btn-secondary' ?>">All</a>
        <a href="<?= htmlspecialchars(base_url() . 'doctor/appointments.php?status=Pending') ?>"
           class="btn btn-sm <?= $statusFilter === 'Pending' ? 'btn-warning' : 'btn-secondary' ?>">Pending</a>
        <a href="<?= htmlspecialchars(base_url() . 'doctor/appointments.php?status=Approved') ?>"
           class="btn btn-sm <?= $statusFilter === 'Approved' ? 'btn-success' : 'btn-secondary' ?>">Approved</a>
        <a href="<?= htmlspecialchars(base_url() . 'doctor/appointments.php?status=Cancelled') ?>"
           class="btn btn-sm <?= $statusFilter === 'Cancelled' ? 'btn-danger' : 'btn-secondary' ?>">Cancelled</a>
        <a href="<?= htmlspecialchars(base_url() . 'doctor/appointments.php?status=Completed') ?>"
           class="btn btn-sm <?= $statusFilter === 'Completed' ? 'btn-warning' : 'btn-secondary' ?>">Completed</a>
    </div>
    <span class="small text-muted"><?= count($appts) ?> appointment(s)</span>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Date</th>
                <th>Time</th>
                <th>Patient</th>
                <th>Reason</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($appts)): ?>
                <tr class="empty-row"><td colspan="7">No appointments found.</td></tr>
            <?php else: foreach ($appts as $a): ?>
                <tr>
                    <td><?= (int) $a['id'] ?></td>
                    <td class="nowrap"><?= htmlspecialchars(fmt_date($a['appointment_date'])) ?></td>
                    <td class="nowrap"><?= htmlspecialchars(fmt_time($a['appointment_time'])) ?></td>
                    <td>
                        <?= htmlspecialchars($a['patient_name']) ?>
                        <div class="small text-muted"><?= htmlspecialchars($a['patient_phone'] ?? '') ?></div>
                    </td>
                    <td class="small"><?= htmlspecialchars($a['reason'] ?? '-') ?></td>
                    <td><span class="badge <?= status_badge_class($a['status']) ?>"><?= htmlspecialchars($a['status']) ?></span></td>
                    <td class="actions-cell">
                        <?php if ($a['status'] === 'Pending'): ?>
                            <a href="<?= htmlspecialchars(base_url() . 'doctor/appointments.php?action=approve&id=' . (int)$a['id'] . '&status=' . urlencode($statusFilter)) ?>"
                               class="btn btn-sm btn-success"
                               data-confirm="Approve appointment #<?= (int)$a['id'] ?>?">Approve</a>
                        <?php endif; ?>
                        <?php if (in_array($a['status'], ['Pending','Approved'], true)): ?>
                            <a href="<?= htmlspecialchars(base_url() . 'doctor/appointments.php?action=cancel&id=' . (int)$a['id'] . '&status=' . urlencode($statusFilter)) ?>"
                               class="btn btn-sm btn-danger"
                               data-confirm="Cancel appointment #<?= (int)$a['id'] ?>?">Cancel</a>
                        <?php endif; ?>
                        <?php if ($a['status'] === 'Approved'): ?>
                            <a href="<?= htmlspecialchars(base_url() . 'doctor/appointments.php?action=complete&id=' . (int)$a['id'] . '&status=' . urlencode($statusFilter)) ?>"
                               class="btn btn-sm btn-warning"
                               data-confirm="Mark appointment #<?= (int)$a['id'] ?> as completed?">Complete</a>
                        <?php endif; ?>
                        <a href="<?= htmlspecialchars(base_url() . 'doctor/view_appointment.php?id=' . (int)$a['id']) ?>" class="btn btn-sm btn-secondary">View</a>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
