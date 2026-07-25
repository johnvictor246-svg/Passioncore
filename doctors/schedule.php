<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';

require_role('administrator');
$doctorId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$doctorStatement = database()->prepare(
    'SELECT doctors.id, doctors.doctor_number, users.full_name
     FROM doctors INNER JOIN users ON users.id = doctors.user_id WHERE doctors.id = :id LIMIT 1'
);
$doctorStatement->execute(['id' => $doctorId]);
$doctor = $doctorStatement->fetch();
if (!$doctor) {
    http_response_code(404);
    exit('Doctor not found.');
}
$days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
$schedule = array_fill_keys($days, ['start' => '', 'end' => '', 'duration' => '30']);
$existing = database()->prepare('SELECT * FROM doctor_schedules WHERE doctor_id = :id');
$existing->execute(['id' => $doctorId]);
foreach ($existing->fetchAll() as $row) {
    $schedule[$row['day_of_week']] = [
        'start' => substr($row['start_time'], 0, 5),
        'end' => substr($row['end_time'], 0, 5),
        'duration' => (string) $row['slot_duration_minutes'],
    ];
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($days as $day) {
        $schedule[$day] = [
            'start' => trim((string) ($_POST[$day . '_start'] ?? '')),
            'end' => trim((string) ($_POST[$day . '_end'] ?? '')),
            'duration' => trim((string) ($_POST[$day . '_duration'] ?? '30')),
        ];
        $hasStart = $schedule[$day]['start'] !== '';
        $hasEnd = $schedule[$day]['end'] !== '';
        if ($hasStart !== $hasEnd) {
            $errors[] = ucfirst($day) . ': provide both start and end time.';
        } elseif ($hasStart && $schedule[$day]['start'] >= $schedule[$day]['end']) {
            $errors[] = ucfirst($day) . ': end time must be later than start time.';
        }
        if ($hasStart && (!ctype_digit($schedule[$day]['duration'])
            || (int) $schedule[$day]['duration'] < 5 || (int) $schedule[$day]['duration'] > 240)) {
            $errors[] = ucfirst($day) . ': slot duration must be between 5 and 240 minutes.';
        }
    }

    if (!$errors) {
        database()->beginTransaction();
        try {
            database()->prepare('DELETE FROM doctor_schedules WHERE doctor_id = :id')->execute(['id' => $doctorId]);
            $insert = database()->prepare(
                'INSERT INTO doctor_schedules
                    (doctor_id, day_of_week, start_time, end_time, slot_duration_minutes)
                 VALUES (:doctor_id, :day, :start_time, :end_time, :duration)'
            );
            foreach ($days as $day) {
                if ($schedule[$day]['start'] !== '') {
                    $insert->execute([
                        'doctor_id' => $doctorId,
                        'day' => $day,
                        'start_time' => $schedule[$day]['start'],
                        'end_time' => $schedule[$day]['end'],
                        'duration' => (int) $schedule[$day]['duration'],
                    ]);
                }
            }
            audit_log('doctor.schedule_updated', null, ['doctor_id' => (int) $doctorId]);
            database()->commit();
            flash('success', 'Weekly schedule updated.');
            redirect('/doctors/view.php?id=' . $doctorId);
        } catch (Throwable $exception) {
            database()->rollBack();
            throw $exception;
        }
    }
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Doctor schedule | <?= escape(APP_NAME) ?></title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css"></head>
<body><nav class="navbar navbar-dark bg-primary shadow-sm"><div class="container"><a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div></nav>
<main class="container py-5"><div class="row justify-content-center"><div class="col-12 col-xl-9"><section class="form-card shadow-sm">
    <a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/doctors/view.php?id=<?= (int) $doctorId ?>">&larr; Doctor profile</a>
    <h1 class="h3 fw-bold mt-2">Weekly schedule</h1><p class="text-secondary"><?= escape($doctor['full_name'] . ' · ' . $doctor['doctor_number']) ?></p>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post"><input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
        <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Day</th><th>Start</th><th>End</th><th>Slot minutes</th></tr></thead><tbody>
        <?php foreach ($days as $day): ?><tr><th><?= escape(ucfirst($day)) ?></th><td><input class="form-control" type="time" name="<?= $day ?>_start" value="<?= escape($schedule[$day]['start']) ?>"></td><td><input class="form-control" type="time" name="<?= $day ?>_end" value="<?= escape($schedule[$day]['end']) ?>"></td><td><input class="form-control" type="number" min="5" max="240" step="5" name="<?= $day ?>_duration" value="<?= escape($schedule[$day]['duration']) ?>"></td></tr><?php endforeach; ?>
        </tbody></table></div><button class="btn btn-primary" type="submit">Save schedule</button> <a class="btn btn-outline-secondary" href="<?= escape(APP_URL) ?>/doctors/view.php?id=<?= (int) $doctorId ?>">Cancel</a>
    </form>
</section></div></div></main></body></html>
