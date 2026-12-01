<?php
/**
 * admin/dashboard.php
 * -------------------
 * Admin landing page with system-wide statistics.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

require_once __DIR__ . '/../includes/functions.php';

$stats = admin_stats();

// Latest activity (last 6)
$recentLogs = db()->query(
    'SELECT l.*, u.name AS user_name
     FROM activity_logs l
     LEFT JOIN users u ON u.id = l.user_id
     ORDER BY l.id DESC LIMIT 6'
)->fetchAll();

$page_title = 'Admin Dashboard';
$active = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="welcome-banner">
    <h2>Welcome, <?= htmlspecialchars(current_user()['name'] ?? 'Admin') ?></h2>
    <p>System overview of patients, doctors, appointments, and recent activity.</p>
    <div class="actions">
        <a href="<?= htmlspecialchars(base_url() . 'admin/doctors.php') ?>" class="btn">Manage doctors</a>
        <a href="<?= htmlspecialchars(base_url() . 'admin/appointments.php') ?>" class="btn">View appointments</a>
        <a href="<?= htmlspecialchars(base_url() . 'admin/backup.php') ?>" class="btn">Backup database</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-body">
            <span class="stat-label">Total Patients</span>
            <div class="stat-value"><?= $stats['total_patients'] ?></div>
        </div>
        <span class="stat-icon"><?= stat_icon('patients') ?></span>
    </div>
    <div class="stat-card">
        <div class="stat-body">
            <span class="stat-label">Total Doctors</span>
            <div class="stat-value"><?= $stats['total_doctors'] ?></div>
        </div>
        <span class="stat-icon"><?= stat_icon('doctors') ?></span>
    </div>
    <div class="stat-card info">
        <div class="stat-body">
            <span class="stat-label">Total Appointments</span>
            <div class="stat-value"><?= $stats['total_appts'] ?></div>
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
    <div class="stat-card">
        <div class="stat-body">
            <span class="stat-label">Completed</span>
            <div class="stat-value"><?= $stats['completed'] ?></div>
        </div>
        <span class="stat-icon"><?= stat_icon('check-circle') ?></span>
    </div>
    <div class="stat-card muted">
        <div class="stat-body">
            <span class="stat-label">Activity Log Entries</span>
            <div class="stat-value"><?= $stats['total_logs'] ?></div>
        </div>
        <span class="stat-icon"><?= stat_icon('list') ?></span>
    </div>
</div>

<div class="card">
    <div class="card-title">
        Recent Activity
        <a href="<?= htmlspecialchars(base_url() . 'admin/logs.php') ?>" class="btn btn-sm btn-secondary">View all</a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Description</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentLogs)): ?>
                    <tr class="empty-row"><td colspan="5">No activity yet.</td></tr>
                <?php else: foreach ($recentLogs as $log): ?>
                    <tr>
                        <td class="nowrap small"><?= htmlspecialchars(fmt_datetime($log['created_at'])) ?></td>
                        <td><?= htmlspecialchars($log['user_name'] ?? 'System') ?></td>
                        <td><span class="badge badge-secondary"><?= htmlspecialchars($log['action']) ?></span></td>
                        <td><?= htmlspecialchars($log['description'] ?? '') ?></td>
                        <td class="small text-muted"><?= htmlspecialchars($log['ip_address']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
