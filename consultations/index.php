<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';
require_once dirname(__DIR__) . '/appointments/_helpers.php';

$user = require_role('administrator', 'doctor', 'nurse');
$date = trim((string) ($_GET['date'] ?? date('Y-m-d')));
$date = valid_iso_date($date) ? $date : date('Y-m-d');
$doctorId = $user['role_name'] === 'doctor' ? doctor_id_for_user((int) $user['id']) : null;

$conditions = ['appointments.appointment_date = :appointment_date'];
$parameters = ['appointment_date' => $date];
if ($user['role_name'] === 'doctor') {
    $conditions[] = 'appointments.doctor_id = :doctor_id';
    $parameters['doctor_id'] = $doctorId ?? 0;
}

$statement = database()->prepare(
    'SELECT appointments.id AS appointment_id, appointments.appointment_number,
            appointments.appointment_time, appointments.status AS appointment_status,
            patients.id AS patient_id, patients.patient_number, patients.first_name,
            patients.last_name, patients.allergies,
            doctors.id AS doctor_id, users.full_name AS doctor_name,
            consultations.id AS consultation_id, consultations.status AS consultation_status,
            vital_signs.id AS vital_signs_id
     FROM appointments
     INNER JOIN patients ON patients.id = appointments.patient_id
     INNER JOIN doctors ON doctors.id = appointments.doctor_id
     INNER JOIN users ON users.id = doctors.user_id
     LEFT JOIN consultations ON consultations.appointment_id = appointments.id
     LEFT JOIN vital_signs ON vital_signs.appointment_id = appointments.id
     WHERE ' . implode(' AND ', $conditions) . '
       AND appointments.status IN ("checked_in", "in_consultation", "completed")
     ORDER BY appointments.appointment_time'
);
$statement->execute($parameters);
$appointments = $statement->fetchAll();
$flash = pull_flash();
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Clinical records | <?= escape(APP_NAME) ?></title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css"></head>
<body>
<nav class="navbar navbar-dark bg-primary shadow-sm"><div class="container"><a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div></nav>
<main class="container py-4 py-md-5">
    <?php if ($flash): ?><div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div><?php endif; ?>
    <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
        <div><a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/dashboard.php">&larr; Dashboard</a><h1 class="h2 fw-bold mt-1 mb-0">Clinical records</h1><p class="text-secondary mb-0">Checked-in and completed appointments</p></div>
        <form class="d-flex gap-2 align-self-md-start" method="get"><input class="form-control" type="date" name="date" value="<?= escape($date) ?>"><button class="btn btn-outline-primary">View</button></form>
    </div>
    <section class="table-card shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Time</th><th>Patient</th><th>Doctor</th><th>Appointment</th><th>Vitals</th><th>Clinical record</th></tr></thead>
        <tbody>
        <?php if (!$appointments): ?><tr><td colspan="6" class="text-center text-secondary py-5">No clinical appointments for this date.</td></tr><?php endif; ?>
        <?php foreach ($appointments as $appointment): ?>
            <tr>
                <td><?= escape(date('g:i A', strtotime($appointment['appointment_time']))) ?></td>
                <td><strong><?= escape($appointment['first_name'] . ' ' . $appointment['last_name']) ?></strong><div class="small text-secondary"><?= escape($appointment['patient_number']) ?></div><?php if ($appointment['allergies']): ?><span class="badge text-bg-danger mt-1">Allergy alert</span><?php endif; ?></td>
                <td><?= escape($appointment['doctor_name']) ?></td>
                <td><span class="badge text-bg-<?= appointment_status_class($appointment['appointment_status']) ?>"><?= escape(appointment_status_label($appointment['appointment_status'])) ?></span><div class="small text-secondary mt-1"><?= escape($appointment['appointment_number']) ?></div></td>
                <td><a class="btn btn-sm btn-outline-secondary" href="<?= escape(APP_URL) ?>/consultations/vitals.php?appointment_id=<?= (int) $appointment['appointment_id'] ?>"><?= $appointment['vital_signs_id'] ? 'View vitals' : 'Enter vitals' ?></a></td>
                <td>
                    <?php if ($appointment['consultation_id']): ?>
                        <a class="btn btn-sm btn-outline-primary" href="<?= escape(APP_URL) ?>/consultations/<?= $user['role_name'] === 'doctor' && $appointment['consultation_status'] === 'draft' ? 'edit' : 'view' ?>.php?id=<?= (int) $appointment['consultation_id'] ?>"><?= $appointment['consultation_status'] === 'finalized' ? 'View record' : 'Open draft' ?></a>
                    <?php elseif ($user['role_name'] === 'doctor' && $appointment['appointment_status'] !== 'completed'): ?>
                        <form method="post" action="<?= escape(APP_URL) ?>/consultations/start.php"><input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>"><input type="hidden" name="appointment_id" value="<?= (int) $appointment['appointment_id'] ?>"><button class="btn btn-sm btn-primary">Start consultation</button></form>
                    <?php else: ?><span class="text-secondary">Not started</span><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div></section>
</main></body></html>
