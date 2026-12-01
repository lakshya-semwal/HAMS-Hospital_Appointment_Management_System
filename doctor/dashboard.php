<?php
/**
 * doctor/dashboard.php
 * -------------------
 * Doctor dashboard with today's and upcoming appointments.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('doctor');
require_once __DIR__ . '/../includes/functions.php';

$userId   = current_user_id();
$doctorId = doctor_id_for($userId);

if (!$doctorId) {
    set_flash('error', 'Your user account is not linked to a doctor profile. Contact the admin.');
    redirect_to('logout.php');
}

$stats = doctor_stats($doctorId);

// Today's appointments
$stmt = db()->prepare(
    "SELECT a.*, u.name AS patient_name, u.phone AS patient_phone
     FROM appointments a
     JOIN patients p ON p.id = a.patient_id
     JOIN users u ON u.id = p.user_id
     WHERE a.doctor_id = ? AND a.appointment_date = CURDATE()
       AND a.status IN ('Pending','Approved')
     ORDER BY a.appointment_time ASC"
);
$stmt->execute([$doctorId]);
$today = $stmt->fetchAll();

// Upcoming appointments (future date)
$stmt = db()->prepare(
    "SELECT a.*, u.name AS patient_name
     FROM appointments a
     JOIN patients p ON p.id = a.patient_id
     JOIN users u ON u.id = p.user_id
     WHERE a.doctor_id = ? AND a.appointment_date > CURDATE()
       AND a.status IN ('Pending','Approved')
     ORDER BY a.appointment_date ASC, a.appointment_time ASC
     LIMIT 10"
);
$stmt->execute([$doctorId]);
$upcoming = $stmt->fetchAll();

$page_title = 'Doctor Dashboard';
$active = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="welcome-banner">
    <h2>Welcome, Dr. <?= htmlspecialchars(current_user()['name'] ?? 'Doctor') ?></h2>
    <p>You have <strong><?= count($today) ?></strong> appointment(s) scheduled for today.</p>
    <div class="actions">
        <a href="<?= htmlspecialchars(base_url() . 'doctor/appointments.php') ?>" class="btn">View all appointments</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card warning">
        <div class="stat-body">
            <span class="stat-label">Pending</span>
            <div class="stat-value"><?= $stats['pending'] ?></div>
        </div>
        <span class="stat-icon"><?= stat_icon('clock') ?></span>
    </div>
    <div class="stat-card success">
        <div class="stat-body">
            <span class="stat-label">Approved</span>
            <div class="stat-value"><?= $stats['approved'] ?></div>
        </div>
        <span class="stat-icon"><?= stat_icon('check') ?></span>
    </div>
    <div class="stat-card danger">
        <div class="stat-body">
            <span class="stat-label">Cancelled</span>
            <div class="stat-value"><?= $stats['cancelled'] ?></div>
        </div>
        <span class="stat-icon"><?= stat_icon('x') ?></span>
    </div>
    <div class="stat-card info">
        <div class="stat-body">
            <span class="stat-label">Completed</span>
            <div class="stat-value"><?= $stats['completed'] ?></div>
        </div>
        <span class="stat-icon"><?= stat_icon('check-circle') ?></span>
    </div>
</div>

<div class="card">
    <div class="card-title">Today's Appointments</div>
    <?php if (empty($today)): ?>
        <p class="text-muted">No appointments scheduled for today.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Patient</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($today as $a): ?>
                        <tr>
                            <td class="nowrap"><?= htmlspecialchars(fmt_time($a['appointment_time'])) ?></td>
                            <td><?= htmlspecialchars($a['patient_name']) ?>
                                <div class="small text-muted"><?= htmlspecialchars($a['patient_phone'] ?? '') ?></div>
                            </td>
                            <td class="small"><?= htmlspecialchars($a['reason'] ?? '-') ?></td>
                            <td><span class="badge <?= status_badge_class($a['status']) ?>"><?= htmlspecialchars($a['status']) ?></span></td>
                            <td class="actions-cell">
                                <?php if ($a['status'] === 'Pending'): ?>
                                    <a href="<?= htmlspecialchars(base_url() . 'doctor/appointments.php?action=approve&id=' . (int)$a['id']) ?>"
                                       class="btn btn-sm btn-success"
                                       data-confirm="Approve this appointment?">Approve</a>
                                <?php endif; ?>
                                <?php if (in_array($a['status'], ['Pending','Approved'], true)): ?>
                                    <a href="<?= htmlspecialchars(base_url() . 'doctor/appointments.php?action=cancel&id=' . (int)$a['id']) ?>"
                                       class="btn btn-sm btn-danger"
                                       data-confirm="Cancel this appointment?">Cancel</a>
                                <?php endif; ?>
                                <a href="<?= htmlspecialchars(base_url() . 'doctor/view_appointment.php?id=' . (int)$a['id']) ?>" class="btn btn-sm btn-secondary">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-title">Upcoming Appointments</div>
    <?php if (empty($upcoming)): ?>
        <p class="text-muted">No upcoming appointments.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Patient</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($upcoming as $a): ?>
                        <tr>
                            <td class="nowrap"><?= htmlspecialchars(fmt_date($a['appointment_date'])) ?></td>
                            <td class="nowrap"><?= htmlspecialchars(fmt_time($a['appointment_time'])) ?></td>
                            <td><?= htmlspecialchars($a['patient_name']) ?></td>
                            <td><span class="badge <?= status_badge_class($a['status']) ?>"><?= htmlspecialchars($a['status']) ?></span></td>
                            <td class="actions-cell">
                                <?php if ($a['status'] === 'Pending'): ?>
                                    <a href="<?= htmlspecialchars(base_url() . 'doctor/appointments.php?action=approve&id=' . (int)$a['id']) ?>"
                                       class="btn btn-sm btn-success"
                                       data-confirm="Approve this appointment?">Approve</a>
                                <?php endif; ?>
                                <?php if (in_array($a['status'], ['Pending','Approved'], true)): ?>
                                    <a href="<?= htmlspecialchars(base_url() . 'doctor/appointments.php?action=cancel&id=' . (int)$a['id']) ?>"
                                       class="btn btn-sm btn-danger"
                                       data-confirm="Cancel this appointment?">Cancel</a>
                                <?php endif; ?>
                                <a href="<?= htmlspecialchars(base_url() . 'doctor/view_appointment.php?id=' . (int)$a['id']) ?>" class="btn btn-sm btn-secondary">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
