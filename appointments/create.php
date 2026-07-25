<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';
require_once __DIR__ . '/_helpers.php';

$user = require_role('administrator', 'receptionist');
$errors = [];
$values = [
    'patient_id' => (string) ($_GET['patient_id'] ?? ''),
    'department_id' => '',
    'doctor_id' => '',
    'appointment_date' => date('Y-m-d'),
    'appointment_time' => '',
    'purpose' => '',
    'notes' => '',
];

$patients = database()->query(
    'SELECT id, patient_number, first_name, last_name, phone
     FROM patients WHERE status = "active" ORDER BY first_name, last_name'
)->fetchAll();
$departments = database()->query(
    'SELECT id, name FROM departments WHERE status = "active" ORDER BY name'
)->fetchAll();
$doctors = database()->query(
    'SELECT doctors.id, doctors.department_id, users.full_name, doctors.specialization
     FROM doctors INNER JOIN users ON users.id = doctors.user_id
     WHERE doctors.status = "active" AND users.status = "active"
     ORDER BY users.full_name'
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (array_keys($values) as $field) {
        $values[$field] = trim((string) ($_POST[$field] ?? ''));
    }

    $patientId = ctype_digit($values['patient_id']) ? (int) $values['patient_id'] : 0;
    $departmentId = ctype_digit($values['department_id']) ? (int) $values['department_id'] : 0;
    $doctorId = ctype_digit($values['doctor_id']) ? (int) $values['doctor_id'] : 0;

    $patientCheck = database()->prepare('SELECT COUNT(*) FROM patients WHERE id = :id AND status = "active"');
    $patientCheck->execute(['id' => $patientId]);
    if (!$patientCheck->fetchColumn()) {
        $errors[] = 'Select an active patient.';
    }

    $doctorCheck = database()->prepare(
        'SELECT COUNT(*) FROM doctors
         WHERE id = :id AND department_id = :department_id AND status = "active"'
    );
    $doctorCheck->execute(['id' => $doctorId, 'department_id' => $departmentId]);
    if (!$doctorCheck->fetchColumn()) {
        $errors[] = 'Select an active doctor from the selected department.';
    }

    if (!valid_iso_date($values['appointment_date'])
        || $values['appointment_date'] < date('Y-m-d')) {
        $errors[] = 'Select today or a future appointment date.';
    }

    $slots = available_appointment_slots($doctorId, $values['appointment_date']);
    $selectedSlot = null;
    foreach ($slots as $slot) {
        if ($slot['value'] === $values['appointment_time']) {
            $selectedSlot = $slot;
            break;
        }
    }
    if (!$selectedSlot) {
        $errors[] = 'The selected appointment slot is no longer available.';
    }
    if (mb_strlen($values['purpose']) > 255 || mb_strlen($values['notes']) > 3000) {
        $errors[] = 'Purpose or notes exceed the allowed length.';
    }

    if (!$errors && $selectedSlot) {
        try {
            database()->beginTransaction();
            $insert = database()->prepare(
                'INSERT INTO appointments
                    (appointment_number, patient_id, doctor_id, department_id,
                     appointment_date, appointment_time, duration_minutes,
                     purpose, notes, created_by, updated_by)
                 VALUES
                    (:number, :patient_id, :doctor_id, :department_id,
                     :appointment_date, :appointment_time, :duration,
                     :purpose, :notes, :created_by, :updated_by)'
            );
            $insert->execute([
                'number' => 'PENDING-' . bin2hex(random_bytes(8)),
                'patient_id' => $patientId,
                'doctor_id' => $doctorId,
                'department_id' => $departmentId,
                'appointment_date' => $values['appointment_date'],
                'appointment_time' => $values['appointment_time'],
                'duration' => $selectedSlot['duration'],
                'purpose' => $values['purpose'] ?: null,
                'notes' => $values['notes'] ?: null,
                'created_by' => (int) $user['id'],
                'updated_by' => (int) $user['id'],
            ]);
            $appointmentId = (int) database()->lastInsertId();
            $appointmentNumber = sprintf('APT-%s-%06d', date('Y'), $appointmentId);
            database()->prepare('UPDATE appointments SET appointment_number = :number WHERE id = :id')
                ->execute(['number' => $appointmentNumber, 'id' => $appointmentId]);
            audit_log('appointment.created', null, [
                'appointment_id' => $appointmentId,
                'appointment_number' => $appointmentNumber,
            ]);
            database()->commit();
            flash('success', "Appointment $appointmentNumber booked.");
            redirect('/appointments/?date=' . urlencode($values['appointment_date']));
        } catch (PDOException $exception) {
            if (database()->inTransaction()) {
                database()->rollBack();
            }
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $errors[] = 'That slot has just been booked. Please select another time.';
            } else {
                throw $exception;
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Book appointment | <?= escape(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css">
</head>
<body>
    <nav class="navbar navbar-dark bg-primary shadow-sm"><div class="container"><a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div></nav>
    <main class="container py-5"><div class="row justify-content-center"><div class="col-12 col-xl-9"><section class="form-card shadow-sm">
        <a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/appointments/">&larr; Appointments</a>
        <h1 class="h3 fw-bold mt-2">Book appointment</h1>
        <p class="text-secondary">Choose an active patient, doctor, date, and available schedule slot.</p>
        <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <?php if (!$patients || !$doctors): ?><div class="alert alert-warning">At least one active patient and scheduled doctor are required before booking.</div><?php endif; ?>
        <form method="post" data-appointment-form data-slots-url="<?= escape(APP_URL) ?>/appointments/slots.php">
            <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label" for="patient_id">Patient</label>
                    <select class="form-select" id="patient_id" name="patient_id" required>
                        <option value="">Select patient</option>
                        <?php foreach ($patients as $patient): ?><option value="<?= (int) $patient['id'] ?>" <?= (int) $values['patient_id'] === (int) $patient['id'] ? 'selected' : '' ?>><?= escape($patient['patient_number'] . ' — ' . $patient['first_name'] . ' ' . $patient['last_name'] . ' — ' . $patient['phone']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="department_id">Department</label>
                    <select class="form-select" id="department_id" name="department_id" required>
                        <option value="">Select department</option>
                        <?php foreach ($departments as $department): ?><option value="<?= (int) $department['id'] ?>" <?= (int) $values['department_id'] === (int) $department['id'] ? 'selected' : '' ?>><?= escape($department['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="doctor_id">Doctor</label>
                    <select class="form-select" id="doctor_id" name="doctor_id" required>
                        <option value="">Select doctor</option>
                        <?php foreach ($doctors as $doctor): ?><option value="<?= (int) $doctor['id'] ?>" data-department="<?= (int) $doctor['department_id'] ?>" <?= (int) $values['doctor_id'] === (int) $doctor['id'] ? 'selected' : '' ?>><?= escape($doctor['full_name'] . ' — ' . $doctor['specialization']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="appointment_date">Date</label>
                    <input class="form-control" id="appointment_date" name="appointment_date" type="date" min="<?= date('Y-m-d') ?>" value="<?= escape($values['appointment_date']) ?>" required>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="appointment_time">Available time</label>
                    <select class="form-select" id="appointment_time" name="appointment_time" data-selected="<?= escape($values['appointment_time']) ?>" required>
                        <option value="">Select doctor and date first</option>
                    </select>
                    <div class="form-text" data-slot-message></div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="purpose">Purpose or chief complaint</label>
                    <input class="form-control" id="purpose" name="purpose" maxlength="255" value="<?= escape($values['purpose']) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="notes">Booking notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="3" maxlength="3000"><?= escape($values['notes']) ?></textarea>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4"><button class="btn btn-primary" type="submit" <?= !$patients || !$doctors ? 'disabled' : '' ?>>Book appointment</button><a class="btn btn-outline-secondary" href="<?= escape(APP_URL) ?>/appointments/">Cancel</a></div>
        </form>
    </section></div></div></main>
    <script src="<?= escape(APP_URL) ?>/assets/js/appointments.js"></script>
</body>
</html>
