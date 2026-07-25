<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/database.php';

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . APP_URL . $path);
    exit;
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!is_string($submittedToken) || !hash_equals(csrf_token(), $submittedToken)) {
        http_response_code(403);
        exit('The request expired. Please return to the previous page and try again.');
    }
}

function current_user(): ?array
{
    static $user = false;

    if ($user !== false) {
        return $user;
    }

    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) && !ctype_digit((string) $userId)) {
        $user = null;
        return null;
    }

    $statement = database()->prepare(
        'SELECT users.id, users.full_name, users.email, roles.name AS role_name,
                roles.display_name AS role_display_name
         FROM users
         INNER JOIN roles ON roles.id = users.role_id
         WHERE users.id = :id AND users.status = "active"
         LIMIT 1'
    );
    $statement->execute(['id' => (int) $userId]);
    $record = $statement->fetch();

    $user = $record ?: null;
    return $user;
}

function require_guest(): void
{
    if (current_user() !== null) {
        redirect('/dashboard.php');
    }
}

function require_auth(): array
{
    $user = current_user();

    if ($user === null) {
        unset($_SESSION['user_id']);
        flash('warning', 'Please sign in to continue.');
        redirect('/login.php');
    }

    return $user;
}

function require_role(string ...$roles): array
{
    $user = require_auth();

    if (!in_array($user['role_name'], $roles, true)) {
        http_response_code(403);
        require dirname(__DIR__) . '/errors/403.php';
        exit;
    }

    return $user;
}

function login_user(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    unset($_SESSION['csrf_token']);
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $parameters = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $parameters['path'],
            $parameters['domain'],
            $parameters['secure'],
            $parameters['httponly']
        );
    }

    session_destroy();
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function pull_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($message) ? $message : null;
}

function client_ip(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? 'unknown', 0, 45);
}

function available_roles(): array
{
    return database()
        ->query('SELECT id, name, display_name FROM roles ORDER BY display_name')
        ->fetchAll();
}

function audit_log(string $action, ?int $targetUserId = null, array $details = []): void
{
    $actor = current_user();
    $statement = database()->prepare(
        'INSERT INTO audit_logs
            (actor_user_id, target_user_id, action, details, ip_address)
         VALUES
            (:actor_user_id, :target_user_id, :action, :details, :ip_address)'
    );
    $statement->execute([
        'actor_user_id' => $actor ? (int) $actor['id'] : null,
        'target_user_id' => $targetUserId,
        'action' => $action,
        'details' => $details ? json_encode($details, JSON_THROW_ON_ERROR) : null,
        'ip_address' => client_ip(),
    ]);
}

function validate_password(string $password): ?string
{
    if (strlen($password) < 12) {
        return 'Password must contain at least 12 characters.';
    }

    if (!preg_match('/[A-Z]/', $password)
        || !preg_match('/[a-z]/', $password)
        || !preg_match('/\d/', $password)) {
        return 'Password must include uppercase, lowercase, and numeric characters.';
    }

    return null;
}
