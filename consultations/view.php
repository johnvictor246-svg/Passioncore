<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';

$user = require_role('administrator', 'doctor', 'nurse');
$consultationId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$statement = database()->prepare(
    'SELECT consultations.*, appointments.appointment_number, appointments.appointment_date,
            appointments.appointment_time, patients.patient_number, patients.first_name,
            patients.last_name, patients.allergies, users.full_name AS doctor_name,
            departments.name AS department_name
     FROM consultations
     INNER JOIN appointments ON appointments.id = consultations.appointment_id
     INNER JOIN patients ON patients.id = consultations.patient_id
     INNER JOIN doctors ON doctors.id = consultations.doctor_id
     INNER JOIN users ON users.id = doctors.user_id
     INNER JOIN departments ON departments.id = appointments.department_id
     WHERE consultations.id = :id LIMIT 1'
);
$statement->execute(['id' => $consultationId]);
$consultation = $statement->fetch();
if (!$consultation) {
    http_response_code(404);
    exit('Consultation not found.');
}
$vitalsStatement = database()->prepare('SELECT * FROM vital_signs WHERE appointment_id = :appointment_id');
$vitalsStatement->execute(['appointment_id' => (int) $consultation['appointment_id']]);
$vitals = $vitalsStatement->fetch();
$flash = pull_flash();
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Clinical record | <?= escape(APP_NAME) ?></title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css"></head>
<body><nav class="navbar navbar-dark bg-primary shadow-sm"><div class="container"><a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div></nav>
<main class="container py-4 py-md-5">
    <?php if ($flash): ?><div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div><?php endif; ?>
    <a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/consultations/history.php?patient_id=<?= (int) $consultation['patient_id'] ?>">&larr; Patient history</a>
    <div class="d-flex justify-content-between align-items-start gap-3 mt-2 mb-4"><div><h1 class="h2 fw-bold mb-1"><?= escape($consultation['first_name'] . ' ' . $consultation['last_name']) ?></h1><p class="text-secondary mb-0"><?= escape($consultation['patient_number'] . ' · ' . date('d M Y, g:i A', strtotime($consultation['appointment_date'] . ' ' . $consultation['appointment_time']))) ?></p></div><div class="d-flex flex-wrap gap-2 align-items-center"><?php if ($user['role_name'] === 'doctor' && $consultation['status'] === 'finalized'): ?><a class="btn btn-outline-primary" href="<?= escape(APP_URL) ?>/laboratory/create.php?consultation_id=<?= (int) $consultation['id'] ?>">Lab order</a><a class="btn btn-primary" href="<?= escape(APP_URL) ?>/prescriptions/create.php?consultation_id=<?= (int) $consultation['id'] ?>">Prescription</a><?php endif; ?><span class="badge text-bg-<?= $consultation['status'] === 'finalized' ? 'success' : 'warning' ?>"><?= escape(ucfirst($consultation['status'])) ?></span></div></div>
    <?php if ($consultation['allergies']): ?><div class="alert alert-danger"><strong>Allergy alert:</strong> <?= nl2br(escape($consultation['allergies'])) ?></div><?php endif; ?>
    <div class="row g-4">
        <div class="col-12 col-lg-8"><section class="detail-card shadow-sm"><h2 class="h5">Consultation</h2><dl class="clinical-list">
            <div><dt>Doctor</dt><dd><?= escape($consultation['doctor_name'] . ' · ' . $consultation['department_name']) ?></dd></div>
            <div><dt>Chief complaint</dt><dd><?= $consultation['chief_complaint'] ? nl2br(escape($consultation['chief_complaint'])) : 'Not recorded' ?></dd></div>
            <div><dt>Symptoms and history</dt><dd><?= $consultation['symptoms'] ? nl2br(escape($consultation['symptoms'])) : 'Not recorded' ?></dd></div>
            <div><dt>Examination</dt><dd><?= $consultation['examination_notes'] ? nl2br(escape($consultation['examination_notes'])) : 'Not recorded' ?></dd></div>
            <div><dt>Diagnosis</dt><dd><?= $consultation['diagnosis'] ? nl2br(escape($consultation['diagnosis'])) : 'Not recorded' ?></dd></div>
            <div><dt>Treatment plan</dt><dd><?= $consultation['treatment_plan'] ? nl2br(escape($consultation['treatment_plan'])) : 'Not recorded' ?></dd></div>
            <div><dt>Follow-up</dt><dd><?= $consultation['follow_up_date'] ? escape(date('d M Y', strtotime($consultation['follow_up_date']))) : 'Not scheduled' ?></dd></div>
        </dl></section></div>
        <div class="col-12 col-lg-4"><section class="detail-card shadow-sm"><h2 class="h5">Vital signs</h2><?php if (!$vitals): ?><p class="text-secondary mb-0">Not recorded</p><?php else: ?><dl class="detail-list"><div><dt>BP</dt><dd><?= escape(($vitals['systolic_bp'] && $vitals['diastolic_bp']) ? $vitals['systolic_bp'] . '/' . $vitals['diastolic_bp'] : '—') ?></dd></div><div><dt>Pulse</dt><dd><?= escape($vitals['pulse_bpm'] ? $vitals['pulse_bpm'] . ' bpm' : '—') ?></dd></div><div><dt>Temperature</dt><dd><?= escape($vitals['temperature_c'] ? $vitals['temperature_c'] . ' °C' : '—') ?></dd></div><div><dt>SpO₂</dt><dd><?= escape($vitals['oxygen_saturation'] ? $vitals['oxygen_saturation'] . '%' : '—') ?></dd></div><div><dt>BMI</dt><dd><?= escape((string) ($vitals['bmi'] ?: '—')) ?></dd></div></dl><?php endif; ?></section></div>
    </div>
</main></body></html>
