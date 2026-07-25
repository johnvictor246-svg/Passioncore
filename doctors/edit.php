<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';
require_once __DIR__ . '/_validation.php';

require_role('administrator');
$doctorId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$find = database()->prepare('SELECT * FROM doctors WHERE id = :id LIMIT 1');
$find->execute(['id' => $doctorId]);
$doctor = $find->fetch();
if (!$doctor) {
    http_response_code(404);
    exit('Doctor not found.');
}

$values = doctor_values($doctor);
$errors = [];
$departments = database()->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
$accounts = database()->prepare(
    'SELECT users.id, users.full_name, users.email
     FROM users INNER JOIN roles ON roles.id = users.role_id
     LEFT JOIN doctors ON doctors.user_id = users.id
     WHERE roles.name = "doctor" AND users.status = "active"
       AND (doctors.id IS NULL OR doctors.id = :doctor_id)
     ORDER BY users.full_name'
);
$accounts->execute(['doctor_id' => $doctorId]);
$doctorUsers = $accounts->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $values = doctor_values($_POST);
    $errors = validate_doctor($values);

    $accountCheck = database()->prepare(
        'SELECT COUNT(*) FROM users INNER JOIN roles ON roles.id = users.role_id
         WHERE users.id = :id AND users.status = "active" AND roles.name = "doctor"'
    );
    $accountCheck->execute(['id' => (int) $values['user_id']]);
    if (!$accountCheck->fetchColumn()) {
        $errors[] = 'The selected account is not an active doctor account.';
    }

    $departmentCheck = database()->prepare('SELECT COUNT(*) FROM departments WHERE id = :id');
    $departmentCheck->execute(['id' => (int) $values['department_id']]);
    if (!$departmentCheck->fetchColumn()) {
        $errors[] = 'Select a valid department.';
    }

    if (!$errors) {
        try {
            $update = database()->prepare(
                'UPDATE doctors SET user_id = :user_id, department_id = :department_id,
                 specialization = :specialization, qualification = :qualification,
                 registration_number = :registration_number, consultation_fee = :consultation_fee,
                 phone = :phone, room_number = :room_number, bio = :bio, status = :status
                 WHERE id = :id'
            );
            $update->execute([
                'user_id' => (int) $values['user_id'],
                'department_id' => (int) $values['department_id'],
                'specialization' => $values['specialization'],
                'qualification' => $values['qualification'],
                'registration_number' => $values['registration_number'],
                'consultation_fee' => number_format((float) $values['consultation_fee'], 2, '.', ''),
                'phone' => $values['phone'] ?: null,
                'room_number' => $values['room_number'] ?: null,
                'bio' => $values['bio'] ?: null,
                'status' => $values['status'],
                'id' => $doctorId,
            ]);
            audit_log('doctor.updated', null, ['doctor_id' => (int) $doctorId, 'status' => $values['status']]);
            flash('success', 'Doctor profile updated.');
            redirect('/doctors/view.php?id=' . $doctorId);
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $errors[] = 'That login account or registration number is already in use.';
            } else {
                throw $exception;
            }
        }
    }
}
$submitLabel = 'Save doctor';
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Edit doctor | <?= escape(APP_NAME) ?></title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css"></head>
<body><nav class="navbar navbar-dark bg-primary shadow-sm"><div class="container"><a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div></nav>
<main class="container py-5"><div class="row justify-content-center"><div class="col-12 col-xl-10"><section class="form-card shadow-sm"><a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/doctors/view.php?id=<?= (int) $doctorId ?>">&larr; Doctor profile</a><h1 class="h3 fw-bold mt-2">Edit <?= escape($doctor['doctor_number']) ?></h1><?php require __DIR__ . '/_form.php'; ?></section></div></div></main></body></html>
