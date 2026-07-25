<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';
require_once __DIR__ . '/_helpers.php';

$user = require_role('administrator', 'receptionist', 'doctor', 'nurse');
$canBook = in_array($user['role_name'], ['administrator', 'receptionist'], true);
$date = trim((string) ($_GET['date'] ?? date('Y-m-d')));
$date = valid_iso_date($date) ? $date : date('Y-m-d');
$status = trim((string) ($_GET['status'] ?? 'all'));
$allowedStatuses = ['all', 'scheduled', 'checked_in', 'in_consultation', 'completed', 'cancelled', 'no_show'];
$status = in_array($status, $allowedStatuses, true) ? $status : 'all';
$departmentId = max(0, (int) ($_GET['department_id'] ?? 0));
$doctorId = max(0, (int) ($_GET['doctor_id'] ?? 0));
$query = trim((string) ($_GET['q'] ?? ''));
$ownDoctorId = $user['role_name'] === 'doctor' ? doctor_id_for_user((int) $user['id']) : null;

$conditions = ['appointments.appointment_date = :appointment_date'];
$parameters = ['appointment_date' => $date];
if ($status !== 'all') {
    $conditions[] = 'appointments.status = :status';
    $parameters['status'] = $status;
}
if ($departmentId > 0) {
    $conditions[] = 'appointments.department_id = :department_id';
    $parameters['department_id'] = $departmentId;
}
if ($doctorId > 0) {
    $conditions[] = 'appointments.doctor_id = :doctor_id';
    $parameters['doctor_id'] = $doctorId;
}
if ($query !== '') {
    $conditions[] = '(appointments.appointment_number LIKE :number_search
        OR patients.patient_number LIKE :patient_search
        OR CONCAT(patients.first_name, " ", patients.last_name) LIKE :name_search)';
    $search = '%' . $query . '%';
    $parameters['number_search'] = $search;
    $parameters['patient_search'] = $search;
    $parameters['name_search'] = $search;
}
if ($user['role_name'] === 'doctor') {
    $conditions[] = 'appointments.doctor_id = :own_doctor_id';
    $parameters['own_doctor_id'] = $ownDoctorId ?? 0;
}

