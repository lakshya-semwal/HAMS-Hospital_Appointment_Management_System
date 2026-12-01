<?php
/**
 * includes/logger.php
 * --------------------
 * Centralised activity logging helper.
 *
 * logActivity($userId, $action, $description)
 *
 * The function never throws - logging must never break the main request.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Persist an audit-log row in `activity_logs`.
 *
 * @param int|null    $userId       ID of the user performing the action (nullable for system events).
 * @param string      $action       Short action key (LOGIN, LOGOUT, BOOK_APPOINTMENT, ...).
 * @param string|null $description  Free-text description.
 * @return void
 */
function logActivity(?int $userId, string $action, ?string $description = null): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO activity_logs (user_id, action, description, ip_address)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $action,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? 'CLI',
        ]);
    } catch (Throwable $e) {
        // Logging must never break the user request
        error_log('[LOGGER FAILED] ' . $e->getMessage());
    }
}
