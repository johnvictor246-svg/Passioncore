<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';
require_once dirname(__DIR__) . '/appointments/_helpers.php';

$user = require_role('doctor');
$consultationId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$doctorId = doctor_id_for_user((int) $user['id']);
$statement = database()->prepare(
    'SELECT consultations.*, appointments.appointment_number, appointments.appointment_date,
            appointments.appointment_time, appointments.status AS appointment_status,
            patients.patient_number, patients.first_name, patients.last_name,
            patients.date_of_birth, patients.blood_group, patients.allergies, patients.medical_notes
     FROM consultations
     INNER JOIN appointments ON appointments.id = consultations.appointment_id
     INNER JOIN patients ON patients.id = consultations.patient_id
     WHERE consultations.id = :id AND consultations.doctor_id = :doctor_id LIMIT 1'
);
$statement->execute(['id' => $consultationId, 'doctor_id' => $doctorId ?? 0]);
$consultation = $statement->fetch();
if (!$consultation) {
    http_response_code(404);
    exit('Consultation not found.');
}
if ($consultation['status'] === 'finalized') {
    redirect('/consultations/view.php?id=' . (int) $consultationId);
}
if ($consultation['appointment_status'] !== 'in_consultation') {
    http_response_code(409);
    exit('This consultation cannot be edited because the appointment is not in consultation.');
}

