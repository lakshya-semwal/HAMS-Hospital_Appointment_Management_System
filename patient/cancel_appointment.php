<?php
/**
 * patient/cancel_appointment.php
 * ------------------------------
 * Patient: cancels their own appointment (only if status is Pending or Approved).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('patient');
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/logger.php';

$userId    = current_user_id();
$patientId = patient_id_for($userId);

if (!$patientId) {
    set_flash('error', 'Patient profile not found.');
    redirect_to('logout.php');
}

$apptId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = db()->prepare(
    'SELECT * FROM appointments WHERE id = ? AND patient_id = ?'
);
$stmt->execute([$apptId, $patientId]);
$appt = $stmt->fetch();

if (!$appt) {
    set_flash('error', 'Appointment not found or it does not belong to you.');
    redirect_to('patient/appointments.php');
}

if (!in_array($appt['status'], ['Pending','Approved'], true)) {
    set_flash('error', 'Only Pending or Approved appointments can be cancelled.');
    redirect_to('patient/appointments.php');
}

try {
    $stmt = db()->prepare("UPDATE appointments SET status='Cancelled' WHERE id=?");
    $stmt->execute([$apptId]);
    logActivity($userId, 'CANCEL_APPOINTMENT', 'Patient cancelled appointment #' . $apptId);
    set_flash('success', 'Appointment cancelled.');
} catch (Throwable $e) {
    error_log('[PATIENT CANCEL] ' . $e->getMessage());
    set_flash('error', 'Could not cancel appointment.');
}

redirect_to('patient/appointments.php');
