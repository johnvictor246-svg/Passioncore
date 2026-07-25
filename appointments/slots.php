<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';
require_once __DIR__ . '/_helpers.php';

require_role('administrator', 'receptionist', 'doctor', 'nurse');
header('Content-Type: application/json; charset=utf-8');

$doctorId = filter_input(INPUT_GET, 'doctor_id', FILTER_VALIDATE_INT);
$date = trim((string) ($_GET['date'] ?? ''));

if (!$doctorId || !valid_iso_date($date)) {
    http_response_code(422);
    echo json_encode(['slots' => [], 'message' => 'Select a valid doctor and date.']);
    exit;
}

echo json_encode([
    'slots' => available_appointment_slots((int) $doctorId, $date),
    'message' => 'No available slots for this date.',
], JSON_THROW_ON_ERROR);
