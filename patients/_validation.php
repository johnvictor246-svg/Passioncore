<?php
declare(strict_types=1);

function patient_form_values(array $source, bool $includeStatus = false): array
{
    $values = [
        'first_name' => trim((string) ($source['first_name'] ?? '')),
        'last_name' => trim((string) ($source['last_name'] ?? '')),
        'date_of_birth' => trim((string) ($source['date_of_birth'] ?? '')),
        'gender' => trim((string) ($source['gender'] ?? 'unknown')),
        'blood_group' => trim((string) ($source['blood_group'] ?? '')),
        'phone' => trim((string) ($source['phone'] ?? '')),
        'email' => strtolower(trim((string) ($source['email'] ?? ''))),
        'address_line' => trim((string) ($source['address_line'] ?? '')),
        'city' => trim((string) ($source['city'] ?? '')),
        'state' => trim((string) ($source['state'] ?? '')),
        'postal_code' => trim((string) ($source['postal_code'] ?? '')),
        'emergency_contact_name' => trim((string) ($source['emergency_contact_name'] ?? '')),
        'emergency_contact_phone' => trim((string) ($source['emergency_contact_phone'] ?? '')),
        'allergies' => trim((string) ($source['allergies'] ?? '')),
        'medical_notes' => trim((string) ($source['medical_notes'] ?? '')),
    ];

    if ($includeStatus) {
        $values['status'] = trim((string) ($source['status'] ?? 'active'));
    }

    return $values;
}

function validate_patient(array $values): array
{
    $errors = [];
    $today = new DateTimeImmutable('today');
    $minimumDate = new DateTimeImmutable('1900-01-01');
    $dateOfBirth = DateTimeImmutable::createFromFormat('!Y-m-d', $values['date_of_birth']);
    $dateErrors = DateTimeImmutable::getLastErrors();

    if ($values['first_name'] === '' || mb_strlen($values['first_name']) > 100) {
        $errors[] = 'Enter a valid first name.';
    }
    if ($values['last_name'] === '' || mb_strlen($values['last_name']) > 100) {
        $errors[] = 'Enter a valid last name.';
    }
    if (!$dateOfBirth || ($dateErrors !== false && ($dateErrors['warning_count'] || $dateErrors['error_count']))
        || $dateOfBirth < $minimumDate || $dateOfBirth > $today) {
        $errors[] = 'Enter a valid date of birth between 1900 and today.';
    }
    if (!in_array($values['gender'], ['female', 'male', 'other', 'unknown'], true)) {
        $errors[] = 'Select a valid gender.';
    }
    if ($values['blood_group'] !== ''
        && !in_array($values['blood_group'], ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], true)) {
        $errors[] = 'Select a valid blood group.';
    }
    if ($values['phone'] === '' || mb_strlen($values['phone']) > 30) {
        $errors[] = 'Enter a valid phone number.';
    }
    if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address or leave it blank.';
    }

    $limits = [
        'address_line' => 255,
        'city' => 100,
        'state' => 100,
        'postal_code' => 20,
        'emergency_contact_name' => 150,
        'emergency_contact_phone' => 30,
        'allergies' => 2000,
        'medical_notes' => 5000,
    ];
    foreach ($limits as $field => $limit) {
        if (mb_strlen($values[$field]) > $limit) {
            $errors[] = 'One or more text fields exceed the allowed length.';
            break;
        }
    }
    if (isset($values['status']) && !in_array($values['status'], ['active', 'inactive'], true)) {
        $errors[] = 'Select a valid record status.';
    }

    return $errors;
}