$statement = database()->prepare(
    'SELECT appointments.*, patients.patient_number, patients.first_name, patients.last_name,
            patients.phone AS patient_phone, doctors.user_id AS doctor_user_id,
            users.full_name AS doctor_name, departments.name AS department_name,
            consultations.id AS consultation_id
     FROM appointments
     INNER JOIN patients ON patients.id = appointments.patient_id
     INNER JOIN doctors ON doctors.id = appointments.doctor_id
     INNER JOIN users ON users.id = doctors.user_id
     INNER JOIN departments ON departments.id = appointments.department_id
     LEFT JOIN consultations ON consultations.appointment_id = appointments.id
     WHERE ' . implode(' AND ', $conditions) . '
     ORDER BY appointments.appointment_time, appointments.queue_number'
);
$statement->execute($parameters);
$appointments = $statement->fetchAll();
$departments = database()->query('SELECT id, name FROM departments WHERE status = "active" ORDER BY name')->fetchAll();
$doctors = database()->query(
    'SELECT doctors.id, users.full_name FROM doctors
     INNER JOIN users ON users.id = doctors.user_id
     WHERE doctors.status != "inactive" ORDER BY users.full_name'
)->fetchAll();
$flash = pull_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Appointments | <?= escape(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css">
</head>
<body>
    <nav class="navbar navbar-dark bg-primary shadow-sm"><div class="container"><a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div></nav>
    <main class="container-fluid container-xxl py-4 py-md-5">
        <?php if ($flash): ?><div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div><?php endif; ?>
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
            <div><a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/dashboard.php">&larr; Dashboard</a><h1 class="h2 fw-bold mb-0 mt-1">Appointments</h1><p class="text-secondary mb-0"><?= escape(date('l, d M Y', strtotime($date))) ?></p></div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-primary" href="<?= escape(APP_URL) ?>/appointments/queue.php?date=<?= urlencode($date) ?>">Daily queue</a>
                <?php if ($canBook): ?><a class="btn btn-primary" href="<?= escape(APP_URL) ?>/appointments/create.php">Book appointment</a><?php endif; ?>
            </div>
        </div>

        <section class="table-card shadow-sm">
            <form class="p-3 border-bottom" method="get">
                <div class="row g-2">
                    <div class="col-12 col-md-3"><input class="form-control" name="q" type="search" value="<?= escape($query) ?>" placeholder="Appointment, patient ID, or name"></div>
                    <div class="col-6 col-md-2"><input class="form-control" name="date" type="date" value="<?= escape($date) ?>"></div>
                    <div class="col-6 col-md-2">
                        <select class="form-select" name="status">
                            <?php foreach ($allowedStatuses as $value): ?><option value="<?= $value ?>" <?= $status === $value ? 'selected' : '' ?>><?= escape($value === 'all' ? 'All statuses' : appointment_status_label($value)) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($user['role_name'] !== 'doctor'): ?>
                        <div class="col-6 col-md-2"><select class="form-select" name="department_id"><option value="0">All departments</option><?php foreach ($departments as $department): ?><option value="<?= (int) $department['id'] ?>" <?= $departmentId === (int) $department['id'] ? 'selected' : '' ?>><?= escape($department['name']) ?></option><?php endforeach; ?></select></div>
                        <div class="col-6 col-md-2"><select class="form-select" name="doctor_id"><option value="0">All doctors</option><?php foreach ($doctors as $doctor): ?><option value="<?= (int) $doctor['id'] ?>" <?= $doctorId === (int) $doctor['id'] ? 'selected' : '' ?>><?= escape($doctor['full_name']) ?></option><?php endforeach; ?></select></div>
                    <?php endif; ?>
                    <div class="col-12 col-md-auto"><button class="btn btn-outline-primary w-100">Filter</button></div>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Time / Queue</th><th>Patient</th><th>Doctor</th><th>Purpose</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php if (!$appointments): ?><tr><td colspan="6" class="text-center text-secondary py-5">No appointments match these filters.</td></tr><?php endif; ?>
                    <?php foreach ($appointments as $appointment): ?>
                        <?php $actions = appointment_actions($user['role_name'], $appointment['status'], $ownDoctorId === (int) $appointment['doctor_id']); ?>
                        <tr>
                            <td><strong><?= escape(date('g:i A', strtotime($appointment['appointment_time']))) ?></strong><?php if ($appointment['queue_number']): ?><div class="small text-primary fw-semibold">Queue #<?= (int) $appointment['queue_number'] ?></div><?php endif; ?><div class="small text-secondary"><?= escape($appointment['appointment_number']) ?></div></td>
                            <td><strong><?= escape($appointment['first_name'] . ' ' . $appointment['last_name']) ?></strong><div class="small text-secondary"><?= escape($appointment['patient_number'] . ' · ' . $appointment['patient_phone']) ?></div></td>
                            <td><?= escape($appointment['doctor_name']) ?><div class="small text-secondary"><?= escape($appointment['department_name']) ?></div></td>
                            <td><?= escape($appointment['purpose'] ?: '—') ?></td>
                            <td><span class="badge text-bg-<?= appointment_status_class($appointment['status']) ?>"><?= escape(appointment_status_label($appointment['status'])) ?></span></td>
                            <td>
                                <?php if (!$actions): ?><span class="text-secondary">—</span><?php endif; ?>
                                <div class="d-flex flex-wrap gap-1">
                                <?php if (in_array($user['role_name'], ['doctor', 'nurse'], true)
                                    && in_array($appointment['status'], ['checked_in', 'in_consultation'], true)
                                    && ($user['role_name'] !== 'doctor' || $ownDoctorId === (int) $appointment['doctor_id'])): ?>
                                    <a class="btn btn-sm btn-outline-secondary"
                                       href="<?= escape(APP_URL) ?>/consultations/vitals.php?appointment_id=<?= (int) $appointment['id'] ?>">
                                        Vitals
                                    </a>
                                <?php endif; ?>
                                <?php if ($user['role_name'] === 'doctor'
                                    && $ownDoctorId === (int) $appointment['doctor_id']
                                    && in_array($appointment['status'], ['checked_in', 'in_consultation'], true)): ?>
                                    <?php if ($appointment['consultation_id']): ?>
                                        <a class="btn btn-sm btn-primary"
                                           href="<?= escape(APP_URL) ?>/consultations/edit.php?id=<?= (int) $appointment['consultation_id'] ?>">
                                            Open consultation
                                        </a>
                                    <?php else: ?>
                                        <form method="post" action="<?= escape(APP_URL) ?>/consultations/start.php">
                                            <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
                                            <input type="hidden" name="appointment_id" value="<?= (int) $appointment['id'] ?>">
                                            <button class="btn btn-sm btn-primary" type="submit">Start consultation</button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php if ($appointment['consultation_id']
                                    && in_array($user['role_name'], ['doctor', 'nurse'], true)): ?>
                                    <a class="btn btn-sm btn-outline-primary"
                                       href="<?= escape(APP_URL) ?>/consultations/view.php?id=<?= (int) $appointment['consultation_id'] ?>">
                                        Record
                                    </a>
                                <?php endif; ?>
                                <?php foreach ($actions as $nextStatus => $label): ?>
                                    <form method="post" action="<?= escape(APP_URL) ?>/appointments/update-status.php">
                                        <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
                                        <input type="hidden" name="appointment_id" value="<?= (int) $appointment['id'] ?>">
                                        <input type="hidden" name="status" value="<?= escape($nextStatus) ?>">
                                        <input type="hidden" name="return_date" value="<?= escape($date) ?>">
                                        <button class="btn btn-sm <?= $nextStatus === 'cancelled' ? 'btn-outline-danger' : 'btn-outline-primary' ?>" type="submit"><?= escape($label) ?></button>
                                    </form>
                                <?php endforeach; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
