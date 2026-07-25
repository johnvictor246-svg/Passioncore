<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';
require_once __DIR__ . '/_validation.php';

$user = require_role('administrator', 'receptionist');
$patientId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$patientId) {
    http_response_code(404);
    exit('Patient not found.');
}

$statement = database()->prepare('SELECT * FROM patients WHERE id = :id LIMIT 1');
$statement->execute(['id' => $patientId]);
$patient = $statement->fetch();

if (!$patient) {
    http_response_code(404);
    exit('Patient not found.');
}

$values = patient_form_values($patient, true);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $values = patient_form_values($_POST, true);
    $errors = validate_patient($values);

    if (!$errors) {
        $update = database()->prepare(
            'UPDATE patients SET
                first_name = :first_name, last_name = :last_name, date_of_birth = :date_of_birth,
                gender = :gender, blood_group = :blood_group, phone = :phone, email = :email,
                address_line = :address_line, city = :city, state = :state, postal_code = :postal_code,
                emergency_contact_name = :emergency_contact_name,
                emergency_contact_phone = :emergency_contact_phone,
                allergies = :allergies, medical_notes = :medical_notes, status = :status,
                updated_by = :updated_by
             WHERE id = :id'
        );
        $update->execute([
            'first_name' => $values['first_name'],
            'last_name' => $values['last_name'],
            'date_of_birth' => $values['date_of_birth'],
            'gender' => $values['gender'],
            'blood_group' => $values['blood_group'] ?: null,
            'phone' => $values['phone'],
            'email' => $values['email'] ?: null,
            'address_line' => $values['address_line'] ?: null,
            'city' => $values['city'] ?: null,
            'state' => $values['state'] ?: null,
            'postal_code' => $values['postal_code'] ?: null,
            'emergency_contact_name' => $values['emergency_contact_name'] ?: null,
            'emergency_contact_phone' => $values['emergency_contact_phone'] ?: null,
            'allergies' => $values['allergies'] ?: null,
            'medical_notes' => $values['medical_notes'] ?: null,
            'status' => $values['status'],
            'updated_by' => (int) $user['id'],
            'id' => $patientId,
        ]);

        audit_log('patient.updated', null, [
            'patient_id' => (int) $patientId,
            'patient_number' => $patient['patient_number'],
            'status' => $values['status'],
        ]);
        flash('success', 'The patient record has been updated.');
        redirect('/patients/view.php?id=' . $patientId);
    }
}

$submitLabel = 'Save patient';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit <?= escape($patient['patient_number']) ?> | <?= escape(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css">
</head>
<body>
    <nav class="navbar navbar-dark bg-primary shadow-sm">
        <div class="container"><a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div>
    </nav>
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-xl-10">
                <section class="form-card shadow-sm">
                    <a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/patients/view.php?id=<?= (int) $patientId ?>">&larr; Patient record</a>
                    <h1 class="h3 fw-bold mt-2">Edit <?= escape($patient['patient_number']) ?></h1>
                    <p class="text-secondary">Update demographic, contact, emergency, and clinical-alert information.</p>
                    <?php require __DIR__ . '/_form.php'; ?>
                </section>
            </div>
        </div>
    </main>
</body>
</html>
