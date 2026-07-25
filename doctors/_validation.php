<?php
declare(strict_types=1);

function doctor_values(array $source): array
{
    return [
        'user_id' => trim((string) ($source['user_id'] ?? '')),
        'department_id' => trim((string) ($source['department_id'] ?? '')),
        'specialization' => trim((string) ($source['specialization'] ?? '')),
        'qualification' => trim((string) ($source['qualification'] ?? '')),
        'registration_number' => strtoupper(trim((string) ($source['registration_number'] ?? ''))),
        'consultation_fee' => trim((string) ($source['consultation_fee'] ?? '0.00')),
        'phone' => trim((string) ($source['phone'] ?? '')),
        'room_number' => trim((string) ($source['room_number'] ?? '')),
        'bio' => trim((string) ($source['bio'] ?? '')),
        'status' => trim((string) ($source['status'] ?? 'active')),
    ];
}

function validate_doctor(array $values): array
{
    $errors = [];
    if (!ctype_digit($values['user_id']) || (int) $values['user_id'] < 1) {
        $errors[] = 'Select a doctor login account.';
    }
    if (!ctype_digit($values['department_id']) || (int) $values['department_id'] < 1) {
        $errors[] = 'Select a department.';
    }
    if ($values['specialization'] === '' || mb_strlen($values['specialization']) > 150) {
        $errors[] = 'Enter a specialization containing no more than 150 characters.';
    }
    if ($values['qualification'] === '' || mb_strlen($values['qualification']) > 255) {
        $errors[] = 'Enter qualifications containing no more than 255 characters.';
    }
    if ($values['registration_number'] === '' || mb_strlen($values['registration_number']) > 100) {
        $errors[] = 'Enter a valid medical registration number.';
    }
    if (!is_numeric($values['consultation_fee'])
        || (float) $values['consultation_fee'] < 0 || (float) $values['consultation_fee'] > 999999.99) {
        $errors[] = 'Enter a valid consultation fee.';
    }
    if (mb_strlen($values['phone']) > 30 || mb_strlen($values['room_number']) > 30 || mb_strlen($values['bio']) > 3000) {
        $errors[] = 'One or more fields exceed the allowed length.';
    }
    if (!in_array($values['status'], ['active', 'inactive', 'on_leave'], true)) {
        $errors[] = 'Select a valid doctor status.';
    }
    return $errors;
}
