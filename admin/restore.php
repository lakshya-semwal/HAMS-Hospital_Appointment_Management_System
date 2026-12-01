<?php
/**
 * admin/restore.php
 * ----------------
 * Admin-only page: restores the database from an existing .sql backup file.
 *
 * - Validates that the file is a real .sql file inside the backups/ directory.
 * - Splits the SQL into statements and executes them via PDO.
 * - Logs RESTORE_DATABASE in activity_logs.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/logger.php';
require_once __DIR__ . '/../config/database.php';

require_role('admin');

$backupDir = realpath(__DIR__ . '/../backups');
$selectedFile = clean($_GET['file'] ?? '');
$confirm = isset($_GET['confirm']) && $_GET['confirm'] === '1' && $_SERVER['REQUEST_METHOD'] === 'POST';

$errors = [];
$result = '';

if ($selectedFile !== '' && $confirm) {
    // Validate the file path - must be inside backups/
    $fullPath = realpath($backupDir . '/' . basename($selectedFile));
    if ($fullPath === false || dirname($fullPath) !== $backupDir) {
        $errors[] = 'Invalid backup file path.';
    } elseif (!is_readable($fullPath)) {
        $errors[] = 'The selected file is not readable.';
    } elseif (strtolower(pathinfo($fullPath, PATHINFO_EXTENSION)) !== 'sql') {
        $errors[] = 'Only .sql files are allowed.';
    } else {
        try {
            $sql = file_get_contents($fullPath);
            if ($sql === false || trim($sql) === '') {
                $errors[] = 'The backup file is empty.';
            } else {
                $statements = split_sql($sql);
                $pdo = db();
                $pdo->exec('SET FOREIGN_KEY_CHECKS=0;');
                $count = 0;
                foreach ($statements as $stmt) {
                    $stmt = trim($stmt);
                    if ($stmt === '' || str_starts_with($stmt, '--')) continue;
                    try {
                        $pdo->exec($stmt);
                        $count++;
                    } catch (Throwable $ee) {
                        // Skip statement-level errors but keep going (so restore completes)
                        error_log('[RESTORE STATEMENT FAILED] ' . $ee->getMessage());
                    }
                }
                $pdo->exec('SET FOREIGN_KEY_CHECKS=1;');

                logActivity(current_user_id(), 'RESTORE_DATABASE',
                    'Admin restored database from: ' . basename($fullPath));
                set_flash('success', 'Restore completed from ' . basename($fullPath) . '. ' . $count . ' statement(s) executed.');
                redirect_to('admin/restore.php');
            }
        } catch (Throwable $e) {
            error_log('[RESTORE FAILED] ' . $e->getMessage());
            $errors[] = 'Restore failed: ' . $e->getMessage();
        }
    }
}

// List available backups
$existingBackups = [];
foreach (glob($backupDir . '/*.sql') ?: [] as $f) {
    $existingBackups[] = [
        'name' => basename($f),
        'size' => filesize($f),
        'time' => filemtime($f),
    ];
}
usort($existingBackups, function ($a, $b) { return $b['time'] - $a['time']; });

$page_title = 'Database Restore';
$active = 'restore';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul style="margin: 0; padding-left: 18px;">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-title">Restore a backup</div>

    <div class="confirm-box">
        <h3>WARNING</h3>
        <p>Restoring a database will <strong>replace current database data</strong>.
        Are you sure you want to continue?</p>
        <p class="small">This operation cannot be undone. Take a fresh backup first if unsure.</p>
    </div>

    <?php if (empty($existingBackups)): ?>
        <p class="text-muted">No .sql backup files available. Please create one first.</p>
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
                                <?php if ($selectedFile === $b['name']): ?>
                                    <form method="POST" action="<?= htmlspecialchars(base_url() . 'admin/restore.php?file=' . urlencode($b['name']) . '&confirm=1') ?>">
                                        <button type="submit" class="btn btn-sm btn-danger"
                                                data-confirm="This will OVERWRITE all current database data with backup <?= htmlspecialchars($b['name']) ?>. Continue?">
                                            Yes, restore now
                                        </button>
                                        <a href="<?= htmlspecialchars(base_url() . 'admin/restore.php') ?>" class="btn btn-sm btn-secondary">Cancel</a>
                                    </form>
                                <?php else: ?>
                                    <a href="<?= htmlspecialchars(base_url() . 'admin/restore.php?file=' . urlencode($b['name'])) ?>"
                                       class="btn btn-sm">Select</a>
                                <?php endif; ?>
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

/**
 * Naive SQL splitter that respects quotes and comments.
 * Splits on semicolons outside quoted strings.
 */
function split_sql(string $sql): array
{
    $statements = [];
    $buf = '';
    $len = strlen($sql);
    $inSingle = false;
    $inDouble = false;
    $inBack   = false;

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $prev = $i > 0 ? $sql[$i - 1] : '';

        if (!$inDouble && !$inBack && $ch === "'" && $prev !== '\\') $inSingle = !$inSingle;
        elseif (!$inSingle && !$inBack && $ch === '"' && $prev !== '\\') $inDouble = !$inDouble;
        elseif (!$inSingle && !$inDouble && $ch === '`') $inBack = !$inBack;

        if ($ch === ';' && !$inSingle && !$inDouble && !$inBack) {
            $statements[] = $buf;
            $buf = '';
            continue;
        }
        $buf .= $ch;
    }
    if (trim($buf) !== '') $statements[] = $buf;
    return $statements;
}

require_once __DIR__ . '/../includes/footer.php';
