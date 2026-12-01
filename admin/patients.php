<?php
/**
 * admin/patients.php
 * ------------------
 * List all registered patients (admin only).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../includes/functions.php';

$search = clean($_GET['q'] ?? '');

$sql = 'SELECT p.id, u.id AS user_id, u.name, u.email, u.phone,
               p.date_of_birth, p.gender, p.address, p.created_at
        FROM patients p
        JOIN users u ON u.id = p.user_id';

$params = [];
if ($search !== '') {
    $sql .= ' WHERE u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?';
    $term = '%' . $search . '%';
    array_push($params, $term, $term, $term);
}
$sql .= ' ORDER BY p.id DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$patients = $stmt->fetchAll();

$page_title = 'Patients';
$active = 'patients';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <form method="GET" class="filters">
        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>"
               placeholder="Search by name, email or phone">
        <button class="btn btn-sm">Search</button>
        <?php if ($search): ?>
            <a href="<?= htmlspecialchars(base_url() . 'admin/patients.php') ?>" class="btn btn-sm btn-secondary">Clear</a>
        <?php endif; ?>
    </form>
    <span class="small text-muted"><?= count($patients) ?> patient(s) found</span>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>DOB</th>
                <th>Gender</th>
                <th>Address</th>
                <th>Registered</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($patients)): ?>
                <tr class="empty-row"><td colspan="8">No patients found.</td></tr>
            <?php else: foreach ($patients as $p): ?>
                <tr>
                    <td><?= (int) $p['id'] ?></td>
                    <td><?= htmlspecialchars($p['name']) ?></td>
                    <td class="small"><?= htmlspecialchars($p['email']) ?></td>
                    <td class="small"><?= htmlspecialchars($p['phone'] ?? '-') ?></td>
                    <td class="nowrap"><?= htmlspecialchars(fmt_date($p['date_of_birth'])) ?></td>
                    <td><?= htmlspecialchars(ucfirst($p['gender'] ?? '-')) ?></td>
                    <td class="small"><?= htmlspecialchars($p['address'] ?? '-') ?></td>
                    <td class="nowrap small"><?= htmlspecialchars(fmt_date($p['created_at'])) ?></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
