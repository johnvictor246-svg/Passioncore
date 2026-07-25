<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/config/database.php';

[$script, $email, $password, $fullName] = array_pad($argv, 4, null);
$email = strtolower(trim((string) $email));
$password = (string) $password;
$fullName = trim((string) $fullName);

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "A valid administrator email address is required.\n");
    exit(1);
}

if (strlen($password) < 12) {
    fwrite(STDERR, "The administrator password must contain at least 12 characters.\n");
    exit(1);
}

if ($fullName === '' || strlen($fullName) > 150) {
    fwrite(STDERR, "A valid administrator name is required.\n");
    exit(1);
}

$roleStatement = database()->prepare('SELECT id FROM roles WHERE name = :name LIMIT 1');
$roleStatement->execute(['name' => 'administrator']);
$roleId = $roleStatement->fetchColumn();

if (!$roleId) {
    fwrite(STDERR, "The administrator role does not exist. Import schema.sql first.\n");
    exit(1);
}

$statement = database()->prepare(
    'INSERT INTO users (role_id, full_name, email, password_hash)
     VALUES (:role_id, :full_name, :email, :password_hash)
     ON DUPLICATE KEY UPDATE
        role_id = VALUES(role_id),
        full_name = VALUES(full_name),
        password_hash = VALUES(password_hash),
        status = "active"'
);
$statement->execute([
    'role_id' => (int) $roleId,
    'full_name' => $fullName,
    'email' => $email,
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
]);

echo "Administrator account is ready.\n";
