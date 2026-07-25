<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';
require_once dirname(__DIR__) . '/appointments/_helpers.php';

$user = require_role('doctor', 'nurse');
$appointmentId = filter_input(INPUT_GET, 'appointment_id', FILTER_VALIDATE_INT);
$statement = database()->prepare(
    'SELECT appointments.id, appointments.status, appointments.patient_id, appointments.doctor_id,
            appointments.appointment_number, patients.patient_number, patients.first_name,
            patients.last_name, patients.date_of_birth, patients.allergies, users.full_name AS doctor_name
     FROM appointments
     INNER JOIN patients ON patients.id = appointments.patient_id
     INNER JOIN doctors ON doctors.id = appointments.doctor_id
     INNER JOIN users ON users.id = doctors.user_id
     WHERE appointments.id = :id LIMIT 1'
);
$statement->execute(['id' => $appointmentId]);
$appointment = $statement->fetch();
if (!$appointment) {
    http_response_code(404);
    exit('Appointment not found.');
}
if ($user['role_name'] === 'doctor'
    && doctor_id_for_user((int) $user['id']) !== (int) $appointment['doctor_id']) {
    http_response_code(403);
    exit('Access denied.');
}

$findVitals = database()->prepare('SELECT * FROM vital_signs WHERE appointment_id = :appointment_id LIMIT 1');
$findVitals->execute(['appointment_id' => $appointmentId]);
$vitals = $findVitals->fetch() ?: [];
$fields = [
    'temperature_c', 'pulse_bpm', 'respiratory_rate', 'systolic_bp',
    'diastolic_bp', 'oxygen_saturation', 'weight_kg', 'height_cm', 'notes',
];
$values = [];
foreach ($fields as $field) {
    $values[$field] = (string) ($vitals[$field] ?? '');
}
$errors = [];
$canEdit = in_array($appointment['status'], ['checked_in', 'in_consultation'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canEdit) {
        http_response_code(403);
        exit('Vital signs are locked after the consultation is completed.');
    }
    verify_csrf();
    foreach ($fields as $field) {
        $values[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $ranges = [
        'temperature_c' => [30, 45, 'Temperature'],
        'pulse_bpm' => [20, 250, 'Pulse'],
        'respiratory_rate' => [5, 80, 'Respiratory rate'],
        'systolic_bp' => [50, 260, 'Systolic blood pressure'],
        'diastolic_bp' => [30, 180, 'Diastolic blood pressure'],
        'oxygen_saturation' => [50, 100, 'Oxygen saturation'],
        'weight_kg' => [1, 500, 'Weight'],
        'height_cm' => [30, 250, 'Height'],
    ];
    foreach ($ranges as $field => [$minimum, $maximum, $label]) {
        if ($values[$field] !== ''
            && (!is_numeric($values[$field]) || (float) $values[$field] < $minimum || (float) $values[$field] > $maximum)) {
            $errors[] = "$label must be between $minimum and $maximum.";
        }
    }
    if (mb_strlen($values['notes']) > 1000) {
        $errors[] = 'Vital-sign notes must contain no more than 1,000 characters.';
    }
    if (!array_filter($values, static fn(string $value): bool => $value !== '')) {
        $errors[] = 'Enter at least one vital sign or note.';
    }

    if (!$errors) {
        $bmi = null;
        if ((float) $values['weight_kg'] > 0 && (float) $values['height_cm'] > 0) {
            $heightM = (float) $values['height_cm'] / 100;
            $bmi = round((float) $values['weight_kg'] / ($heightM * $heightM), 2);
        }
        $save = database()->prepare(
            'INSERT INTO vital_signs
                (appointment_id, patient_id, temperature_c, pulse_bpm, respiratory_rate,
                 systolic_bp, diastolic_bp, oxygen_saturation, weight_kg, height_cm,
                 bmi, notes, recorded_by)
             VALUES
                (:appointment_id, :patient_id, :temperature_c, :pulse_bpm, :respiratory_rate,
                 :systolic_bp, :diastolic_bp, :oxygen_saturation, :weight_kg, :height_cm,
                 :bmi, :notes, :recorded_by)
             ON DUPLICATE KEY UPDATE
                temperature_c = VALUES(temperature_c), pulse_bpm = VALUES(pulse_bpm),
                respiratory_rate = VALUES(respiratory_rate), systolic_bp = VALUES(systolic_bp),
                diastolic_bp = VALUES(diastolic_bp), oxygen_saturation = VALUES(oxygen_saturation),
                weight_kg = VALUES(weight_kg), height_cm = VALUES(height_cm), bmi = VALUES(bmi),
                notes = VALUES(notes), recorded_by = VALUES(recorded_by), recorded_at = CURRENT_TIMESTAMP'
        );
        $data = [
            'appointment_id' => $appointmentId,
            'patient_id' => (int) $appointment['patient_id'],
            'bmi' => $bmi,
            'recorded_by' => (int) $user['id'],
        ];
        foreach ($fields as $field) {
            $data[$field] = $values[$field] === '' ? null : $values[$field];
        }
        $save->execute($data);
        audit_log('vitals.recorded', null, [
            'appointment_id' => (int) $appointmentId,
            'patient_id' => (int) $appointment['patient_id'],
        ]);
        flash('success', 'Vital signs saved.');
        redirect('/consultations/vitals.php?appointment_id=' . (int) $appointmentId);
    }
}
$flash = pull_flash();
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Vital signs | <?= escape(APP_NAME) ?></title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css"></head>
<body><nav class="navbar navbar-dark bg-primary shadow-sm"><div class="container"><a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div></nav>
<main class="container py-5"><div class="row justify-content-center"><div class="col-12 col-xl-9"><section class="form-card shadow-sm">
    <a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/consultations/">&larr; Clinical records</a>
    <h1 class="h3 fw-bold mt-2">Vital signs</h1><p class="text-secondary"><?= escape($appointment['patient_number'] . ' · ' . $appointment['first_name'] . ' ' . $appointment['last_name']) ?></p>
    <?php if ($appointment['allergies']): ?><div class="alert alert-danger"><strong>Allergy alert:</strong> <?= nl2br(escape($appointment['allergies'])) ?></div><?php endif; ?>
    <?php if ($flash): ?><div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post"><input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>"><fieldset <?= $canEdit ? '' : 'disabled' ?>><div class="row g-3">
        <div class="col-6 col-md-3"><label class="form-label" for="temperature_c">Temperature °C</label><input class="form-control" id="temperature_c" name="temperature_c" type="number" min="30" max="45" step="0.1" value="<?= escape($values['temperature_c']) ?>"></div>
        <div class="col-6 col-md-3"><label class="form-label" for="pulse_bpm">Pulse bpm</label><input class="form-control" id="pulse_bpm" name="pulse_bpm" type="number" min="20" max="250" value="<?= escape($values['pulse_bpm']) ?>"></div>
        <div class="col-6 col-md-3"><label class="form-label" for="respiratory_rate">Respiratory rate</label><input class="form-control" id="respiratory_rate" name="respiratory_rate" type="number" min="5" max="80" value="<?= escape($values['respiratory_rate']) ?>"></div>
        <div class="col-6 col-md-3"><label class="form-label" for="oxygen_saturation">SpO₂ %</label><input class="form-control" id="oxygen_saturation" name="oxygen_saturation" type="number" min="50" max="100" step="0.1" value="<?= escape($values['oxygen_saturation']) ?>"></div>
        <div class="col-6 col-md-3"><label class="form-label" for="systolic_bp">Systolic BP</label><input class="form-control" id="systolic_bp" name="systolic_bp" type="number" min="50" max="260" value="<?= escape($values['systolic_bp']) ?>"></div>
        <div class="col-6 col-md-3"><label class="form-label" for="diastolic_bp">Diastolic BP</label><input class="form-control" id="diastolic_bp" name="diastolic_bp" type="number" min="30" max="180" value="<?= escape($values['diastolic_bp']) ?>"></div>
        <div class="col-6 col-md-3"><label class="form-label" for="weight_kg">Weight kg</label><input class="form-control" id="weight_kg" name="weight_kg" type="number" min="1" max="500" step="0.01" value="<?= escape($values['weight_kg']) ?>"></div>
        <div class="col-6 col-md-3"><label class="form-label" for="height_cm">Height cm</label><input class="form-control" id="height_cm" name="height_cm" type="number" min="30" max="250" step="0.01" value="<?= escape($values['height_cm']) ?>"></div>
        <div class="col-12"><label class="form-label" for="notes">Notes</label><textarea class="form-control" id="notes" name="notes" rows="3" maxlength="1000"><?= escape($values['notes']) ?></textarea></div>
    </div><?php if ($canEdit): ?><button class="btn btn-primary mt-4">Save vital signs</button><?php endif; ?></fieldset></form>
    <?php if (!$canEdit): ?><p class="text-secondary mt-3 mb-0">Vital signs are locked because this appointment is complete.</p><?php endif; ?>
</section></div></div></main></body></html>
