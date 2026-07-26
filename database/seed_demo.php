<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$databaseName = (string) ($argv[1] ?? '');
if (!preg_match('/^[A-Za-z0-9_]+_demo$/', $databaseName)) {
    fwrite(STDERR, "The database name must end in _demo.\n");
    exit(1);
}

$password = getenv('DEMO_PASSWORD');
if (!is_string($password) || $password === '') {
    $password = 'Demo-' . bin2hex(random_bytes(6)) . '-A1';
}
if (strlen($password) < 12) {
    fwrite(STDERR, "DEMO_PASSWORD must contain at least 12 characters.\n");
    exit(1);
}

$pdo = new PDO(
    "mysql:host=127.0.0.1;port=3306;dbname={$databaseName};charset=utf8mb4",
    getenv('DEMO_DB_USER') ?: 'root',
    getenv('DEMO_DB_PASSWORD') ?: '',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);

function insertRow(PDO $pdo, string $sql, array $values): int
{
    $statement = $pdo->prepare($sql);
    $statement->execute($values);
    return (int) $pdo->lastInsertId();
}

$pdo->beginTransaction();
try {
    $pdo->exec(
        "INSERT INTO system_settings (setting_key, setting_value) VALUES
        ('hospital_name','PassionCore Demo Hospital'),
        ('hospital_address','Demo Campus, Bengaluru'),
        ('hospital_phone','+91 80000 00000'),
        ('hospital_email','hello@demo.passioncore.test'),
        ('currency_symbol','₹')
        ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)"
    );

    $roleRows = $pdo->query('SELECT id, name FROM roles')->fetchAll();
    $roles = array_column($roleRows, 'id', 'name');
    $accountNames = [
        'administrator' => 'Aarav Demo Admin',
        'receptionist' => 'Meera Demo Reception',
        'doctor' => 'Dr Kavya Demo',
        'nurse' => 'Nisha Demo Nurse',
        'laboratory' => 'Rohan Demo Laboratory',
        'pharmacist' => 'Isha Demo Pharmacy',
        'accountant' => 'Vikram Demo Accounts',
    ];
    $userIds = [];
    $hash = password_hash($password, PASSWORD_DEFAULT);
    foreach ($accountNames as $role => $fullName) {
        $email = $role . '@demo.passioncore.test';
        $userIds[$role] = insertRow(
            $pdo,
            'INSERT INTO users (role_id,full_name,email,password_hash) VALUES (?,?,?,?)',
            [(int) $roles[$role], $fullName, $email, $hash]
        );
    }

    $cardiology = insertRow($pdo, 'INSERT INTO departments(code,name,description) VALUES (?,?,?)', ['CARD', 'Cardiology', 'Demo cardiac care department']);
    $general = insertRow($pdo, 'INSERT INTO departments(code,name,description) VALUES (?,?,?)', ['GEN', 'General Medicine', 'Demo outpatient medicine department']);
    $doctor = insertRow(
        $pdo,
        'INSERT INTO doctors(doctor_number,user_id,department_id,specialization,qualification,registration_number,consultation_fee,phone,room_number,bio) VALUES (?,?,?,?,?,?,?,?,?,?)',
        ['DOC-DEMO-001', $userIds['doctor'], $general, 'Internal Medicine', 'MBBS, MD', 'DEMO-MCI-1001', 750, '+91 81111 11111', 'OPD-01', 'Fictional clinician used only for product demonstrations.']
    );
    foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'] as $day) {
        insertRow($pdo, 'INSERT INTO doctor_schedules(doctor_id,day_of_week,start_time,end_time,slot_duration_minutes) VALUES (?,?,?,?,?)', [$doctor, $day, '09:00:00', '13:00:00', 30]);
    }

    $patient1 = insertRow(
        $pdo,
        'INSERT INTO patients(patient_number,first_name,last_name,date_of_birth,gender,blood_group,phone,email,address_line,city,state,postal_code,emergency_contact_name,emergency_contact_phone,allergies,medical_notes,created_by,updated_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
        ['PAT-DEMO-001', 'Ananya', 'Sample', '1991-04-18', 'female', 'O+', '+91 82222 10001', 'ananya@demo.passioncore.test', '12 Demo Street', 'Bengaluru', 'Karnataka', '560001', 'Arjun Sample', '+91 82222 10002', 'Penicillin (demo)', 'All details are fictional demo data.', $userIds['receptionist'], $userIds['receptionist']]
    );
    $patient2 = insertRow(
        $pdo,
        'INSERT INTO patients(patient_number,first_name,last_name,date_of_birth,gender,blood_group,phone,email,city,state,medical_notes,created_by,updated_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
        ['PAT-DEMO-002', 'Kabir', 'Example', '1984-09-07', 'male', 'B+', '+91 82222 20001', 'kabir@demo.passioncore.test', 'Bengaluru', 'Karnataka', 'All details are fictional demo data.', $userIds['receptionist'], $userIds['receptionist']]
    );

    $appointment = insertRow(
        $pdo,
        'INSERT INTO appointments(appointment_number,patient_id,doctor_id,department_id,appointment_date,appointment_time,duration_minutes,purpose,status,queue_number,checked_in_at,created_by,updated_by) VALUES (?,?,?,?,CURDATE(),?,?,?,?,?,NOW(),?,?)',
        ['APT-DEMO-001', $patient1, $doctor, $general, '10:00:00', 30, 'Fever and fatigue (demo)', 'completed', 1, $userIds['receptionist'], $userIds['receptionist']]
    );
    insertRow($pdo, 'INSERT INTO vital_signs(appointment_id,patient_id,temperature_c,pulse_bpm,respiratory_rate,systolic_bp,diastolic_bp,oxygen_saturation,weight_kg,height_cm,bmi,recorded_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', [$appointment, $patient1, 38.1, 88, 18, 118, 76, 98, 62, 165, 22.77, $userIds['nurse']]);
    $consultation = insertRow(
        $pdo,
        'INSERT INTO consultations(appointment_id,patient_id,doctor_id,chief_complaint,symptoms,examination_notes,diagnosis,treatment_plan,follow_up_date,clinical_notes,status,finalized_at) VALUES (?,?,?,?,?,?,?,?,DATE_ADD(CURDATE(),INTERVAL 7 DAY),?,?,NOW())',
        [$appointment, $patient1, $doctor, 'Fever for two days', 'Fatigue and mild headache', 'Stable; no respiratory distress', 'Demo viral fever', 'Hydration, rest, and review', 'Fictional clinical record.', 'finalized']
    );

    $paracetamol = insertRow($pdo, 'INSERT INTO medicines(medicine_code,generic_name,brand_name,dosage_form,strength,reorder_level) VALUES (?,?,?,?,?,?)', ['MED-DEMO-001', 'Paracetamol', 'DemoCal', 'Tablet', '500 mg', 25]);
    $batch = insertRow($pdo, 'INSERT INTO medicine_batches(medicine_id,batch_number,expiry_date,quantity_received,quantity_available,purchase_price,selling_price) VALUES (?,?,DATE_ADD(CURDATE(),INTERVAL 18 MONTH),?,?,?,?)', [$paracetamol, 'BATCH-DEMO-01', 200, 190, 1.5, 3]);
    $prescription = insertRow($pdo, 'INSERT INTO prescriptions(prescription_number,consultation_id,patient_id,doctor_id,status,dispensed_at) VALUES (?,?,?,?,?,NOW())', ['RX-DEMO-001', $consultation, $patient1, $doctor, 'dispensed']);
    $prescriptionItem = insertRow($pdo, 'INSERT INTO prescription_items(prescription_id,medicine_id,dosage,frequency,route,duration_days,quantity_prescribed,quantity_dispensed,instructions) VALUES (?,?,?,?,?,?,?,?,?)', [$prescription, $paracetamol, '500 mg', 'Twice daily', 'Oral', 5, 10, 10, 'After food']);
    insertRow($pdo, 'INSERT INTO dispensing_records(prescription_item_id,medicine_batch_id,quantity,dispensed_by) VALUES (?,?,?,?)', [$prescriptionItem, $batch, 10, $userIds['pharmacist']]);

    $cbc = insertRow($pdo, 'INSERT INTO lab_tests(test_code,test_name,category,sample_type,result_unit,reference_range,price) VALUES (?,?,?,?,?,?,?)', ['LAB-DEMO-CBC', 'Complete Blood Count', 'Haematology', 'Blood', 'cells/µL', 'Demo reference range', 450]);
    $labOrder = insertRow($pdo, 'INSERT INTO lab_orders(order_number,consultation_id,patient_id,doctor_id,priority,clinical_notes,status,collected_at,completed_at) VALUES (?,?,?,?,?,?,?,NOW(),NOW())', ['LAB-DEMO-001', $consultation, $patient1, $doctor, 'routine', 'Demo fever work-up', 'completed']);
    insertRow($pdo, 'INSERT INTO lab_order_items(lab_order_id,lab_test_id,result_value,result_unit,reference_range,abnormal_flag,result_notes,verified_by,verified_at) VALUES (?,?,?,?,?,?,?,?,NOW())', [$labOrder, $cbc, '7200', 'cells/µL', '4000–11000', 'normal', 'Fictional result', $userIds['laboratory']]);

    $ward = insertRow($pdo, 'INSERT INTO wards(ward_code,ward_name,ward_type) VALUES (?,?,?)', ['WARD-DEMO', 'Demo General Ward', 'General']);
    $room = insertRow($pdo, 'INSERT INTO rooms(ward_id,room_number,room_type,daily_rate) VALUES (?,?,?,?)', [$ward, 'D-101', 'Shared', 1800]);
    $bed1 = insertRow($pdo, 'INSERT INTO beds(room_id,bed_number,status) VALUES (?,?,?)', [$room, 'A', 'occupied']);
    insertRow($pdo, 'INSERT INTO beds(room_id,bed_number,status) VALUES (?,?,?)', [$room, 'B', 'available']);
    $admission = insertRow($pdo, 'INSERT INTO admissions(admission_number,patient_id,attending_doctor_id,current_bed_id,admission_date,expected_discharge_date,admission_reason,status,created_by) VALUES (?,?,?,?,NOW(),DATE_ADD(CURDATE(),INTERVAL 2 DAY),?,?,?)', ['ADM-DEMO-001', $patient2, $doctor, $bed1, 'Observation for dehydration (demo)', 'admitted', $userIds['receptionist']]);
    insertRow($pdo, 'INSERT INTO bed_transfers(admission_id,to_bed_id,reason,transferred_by) VALUES (?,?,?,?)', [$admission, $bed1, 'Initial demo admission', $userIds['nurse']]);

    $consultService = insertRow($pdo, 'INSERT INTO service_catalog(service_code,service_name,category,unit_price) VALUES (?,?,?,?)', ['SVC-DEMO-CONSULT', 'General consultation', 'Consultation', 750]);
    $invoice = insertRow($pdo, 'INSERT INTO invoices(invoice_number,patient_id,appointment_id,invoice_date,subtotal,total_amount,paid_amount,status,notes,created_by) VALUES (?,?,?,CURDATE(),?,?,?,?,?,?)', ['INV-DEMO-001', $patient1, $appointment, 750, 750, 750, 'paid', 'Fictional paid invoice', $userIds['accountant']]);
    insertRow($pdo, 'INSERT INTO invoice_items(invoice_id,service_id,description,quantity,unit_price,line_total) VALUES (?,?,?,?,?,?)', [$invoice, $consultService, 'General consultation', 1, 750, 750]);
    insertRow($pdo, 'INSERT INTO payments(receipt_number,invoice_id,amount,payment_method,reference_number,notes,received_by) VALUES (?,?,?,?,?,?,?)', ['RCT-DEMO-001', $invoice, 750, 'upi', 'DEMO-UPI-REFERENCE', 'Fictional payment', $userIds['accountant']]);

    insertRow($pdo, 'INSERT INTO audit_logs(actor_user_id,action,details,ip_address) VALUES (?,?,?,?)', [$userIds['administrator'], 'demo.dataset_created', json_encode(['database' => $databaseName], JSON_THROW_ON_ERROR), '127.0.0.1']);
    $pdo->commit();
} catch (Throwable $exception) {
    $pdo->rollBack();
    throw $exception;
}

echo "Demo database is ready: {$databaseName}\n";
echo "All demo records are fictional and use the reserved .test domain.\n";
echo "Temporary shared password: {$password}\n";
echo "Accounts:\n";
foreach (array_keys($accountNames) as $role) {
    echo "  {$role}@demo.passioncore.test\n";
}
echo "Reset the demo database after presenting to rotate the password.\n";
