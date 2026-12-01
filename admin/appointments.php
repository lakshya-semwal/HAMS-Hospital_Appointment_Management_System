<?php
/**
 * admin/appointments.php
 * ---------------------
 * List all appointments in the system with status filter and admin actions.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/logger.php';

// Handle admin actions: approve / cancel
if (isset($_GET['action'], $_GET['id']) && is_numeric($_GET['id'])) {
    $apptId = (int) $_GET['id'];
    $action = $_GET['action'];

    $stmt = db()->prepare('SELECT * FROM appointments WHERE id = ?');
    $stmt->execute([$apptId]);
    $appt = $stmt->fetch();

    if ($appt) {
        try {
            if ($action === 'approve') {
                $stmt = db()->prepare("UPDATE appointments SET status='Approved' WHERE id=?");
                $stmt->execute([$apptId]);
                logActivity(current_user_id(), 'APPROVE_APPOINTMENT',
                    'Admin approved appointment #' . $apptId);
                set_flash('success', 'Appointment approved.');
            } elseif ($action === 'cancel') {
                $stmt = db()->prepare("UPDATE appointments SET status='Cancelled' WHERE id=?");
                $stmt->execute([$apptId]);
                logActivity(current_user_id(), 'CANCEL_APPOINTMENT',
                    'Admin cancelled appointment #' . $apptId);
                set_flash('success', 'Appointment cancelled.');
            } elseif ($action === 'complete') {
                $stmt = db()->prepare("UPDATE appointments SET status='Completed' WHERE id=?");
                $stmt->execute([$apptId]);
                logActivity(current_user_id(), 'COMPLETE_APPOINTMENT',
                    'Admin marked appointment #' . $apptId . ' as completed');
                set_flash('success', 'Appointment marked completed.');
            }
        } catch (Throwable $e) {
            error_log('[ADMIN APPT ACTION] ' . $e->getMessage());
            set_flash('error', 'Could not update appointment.');
        }
    }
    redirect_to('admin/appointments.php?status=' . urlencode($_GET['status'] ?? 'all'));
}

$statusFilter = clean($_GET['status'] ?? 'all');
$allowedFilters = ['all','Pending','Approved','Cancelled','Completed'];
if (!in_array($statusFilter, $allowedFilters, true)) {
    $statusFilter = 'all';
}

$sql = 'SELECT a.id, a.appointment_date, a.appointment_time, a.reason, a.status, a.created_at,
               p.id AS patient_id, u1.name AS patient_name,
               d.id AS doctor_id, u2.name AS doctor_name, d.specialization
        FROM appointments a
        JOIN patients p ON p.id = a.patient_id
        JOIN users u1 ON u1.id = p.user_id
        JOIN doctors d ON d.id = a.doctor_id
        JOIN users u2 ON u2.id = d.user_id';
$params = [];
if ($statusFilter !== 'all') {
    $sql .= ' WHERE a.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY a.appointment_date DESC, a.appointment_time DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$appts = $stmt->fetchAll();

$page_title = 'Appointments';
$active = 'appointments';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <div class="filters">
        <a href="<?= htmlspecialchars(base_url() . 'admin/appointments.php?status=all') ?>"
           class="btn btn-sm <?= $statusFilter === 'all' ? '' : 'btn-secondary' ?>">All</a>
        <a href="<?= htmlspecialchars(base_url() . 'admin/appointments.php?status=Pending') ?>"
           class="btn btn-sm <?= $statusFilter === 'Pending' ? 'btn-warning' : 'btn-secondary' ?>">Pending</a>
        <a href="<?= htmlspecialchars(base_url() . 'admin/appointments.php?status=Approved') ?>"
           class="btn btn-sm <?= $statusFilter === 'Approved' ? 'btn-success' : 'btn-secondary' ?>">Approved</a>
        <a href="<?= htmlspecialchars(base_url() . 'admin/appointments.php?status=Cancelled') ?>"
           class="btn btn-sm <?= $statusFilter === 'Cancelled' ? 'btn-danger' : 'btn-secondary' ?>">Cancelled</a>
        <a href="<?= htmlspecialchars(base_url() . 'admin/appointments.php?status=Completed') ?>"
           class="btn btn-sm <?= $statusFilter === 'Completed' ? 'btn-warning' : 'btn-secondary' ?>">Completed</a>
    </div>
    <span class="small text-muted"><?= count($appts) ?> appointment(s)</span>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Patient</th>
                <th>Doctor</th>
                <th>Date</th>
                <th>Time</th>
                <th>Reason</th>
                <th>Status</th>
                <th>Booked</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($appts)): ?>
                <tr class="empty-row"><td colspan="9">No appointments found.</td></tr>
            <?php else: foreach ($appts as $a): ?>
                <tr>
                    <td><?= (int) $a['id'] ?></td>
                    <td><?= htmlspecialchars($a['patient_name']) ?></td>
                    <td><?= htmlspecialchars($a['doctor_name']) ?>
                        <div class="small text-muted"><?= htmlspecialchars($a['specialization']) ?></div>
                    </td>
                    <td class="nowrap"><?= htmlspecialchars(fmt_date($a['appointment_date'])) ?></td>
                    <td class="nowrap"><?= htmlspecialchars(fmt_time($a['appointment_time'])) ?></td>
                    <td class="small"><?= htmlspecialchars($a['reason'] ?? '-') ?></td>
                    <td><span class="badge <?= status_badge_class($a['status']) ?>"><?= htmlspecialchars($a['status']) ?></span></td>
                    <td class="small text-muted"><?= htmlspecialchars(fmt_datetime($a['created_at'])) ?></td>
                    <td class="actions-cell">
                        <?php if ($a['status'] === 'Pending'): ?>
                            <a href="<?= htmlspecialchars(base_url() . 'admin/appointments.php?action=approve&id=' . (int)$a['id'] . '&status=' . urlencode($statusFilter)) ?>"
                               class="btn btn-sm btn-success"
                               data-confirm="Approve appointment #<?= (int)$a['id'] ?>?">Approve</a>
                        <?php endif; ?>
                        <?php if (in_array($a['status'], ['Pending','Approved'], true)): ?>
                            <a href="<?= htmlspecialchars(base_url() . 'admin/appointments.php?action=cancel&id=' . (int)$a['id'] . '&status=' . urlencode($statusFilter)) ?>"
                               class="btn btn-sm btn-danger"
                               data-confirm="Cancel appointment #<?= (int)$a['id'] ?>?">Cancel</a>
                        <?php endif; ?>
                        <?php if ($a['status'] === 'Approved'): ?>
                            <a href="<?= htmlspecialchars(base_url() . 'admin/appointments.php?action=complete&id=' . (int)$a['id'] . '&status=' . urlencode($statusFilter)) ?>"
                               class="btn btn-sm btn-warning"
                               data-confirm="Mark appointment #<?= (int)$a['id'] ?> as completed?">Complete</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
