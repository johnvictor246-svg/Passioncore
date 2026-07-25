<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

require_guest();

$error = null;
$email = '';
$flash = pull_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $ipAddress = client_ip();

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter a valid email address and password.';
    } else {
        $attemptStatement = database()->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE email = :email AND ip_address = :ip_address
               AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)'
        );
        $attemptStatement->execute(['email' => $email, 'ip_address' => $ipAddress]);
        $attemptCount = (int) $attemptStatement->fetchColumn();

        if ($attemptCount >= 5) {
            $error = 'Too many sign-in attempts. Please wait 15 minutes and try again.';
        } else {
            $userStatement = database()->prepare(
                'SELECT id, password_hash
                 FROM users
                 WHERE email = :email AND status = "active"
                 LIMIT 1'
            );
            $userStatement->execute(['email' => $email]);
            $user = $userStatement->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                database()->prepare(
                    'DELETE FROM login_attempts WHERE email = :email AND ip_address = :ip_address'
                )->execute(['email' => $email, 'ip_address' => $ipAddress]);

                database()->prepare(
                    'UPDATE users SET last_login_at = NOW() WHERE id = :id'
                )->execute(['id' => (int) $user['id']]);

                login_user((int) $user['id']);
                redirect('/dashboard.php');
            }

            database()->prepare(
                'INSERT INTO login_attempts (email, ip_address) VALUES (:email, :ip_address)'
            )->execute(['email' => $email, 'ip_address' => $ipAddress]);
            $error = 'The email address or password is incorrect.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Sign in to PassionCore Hospital Management System">
    <title>Sign in | <?= escape(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= escape(APP_URL) ?>/assets/css/app.css">
</head>
<body class="auth-page">
    <main class="container py-5">
        <div class="row justify-content-center align-items-center min-vh-100 py-4">
            <div class="col-12 col-sm-10 col-md-7 col-lg-5">
                <section class="auth-card shadow-sm">
                    <div class="brand-mark" aria-hidden="true">PC</div>
                    <h1 class="h3 fw-bold text-center mb-2">Welcome back</h1>
                    <p class="text-secondary text-center mb-4">Sign in to PassionCore HMS</p>

                    <?php if ($flash): ?>
                        <div class="alert alert-<?= escape($flash['type']) ?>" role="alert">
                            <?= escape($flash['message']) ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert alert-danger" role="alert"><?= escape($error) ?></div>
                    <?php endif; ?>

                    <form method="post" action="<?= escape(APP_URL) ?>/login.php">
                        <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">

                        <div class="mb-3">
                            <label for="email" class="form-label">Email address</label>
                            <input class="form-control form-control-lg" id="email" name="email"
                                   type="email" autocomplete="username" maxlength="190"
                                   value="<?= escape($email) ?>" required autofocus>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <input class="form-control form-control-lg" id="password" name="password"
                                   type="password" autocomplete="current-password" required>
                        </div>

                        <button class="btn btn-primary btn-lg w-100" type="submit">Sign in</button>
                    </form>
                </section>
            </div>
        </div>
    </main>
</body>
</html>
