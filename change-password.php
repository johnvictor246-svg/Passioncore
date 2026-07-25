<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

$user = require_auth();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmation = (string) ($_POST['password_confirmation'] ?? '');

    $statement = database()->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
    $statement->execute(['id' => (int) $user['id']]);
    $passwordHash = $statement->fetchColumn();

    if (!$passwordHash || !password_verify($currentPassword, $passwordHash)) {
        $error = 'The current password is incorrect.';
    } elseif ($newPassword !== $confirmation) {
        $error = 'The new password and confirmation do not match.';
    } elseif ($passwordError = validate_password($newPassword)) {
        $error = $passwordError;
    } elseif (password_verify($newPassword, $passwordHash)) {
        $error = 'Choose a password different from your current password.';
    } else {
        database()->prepare(
            'UPDATE users SET password_hash = :password_hash WHERE id = :id'
        )->execute([
            'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
            'id' => (int) $user['id'],
        ]);

        audit_log('password.changed', (int) $user['id']);
        session_regenerate_id(true);
        flash('success', 'Your password has been changed.');
        redirect('/dashboard.php');
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Change password | <?= escape(APP_NAME) ?></title>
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
            <div class="col-12 col-md-8 col-lg-6">
                <section class="form-card shadow-sm">
                    <h1 class="h3 fw-bold">Change password</h1>
                    <p class="text-secondary">Use at least 12 characters with uppercase, lowercase, and numbers.</p>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= escape($error) ?></div>
                    <?php endif; ?>

                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
                        <div class="mb-3">
                            <label class="form-label" for="current_password">Current password</label>
                            <input class="form-control" id="current_password" name="current_password"
                                   type="password" autocomplete="current-password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="new_password">New password</label>
                            <input class="form-control" id="new_password" name="new_password"
                                   type="password" autocomplete="new-password" minlength="12" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="password_confirmation">Confirm new password</label>
                            <input class="form-control" id="password_confirmation" name="password_confirmation"
                                   type="password" autocomplete="new-password" minlength="12" required>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-primary" type="submit">Change password</button>
                            <a class="btn btn-outline-secondary" href="<?= escape(APP_URL) ?>/dashboard.php">Cancel</a>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </main>
</body>
</html>
