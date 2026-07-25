<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';

$user = require_role('administrator', 'receptionist', 'doctor', 'nurse');
$canEdit = in_array($user['role_name'], ['administrator', 'receptionist'], true);
$flash = pull_flash();
$query = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? 'active');
$status = in_array($status, ['active', 'inactive', 'all'], true) ? $status : 'active';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;
$search = '%' . $query . '%';
$statusFilter = $status === 'all' ? '%' : $status;

$parameters = [
    'query' => $query,
    'patient_number' => $search,
    'first_name' => $search,
    'last_name' => $search,
    'phone' => $search,
    'status' => $statusFilter,
];
$where = 'WHERE (:query = "" OR patient_number LIKE :patient_number
          OR first_name LIKE :first_name OR last_name LIKE :last_name OR phone LIKE :phone)
          AND status LIKE :status';

$count = database()->prepare("SELECT COUNT(*) FROM patients $where");
$count->execute($parameters);
$totalPatients = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalPatients / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$statement = database()->prepare(
    "SELECT id, patient_number, first_name, last_name, date_of_birth, gender,
            blood_group, phone, status, created_at
     FROM patients $where
     ORDER BY created_at DESC
     LIMIT :limit OFFSET :offset"
);
foreach ($parameters as $name => $value) {
    $statement->bindValue($name, $value);
}
$statement->bindValue('limit', $perPage, PDO::PARAM_INT);
$statement->bindValue('offset', $offset, PDO::PARAM_INT);
$statement->execute();
$patients = $statement->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Patients | <?= escape(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css">
</head>
<body>
    <nav class="navbar navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a>
            <span class="navbar-text text-white"><?= escape($user['full_name']) ?></span>
        </div>
    </nav>
    <main class="container py-4 py-md-5">
        <?php if ($flash): ?>
            <div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div>
        <?php endif; ?>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/dashboard.php">&larr; Dashboard</a>
                <h1 class="h2 fw-bold mb-0 mt-1">Patients</h1>
                <p class="text-secondary mb-0"><?= $totalPatients ?> matching record<?= $totalPatients === 1 ? '' : 's' ?></p>
            </div>
            <?php if ($canEdit): ?>
                <a class="btn btn-primary" href="<?= escape(APP_URL) ?>/patients/create.php">Register patient</a>
            <?php endif; ?>
        </div>

        <section class="table-card shadow-sm">
            <form class="p-3 border-bottom" method="get">
                <div class="row g-2">
                    <div class="col-12 col-md">
                        <input class="form-control" name="q" type="search" value="<?= escape($query) ?>"
                               placeholder="Search ID, name, or phone" aria-label="Search patients">
                    </div>
                    <div class="col-7 col-md-3">
                        <select class="form-select" name="status" aria-label="Patient status">
                            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active patients</option>
                            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive patients</option>
                            <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All patients</option>
                        </select>
                    </div>
                    <div class="col-5 col-md-auto">
                        <button class="btn btn-outline-primary w-100" type="submit">Filter</button>
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Date of birth</th>
                            <th>Gender</th>
                            <th>Blood group</th>
                            <th>Status</th>
                            <th><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$patients): ?>
                            <tr><td colspan="6" class="text-center text-secondary py-5">No patient records found.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($patients as $patient): ?>
                            <tr>
                                <td>
                                    <strong><?= escape($patient['first_name'] . ' ' . $patient['last_name']) ?></strong>
                                    <div class="small text-secondary">
                                        <?= escape($patient['patient_number']) ?> · <?= escape($patient['phone']) ?>
                                    </div>
                                </td>
                                <td><?= escape(date('d M Y', strtotime($patient['date_of_birth']))) ?></td>
                                <td><?= escape(ucfirst($patient['gender'])) ?></td>
                                <td><?= escape($patient['blood_group'] ?: 'Unknown') ?></td>
                                <td>
                                    <span class="badge text-bg-<?= $patient['status'] === 'active' ? 'success' : 'secondary' ?>">
                                        <?= escape(ucfirst($patient['status'])) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-primary"
                                       href="<?= escape(APP_URL) ?>/patients/view.php?id=<?= (int) $patient['id'] ?>">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="p-3 border-top" aria-label="Patient list pages">
                    <ul class="pagination mb-0">
                        <?php for ($number = 1; $number <= $totalPages; $number++): ?>
                            <li class="page-item <?= $number === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?q=<?= urlencode($query) ?>&status=<?= urlencode($status) ?>&page=<?= $number ?>">
                                    <?= $number ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
