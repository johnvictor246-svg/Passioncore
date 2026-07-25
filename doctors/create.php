<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';
require_once __DIR__ . '/_validation.php';

require_role('administrator');
$values = doctor_values([]);
$errors = [];
$departments = database()->query('SELECT id, name FROM departments WHERE status = "active" ORDER BY name')->fetchAll();
$doctorUsers = database()->query(
    'SELECT users.id, users.full_name, users.email
     FROM users INNER JOIN roles ON roles.id = users.role_id
     LEFT JOIN doctors ON doctors.user_id = users.id
     WHERE roles.name = "doctor" AND users.status = "active" AND doctors.id IS NULL
     ORDER BY users.full_name'
)->fetchAll();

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

    $departmentCheck = database()->prepare('SELECT COUNT(*) FROM departments WHERE id = :id AND status = "active"');
    $departmentCheck->execute(['id' => (int) $values['department_id']]);
    if (!$departmentCheck->fetchColumn()) {
        $errors[] = 'The selected department is not active.';
    }

    if (!$errors) {
        try {
            database()->beginTransaction();
            $insert = database()->prepare(
                'INSERT INTO doctors
                    (doctor_number, user_id, department_id, specialization, qualification,
                     registration_number, consultation_fee, phone, room_number, bio, status)
                 VALUES
                    (:doctor_number, :user_id, :department_id, :specialization, :qualification,
                     :registration_number, :consultation_fee, :phone, :room_number, :bio, :status)'
            );
            $insert->execute([
                'doctor_number' => 'PENDING-' . bin2hex(random_bytes(8)),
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
            ]);
            $doctorId = (int) database()->lastInsertId();
            $doctorNumber = sprintf('DOC-%s-%04d', date('Y'), $doctorId);
            database()->prepare('UPDATE doctors SET doctor_number = :number WHERE id = :id')
                ->execute(['number' => $doctorNumber, 'id' => $doctorId]);
            audit_log('doctor.created', null, ['doctor_id' => $doctorId, 'doctor_number' => $doctorNumber]);
            database()->commit();
            flash('success', "Doctor profile $doctorNumber created.");
            redirect('/doctors/view.php?id=' . $doctorId);
        } catch (PDOException $exception) {
            if (database()->inTransaction()) {
                database()->rollBack();
            }
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $errors[] = 'That login account or registration number already has a doctor profile.';
            } else {
                throw $exception;
            }
        }
    }
}
$submitLabel = 'Create doctor profile';
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Add doctor | <?= escape(APP_NAME) ?></title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css"></head>
<body><nav class="navbar navbar-dark bg-primary shadow-sm"><div class="container"><a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div></nav>
<main class="container py-5"><div class="row justify-content-center"><div class="col-12 col-xl-10"><section class="form-card shadow-sm"><a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/doctors/">&larr; Doctors</a><h1 class="h3 fw-bold mt-2">Add doctor profile</h1><p class="text-secondary">Link an active doctor login account to a clinical profile.</p><?php require __DIR__ . '/_form.php'; ?></section></div></div></main></body></html>
