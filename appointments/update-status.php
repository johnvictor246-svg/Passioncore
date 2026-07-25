<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';
require_once __DIR__ . '/_helpers.php';

$user = require_role('administrator', 'receptionist', 'doctor');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}
verify_csrf();

$appointmentId = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
$nextStatus = trim((string) ($_POST['status'] ?? ''));
$returnDate = trim((string) ($_POST['return_date'] ?? date('Y-m-d')));
$returnDate = valid_iso_date($returnDate) ? $returnDate : date('Y-m-d');

$statement = database()->prepare(
    'SELECT appointments.*, doctors.user_id AS doctor_user_id
     FROM appointments INNER JOIN doctors ON doctors.id = appointments.doctor_id
     WHERE appointments.id = :id LIMIT 1'
);
$statement->execute(['id' => $appointmentId]);
$appointment = $statement->fetch();
if (!$appointment) {
    flash('danger', 'Appointment not found.');
    redirect('/appointments/?date=' . urlencode($returnDate));
}

$ownDoctor = $user['role_name'] === 'doctor'
    && (int) $appointment['doctor_user_id'] === (int) $user['id'];
$allowedActions = appointment_actions($user['role_name'], $appointment['status'], $ownDoctor);
if (!isset($allowedActions[$nextStatus])) {
    http_response_code(403);
    exit('This status change is not permitted.');
}

database()->beginTransaction();
try {
    $queueNumber = $appointment['queue_number'];
    $checkedInAt = $appointment['checked_in_at'];
    if ($nextStatus === 'checked_in') {
        $queueStatement = database()->prepare(
            'SELECT COALESCE(MAX(queue_number), 0) + 1
             FROM appointments WHERE doctor_id = :doctor_id AND appointment_date = :appointment_date'
        );
        $queueStatement->execute([
            'doctor_id' => (int) $appointment['doctor_id'],
            'appointment_date' => $appointment['appointment_date'],
        ]);
        $queueNumber = (int) $queueStatement->fetchColumn();
        $checkedInAt = date('Y-m-d H:i:s');
    }

    $update = database()->prepare(
        'UPDATE appointments
         SET status = :status, queue_number = :queue_number,
             checked_in_at = :checked_in_at, updated_by = :updated_by
         WHERE id = :id AND status = :current_status'
    );
    $update->execute([
        'status' => $nextStatus,
        'queue_number' => $queueNumber,
        'checked_in_at' => $checkedInAt,
        'updated_by' => (int) $user['id'],
        'id' => $appointmentId,
        'current_status' => $appointment['status'],
    ]);
    if ($update->rowCount() !== 1) {
        throw new RuntimeException('The appointment was changed by another user.');
    }
    audit_log('appointment.status_changed', null, [
        'appointment_id' => (int) $appointmentId,
        'from' => $appointment['status'],
        'to' => $nextStatus,
        'queue_number' => $queueNumber,
    ]);
    database()->commit();
    flash('success', 'Appointment marked ' . appointment_status_label($nextStatus) . '.');
} catch (Throwable $exception) {
    if (database()->inTransaction()) {
        database()->rollBack();
    }
    flash('danger', 'The appointment could not be updated. Please try again.');
}

redirect('/appointments/?date=' . urlencode($returnDate));
