<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';
require_once __DIR__ . '/_validation.php';

$user = require_role('administrator', 'receptionist');
$values = patient_form_values([]);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $values = patient_form_values($_POST);
    $errors = validate_patient($values);

    if (!$errors) {
        database()->beginTransaction();
        try {
            $statement = database()->prepare(
                'INSERT INTO patients
                    (patient_number, first_name, last_name, date_of_birth, gender, blood_group,
                     phone, email, address_line, city, state, postal_code,
                     emergency_contact_name, emergency_contact_phone, allergies, medical_notes,
                     created_by, updated_by)
                 VALUES
                    (:patient_number, :first_name, :last_name, :date_of_birth, :gender, :blood_group,
                     :phone, :email, :address_line, :city, :state, :postal_code,
                     :emergency_contact_name, :emergency_contact_phone, :allergies, :medical_notes,
                     :created_by, :updated_by)'
            );
            $statement->execute([
                'patient_number' => 'PENDING-' . bin2hex(random_bytes(8)),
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
                'created_by' => (int) $user['id'],
                'updated_by' => (int) $user['id'],
            ]);

            $patientId = (int) database()->lastInsertId();
            $patientNumber = sprintf('PCH-%s-%06d', date('Y'), $patientId);
            database()->prepare(
                'UPDATE patients SET patient_number = :patient_number WHERE id = :id'
            )->execute(['patient_number' => $patientNumber, 'id' => $patientId]);

            audit_log('patient.created', null, [
                'patient_id' => $patientId,
                'patient_number' => $patientNumber,
            ]);
            database()->commit();
            flash('success', "Patient $patientNumber has been registered.");
            redirect('/patients/view.php?id=' . $patientId);
        } catch (Throwable $exception) {
            if (database()->inTransaction()) {
                database()->rollBack();
            }
            throw $exception;
        }
    }
}

$submitLabel = 'Register patient';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register patient | <?= escape(APP_NAME) ?></title>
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
                    <a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/patients/">&larr; Patients</a>
                    <h1 class="h3 fw-bold mt-2">Register patient</h1>
                    <p class="text-secondary">Enter the patient’s identity, contact, and essential clinical-alert information.</p>
                    <?php require __DIR__ . '/_form.php'; ?>
                </section>
            </div>
        </div>
    </main>
</body>
</html>
