<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';

$user = require_role('administrator', 'receptionist', 'doctor', 'nurse');
$canManage = $user['role_name'] === 'administrator';
$query = trim((string) ($_GET['q'] ?? ''));
$departmentId = max(0, (int) ($_GET['department_id'] ?? 0));
$search = '%' . $query . '%';

$statement = database()->prepare(
    'SELECT doctors.id, doctors.doctor_number, doctors.specialization, doctors.qualification,
            doctors.consultation_fee, doctors.room_number, doctors.status,
            users.full_name, departments.name AS department_name
     FROM doctors
     INNER JOIN users ON users.id = doctors.user_id
     INNER JOIN departments ON departments.id = doctors.department_id
     WHERE (:query = "" OR doctors.doctor_number LIKE :number_search
        OR users.full_name LIKE :name_search OR doctors.specialization LIKE :specialization_search)
       AND (:department_id = 0 OR doctors.department_id = :department_filter)
     ORDER BY users.full_name'
);
$statement->execute([
    'query' => $query,
    'number_search' => $search,
    'name_search' => $search,
    'specialization_search' => $search,
    'department_id' => $departmentId,
    'department_filter' => $departmentId,
]);
$doctors = $statement->fetchAll();
$departments = database()->query('SELECT id, name FROM departments WHERE status = "active" ORDER BY name')->fetchAll();
$flash = pull_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Doctors | <?= escape(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css">
</head>
<body>
    <nav class="navbar navbar-dark bg-primary shadow-sm"><div class="container"><a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div></nav>
    <main class="container py-4 py-md-5">
        <?php if ($flash): ?><div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div><?php endif; ?>
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div><a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/dashboard.php">&larr; Dashboard</a><h1 class="h2 fw-bold mb-0 mt-1">Doctors</h1></div>
            <?php if ($canManage): ?><a class="btn btn-primary" href="<?= escape(APP_URL) ?>/doctors/create.php">Add doctor profile</a><?php endif; ?>
        </div>
        <section class="table-card shadow-sm">
            <form class="p-3 border-bottom" method="get">
                <div class="row g-2">
                    <div class="col-12 col-md"><input class="form-control" type="search" name="q" value="<?= escape($query) ?>" placeholder="Search doctor or specialization"></div>
                    <div class="col-8 col-md-4">
                        <select class="form-select" name="department_id">
                            <option value="0">All departments</option>
                            <?php foreach ($departments as $department): ?><option value="<?= (int) $department['id'] ?>" <?= $departmentId === (int) $department['id'] ? 'selected' : '' ?>><?= escape($department['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-4 col-md-auto"><button class="btn btn-outline-primary w-100">Filter</button></div>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Doctor</th><th>Department</th><th>Fee</th><th>Room</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        <?php if (!$doctors): ?><tr><td colspan="6" class="text-center text-secondary py-5">No doctor profiles found.</td></tr><?php endif; ?>
                        <?php foreach ($doctors as $doctor): ?>
                            <tr>
                                <td><strong><?= escape($doctor['full_name']) ?></strong><div class="small text-secondary"><?= escape($doctor['doctor_number'] . ' · ' . $doctor['specialization']) ?></div></td>
                                <td><?= escape($doctor['department_name']) ?></td>
                                <td>₹<?= number_format((float) $doctor['consultation_fee'], 2) ?></td>
                                <td><?= escape($doctor['room_number'] ?: '—') ?></td>
                                <td><span class="badge text-bg-<?= $doctor['status'] === 'active' ? 'success' : ($doctor['status'] === 'on_leave' ? 'warning' : 'secondary') ?>"><?= escape(ucwords(str_replace('_', ' ', $doctor['status']))) ?></span></td>
                                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= escape(APP_URL) ?>/doctors/view.php?id=<?= (int) $doctor['id'] ?>">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
