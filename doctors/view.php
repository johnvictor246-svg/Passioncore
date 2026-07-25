<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';

$user = require_role('administrator', 'receptionist', 'doctor', 'nurse');
$doctorId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$statement = database()->prepare(
    'SELECT doctors.*, users.full_name, users.email, departments.name AS department_name
     FROM doctors INNER JOIN users ON users.id = doctors.user_id
     INNER JOIN departments ON departments.id = doctors.department_id
     WHERE doctors.id = :id LIMIT 1'
);
$statement->execute(['id' => $doctorId]);
$doctor = $statement->fetch();
if (!$doctor) {
    http_response_code(404);
    exit('Doctor not found.');
}
$schedule = database()->prepare(
    'SELECT day_of_week, start_time, end_time, slot_duration_minutes
     FROM doctor_schedules WHERE doctor_id = :id AND is_available = 1
     ORDER BY FIELD(day_of_week, "monday","tuesday","wednesday","thursday","friday","saturday","sunday")'
);
$schedule->execute(['id' => $doctorId]);
$scheduleRows = $schedule->fetchAll();
$flash = pull_flash();
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= escape($doctor['full_name']) ?> | <?= escape(APP_NAME) ?></title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css"></head>
<body><nav class="navbar navbar-dark bg-primary shadow-sm"><div class="container"><a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div></nav>
<main class="container py-4 py-md-5">
    <?php if ($flash): ?><div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div><?php endif; ?>
    <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
        <div><a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/doctors/">&larr; Doctors</a><h1 class="h2 fw-bold mt-2 mb-1"><?= escape($doctor['full_name']) ?></h1><p class="text-secondary mb-0"><?= escape($doctor['doctor_number'] . ' · ' . $doctor['specialization']) ?></p></div>
        <?php if ($user['role_name'] === 'administrator'): ?><div class="d-flex gap-2 align-self-md-start"><a class="btn btn-outline-primary" href="<?= escape(APP_URL) ?>/doctors/schedule.php?id=<?= (int) $doctorId ?>">Schedule</a><a class="btn btn-primary" href="<?= escape(APP_URL) ?>/doctors/edit.php?id=<?= (int) $doctorId ?>">Edit doctor</a></div><?php endif; ?>
    </div>
    <div class="row g-4">
        <div class="col-12 col-lg-6"><section class="detail-card shadow-sm h-100"><h2 class="h5">Professional details</h2><dl class="detail-list">
            <div><dt>Department</dt><dd><?= escape($doctor['department_name']) ?></dd></div>
            <div><dt>Qualifications</dt><dd><?= escape($doctor['qualification']) ?></dd></div>
            <div><dt>Registration</dt><dd><?= escape($doctor['registration_number']) ?></dd></div>
            <div><dt>Consultation fee</dt><dd>₹<?= number_format((float) $doctor['consultation_fee'], 2) ?></dd></div>
            <div><dt>Room</dt><dd><?= escape($doctor['room_number'] ?: 'Not assigned') ?></dd></div>
            <div><dt>Status</dt><dd><?= escape(ucwords(str_replace('_', ' ', $doctor['status']))) ?></dd></div>
        </dl></section></div>
        <div class="col-12 col-lg-6"><section class="detail-card shadow-sm h-100"><h2 class="h5">Weekly availability</h2>
            <?php if (!$scheduleRows): ?><p class="text-secondary mb-0">No availability schedule configured.</p><?php else: ?><dl class="detail-list"><?php foreach ($scheduleRows as $row): ?><div><dt><?= escape(ucfirst($row['day_of_week'])) ?></dt><dd><?= escape(date('g:i A', strtotime($row['start_time'])) . ' – ' . date('g:i A', strtotime($row['end_time']))) ?><br><small class="text-secondary"><?= (int) $row['slot_duration_minutes'] ?>-minute slots</small></dd></div><?php endforeach; ?></dl><?php endif; ?>
        </section></div>
        <?php if ($doctor['bio']): ?><div class="col-12"><section class="detail-card shadow-sm"><h2 class="h5">Biography</h2><p class="mb-0"><?= nl2br(escape($doctor['bio'])) ?></p></section></div><?php endif; ?>
    </div>
</main></body></html>
