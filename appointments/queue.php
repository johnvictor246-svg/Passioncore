<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';
require_once __DIR__ . '/_helpers.php';

$user = require_role('administrator', 'receptionist', 'doctor', 'nurse');
$date = trim((string) ($_GET['date'] ?? date('Y-m-d')));
$date = valid_iso_date($date) ? $date : date('Y-m-d');
$ownDoctorId = $user['role_name'] === 'doctor' ? doctor_id_for_user((int) $user['id']) : null;
$doctorId = $user['role_name'] === 'doctor' ? ($ownDoctorId ?? 0) : max(0, (int) ($_GET['doctor_id'] ?? 0));

$statement = database()->prepare(
    'SELECT appointments.queue_number, appointments.appointment_time, appointments.status,
            patients.patient_number, patients.first_name, patients.last_name,
            users.full_name AS doctor_name, doctors.id AS doctor_id
     FROM appointments
     INNER JOIN patients ON patients.id = appointments.patient_id
     INNER JOIN doctors ON doctors.id = appointments.doctor_id
     INNER JOIN users ON users.id = doctors.user_id
     WHERE appointments.appointment_date = :date
       AND appointments.status IN ("checked_in", "in_consultation")
       AND (:doctor_id = 0 OR appointments.doctor_id = :doctor_filter)
     ORDER BY doctors.id, appointments.queue_number'
);
$statement->execute(['date' => $date, 'doctor_id' => $doctorId, 'doctor_filter' => $doctorId]);
$queue = $statement->fetchAll();
$doctors = database()->query(
    'SELECT doctors.id, users.full_name FROM doctors
     INNER JOIN users ON users.id = doctors.user_id
     WHERE doctors.status != "inactive" ORDER BY users.full_name'
)->fetchAll();
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta http-equiv="refresh" content="60"><title>Daily queue | <?= escape(APP_NAME) ?></title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css"></head>
<body><nav class="navbar navbar-dark bg-primary shadow-sm"><div class="container"><a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div></nav>
<main class="container py-4 py-md-5">
    <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4"><div><a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/appointments/?date=<?= urlencode($date) ?>">&larr; Appointments</a><h1 class="h2 fw-bold mt-1 mb-0">Daily queue</h1><p class="text-secondary"><?= escape(date('l, d M Y', strtotime($date))) ?> · refreshes every minute</p></div>
    <form class="d-flex gap-2 align-self-md-start" method="get"><input class="form-control" type="date" name="date" value="<?= escape($date) ?>"><?php if ($user['role_name'] !== 'doctor'): ?><select class="form-select" name="doctor_id"><option value="0">All doctors</option><?php foreach ($doctors as $doctor): ?><option value="<?= (int) $doctor['id'] ?>" <?= $doctorId === (int) $doctor['id'] ? 'selected' : '' ?>><?= escape($doctor['full_name']) ?></option><?php endforeach; ?></select><?php endif; ?><button class="btn btn-outline-primary">View</button></form></div>
    <div class="row g-3">
        <?php if (!$queue): ?><div class="col-12"><div class="detail-card text-center text-secondary shadow-sm">No patients are currently waiting or in consultation.</div></div><?php endif; ?>
        <?php foreach ($queue as $item): ?><div class="col-12 col-md-6 col-xl-4"><section class="queue-card shadow-sm <?= $item['status'] === 'in_consultation' ? 'queue-card-current' : '' ?>"><div class="queue-number">#<?= (int) $item['queue_number'] ?></div><div><span class="badge text-bg-<?= appointment_status_class($item['status']) ?> mb-2"><?= escape(appointment_status_label($item['status'])) ?></span><h2 class="h5 mb-1"><?= escape($item['first_name'] . ' ' . $item['last_name']) ?></h2><p class="text-secondary mb-1"><?= escape($item['patient_number']) ?></p><small><?= escape($item['doctor_name']) ?> · <?= escape(date('g:i A', strtotime($item['appointment_time']))) ?></small></div></section></div><?php endforeach; ?>
    </div>
</main></body></html>
