<?php
/**
 * admin/logs.php
 * --------------
 * Display all activity logs with filters by action, user, and date.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../includes/functions.php';

$actionFilter = clean($_GET['action'] ?? 'all');
$userFilter   = clean($_GET['user']   ?? 'all');
$dateFilter   = clean($_GET['date']   ?? '');

$sql = 'SELECT l.*, u.name AS user_name, u.email AS user_email
        FROM activity_logs l
        LEFT JOIN users u ON u.id = l.user_id';
$where  = [];
$params = [];

if ($actionFilter !== 'all') {
    $where[]  = 'l.action = ?';
    $params[] = $actionFilter;
}
if ($userFilter !== 'all' && is_numeric($userFilter)) {
    $where[]  = 'l.user_id = ?';
    $params[] = (int) $userFilter;
}
if ($dateFilter !== '' && valid_date($dateFilter)) {
    $where[]  = 'DATE(l.created_at) = ?';
    $params[] = $dateFilter;
}
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY l.id DESC LIMIT 500';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Build filter dropdowns
$actions = db()->query('SELECT DISTINCT action FROM activity_logs ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
$users   = db()->query('SELECT id, name, email FROM users ORDER BY name')->fetchAll();

$page_title = 'Activity Logs';
$active = 'logs';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <form method="GET" class="filters">
        <select name="action">
            <option value="all">All actions</option>
            <?php foreach ($actions as $act): ?>
                <option value="<?= htmlspecialchars($act) ?>" <?= $actionFilter === $act ? 'selected' : '' ?>>
                    <?= htmlspecialchars($act) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="user">
            <option value="all">All users</option>
            <?php foreach ($users as $u): ?>
                <option value="<?= (int) $u['id'] ?>" <?= $userFilter === (string) $u['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($u['name'] . ' (' . $u['email'] . ')') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="date" value="<?= htmlspecialchars($dateFilter) ?>">
        <button class="btn btn-sm">Filter</button>
        <a href="<?= htmlspecialchars(base_url() . 'admin/logs.php') ?>" class="btn btn-sm btn-secondary">Reset</a>
    </form>
    <span class="small text-muted"><?= count($logs) ?> record(s)</span>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Time</th>
                <th>User</th>
                <th>Action</th>
                <th>Description</th>
                <th>IP Address</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($logs)): ?>
                <tr class="empty-row"><td colspan="6">No log entries match the filter.</td></tr>
            <?php else: foreach ($logs as $l): ?>
                <tr>
                    <td><?= (int) $l['id'] ?></td>
                    <td class="nowrap small"><?= htmlspecialchars(fmt_datetime($l['created_at'])) ?></td>
                    <td>
                        <?php if ($l['user_name']): ?>
                            <?= htmlspecialchars($l['user_name']) ?>
                            <div class="small text-muted"><?= htmlspecialchars($l['user_email']) ?></div>
                        <?php else: ?>
                            <span class="text-muted">System</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge badge-secondary"><?= htmlspecialchars($l['action']) ?></span></td>
                    <td><?= htmlspecialchars($l['description'] ?? '') ?></td>
                    <td class="small text-muted"><?= htmlspecialchars($l['ip_address']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
