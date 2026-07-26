<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$databaseName = (string) ($argv[1] ?? 'passioncore_hms_demo');
$password = (string) ($argv[2] ?? '');

if (!preg_match('/^[A-Za-z0-9_]+_demo$/', $databaseName)) {
    fwrite(STDERR, "The database name must end in _demo.\n");
    exit(1);
}
if ($password === '') {
    fwrite(STDERR, "Pass the current temporary demo password as the second argument.\n");
    exit(1);
}

putenv("PASSIONCORE_CLI_DATABASE={$databaseName}");
require_once dirname(__DIR__) . '/config/database.php';

$pdo = database();
$expectedRoles = [
    'administrator',
    'receptionist',
    'doctor',
    'nurse',
    'laboratory',
    'pharmacist',
    'accountant',
];

$checks = [];
$failures = 0;

function check(string $label, bool $passed): void
{
    global $checks, $failures;
    $checks[] = $label;
    printf("[%s] %s%s", $passed ? 'PASS' : 'FAIL', $label, PHP_EOL);
    if (!$passed) {
        $failures++;
    }
}

$users = $pdo->query(
    "SELECT users.email, users.password_hash, users.status, roles.name AS role_name
     FROM users
     INNER JOIN roles ON roles.id = users.role_id
     WHERE users.email LIKE '%@demo.passioncore.test'"
)->fetchAll();
$usersByRole = array_column($users, null, 'role_name');

check('Exactly seven demo accounts exist', count($users) === count($expectedRoles));
foreach ($expectedRoles as $role) {
    $user = $usersByRole[$role] ?? null;
    check(
        ucfirst($role) . ' demo account is active and accepts the temporary password',
        is_array($user)
        && $user['email'] === "{$role}@demo.passioncore.test"
        && $user['status'] === 'active'
        && password_verify($password, $user['password_hash'])
    );
}

$recordChecks = [
    'Fictional patients are available' => "SELECT COUNT(*) FROM patients WHERE email LIKE '%@demo.passioncore.test'",
    'A completed appointment is available' => "SELECT COUNT(*) FROM appointments WHERE appointment_number='APT-DEMO-001' AND status='completed'",
    'A finalized consultation is available' => "SELECT COUNT(*) FROM consultations WHERE status='finalized'",
    'A dispensed prescription is available' => "SELECT COUNT(*) FROM prescriptions WHERE prescription_number='RX-DEMO-001' AND status='dispensed'",
    'A verified laboratory result is available' => "SELECT COUNT(*) FROM lab_order_items WHERE verified_at IS NOT NULL AND verified_by IS NOT NULL",
    'An active admission is available' => "SELECT COUNT(*) FROM admissions WHERE admission_number='ADM-DEMO-001' AND status='admitted'",
    'A paid invoice and receipt are available' => "SELECT COUNT(*) FROM invoices i INNER JOIN payments p ON p.invoice_id=i.id WHERE i.invoice_number='INV-DEMO-001' AND i.status='paid'",
    'An audit event is available' => "SELECT COUNT(*) FROM audit_logs WHERE action='demo.dataset_created'",
];
foreach ($recordChecks as $label => $sql) {
    check($label, (int) $pdo->query($sql)->fetchColumn() > 0);
}

$nonDemoEmails = (int) $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM users WHERE email NOT LIKE '%@demo.passioncore.test')
        + (SELECT COUNT(*) FROM patients WHERE email IS NOT NULL AND email NOT LIKE '%@demo.passioncore.test')"
)->fetchColumn();
check('Seeded users and patients use only the reserved demo domain', $nonDemoEmails === 0);

printf("%d demo-readiness checks, %d failures%s", count($checks), $failures, PHP_EOL);
exit($failures === 0 ? 0 : 1);
