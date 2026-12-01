<?php
/**
 * includes/functions.php
 * ------------------------
 * Small utility helpers shared across pages.
 */

declare(strict_types=1);

/**
 * Escape output for safe HTML rendering.
 */
function e(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate a small flashed message stored in session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/**
 * Sanitise a string input (trim only - escaping is via prepared statements).
 */
function clean(?string $v): string
{
    return trim((string)($v ?? ''));
}

/**
 * Validate an email format.
 */
function valid_email(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate a phone (10-15 digits, optional +).
 */
function valid_phone(string $phone): bool
{
    return (bool) preg_match('/^\+?[0-9]{10,15}$/', $phone);
}

/**
 * Validate a date in YYYY-MM-DD form.
 */
function valid_date(string $date): bool
{
    $ts = strtotime($date);
    return $ts !== false && date('Y-m-d', $ts) === $date;
}

/**
 * Validate a time in HH:MM form.
 */
function valid_time(string $time): bool
{
    return (bool) preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $time);
}

/**
 * Format a date for display.
 */
function fmt_date(?string $date): string
{
    if (!$date) return '-';
    $ts = strtotime($date);
    return $ts ? date('d M Y', $ts) : e($date);
}

/**
 * Format a time for display.
 */
function fmt_time(?string $time): string
{
    if (!$time) return '-';
    $ts = strtotime($time);
    return $ts ? date('h:i A', $ts) : e($time);
}

/**
 * Format a datetime for display.
 */
function fmt_datetime(?string $dt): string
{
    if (!$dt) return '-';
    $ts = strtotime($dt);
    return $ts ? date('d M Y, h:i A', $ts) : e($dt);
}

/**
 * Inline SVG icon for dashboard stat cards (Feather-style).
 */
function stat_icon(string $name): string
{
    $paths = [
        'patients'    => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'doctors'     => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
        'calendar'    => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'clock'       => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'check'       => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        'x'           => '<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>',
        'check-circle'=> '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        'activity'    => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
        'list'        => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
    ];

    $d = $paths[$name] ?? $paths['activity'];

    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" '
         . 'stroke="currentColor" stroke-width="2" stroke-linecap="round" '
         . 'stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

/**
 * Map appointment status to a CSS badge class.
 */
function status_badge_class(string $status): string
{
    return match (strtolower($status)) {
        'pending'   => 'badge-warning',
        'approved'  => 'badge-success',
        'cancelled' => 'badge-danger',
        'completed' => 'badge-info',
        default     => 'badge-secondary',
    };
}

/**
 * Get patient_id for a given user_id (logged-in patient).
 */
function patient_id_for(int $userId): int
{
    $stmt = db()->prepare('SELECT id FROM patients WHERE user_id = ?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ? (int) $row['id'] : 0;
}

/**
 * Get doctor_id for a given user_id (logged-in doctor).
 */
function doctor_id_for(int $userId): int
{
    $stmt = db()->prepare('SELECT id FROM doctors WHERE user_id = ?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ? (int) $row['id'] : 0;
}

/**
 * Build a patient selector of all available doctors.
 */
function get_all_doctors(): array
{
    $sql = 'SELECT d.id, u.name, u.email, u.phone, d.specialization,
                   d.qualification, d.experience, d.consultation_fee, d.availability
            FROM doctors d
            JOIN users u ON u.id = d.user_id
            ORDER BY d.specialization, u.name';
    return db()->query($sql)->fetchAll();
}

/**
 * Build a list of appointments for a doctor with patient info.
 */
function appointments_for_doctor(int $doctorId, ?string $filter = null): array
{
    $sql = 'SELECT a.*, u.name AS patient_name, u.email AS patient_email, u.phone AS patient_phone
            FROM appointments a
            JOIN patients p ON p.id = a.patient_id
            JOIN users u ON u.id = p.user_id
            WHERE a.doctor_id = ?';
    $params = [$doctorId];

    if ($filter && $filter !== 'all') {
        $sql .= ' AND a.status = ?';
        $params[] = ucfirst($filter);
    }

    $sql .= ' ORDER BY a.appointment_date DESC, a.appointment_time DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Build a list of appointments for a patient with doctor info.
 */
function appointments_for_patient(int $patientId, ?string $filter = null): array
{
    $sql = 'SELECT a.*, u.name AS doctor_name, d.specialization AS doctor_specialization
            FROM appointments a
            JOIN doctors d ON d.id = a.doctor_id
            JOIN users u ON u.id = d.user_id
            WHERE a.patient_id = ?';
    $params = [$patientId];

    if ($filter && $filter !== 'all') {
        $sql .= ' AND a.status = ?';
        $params[] = ucfirst($filter);
    }

    $sql .= ' ORDER BY a.appointment_date DESC, a.appointment_time DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Admin: dashboard statistics.
 */
function admin_stats(): array
{
    $stats = [];

    $stats['total_patients'] = (int) db()->query('SELECT COUNT(*) FROM patients')->fetchColumn();
    $stats['total_doctors']  = (int) db()->query('SELECT COUNT(*) FROM doctors')->fetchColumn();
    $stats['total_appts']    = (int) db()->query('SELECT COUNT(*) FROM appointments')->fetchColumn();
    $stats['pending']        = (int) db()->query("SELECT COUNT(*) FROM appointments WHERE status='Pending'")->fetchColumn();
    $stats['approved']       = (int) db()->query("SELECT COUNT(*) FROM appointments WHERE status='Approved'")->fetchColumn();
    $stats['cancelled']      = (int) db()->query("SELECT COUNT(*) FROM appointments WHERE status='Cancelled'")->fetchColumn();
    $stats['completed']      = (int) db()->query("SELECT COUNT(*) FROM appointments WHERE status='Completed'")->fetchColumn();
    $stats['total_logs']     = (int) db()->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn();

    return $stats;
}

/**
 * Patient: dashboard statistics.
 */
function patient_stats(int $patientId): array
{
    $stmt = db()->prepare(
        'SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS approved,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS cancelled,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS completed
         FROM appointments WHERE patient_id = ?'
    );
    $stmt->execute(['Pending', 'Approved', 'Cancelled', 'Completed', $patientId]);
    $row = $stmt->fetch();
    return [
        'total'     => (int) $row['total'],
        'pending'    => (int) $row['pending'],
        'approved'   => (int) $row['approved'],
        'cancelled'  => (int) $row['cancelled'],
        'completed'  => (int) $row['completed'],
    ];
}

/**
 * Doctor: dashboard statistics.
 */
function doctor_stats(int $doctorId): array
{
    $stmt = db()->prepare(
        'SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS approved,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS cancelled,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS completed
         FROM appointments WHERE doctor_id = ?'
    );
    $stmt->execute(['Pending', 'Approved', 'Cancelled', 'Completed', $doctorId]);
    $row = $stmt->fetch();
    return [
        'total'     => (int) $row['total'],
        'pending'    => (int) $row['pending'],
        'approved'   => (int) $row['approved'],
        'cancelled'  => (int) $row['cancelled'],
        'completed'  => (int) $row['completed'],
    ];
}
