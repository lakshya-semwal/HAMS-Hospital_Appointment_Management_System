<?php
/**
 * patient/appointments.php
 * ----------------------
 * Patient: view own appointments with status filter.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('patient');
require_once __DIR__ . '/../includes/functions.php';

$userId    = current_user_id();
$patientId = patient_id_for($userId);

if (!$patientId) {
    set_flash('error', 'Patient profile not found.');
    redirect_to('logout.php');
}

$statusFilter = clean($_GET['status'] ?? 'all');
$allowedFilters = ['all','Pending','Approved','Cancelled','Completed'];
if (!in_array($statusFilter, $allowedFilters, true)) $statusFilter = 'all';

$appts = appointments_for_patient($patientId, $statusFilter);

$page_title = 'My Appointments';
$active = 'appointments';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <div class="filters">
        <a href="<?= htmlspecialchars(base_url() . 'patient/appointments.php?status=all') ?>"
           class="btn btn-sm <?= $statusFilter === 'all' ? '' : 'btn-secondary' ?>">All</a>
        <a href="<?= htmlspecialchars(base_url() . 'patient/appointments.php?status=Pending') ?>"
           class="btn btn-sm <?= $statusFilter === 'Pending' ? 'btn-warning' : 'btn-secondary' ?>">Pending</a>
        <a href="<?= htmlspecialchars(base_url() . 'patient/appointments.php?status=Approved') ?>"
           class="btn btn-sm <?= $statusFilter === 'Approved' ? 'btn-success' : 'btn-secondary' ?>">Approved</a>
        <a href="<?= htmlspecialchars(base_url() . 'patient/appointments.php?status=Cancelled') ?>"
           class="btn btn-sm <?= $statusFilter === 'Cancelled' ? 'btn-danger' : 'btn-secondary' ?>">Cancelled</a>
        <a href="<?= htmlspecialchars(base_url() . 'patient/appointments.php?status=Completed') ?>"
           class="btn btn-sm <?= $statusFilter === 'Completed' ? 'btn-warning' : 'btn-secondary' ?>">Completed</a>
    </div>
    <a href="<?= htmlspecialchars(base_url() . 'patient/doctors.php') ?>" class="btn btn-sm">+ Book new appointment</a>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Date</th>
                <th>Time</th>
                <th>Doctor</th>
                <th>Specialization</th>
                <th>Reason</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($appts)): ?>
                <tr class="empty-row"><td colspan="8">No appointments found.</td></tr>
            <?php else: foreach ($appts as $a): ?>
                <tr>
                    <td><?= (int) $a['id'] ?></td>
                    <td class="nowrap"><?= htmlspecialchars(fmt_date($a['appointment_date'])) ?></td>
                    <td class="nowrap"><?= htmlspecialchars(fmt_time($a['appointment_time'])) ?></td>
                    <td><?= htmlspecialchars($a['doctor_name']) ?></td>
                    <td class="small"><?= htmlspecialchars($a['doctor_specialization']) ?></td>
                    <td class="small"><?= htmlspecialchars($a['reason'] ?? '-') ?></td>
                    <td><span class="badge <?= status_badge_class($a['status']) ?>"><?= htmlspecialchars($a['status']) ?></span></td>
                    <td class="actions-cell">
                        <?php if (in_array($a['status'], ['Pending','Approved'], true)): ?>
                            <a href="<?= htmlspecialchars(base_url() . 'patient/cancel_appointment.php?id=' . (int)$a['id']) ?>"
                               class="btn btn-sm btn-danger"
                               data-confirm="Cancel this appointment?">Cancel</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