$fields = ['chief_complaint', 'symptoms', 'examination_notes', 'diagnosis', 'treatment_plan', 'follow_up_date', 'clinical_notes'];
$values = [];
foreach ($fields as $field) {
    $values[$field] = (string) ($consultation[$field] ?? '');
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($fields as $field) {
        $values[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $action = (string) ($_POST['action'] ?? 'draft');
    if (!in_array($action, ['draft', 'finalize'], true)) {
        $errors[] = 'Select a valid action.';
    }
    foreach (['chief_complaint' => 1000, 'symptoms' => 5000, 'examination_notes' => 5000, 'diagnosis' => 5000, 'treatment_plan' => 5000, 'clinical_notes' => 5000] as $field => $limit) {
        if (mb_strlen($values[$field]) > $limit) {
            $errors[] = 'One or more clinical fields exceed the allowed length.';
            break;
        }
    }
    if ($values['follow_up_date'] !== ''
        && (!valid_iso_date($values['follow_up_date']) || $values['follow_up_date'] < date('Y-m-d'))) {
        $errors[] = 'Follow-up date must be today or a future date.';
    }
    if ($action === 'finalize') {
        if ($values['chief_complaint'] === '') {
            $errors[] = 'Chief complaint is required before finalization.';
        }
        if ($values['diagnosis'] === '') {
            $errors[] = 'Diagnosis is required before finalization.';
        }
        if ($values['treatment_plan'] === '') {
            $errors[] = 'Treatment plan is required before finalization.';
        }
    }

    if (!$errors) {
        database()->beginTransaction();
        try {
            $status = $action === 'finalize' ? 'finalized' : 'draft';
            $update = database()->prepare(
                'UPDATE consultations SET chief_complaint = :chief_complaint,
                 symptoms = :symptoms, examination_notes = :examination_notes,
                 diagnosis = :diagnosis, treatment_plan = :treatment_plan,
                 follow_up_date = :follow_up_date, clinical_notes = :clinical_notes,
                 status = :status, finalized_at = :finalized_at WHERE id = :id'
            );
            $data = ['id' => $consultationId, 'status' => $status, 'finalized_at' => $action === 'finalize' ? date('Y-m-d H:i:s') : null];
            foreach ($fields as $field) {
                $data[$field] = $values[$field] === '' ? null : $values[$field];
            }
            $update->execute($data);
            if ($action === 'finalize') {
                database()->prepare(
                    'UPDATE appointments SET status = "completed", updated_by = :user_id WHERE id = :id'
                )->execute(['user_id' => (int) $user['id'], 'id' => (int) $consultation['appointment_id']]);
            }
            audit_log($action === 'finalize' ? 'consultation.finalized' : 'consultation.saved', null, [
                'consultation_id' => (int) $consultationId,
                'appointment_id' => (int) $consultation['appointment_id'],
            ]);
            database()->commit();
            flash('success', $action === 'finalize' ? 'Consultation finalized and appointment completed.' : 'Consultation draft saved.');
            redirect($action === 'finalize'
                ? '/consultations/view.php?id=' . (int) $consultationId
                : '/consultations/edit.php?id=' . (int) $consultationId);
        } catch (Throwable $exception) {
            if (database()->inTransaction()) {
                database()->rollBack();
            }
            throw $exception;
        }
    }
}

$vitalsStatement = database()->prepare('SELECT * FROM vital_signs WHERE appointment_id = :appointment_id');
$vitalsStatement->execute(['appointment_id' => (int) $consultation['appointment_id']]);
$vitals = $vitalsStatement->fetch();
$flash = pull_flash();
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Consultation | <?= escape(APP_NAME) ?></title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css"></head>
<body><nav class="navbar navbar-dark bg-primary shadow-sm"><div class="container"><a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div></nav>
<main class="container py-4 py-md-5">
    <?php if ($flash): ?><div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div><?php endif; ?>
    <a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/consultations/">&larr; Clinical records</a>
    <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mt-2 mb-4"><div><h1 class="h2 fw-bold mb-1"><?= escape($consultation['first_name'] . ' ' . $consultation['last_name']) ?></h1><p class="text-secondary mb-0"><?= escape($consultation['patient_number'] . ' · ' . $consultation['appointment_number']) ?></p></div><a class="btn btn-outline-primary align-self-lg-start" href="<?= escape(APP_URL) ?>/consultations/history.php?patient_id=<?= (int) $consultation['patient_id'] ?>">Patient history</a></div>
    <?php if ($consultation['allergies']): ?><div class="alert alert-danger"><strong>Allergy alert:</strong> <?= nl2br(escape($consultation['allergies'])) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <div class="row g-4">
        <div class="col-12 col-xl-8"><section class="form-card shadow-sm"><form method="post"><input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
            <div class="mb-3"><label class="form-label" for="chief_complaint">Chief complaint</label><textarea class="form-control" id="chief_complaint" name="chief_complaint" rows="2" maxlength="1000"><?= escape($values['chief_complaint']) ?></textarea></div>
            <div class="mb-3"><label class="form-label" for="symptoms">Symptoms and history</label><textarea class="form-control" id="symptoms" name="symptoms" rows="4" maxlength="5000"><?= escape($values['symptoms']) ?></textarea></div>
            <div class="mb-3"><label class="form-label" for="examination_notes">Clinical examination</label><textarea class="form-control" id="examination_notes" name="examination_notes" rows="4" maxlength="5000"><?= escape($values['examination_notes']) ?></textarea></div>
            <div class="mb-3"><label class="form-label" for="diagnosis">Diagnosis</label><textarea class="form-control" id="diagnosis" name="diagnosis" rows="3" maxlength="5000"><?= escape($values['diagnosis']) ?></textarea></div>
            <div class="mb-3"><label class="form-label" for="treatment_plan">Treatment plan</label><textarea class="form-control" id="treatment_plan" name="treatment_plan" rows="4" maxlength="5000"><?= escape($values['treatment_plan']) ?></textarea></div>
            <div class="row g-3"><div class="col-12 col-md-5"><label class="form-label" for="follow_up_date">Follow-up date</label><input class="form-control" id="follow_up_date" name="follow_up_date" type="date" min="<?= date('Y-m-d') ?>" value="<?= escape($values['follow_up_date']) ?>"></div><div class="col-12"><label class="form-label" for="clinical_notes">Additional confidential notes</label><textarea class="form-control" id="clinical_notes" name="clinical_notes" rows="3" maxlength="5000"><?= escape($values['clinical_notes']) ?></textarea></div></div>
            <div class="d-flex flex-wrap gap-2 mt-4"><button class="btn btn-outline-primary" name="action" value="draft">Save draft</button><button class="btn btn-success" name="action" value="finalize">Finalize consultation</button></div>
        </form></section></div>
        <div class="col-12 col-xl-4"><section class="detail-card shadow-sm mb-4"><h2 class="h5">Vital signs</h2><?php if (!$vitals): ?><p class="text-secondary">No vital signs recorded.</p><?php else: ?><dl class="detail-list"><div><dt>BP</dt><dd><?= escape(($vitals['systolic_bp'] && $vitals['diastolic_bp']) ? $vitals['systolic_bp'] . '/' . $vitals['diastolic_bp'] . ' mmHg' : '—') ?></dd></div><div><dt>Pulse</dt><dd><?= escape($vitals['pulse_bpm'] ? $vitals['pulse_bpm'] . ' bpm' : '—') ?></dd></div><div><dt>Temperature</dt><dd><?= escape($vitals['temperature_c'] ? $vitals['temperature_c'] . ' °C' : '—') ?></dd></div><div><dt>SpO₂</dt><dd><?= escape($vitals['oxygen_saturation'] ? $vitals['oxygen_saturation'] . '%' : '—') ?></dd></div><div><dt>BMI</dt><dd><?= escape((string) ($vitals['bmi'] ?: '—')) ?></dd></div></dl><?php endif; ?><a class="btn btn-sm btn-outline-secondary" href="<?= escape(APP_URL) ?>/consultations/vitals.php?appointment_id=<?= (int) $consultation['appointment_id'] ?>">Update vitals</a></section>
        <section class="detail-card shadow-sm"><h2 class="h5">Patient alerts</h2><p><strong>Blood group:</strong> <?= escape($consultation['blood_group'] ?: 'Unknown') ?></p><p class="mb-0"><strong>Existing notes:</strong><br><?= $consultation['medical_notes'] ? nl2br(escape($consultation['medical_notes'])) : 'None' ?></p></section></div>
    </div>
</main></body></html>
