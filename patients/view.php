<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';

$user = require_role('administrator', 'receptionist', 'doctor', 'nurse');
$canEdit = in_array($user['role_name'], ['administrator', 'receptionist'], true);
$patientId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$patientId) {
    http_response_code(404);
    exit('Patient not found.');
}

$statement = database()->prepare(
    'SELECT patients.*, creator.full_name AS created_by_name, updater.full_name AS updated_by_name
     FROM patients
     LEFT JOIN users creator ON creator.id = patients.created_by
     LEFT JOIN users updater ON updater.id = patients.updated_by
     WHERE patients.id = :id LIMIT 1'
);
$statement->execute(['id' => $patientId]);
$patient = $statement->fetch();

if (!$patient) {
    http_response_code(404);
    exit('Patient not found.');
}

$age = (new DateTimeImmutable($patient['date_of_birth']))->diff(new DateTimeImmutable('today'))->y;
$flash = pull_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($patient['patient_number']) ?> | <?= escape(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css">
</head>
<body>
    <nav class="navbar navbar-dark bg-primary shadow-sm">
        <div class="container"><a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div>
    </nav>
    <main class="container py-4 py-md-5">
        <?php if ($flash): ?>
            <div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div>
        <?php endif; ?>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
            <div>
                <a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/patients/">&larr; Patients</a>
                <div class="d-flex align-items-center gap-2 mt-2">
                    <h1 class="h2 fw-bold mb-0"><?= escape($patient['first_name'] . ' ' . $patient['last_name']) ?></h1>
                    <span class="badge text-bg-<?= $patient['status'] === 'active' ? 'success' : 'secondary' ?>">
                        <?= escape(ucfirst($patient['status'])) ?>
                    </span>
                </div>
                <p class="text-secondary mb-0"><?= escape($patient['patient_number']) ?></p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php if (in_array($user['role_name'], ['doctor', 'nurse'], true)): ?>
                    <a class="btn btn-outline-primary" href="<?= escape(APP_URL) ?>/consultations/history.php?patient_id=<?= (int) $patient['id'] ?>">Clinical history</a>
                <?php endif; ?>
                <?php if ($canEdit): ?>
                    <a class="btn btn-primary" href="<?= escape(APP_URL) ?>/patients/edit.php?id=<?= (int) $patient['id'] ?>">Edit patient</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($patient['allergies']): ?>
            <div class="alert alert-danger">
                <strong>Allergy alert:</strong> <?= nl2br(escape($patient['allergies'])) ?>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-12 col-lg-6">
                <section class="detail-card shadow-sm h-100">
                    <h2 class="h5">Personal information</h2>
                    <dl class="detail-list">
                        <div><dt>Date of birth</dt><dd><?= escape(date('d M Y', strtotime($patient['date_of_birth']))) ?> (<?= $age ?> years)</dd></div>
                        <div><dt>Gender</dt><dd><?= escape(ucfirst($patient['gender'])) ?></dd></div>
                        <div><dt>Blood group</dt><dd><?= escape($patient['blood_group'] ?: 'Unknown') ?></dd></div>
                        <div><dt>Phone</dt><dd><?= escape($patient['phone']) ?></dd></div>
                        <div><dt>Email</dt><dd><?= escape($patient['email'] ?: 'Not provided') ?></dd></div>
                    </dl>
                </section>
            </div>
            <div class="col-12 col-lg-6">
                <section class="detail-card shadow-sm h-100">
                    <h2 class="h5">Address and emergency contact</h2>
                    <dl class="detail-list">
                        <div><dt>Address</dt><dd><?= escape(implode(', ', array_filter([$patient['address_line'], $patient['city'], $patient['state'], $patient['postal_code']])) ?: 'Not provided') ?></dd></div>
                        <div><dt>Emergency contact</dt><dd><?= escape($patient['emergency_contact_name'] ?: 'Not provided') ?></dd></div>
                        <div><dt>Emergency phone</dt><dd><?= escape($patient['emergency_contact_phone'] ?: 'Not provided') ?></dd></div>
                    </dl>
                </section>
            </div>
            <div class="col-12">
                <section class="detail-card shadow-sm">
                    <h2 class="h5">Important medical notes</h2>
                    <p class="mb-0 text-pre-wrap"><?= $patient['medical_notes'] ? nl2br(escape($patient['medical_notes'])) : 'No notes recorded.' ?></p>
                </section>
            </div>
            <div class="col-12">
                <p class="small text-secondary">
                    Created <?= escape(date('d M Y, g:i A', strtotime($patient['created_at']))) ?>
                    <?= $patient['created_by_name'] ? ' by ' . escape($patient['created_by_name']) : '' ?>.
                    Last updated <?= escape(date('d M Y, g:i A', strtotime($patient['updated_at']))) ?>.
                </p>
            </div>
        </div>
    </main>
</body>
</html>
