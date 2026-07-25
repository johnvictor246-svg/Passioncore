<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';
require_once dirname(__DIR__) . '/appointments/_helpers.php';

$user = require_role('doctor');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}
verify_csrf();

$appointmentId = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
$doctorId = doctor_id_for_user((int) $user['id']);
$statement = database()->prepare(
    'SELECT id, patient_id, doctor_id, status FROM appointments
     WHERE id = :id AND doctor_id = :doctor_id LIMIT 1'
);
$statement->execute(['id' => $appointmentId, 'doctor_id' => $doctorId ?? 0]);
$appointment = $statement->fetch();

if (!$appointment || !in_array($appointment['status'], ['checked_in', 'in_consultation'], true)) {
    http_response_code(403);
    exit('This consultation cannot be started.');
}

database()->beginTransaction();
try {
    $find = database()->prepare('SELECT id FROM consultations WHERE appointment_id = :appointment_id LIMIT 1');
    $find->execute(['appointment_id' => $appointmentId]);
    $consultationId = $find->fetchColumn();

    if (!$consultationId) {
        $insert = database()->prepare(
            'INSERT INTO consultations (appointment_id, patient_id, doctor_id)
             VALUES (:appointment_id, :patient_id, :doctor_id)'
        );
        $insert->execute([
            'appointment_id' => $appointmentId,
            'patient_id' => (int) $appointment['patient_id'],
            'doctor_id' => (int) $appointment['doctor_id'],
        ]);
        $consultationId = (int) database()->lastInsertId();
        audit_log('consultation.started', null, [
            'consultation_id' => $consultationId,
            'appointment_id' => (int) $appointmentId,
        ]);
    }

    if ($appointment['status'] === 'checked_in') {
        database()->prepare(
            'UPDATE appointments SET status = "in_consultation", updated_by = :user_id WHERE id = :id'
        )->execute(['user_id' => (int) $user['id'], 'id' => $appointmentId]);
    }
    database()->commit();
    redirect('/consultations/edit.php?id=' . (int) $consultationId);
} catch (Throwable $exception) {
    if (database()->inTransaction()) {
        database()->rollBack();
    }
    throw $exception;
}
