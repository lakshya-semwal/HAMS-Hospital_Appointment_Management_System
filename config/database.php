<?php
/**
 * config/database.php
 * --------------------
 * Central database connection using PHP PDO (PHP 8+).
 * Edit the credentials below to match your local XAMPP / WAMP setup.
 */

declare(strict_types=1);

// ====== EDIT THESE FOR YOUR LOCAL MACHINE IF NEEDED =====================
const DB_HOST    = '127.0.0.1';
const DB_NAME    = 'hospital_appointment_system';
const DB_USER    = 'root';        // default XAMPP user
const DB_PASS    = '';            // default XAMPP password is empty
const DB_CHARSET = 'utf8mb4';
// =======================================================================

/**
 * Returns a shared PDO connection (singleton-style helper).
 *
 * @return PDO
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_PERSISTENT         => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // Never expose raw connection error to end users
        http_response_code(500);
        error_log('[DB CONNECTION FAILED] ' . $e->getMessage());
        die(
            '<h2>Database connection failed</h2>'
            . '<p>Please make sure MySQL is running and the credentials in '
            . '<code>config/database.php</code> are correct.</p>'
            . '<p>Import <code>database.sql</code> via phpMyAdmin first.</p>'
        );
    }

    return $pdo;
}
