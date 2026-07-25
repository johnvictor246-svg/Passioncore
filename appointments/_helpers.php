<?php
declare(strict_types=1);

function doctor_id_for_user(int $userId): ?int
{
    $statement = database()->prepare('SELECT id FROM doctors WHERE user_id = :user_id LIMIT 1');
    $statement->execute(['user_id' => $userId]);
    $doctorId = $statement->fetchColumn();
    return $doctorId ? (int) $doctorId : null;
}

function valid_iso_date(string $date): bool
{
    $value = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    $errors = DateTimeImmutable::getLastErrors();
    return $value !== false
        && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
        && $value->format('Y-m-d') === $date;
}

function available_appointment_slots(int $doctorId, string $date): array
{
    if (!valid_iso_date($date)) {
        return [];
    }

    $day = strtolower((new DateTimeImmutable($date))->format('l'));
    $statement = database()->prepare(
        'SELECT doctor_schedules.start_time, doctor_schedules.end_time,
                doctor_schedules.slot_duration_minutes
         FROM doctor_schedules
         INNER JOIN doctors ON doctors.id = doctor_schedules.doctor_id
         WHERE doctor_schedules.doctor_id = :doctor_id
           AND doctor_schedules.day_of_week = :day
           AND doctor_schedules.is_available = 1
           AND doctors.status = "active"
         LIMIT 1'
    );
    $statement->execute(['doctor_id' => $doctorId, 'day' => $day]);
    $schedule = $statement->fetch();

    if (!$schedule) {
        return [];
    }

    $occupiedStatement = database()->prepare(
        'SELECT TIME_FORMAT(appointment_time, "%H:%i") FROM appointments
         WHERE doctor_id = :doctor_id AND appointment_date = :appointment_date
           AND slot_reserved = 1'
    );
    $occupiedStatement->execute(['doctor_id' => $doctorId, 'appointment_date' => $date]);
    $occupied = array_flip($occupiedStatement->fetchAll(PDO::FETCH_COLUMN));

    $duration = (int) $schedule['slot_duration_minutes'];
    $cursor = new DateTimeImmutable($date . ' ' . $schedule['start_time']);
    $end = new DateTimeImmutable($date . ' ' . $schedule['end_time']);
    $now = new DateTimeImmutable();
    $slots = [];

    while ($cursor->modify("+$duration minutes") <= $end) {
        $value = $cursor->format('H:i');
        if (!isset($occupied[$value]) && $cursor > $now) {
            $slots[] = [
                'value' => $value,
                'label' => $cursor->format('g:i A'),
                'duration' => $duration,
            ];
        }
        $cursor = $cursor->modify("+$duration minutes");
    }

    return $slots;
}

function appointment_status_label(string $status): string
{
    return ucwords(str_replace('_', ' ', $status));
}

function appointment_status_class(string $status): string
{
    return match ($status) {
        'scheduled' => 'primary',
        'checked_in' => 'info',
        'in_consultation' => 'warning',
        'completed' => 'success',
        'cancelled', 'no_show' => 'secondary',
        default => 'light',
    };
}

function appointment_actions(string $role, string $status, bool $isOwnDoctor): array
{
    $actions = [];
    if (in_array($role, ['administrator', 'receptionist'], true)) {
        if ($status === 'scheduled') {
            $actions['checked_in'] = 'Check in';
            $actions['no_show'] = 'No-show';
            $actions['cancelled'] = 'Cancel';
        } elseif ($status === 'checked_in') {
            $actions['cancelled'] = 'Cancel';
        }
    }
    return $actions;
}
