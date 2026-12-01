<?php
/**
 * patient/dashboard.php
 * -------------------
 * Patient dashboard with stats and upcoming appointments.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('patient');
require_once __DIR__ . '/../includes/functions.php';

$userId    = current_user_id();
$patientId = patient_id_for($userId);

if (!$patientId) {
    set_flash('error', 'Patient profile not found for your account.');
    redirect_to('logout.php');
}

$stats = patient_stats($patientId);

// Upcoming appointments
$stmt = db()->prepare(
    "SELECT a.*, u.name AS doctor_name, d.specialization
     FROM appointments a
     JOIN doctors d ON d.id = a.doctor_id
     JOIN users u ON u.id = d.user_id
     WHERE a.patient_id = ?
       AND a.appointment_date >= CURDATE()
       AND a.status IN ('Pending','Approved')
     ORDER BY a.appointment_date ASC, a.appointment_time ASC
     LIMIT 5"
);
$stmt->execute([$patientId]);
$upcoming = $stmt->fetchAll();

$page_title = 'Patient Dashboard';
$active = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="welcome-banner">
    <h2>Welcome, <?= htmlspecialchars(current_user()['name'] ?? 'Patient') ?></h2>
    <p>You have <strong><?= count($upcoming) ?></strong> upcoming appointment(s).</p>
    <div class="actions">
        <a href="<?= htmlspecialchars(base_url() . 'patient/doctors.php') ?>" class="btn">Book appointment</a>
        <a href="<?= htmlspecialchars(base_url() . 'patient/appointments.php') ?>" class="btn">My appointments</a>
        <a href="<?= htmlspecialchars(base_url() . 'patient/profile.php') ?>" class="btn">View profile</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-body">
            <span class="stat-label">Total Appointments</span>
            <div class="stat-value"><?= $stats['total'] ?></div>
        </div>
        <span class="stat-icon"><?= stat_icon('calendar') ?></span>
    </div>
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
    <div class="card-title">
        Upcoming Appointments
        <a href="<?= htmlspecialchars(base_url() . 'patient/appointments.php') ?>" class="btn btn-sm btn-secondary">View all</a>
    </div>
    <?php if (empty($upcoming)): ?>
        <p class="text-muted">No upcoming appointments. <a href="<?= htmlspecialchars(base_url() . 'patient/doctors.php') ?>">Book one now</a>.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Doctor</th>
                        <th>Specialization</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($upcoming as $a): ?>
                        <tr>
                            <td class="nowrap"><?= htmlspecialchars(fmt_date($a['appointment_date'])) ?></td>
                            <td class="nowrap"><?= htmlspecialchars(fmt_time($a['appointment_time'])) ?></td>
                            <td><?= htmlspecialchars($a['doctor_name']) ?></td>
                            <td><?= htmlspecialchars($a['specialization']) ?></td>
                            <td><span class="badge <?= status_badge_class($a['status']) ?>"><?= htmlspecialchars($a['status']) ?></span></td>
                            <td class="actions-cell">
                                <?php if (in_array($a['status'], ['Pending','Approved'], true)): ?>
                                    <a href="<?= htmlspecialchars(base_url() . 'patient/cancel_appointment.php?id=' . (int)$a['id']) ?>"
                                       class="btn btn-sm btn-danger"
                                       data-confirm="Cancel this appointment?">Cancel</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
