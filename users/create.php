<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';

require_role('administrator');
$roles = available_roles();
$roleIds = array_map(static fn(array $role): int => (int) $role['id'], $roles);
$errors = [];
$values = [
    'full_name' => '',
    'email' => '',
    'role_id' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $values = [
        'full_name' => trim((string) ($_POST['full_name'] ?? '')),
        'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
        'role_id' => (string) ($_POST['role_id'] ?? ''),
    ];
    $password = (string) ($_POST['password'] ?? '');
    $confirmation = (string) ($_POST['password_confirmation'] ?? '');

    if ($values['full_name'] === '' || mb_strlen($values['full_name']) > 150) {
        $errors[] = 'Enter a name containing no more than 150 characters.';
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!in_array((int) $values['role_id'], $roleIds, true)) {
        $errors[] = 'Select a valid role.';
    }
    if ($password !== $confirmation) {
        $errors[] = 'The password and confirmation do not match.';
    } elseif ($passwordError = validate_password($password)) {
        $errors[] = $passwordError;
    }

    if (!$errors) {
        try {
            $statement = database()->prepare(
                'INSERT INTO users (role_id, full_name, email, password_hash)
                 VALUES (:role_id, :full_name, :email, :password_hash)'
            );
            $statement->execute([
                'role_id' => (int) $values['role_id'],
                'full_name' => $values['full_name'],
                'email' => $values['email'],
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $userId = (int) database()->lastInsertId();
            audit_log('user.created', $userId, ['email' => $values['email']]);
            flash('success', 'The staff account has been created.');
            redirect('/users/');
        } catch (PDOException $exception) {
            if ((int) $exception->errorInfo[1] === 1062) {
                $errors[] = 'An account already uses this email address.';
            } else {
                throw $exception;
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add user | <?= escape(APP_NAME) ?></title>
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
                    <h1 class="h3 fw-bold mt-2">Add staff user</h1>
                    <p class="text-secondary">Create login credentials and assign the user’s access role.</p>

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
                                       value="<?= escape($values['full_name']) ?>" required autofocus>
                            </div>
                            <div class="col-12 col-md-7">
                                <label class="form-label" for="email">Email address</label>
                                <input class="form-control" id="email" name="email" type="email" maxlength="190"
                                       value="<?= escape($values['email']) ?>" required>
                            </div>
                            <div class="col-12 col-md-5">
                                <label class="form-label" for="role_id">Role</label>
                                <select class="form-select" id="role_id" name="role_id" required>
                                    <option value="">Select role</option>
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?= (int) $role['id'] ?>"
                                            <?= (int) $values['role_id'] === (int) $role['id'] ? 'selected' : '' ?>>
                                            <?= escape($role['display_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="password">Temporary password</label>
                                <input class="form-control" id="password" name="password" type="password"
                                       autocomplete="new-password" minlength="12" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="password_confirmation">Confirm password</label>
                                <input class="form-control" id="password_confirmation" name="password_confirmation"
                                       type="password" autocomplete="new-password" minlength="12" required>
                            </div>
                        </div>
                        <p class="form-text mt-3">Use at least 12 characters with uppercase, lowercase, and numbers.</p>
                        <div class="d-flex gap-2 mt-4">
                            <button class="btn btn-primary" type="submit">Create user</button>
                            <a class="btn btn-outline-secondary" href="<?= escape(APP_URL) ?>/users/">Cancel</a>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </main>
</body>
</html>
