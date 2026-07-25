<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

$pdo = database();
$checks = [
    'Database contains all expected tables' => [
        "SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE()",
        static fn(mixed $value): bool => (int) $value === 29,
    ],
    'No occupied bed lacks an active admission' => [
        "SELECT COUNT(*) FROM beds b
         LEFT JOIN admissions a ON a.current_bed_id=b.id AND a.status='admitted'
         WHERE b.status='occupied' AND a.id IS NULL",
        static fn(mixed $value): bool => (int) $value === 0,
    ],
    'Every active admission has an occupied bed' => [
        "SELECT COUNT(*) FROM admissions a
         LEFT JOIN beds b ON b.id=a.current_bed_id
         WHERE a.status='admitted' AND (b.id IS NULL OR b.status<>'occupied')",
        static fn(mixed $value): bool => (int) $value === 0,
    ],
    'Discharged admissions retain no current bed' => [
        "SELECT COUNT(*) FROM admissions
         WHERE status='discharged' AND current_bed_id IS NOT NULL",
        static fn(mixed $value): bool => (int) $value === 0,
    ],
    'No doctor appointment slot is duplicated' => [
        "SELECT COUNT(*) FROM (
            SELECT doctor_id,appointment_date,appointment_time
            FROM appointments WHERE status NOT IN ('cancelled','no_show')
            GROUP BY doctor_id,appointment_date,appointment_time HAVING COUNT(*)>1
         ) duplicates",
        static fn(mixed $value): bool => (int) $value === 0,
    ],
    'No patient appointment slot is duplicated' => [
        "SELECT COUNT(*) FROM (
            SELECT patient_id,appointment_date,appointment_time
            FROM appointments WHERE status NOT IN ('cancelled','no_show')
            GROUP BY patient_id,appointment_date,appointment_time HAVING COUNT(*)>1
         ) duplicates",
        static fn(mixed $value): bool => (int) $value === 0,
    ],
    'Completed appointments have finalized consultations' => [
        "SELECT COUNT(*) FROM appointments a
         JOIN consultations c ON c.appointment_id=a.id
         WHERE a.status='completed' AND c.status<>'finalized'",
        static fn(mixed $value): bool => (int) $value === 0,
    ],
    'Prescription quantities never exceed prescribed quantities' => [
        "SELECT COUNT(*) FROM prescription_items
         WHERE quantity_dispensed<0 OR quantity_dispensed>quantity_prescribed",
        static fn(mixed $value): bool => (int) $value === 0,
    ],
    'Dispensing records match item totals' => [
        "SELECT COUNT(*) FROM prescription_items pi
         LEFT JOIN (
            SELECT prescription_item_id,SUM(quantity) quantity
            FROM dispensing_records GROUP BY prescription_item_id
         ) d ON d.prescription_item_id=pi.id
         WHERE pi.quantity_dispensed<>COALESCE(d.quantity,0)",
        static fn(mixed $value): bool => (int) $value === 0,
    ],
    'Medicine batch stock is within valid bounds' => [
        "SELECT COUNT(*) FROM medicine_batches
         WHERE quantity_available<0 OR quantity_available>quantity_received",
        static fn(mixed $value): bool => (int) $value === 0,
    ],
    'Completed laboratory orders contain verified results' => [
        "SELECT COUNT(*) FROM lab_orders o
         JOIN lab_order_items i ON i.lab_order_id=o.id
         WHERE o.status='completed'
           AND (i.result_value IS NULL OR i.verified_at IS NULL OR i.verified_by IS NULL)",
        static fn(mixed $value): bool => (int) $value === 0,
    ],
    'Invoice subtotals match invoice items' => [
        "SELECT COUNT(*) FROM invoices i
         LEFT JOIN (
            SELECT invoice_id,SUM(line_total) subtotal
            FROM invoice_items GROUP BY invoice_id
         ) x ON x.invoice_id=i.id
         WHERE ABS(i.subtotal-COALESCE(x.subtotal,0))>0.009",
        static fn(mixed $value): bool => (int) $value === 0,
    ],
    'Invoice paid amounts match payments' => [
        "SELECT COUNT(*) FROM invoices i
         LEFT JOIN (
            SELECT invoice_id,SUM(amount) paid
            FROM payments GROUP BY invoice_id
         ) p ON p.invoice_id=i.id
         WHERE ABS(i.paid_amount-COALESCE(p.paid,0))>0.009",
        static fn(mixed $value): bool => (int) $value === 0,
    ],
    'Paid invoices have no balance' => [
        "SELECT COUNT(*) FROM invoices
         WHERE status='paid' AND ABS(total_amount-paid_amount)>0.009",
        static fn(mixed $value): bool => (int) $value === 0,
    ],
];

$failures = 0;
foreach ($checks as $label => [$sql, $assertion]) {
    $value = $pdo->query($sql)->fetchColumn();
    $passed = $assertion($value);
    printf("[%s] %s%s", $passed ? 'PASS' : 'FAIL', $label, PHP_EOL);
    if (!$passed) {
        $failures++;
    }
}

printf("%d checks, %d failures%s", count($checks), $failures, PHP_EOL);
exit($failures === 0 ? 0 : 1);
