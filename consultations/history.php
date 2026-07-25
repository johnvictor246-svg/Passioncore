<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';

require_role('administrator', 'doctor', 'nurse');
$patientId = filter_input(INPUT_GET, 'patient_id', FILTER_VALIDATE_INT);
$patientStatement = database()->prepare('SELECT id, patient_number, first_name, last_name, date_of_birth, allergies FROM patients WHERE id = :id LIMIT 1');
$patientStatement->execute(['id' => $patientId]);
$patient = $patientStatement->fetch();
if (!$patient) {
    http_response_code(404);
    exit('Patient not found.');
}
$statement = database()->prepare(
    'SELECT consultations.id, consultations.status, consultations.diagnosis,
            consultations.treatment_plan, consultations.follow_up_date,
            appointments.appointment_date, appointments.appointment_time,
            users.full_name AS doctor_name, departments.name AS department_name
     FROM consultations
     INNER JOIN appointments ON appointments.id = consultations.appointment_id
     INNER JOIN doctors ON doctors.id = consultations.doctor_id
     INNER JOIN users ON users.id = doctors.user_id
     INNER JOIN departments ON departments.id = appointments.department_id
     WHERE consultations.patient_id = :patient_id
     ORDER BY appointments.appointment_date DESC, appointments.appointment_time DESC'
);
$statement->execute(['patient_id' => $patientId]);
$history = $statement->fetchAll();
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Clinical history | <?= escape(APP_NAME) ?></title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css"></head>
<body><nav class="navbar navbar-dark bg-primary shadow-sm"><div class="container"><a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div></nav>
<main class="container py-4 py-md-5">
    <a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/patients/view.php?id=<?= (int) $patientId ?>">&larr; Patient record</a><h1 class="h2 fw-bold mt-2 mb-1">Clinical history</h1><p class="text-secondary"><?= escape($patient['patient_number'] . ' · ' . $patient['first_name'] . ' ' . $patient['last_name']) ?></p>
    <?php if ($patient['allergies']): ?><div class="alert alert-danger"><strong>Allergy alert:</strong> <?= nl2br(escape($patient['allergies'])) ?></div><?php endif; ?>
    <div class="row g-3 mt-1">
        <?php if (!$history): ?><div class="col-12"><div class="detail-card shadow-sm text-center text-secondary">No consultations recorded.</div></div><?php endif; ?>
        <?php foreach ($history as $record): ?><div class="col-12"><section class="detail-card shadow-sm"><div class="d-flex flex-column flex-md-row justify-content-between gap-2"><div><h2 class="h5 mb-1"><?= escape(date('d M Y, g:i A', strtotime($record['appointment_date'] . ' ' . $record['appointment_time']))) ?></h2><p class="text-secondary mb-3"><?= escape($record['doctor_name'] . ' · ' . $record['department_name']) ?></p></div><span class="badge align-self-md-start text-bg-<?= $record['status'] === 'finalized' ? 'success' : 'warning' ?>"><?= escape(ucfirst($record['status'])) ?></span></div><p><strong>Diagnosis:</strong><br><?= $record['diagnosis'] ? nl2br(escape($record['diagnosis'])) : 'Not recorded' ?></p><p><strong>Treatment:</strong><br><?= $record['treatment_plan'] ? nl2br(escape($record['treatment_plan'])) : 'Not recorded' ?></p><a class="btn btn-sm btn-outline-primary" href="<?= escape(APP_URL) ?>/consultations/view.php?id=<?= (int) $record['id'] ?>">Open record</a></section></div><?php endforeach; ?>
    </div>
</main></body></html>
