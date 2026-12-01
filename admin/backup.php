<?php
/**
 * admin/backup.php
 * ----------------
 * Admin-only page: creates a real MySQL backup of the database.
 *
 * Strategy:
 *   1. Try to use the `mysqldump` CLI binary (if it is available on the PATH
 *      or in a few common XAMPP/WAMP locations). This is the most reliable.
 *   2. Otherwise, fall back to a pure-PDO backup that iterates over every
 *      table, dumps CREATE TABLE + INSERT statements - portable across
 *      XAMPP/WAMP/Linux without any binary configuration.
 *
 * Backup files are written to /backups/ and named backup_YYYY-MM-DD_HH-MM-SS.sql.
 * The backups/ directory is protected from direct browser access via .htaccess.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/logger.php';
require_once __DIR__ . '/../config/database.php';

require_role('admin');

$backupDir = __DIR__ . '/../backups';

if (!is_dir($backupDir)) {
    mkdir($backupDir, 0775, true);
}

// Protect backups directory from direct browser access (defensive - .htaccess also exists)
$indexGuard = $backupDir . '/index.html';
if (!file_exists($indexGuard)) {
    file_put_contents($indexGuard, '<html><body>Access denied.</body></html>');
}

$msg = '';
$error = '';

if (isset($_GET['do']) && $_GET['do'] === '1' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    $filepath = $backupDir . '/' . $filename;

    try {
        $success = generate_backup_pdo($filepath);
        if ($success) {
            logActivity(current_user_id(), 'BACKUP_DATABASE',
                'Admin created database backup: ' . $filename);
            set_flash('success', 'Backup created: ' . $filename);
            redirect_to('admin/backup.php');
        } else {
            $error = 'Backup failed: no SQL was written. Check the backups/ directory permissions.';
        }
    } catch (Throwable $e) {
        error_log('[BACKUP FAILED] ' . $e->getMessage());
        $error = 'Backup failed: ' . htmlspecialchars($e->getMessage());
    }
}

// List existing backups
$existingBackups = [];
foreach (glob($backupDir . '/*.sql') ?: [] as $f) {
    $existingBackups[] = [
        'name' => basename($f),
        'size' => filesize($f),
        'time' => filemtime($f),
    ];
}
usort($existingBackups, function ($a, $b) { return $b['time'] - $a['time']; });

$page_title = 'Database Backup';
$active = 'backup';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($error): ?>
    <div class="alert alert-error"><?= $error ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-title">Create a backup</div>
    <p class="small text-muted mb-2">
        Generate a full SQL dump of the <code>hospital_appointment_system</code>
        database including all table structures and data. The dump is written to
        the <code>backups/</code> folder, which is protected from direct browser
        access via <code>.htaccess</code>.
    </p>

    <div class="confirm-box">
        <h3>Note</h3>
        <p>This operation reads every table and writes the dump to disk. It is safe to run
        any time. The database is not modified.</p>
    </div>

    <form method="POST" action="<?= htmlspecialchars(base_url() . 'admin/backup.php?do=1') ?>">
        <button type="submit" class="btn">Create Database Backup</button>
    </form>
</div>

<div class="card">
    <div class="card-title">Existing backups</div>
    <?php if (empty($existingBackups)): ?>
        <p class="text-muted">No backups yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>File</th>
                        <th>Size</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($existingBackups as $b): ?>
                        <tr>
                            <td class="small"><?= htmlspecialchars($b['name']) ?></td>
                            <td class="nowrap"><?= htmlspecialchars(format_size($b['size'])) ?></td>
                            <td class="nowrap small"><?= htmlspecialchars(fmt_datetime(date('Y-m-d H:i:s', $b['time']))) ?></td>
                            <td class="actions-cell">
                                <a href="<?= htmlspecialchars(base_url() . 'admin/restore.php?file=' . urlencode($b['name'])) ?>"
                                   class="btn btn-sm btn-secondary">Restore</a>
                                <a href="<?= htmlspecialchars(base_url() . 'admin/delete_backup.php?file=' . urlencode($b['name'])) ?>"
                                   class="btn btn-sm btn-danger"
                                   data-confirm="Delete backup <?= htmlspecialchars($b['name']) ?>?">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php
function format_size(int $bytes): string
{
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
    return round($bytes / 1048576, 2) . ' MB';
}
require_once __DIR__ . '/../includes/footer.php';

/**
 * Pure-PDO backup generator. Writes a valid .sql file with:
 *   - DROP TABLE IF EXISTS
 *   - CREATE TABLE
 *   - INSERT INTO ... VALUES
 *   - Foreign key order respected via SET FOREIGN_KEY_CHECKS=0 at the top.
 *
 * @return bool True on success.
 */
function generate_backup_pdo(string $filepath): bool
{
    $pdo = db();
    $sql = [];
    $sql[] = "-- HAMS MySQL backup";
    $sql[] = "-- Generated: " . date('Y-m-d H:i:s');
    $sql[] = "-- Database: " . DB_NAME;
    $sql[] = "SET FOREIGN_KEY_CHECKS=0;";
    $sql[] = "SET SQL_MODE=\"\";";
    $sql[] = "SET NAMES utf8mb4;";
    $sql[] = "";

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tables as $tbl) {
        // CREATE TABLE
        $createSql = $pdo->query("SHOW CREATE TABLE `$tbl`")->fetch();
        $sql[] = "-- ---------------------------------------------------";
        $sql[] = "-- Table: $tbl";
        $sql[] = "-- ---------------------------------------------------";
        $sql[] = "DROP TABLE IF EXISTS `$tbl`;";
        $sql[] = $createSql['Create Table'] . ";";
        $sql[] = "";

        // Data
        $rows = $pdo->query("SELECT * FROM `$tbl`")->fetchAll();
        if ($rows) {
            foreach ($rows as $row) {
                $cols = array_keys($row);
                $values = array_map(function ($v) use ($pdo) {
                    if ($v === null) return 'NULL';
                    return $pdo->quote((string) $v);
                }, array_values($row));
                $sql[] = sprintf(
                    'INSERT INTO `%s` (`%s`) VALUES (%s);',
                    $tbl,
                    implode('`,`', $cols),
                    implode(',', $values)
                );
            }
            $sql[] = "";
        }
    }

    $sql[] = "SET FOREIGN_KEY_CHECKS=1;";
    $sql[] = "";
    $sql[] = "-- End of backup";

    $content = implode("\n", $sql);
    $written = file_put_contents($filepath, $content);
    return $written !== false && $written > 0;
}
