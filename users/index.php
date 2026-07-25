<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';

$administrator = require_role('administrator');
$flash = pull_flash();
$query = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;
$search = '%' . $query . '%';

$countStatement = database()->prepare(
    'SELECT COUNT(*)
     FROM users
     INNER JOIN roles ON roles.id = users.role_id
     WHERE (:query = "" OR users.full_name LIKE :search_name
        OR users.email LIKE :search_email OR roles.display_name LIKE :search_role)'
);
$countStatement->execute([
    'query' => $query,
    'search_name' => $search,
    'search_email' => $search,
    'search_role' => $search,
]);
$totalUsers = (int) $countStatement->fetchColumn();
$totalPages = max(1, (int) ceil($totalUsers / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$statement = database()->prepare(
    'SELECT users.id, users.full_name, users.email, users.status, users.last_login_at,
            roles.name AS role_name, roles.display_name AS role_display_name
     FROM users
     INNER JOIN roles ON roles.id = users.role_id
     WHERE (:query = "" OR users.full_name LIKE :search_name
        OR users.email LIKE :search_email OR roles.display_name LIKE :search_role)
     ORDER BY users.full_name
     LIMIT :limit OFFSET :offset'
);
$statement->bindValue('query', $query);
$statement->bindValue('search_name', $search);
$statement->bindValue('search_email', $search);
$statement->bindValue('search_role', $search);
$statement->bindValue('limit', $perPage, PDO::PARAM_INT);
$statement->bindValue('offset', $offset, PDO::PARAM_INT);
$statement->execute();
$users = $statement->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User management | <?= escape(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css">
</head>
<body>
    <nav class="navbar navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a>
            <span class="navbar-text text-white"><?= escape($administrator['full_name']) ?></span>
        </div>
    </nav>

    <main class="container py-4 py-md-5">
        <?php if ($flash): ?>
            <div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div>
        <?php endif; ?>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/dashboard.php">&larr; Dashboard</a>
                <h1 class="h2 fw-bold mb-0 mt-1">User management</h1>
                <p class="text-secondary mb-0"><?= $totalUsers ?> staff account<?= $totalUsers === 1 ? '' : 's' ?></p>
            </div>
            <a class="btn btn-primary" href="<?= escape(APP_URL) ?>/users/create.php">Add user</a>
        </div>

        <section class="table-card shadow-sm">
            <form class="p-3 border-bottom" method="get">
                <div class="input-group">
                    <input class="form-control" name="q" type="search" value="<?= escape($query) ?>"
                           placeholder="Search by name, email, or role" aria-label="Search users">
                    <button class="btn btn-outline-primary" type="submit">Search</button>
                    <?php if ($query !== ''): ?>
                        <a class="btn btn-outline-secondary" href="<?= escape(APP_URL) ?>/users/">Clear</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Role</th>
                            <th scope="col">Status</th>
                            <th scope="col">Last login</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$users): ?>
                            <tr><td colspan="5" class="text-center text-secondary py-5">No users found.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($users as $staffUser): ?>
                            <tr>
                                <td>
                                    <strong><?= escape($staffUser['full_name']) ?></strong>
                                    <div class="small text-secondary"><?= escape($staffUser['email']) ?></div>
                                </td>
                                <td><?= escape($staffUser['role_display_name']) ?></td>
                                <td>
                                    <span class="badge text-bg-<?= $staffUser['status'] === 'active' ? 'success' : 'secondary' ?>">
                                        <?= escape(ucfirst($staffUser['status'])) ?>
                                    </span>
                                </td>
                                <td class="text-secondary">
                                    <?= $staffUser['last_login_at'] ? escape(date('d M Y, g:i A', strtotime($staffUser['last_login_at']))) : 'Never' ?>
                                </td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-primary"
                                       href="<?= escape(APP_URL) ?>/users/edit.php?id=<?= (int) $staffUser['id'] ?>">Edit</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="p-3 border-top" aria-label="User list pages">
                    <ul class="pagination mb-0">
                        <?php for ($number = 1; $number <= $totalPages; $number++): ?>
                            <li class="page-item <?= $number === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?q=<?= urlencode($query) ?>&page=<?= $number ?>"><?= $number ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
