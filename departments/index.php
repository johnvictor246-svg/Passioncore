<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';

require_role('administrator');
$errors = [];
$editing = null;

if (isset($_GET['edit'])) {
    $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
    if ($editId) {
        $find = database()->prepare('SELECT * FROM departments WHERE id = :id LIMIT 1');
        $find->execute(['id' => $editId]);
        $editing = $find->fetch() ?: null;
    }
}

$values = [
    'id' => $editing['id'] ?? '',
    'code' => $editing['code'] ?? '',
    'name' => $editing['name'] ?? '',
    'description' => $editing['description'] ?? '',
    'status' => $editing['status'] ?? 'active',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $values = [
        'id' => (string) ($_POST['id'] ?? ''),
        'code' => strtoupper(trim((string) ($_POST['code'] ?? ''))),
        'name' => trim((string) ($_POST['name'] ?? '')),
        'description' => trim((string) ($_POST['description'] ?? '')),
        'status' => (string) ($_POST['status'] ?? 'active'),
    ];
    $departmentId = $values['id'] === '' ? null : filter_var($values['id'], FILTER_VALIDATE_INT);

    if (!preg_match('/^[A-Z0-9-]{2,20}$/', $values['code'])) {
        $errors[] = 'Department code must contain 2–20 uppercase letters, numbers, or hyphens.';
    }
    if ($values['name'] === '' || mb_strlen($values['name']) > 120) {
        $errors[] = 'Enter a department name containing no more than 120 characters.';
    }
    if (mb_strlen($values['description']) > 1000) {
        $errors[] = 'Description must contain no more than 1,000 characters.';
    }
    if (!in_array($values['status'], ['active', 'inactive'], true)) {
        $errors[] = 'Select a valid status.';
    }

    if (!$errors) {
        try {
            if ($departmentId) {
                $statement = database()->prepare(
                    'UPDATE departments SET code = :code, name = :name,
                     description = :description, status = :status WHERE id = :id'
                );
                $statement->execute([
                    'code' => $values['code'],
                    'name' => $values['name'],
                    'description' => $values['description'] ?: null,
                    'status' => $values['status'],
                    'id' => $departmentId,
                ]);
                audit_log('department.updated', null, ['department_id' => $departmentId]);
                flash('success', 'Department updated.');
            } else {
                $statement = database()->prepare(
                    'INSERT INTO departments (code, name, description, status)
                     VALUES (:code, :name, :description, :status)'
                );
                $statement->execute([
                    'code' => $values['code'],
                    'name' => $values['name'],
                    'description' => $values['description'] ?: null,
                    'status' => $values['status'],
                ]);
                $departmentId = (int) database()->lastInsertId();
                audit_log('department.created', null, ['department_id' => $departmentId]);
                flash('success', 'Department created.');
            }
            redirect('/departments/');
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $errors[] = 'That department code or name is already in use.';
            } else {
                throw $exception;
            }
        }
    }
}

$flash = pull_flash();
$departments = database()->query(
    'SELECT departments.*, COUNT(doctors.id) AS doctor_count
     FROM departments LEFT JOIN doctors ON doctors.department_id = departments.id
     GROUP BY departments.id ORDER BY departments.name'
)->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Departments | <?= escape(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css">
</head>
<body>
    <nav class="navbar navbar-dark bg-primary shadow-sm">
        <div class="container"><a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a></div>
    </nav>
    <main class="container py-4 py-md-5">
        <?php if ($flash): ?><div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div><?php endif; ?>
        <a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/dashboard.php">&larr; Dashboard</a>
        <h1 class="h2 fw-bold mt-1 mb-4">Departments</h1>

        <div class="row g-4">
            <div class="col-12 col-lg-5">
                <section class="form-card shadow-sm">
                    <h2 class="h4"><?= $editing ? 'Edit department' : 'Add department' ?></h2>
                    <?php if ($errors): ?>
                        <div class="alert alert-danger"><ul class="mb-0">
                            <?php foreach ($errors as $error): ?><li><?= escape($error) ?></li><?php endforeach; ?>
                        </ul></div>
                    <?php endif; ?>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
                        <input type="hidden" name="id" value="<?= escape((string) $values['id']) ?>">
                        <div class="mb-3">
                            <label class="form-label" for="code">Code</label>
                            <input class="form-control text-uppercase" id="code" name="code" maxlength="20"
                                   value="<?= escape($values['code']) ?>" placeholder="CARD" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="name">Name</label>
                            <input class="form-control" id="name" name="name" maxlength="120"
                                   value="<?= escape($values['name']) ?>" placeholder="Cardiology" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="description">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"
                                      maxlength="1000"><?= escape((string) $values['description']) ?></textarea>
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="status">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="active" <?= $values['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= $values['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                        <button class="btn btn-primary" type="submit"><?= $editing ? 'Save department' : 'Add department' ?></button>
                        <?php if ($editing): ?><a class="btn btn-outline-secondary" href="<?= escape(APP_URL) ?>/departments/">Cancel</a><?php endif; ?>
                    </form>
                </section>
            </div>
            <div class="col-12 col-lg-7">
                <section class="table-card shadow-sm">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>Department</th><th>Doctors</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                <?php if (!$departments): ?><tr><td colspan="4" class="text-center text-secondary py-5">No departments yet.</td></tr><?php endif; ?>
                                <?php foreach ($departments as $department): ?>
                                    <tr>
                                        <td><strong><?= escape($department['name']) ?></strong><div class="small text-secondary"><?= escape($department['code']) ?></div></td>
                                        <td><?= (int) $department['doctor_count'] ?></td>
                                        <td><span class="badge text-bg-<?= $department['status'] === 'active' ? 'success' : 'secondary' ?>"><?= escape(ucfirst($department['status'])) ?></span></td>
                                        <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int) $department['id'] ?>">Edit</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </main>
</body>
</html>
