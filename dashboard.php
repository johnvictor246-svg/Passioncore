<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

$user = require_auth();
$flash = pull_flash();
$patientRoles = ['administrator', 'receptionist', 'doctor', 'nurse'];
$clinicalDirectoryRoles = ['administrator', 'receptionist', 'doctor', 'nurse'];
$appointmentRoles = ['administrator', 'receptionist', 'doctor', 'nurse'];
$clinicalRoles = ['doctor', 'nurse'];
$prescriptionRoles = ['doctor', 'pharmacist'];
$laboratoryRoles = ['doctor', 'nurse', 'laboratory'];
$admissionRoles = ['administrator', 'receptionist', 'doctor', 'nurse'];
$billingRoles = ['administrator', 'receptionist', 'accountant'];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | <?= escape(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a>
            <div class="d-flex align-items-center gap-2 gap-md-3">
                <span class="text-white d-none d-md-inline"><?= escape($user['full_name']) ?></span>
                <form method="post" action="<?= escape(APP_URL) ?>/logout.php">
                    <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
                    <button class="btn btn-outline-light btn-sm" type="submit">Sign out</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <?php if ($flash): ?>
            <div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div>
        <?php endif; ?>

        <section class="hero-card p-4 p-md-5 shadow-sm mb-4">
            <span class="badge text-bg-primary mb-3"><?= escape($user['role_display_name']) ?></span>
            <h1 class="display-6 fw-bold">Hello, <?= escape($user['full_name']) ?></h1>
            <p class="lead text-secondary mb-0">Manage PassionCore Hospital operations from your secure dashboard.</p>
        </section>

        <div class="row g-3">
            <?php if (in_array($user['role_name'], $patientRoles, true)): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <a class="module-card" href="<?= escape(APP_URL) ?>/patients/">
                        <span class="module-icon" aria-hidden="true">P</span>
                        <span><strong>Patients</strong><small>Register and manage patient records</small></span>
                    </a>
                </div>
            <?php endif; ?>

            <?php if (in_array($user['role_name'], $clinicalDirectoryRoles, true)): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <a class="module-card" href="<?= escape(APP_URL) ?>/doctors/">
                        <span class="module-icon" aria-hidden="true">D</span>
                        <span><strong>Doctors</strong><small>Profiles, departments, and schedules</small></span>
                    </a>
                </div>
            <?php endif; ?>

            <?php if (in_array($user['role_name'], $appointmentRoles, true)): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <a class="module-card" href="<?= escape(APP_URL) ?>/appointments/">
                        <span class="module-icon" aria-hidden="true">A</span>
                        <span><strong>Appointments</strong><small>Bookings, check-in, and daily queue</small></span>
                    </a>
                </div>
            <?php endif; ?>

            <?php if (in_array($user['role_name'], $clinicalRoles, true)): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <a class="module-card" href="<?= escape(APP_URL) ?>/consultations/">
                        <span class="module-icon" aria-hidden="true">C</span>
                        <span><strong>Clinical records</strong><small>Consultations, vital signs, and history</small></span>
                    </a>
                </div>
            <?php endif; ?>

            <?php if (in_array($user['role_name'], $prescriptionRoles, true)): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <a class="module-card" href="<?= escape(APP_URL) ?>/prescriptions/">
                        <span class="module-icon" aria-hidden="true">Rx</span>
                        <span><strong>Prescriptions</strong><small>Issue and dispense medicines</small></span>
                    </a>
                </div>
            <?php endif; ?>

            <?php if (in_array($user['role_name'], $laboratoryRoles, true)): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <a class="module-card" href="<?= escape(APP_URL) ?>/laboratory/">
                        <span class="module-icon" aria-hidden="true">L</span>
                        <span><strong>Laboratory</strong><small>Test orders, samples, and results</small></span>
                    </a>
                </div>
            <?php endif; ?>

            <?php if (in_array($user['role_name'], $admissionRoles, true)): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <a class="module-card" href="<?= escape(APP_URL) ?>/admissions/">
                        <span class="module-icon" aria-hidden="true">IP</span>
                        <span><strong>Admissions</strong><small>Inpatients, beds, transfers, and discharge</small></span>
                    </a>
                </div>
            <?php endif; ?>

            <?php if (in_array($user['role_name'], $billingRoles, true)): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <a class="module-card" href="<?= escape(APP_URL) ?>/billing/">
                        <span class="module-icon" aria-hidden="true">₹</span>
                        <span><strong>Billing</strong><small>Invoices, payments, balances, and receipts</small></span>
                    </a>
                </div>
            <?php endif; ?>

            <?php if (in_array($user['role_name'], ['administrator', 'accountant'], true)): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <a class="module-card" href="<?= escape(APP_URL) ?>/services/">
                        <span class="module-icon" aria-hidden="true">S</span>
                        <span><strong>Service pricing</strong><small>Hospital services and standard charges</small></span>
                    </a>
                </div>
            <?php endif; ?>

            <?php if ($user['role_name'] === 'administrator'): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <a class="module-card" href="<?= escape(APP_URL) ?>/wards/">
                        <span class="module-icon" aria-hidden="true">B</span>
                        <span><strong>Wards and beds</strong><small>Ward, room, bed, and rate setup</small></span>
                    </a>
                </div>
            <?php endif; ?>

            <?php if (in_array($user['role_name'], ['administrator', 'laboratory'], true)): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <a class="module-card" href="<?= escape(APP_URL) ?>/lab-tests/">
                        <span class="module-icon" aria-hidden="true">T</span>
                        <span><strong>Lab test catalog</strong><small>Tests, reference ranges, and prices</small></span>
                    </a>
                </div>
            <?php endif; ?>

            <?php if (in_array($user['role_name'], ['administrator', 'pharmacist'], true)): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <a class="module-card" href="<?= escape(APP_URL) ?>/medicines/">
                        <span class="module-icon" aria-hidden="true">M</span>
                        <span><strong>Medicine inventory</strong><small>Catalog, batches, stock, and expiry</small></span>
                    </a>
                </div>
            <?php endif; ?>

            <?php if ($user['role_name'] === 'administrator'): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <a class="module-card" href="<?= escape(APP_URL) ?>/departments/">
                        <span class="module-icon" aria-hidden="true">H</span>
                        <span><strong>Departments</strong><small>Manage hospital departments</small></span>
                    </a>
                </div>
                <div class="col-12 col-md-6 col-xl-4">
                    <a class="module-card" href="<?= escape(APP_URL) ?>/users/">
                        <span class="module-icon" aria-hidden="true">U</span>
                        <span><strong>User management</strong><small>Create staff accounts and assign roles</small></span>
                    </a>
                </div>
                <div class="col-12 col-md-6 col-xl-4">
                    <a class="module-card" href="<?= escape(APP_URL) ?>/admin/settings.php">
                        <span class="module-icon" aria-hidden="true">⚙</span>
                        <span><strong>Hospital settings</strong><small>Identity, contact, and system preferences</small></span>
                    </a>
                </div>
                <div class="col-12 col-md-6 col-xl-4">
                    <a class="module-card" href="<?= escape(APP_URL) ?>/admin/audit-logs.php">
                        <span class="module-icon" aria-hidden="true">AL</span>
                        <span><strong>Audit logs</strong><small>Review important system activity</small></span>
                    </a>
                </div>
            <?php endif; ?>

            <?php if (in_array($user['role_name'], ['administrator', 'accountant'], true)): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <a class="module-card" href="<?= escape(APP_URL) ?>/reports/">
                        <span class="module-icon" aria-hidden="true">R</span>
                        <span><strong>Reports</strong><small>Clinical, operational, and financial summaries</small></span>
                    </a>
                </div>
            <?php endif; ?>

            <div class="col-12 col-md-6 col-xl-4">
                <a class="module-card" href="<?= escape(APP_URL) ?>/change-password.php">
                    <span class="module-icon" aria-hidden="true">S</span>
                    <span><strong>Security</strong><small>Change your account password</small></span>
                </a>
            </div>
        </div>
    </main>
</body>
</html>
