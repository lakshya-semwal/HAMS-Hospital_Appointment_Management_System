<?php
/**
 * admin/delete_backup.php
 * ----------------------
 * Admin-only: deletes an existing .sql backup file in the backups/ folder.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/logger.php';

$file = clean($_GET['file'] ?? '');
$backupDir = realpath(__DIR__ . '/../backups');
$fullPath = realpath($backupDir . '/' . basename($file));

if ($fullPath === false || dirname($fullPath) !== $backupDir) {
    set_flash('error', 'Invalid backup file.');
    redirect_to('admin/backup.php');
}

if (!is_file($fullPath)) {
    set_flash('error', 'File not found.');
    redirect_to('admin/backup.php');
}

if (strtolower(pathinfo($fullPath, PATHINFO_EXTENSION)) !== 'sql') {
    set_flash('error', 'Only .sql files can be managed.');
    redirect_to('admin/backup.php');
}

if (@unlink($fullPath)) {
    logActivity(current_user_id(), 'DELETE_BACKUP', 'Admin deleted backup: ' . basename($fullPath));
    set_flash('success', 'Backup deleted: ' . basename($fullPath));
} else {
    set_flash('error', 'Could not delete the file (check permissions).');
}

redirect_to('admin/backup.php');
