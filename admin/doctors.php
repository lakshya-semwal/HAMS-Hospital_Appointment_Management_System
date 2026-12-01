<?php
/**
 * admin/doctors.php
 * -----------------
 * List all doctors with management actions (add, edit, delete).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../includes/functions.php';

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $doctorId = (int) $_GET['delete'];
    try {
        // Fetch linked user_id so we can cascade cleanly
        $stmt = db()->prepare('SELECT user_id FROM doctors WHERE id = ?');
        $stmt->execute([$doctorId]);
        $row = $stmt->fetch();
        if ($row) {
            // Deleting the user cascades to doctors due to FK ON DELETE CASCADE
            $stmt = db()->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$row['user_id']]);
            logActivity(current_user_id(), 'DELETE_DOCTOR', 'Admin deleted doctor #' . $doctorId);
            set_flash('success', 'Doctor deleted successfully.');
        }
    } catch (Throwable $e) {
        error_log('[DELETE DOCTOR] ' . $e->getMessage());
        set_flash('error', 'Could not delete doctor (foreign-key constraints may block it).');
    }
    redirect_to('admin/doctors.php');
}

$search = clean($_GET['q'] ?? '');
$sql = 'SELECT d.id, u.id AS user_id, u.name, u.email, u.phone,
               d.specialization, d.qualification, d.experience,
               d.consultation_fee, d.availability, d.created_at
        FROM doctors d JOIN users u ON u.id = d.user_id';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE u.name LIKE ? OR d.specialization LIKE ? OR u.email LIKE ?';
    $term = '%' . $search . '%';
    array_push($params, $term, $term, $term);
}
$sql .= ' ORDER BY d.id DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$doctors = $stmt->fetchAll();

$page_title = 'Doctors';
$active = 'doctors';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <form method="GET" class="filters">
        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>"
               placeholder="Search by name, specialization or email">
        <button class="btn btn-sm">Search</button>
        <?php if ($search): ?>
            <a href="<?= htmlspecialchars(base_url() . 'admin/doctors.php') ?>" class="btn btn-sm btn-secondary">Clear</a>
        <?php endif; ?>
    </form>
    <a href="<?= htmlspecialchars(base_url() . 'admin/add_doctor.php') ?>" class="btn btn-sm">+ Add doctor</a>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Specialization</th>
                <th>Qualification</th>
                <th>Exp.</th>
                <th>Fee</th>
                <th>Availability</th>
                <th>Email</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($doctors)): ?>
                <tr class="empty-row"><td colspan="9">No doctors found.</td></tr>
            <?php else: foreach ($doctors as $d): ?>
                <tr>
                    <td><?= (int) $d['id'] ?></td>
                    <td><?= htmlspecialchars($d['name']) ?></td>
                    <td><?= htmlspecialchars($d['specialization']) ?></td>
                    <td class="small"><?= htmlspecialchars($d['qualification'] ?? '-') ?></td>
                    <td class="text-center"><?= (int) $d['experience'] ?> yrs</td>
                    <td class="nowrap"><?= htmlspecialchars(number_format((float)$d['consultation_fee'], 2)) ?></td>
                    <td class="small"><?= htmlspecialchars($d['availability'] ?? '-') ?></td>
                    <td class="small"><?= htmlspecialchars($d['email']) ?></td>
                    <td class="actions-cell">
                        <a href="<?= htmlspecialchars(base_url() . 'admin/edit_doctor.php?id=' . (int) $d['id']) ?>"
                           class="btn btn-sm btn-secondary">Edit</a>
                        <a href="<?= htmlspecialchars(base_url() . 'admin/doctors.php?delete=' . (int) $d['id']) ?>"
                           class="btn btn-sm btn-danger"
                           data-confirm="Delete doctor <?= htmlspecialchars($d['name']) ?>? This also deletes the linked user account.">Delete</a>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
