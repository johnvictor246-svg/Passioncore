<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';

$administrator = require_role('administrator');
$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$userId) {
    http_response_code(404);
    exit('User not found.');
}

$userStatement = database()->prepare(
    'SELECT users.id, users.full_name, users.email, users.role_id, users.status,
            roles.name AS role_name
     FROM users INNER JOIN roles ON roles.id = users.role_id
     WHERE users.id = :id LIMIT 1'
);
$userStatement->execute(['id' => $userId]);
$staffUser = $userStatement->fetch();

if (!$staffUser) {
    http_response_code(404);
    exit('User not found.');
}

$roles = available_roles();
$roleIds = array_map(static fn(array $role): int => (int) $role['id'], $roles);
$errors = [];
$isOwnAccount = (int) $administrator['id'] === (int) $staffUser['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $roleId = (int) ($_POST['role_id'] ?? 0);
    $status = (string) ($_POST['status'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmation = (string) ($_POST['password_confirmation'] ?? '');

    if ($fullName === '' || mb_strlen($fullName) > 150) {
        $errors[] = 'Enter a name containing no more than 150 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!in_array($roleId, $roleIds, true)) {
        $errors[] = 'Select a valid role.';
    }
    if (!in_array($status, ['active', 'inactive'], true)) {
        $errors[] = 'Select a valid account status.';
    }
    if ($isOwnAccount && ($roleId !== (int) $staffUser['role_id'] || $status !== 'active')) {
        $errors[] = 'You cannot change your own role or deactivate your own account.';
    }
    if ($newPassword !== '') {
        if ($newPassword !== $confirmation) {
            $errors[] = 'The new password and confirmation do not match.';
        } elseif ($passwordError = validate_password($newPassword)) {
            $errors[] = $passwordError;
        }
    }

    if (!$errors) {
        try {
            database()->beginTransaction();
            $update = database()->prepare(
                'UPDATE users
                 SET full_name = :full_name, email = :email, role_id = :role_id, status = :status
                 WHERE id = :id'
            );
            $update->execute([
                'full_name' => $fullName,
                'email' => $email,
                'role_id' => $roleId,
                'status' => $status,
                'id' => $userId,
            ]);

            if ($newPassword !== '') {
                database()->prepare(
                    'UPDATE users SET password_hash = :password_hash WHERE id = :id'
                )->execute([
                    'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                    'id' => $userId,
                ]);
            }

            audit_log('user.updated', $userId, [
                'email' => $email,
                'role_id' => $roleId,
                'status' => $status,
                'password_reset' => $newPassword !== '',
            ]);
            database()->commit();
            flash('success', 'The staff account has been updated.');
            redirect('/users/');
        } catch (PDOException $exception) {
            if (database()->inTransaction()) {
                database()->rollBack();
            }
            if ((int) $exception->errorInfo[1] === 1062) {
                $errors[] = 'An account already uses this email address.';
            } else {
                throw $exception;
            }
        }
    }

    $staffUser['full_name'] = $fullName;
    $staffUser['email'] = $email;
    $staffUser['role_id'] = $roleId;
    $staffUser['status'] = $status;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit user | <?= escape(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css">
</head>
<body>
    <nav class="navbar navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="<?= escape(APP_URL) ?>/dashboard.php">PassionCore HMS</a>
        </div>
    </nav>
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-8">
                <section class="form-card shadow-sm">
                    <a class="small text-decoration-none" href="<?= escape(APP_URL) ?>/users/">&larr; User management</a>
                    <h1 class="h3 fw-bold mt-2">Edit staff user</h1>
                    <p class="text-secondary">Update account details, access role, status, or password.</p>

                    <?php if ($errors): ?>
                        <div class="alert alert-danger"><ul class="mb-0">
                            <?php foreach ($errors as $error): ?><li><?= escape($error) ?></li><?php endforeach; ?>
                        </ul></div>
                    <?php endif; ?>

                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="full_name">Full name</label>
                                <input class="form-control" id="full_name" name="full_name" maxlength="150"
                                       value="<?= escape($staffUser['full_name']) ?>" required>
                            </div>
                            <div class="col-12 col-md-7">
                                <label class="form-label" for="email">Email address</label>
                                <input class="form-control" id="email" name="email" type="email" maxlength="190"
                                       value="<?= escape($staffUser['email']) ?>" required>
                            </div>
                            <div class="col-12 col-md-5">
                                <label class="form-label" for="role_id">Role</label>
                                <select class="form-select" id="role_id" name="role_id" required
                                        <?= $isOwnAccount ? 'aria-describedby="own-account-note"' : '' ?>>
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?= (int) $role['id'] ?>"
                                            <?= (int) $staffUser['role_id'] === (int) $role['id'] ? 'selected' : '' ?>>
                                            <?= escape($role['display_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-5">
                                <label class="form-label" for="status">Status</label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="active" <?= $staffUser['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= $staffUser['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>
                            <?php if ($isOwnAccount): ?>
                                <div class="col-12">
                                    <p class="form-text" id="own-account-note">
                                        Your own administrator role and active status are protected.
                                    </p>
                                </div>
                            <?php endif; ?>
                            <div class="col-12"><hr><h2 class="h6">Reset password (optional)</h2></div>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="new_password">New password</label>
                                <input class="form-control" id="new_password" name="new_password" type="password"
                                       autocomplete="new-password" minlength="12">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="password_confirmation">Confirm password</label>
                                <input class="form-control" id="password_confirmation" name="password_confirmation"
                                       type="password" autocomplete="new-password" minlength="12">
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-4">
                            <button class="btn btn-primary" type="submit">Save changes</button>
                            <a class="btn btn-outline-secondary" href="<?= escape(APP_URL) ?>/users/">Cancel</a>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </main>
</body>
</html>
