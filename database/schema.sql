CREATE DATABASE IF NOT EXISTS passioncore_hms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE passioncore_hms;

CREATE TABLE IF NOT EXISTS system_settings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS roles (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    display_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id SMALLINT UNSIGNED NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    last_login_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id),
    INDEX idx_users_role_status (role_id, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_attempt_lookup (email, ip_address, attempted_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_user_id BIGINT UNSIGNED NULL,
    target_user_id BIGINT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    details JSON NULL,
    ip_address VARCHAR(45) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_audit_target FOREIGN KEY (target_user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_audit_action_created (action, created_at),
    INDEX idx_audit_target_created (target_user_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS patients (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_number VARCHAR(30) NOT NULL UNIQUE,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender ENUM('female', 'male', 'other', 'unknown') NOT NULL DEFAULT 'unknown',
    blood_group ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NULL,
    phone VARCHAR(30) NOT NULL,
    email VARCHAR(190) NULL,
    address_line VARCHAR(255) NULL,
    city VARCHAR(100) NULL,
    state VARCHAR(100) NULL,
    postal_code VARCHAR(20) NULL,
    emergency_contact_name VARCHAR(150) NULL,
    emergency_contact_phone VARCHAR(30) NULL,
    allergies TEXT NULL,
    medical_notes TEXT NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_patients_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_patients_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_patients_name (last_name, first_name),
    INDEX idx_patients_phone (phone),
    INDEX idx_patients_status_created (status, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS departments (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL UNIQUE,
    description VARCHAR(1000) NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_departments_status_name (status, name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS doctors (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    doctor_number VARCHAR(30) NOT NULL UNIQUE,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    department_id SMALLINT UNSIGNED NOT NULL,
    specialization VARCHAR(150) NOT NULL,
    qualification VARCHAR(255) NOT NULL,
    registration_number VARCHAR(100) NOT NULL UNIQUE,
    consultation_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    phone VARCHAR(30) NULL,
    room_number VARCHAR(30) NULL,
    bio TEXT NULL,
    status ENUM('active', 'inactive', 'on_leave') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_doctors_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_doctors_department FOREIGN KEY (department_id) REFERENCES departments(id),
    INDEX idx_doctors_department_status (department_id, status),
    INDEX idx_doctors_specialization (specialization)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS doctor_schedules (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    doctor_id BIGINT UNSIGNED NOT NULL,
    day_of_week ENUM('monday','tuesday','wednesday','thursday','friday','saturday','sunday') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    slot_duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_schedules_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    UNIQUE KEY uq_doctor_schedule_day (doctor_id, day_of_week)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS appointments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    appointment_number VARCHAR(30) NOT NULL UNIQUE,
    patient_id BIGINT UNSIGNED NOT NULL,
    doctor_id BIGINT UNSIGNED NOT NULL,
    department_id SMALLINT UNSIGNED NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL,
    purpose VARCHAR(255) NULL,
    status ENUM(
        'scheduled', 'checked_in', 'in_consultation',
        'completed', 'cancelled', 'no_show'
    ) NOT NULL DEFAULT 'scheduled',
    queue_number SMALLINT UNSIGNED NULL,
    checked_in_at TIMESTAMP NULL,
    notes TEXT NULL,
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    slot_reserved TINYINT(1) GENERATED ALWAYS AS (
        IF(status IN ('scheduled','checked_in','in_consultation','completed'), 1, NULL)
    ) PERSISTENT,
    CONSTRAINT fk_appointments_patient FOREIGN KEY (patient_id) REFERENCES patients(id),
    CONSTRAINT fk_appointments_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id),
    CONSTRAINT fk_appointments_department FOREIGN KEY (department_id) REFERENCES departments(id),
    CONSTRAINT fk_appointments_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_appointments_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uq_doctor_active_slot (doctor_id, appointment_date, appointment_time, slot_reserved),
    UNIQUE KEY uq_patient_active_slot (patient_id, appointment_date, appointment_time, slot_reserved),
    UNIQUE KEY uq_doctor_daily_queue (doctor_id, appointment_date, queue_number),
    INDEX idx_appointments_date_status (appointment_date, status),
    INDEX idx_appointments_patient_date (patient_id, appointment_date),
    INDEX idx_appointments_department_date (department_id, appointment_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS consultations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    appointment_id BIGINT UNSIGNED NOT NULL UNIQUE,
    patient_id BIGINT UNSIGNED NOT NULL,
    doctor_id BIGINT UNSIGNED NOT NULL,
    chief_complaint VARCHAR(1000) NULL,
    symptoms TEXT NULL,
    examination_notes TEXT NULL,
    diagnosis TEXT NULL,
    treatment_plan TEXT NULL,
    follow_up_date DATE NULL,
    clinical_notes TEXT NULL,
    status ENUM('draft', 'finalized') NOT NULL DEFAULT 'draft',
    finalized_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_consultations_appointment FOREIGN KEY (appointment_id) REFERENCES appointments(id),
    CONSTRAINT fk_consultations_patient FOREIGN KEY (patient_id) REFERENCES patients(id),
    CONSTRAINT fk_consultations_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id),
    INDEX idx_consultations_patient_date (patient_id, created_at),
    INDEX idx_consultations_doctor_status (doctor_id, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vital_signs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    appointment_id BIGINT UNSIGNED NOT NULL UNIQUE,
    patient_id BIGINT UNSIGNED NOT NULL,
    temperature_c DECIMAL(4,1) NULL,
    pulse_bpm SMALLINT UNSIGNED NULL,
    respiratory_rate SMALLINT UNSIGNED NULL,
    systolic_bp SMALLINT UNSIGNED NULL,
    diastolic_bp SMALLINT UNSIGNED NULL,
    oxygen_saturation DECIMAL(5,2) NULL,
    weight_kg DECIMAL(6,2) NULL,
    height_cm DECIMAL(6,2) NULL,
    bmi DECIMAL(5,2) NULL,
    notes VARCHAR(1000) NULL,
    recorded_by BIGINT UNSIGNED NULL,
    recorded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_vitals_appointment FOREIGN KEY (appointment_id) REFERENCES appointments(id),
    CONSTRAINT fk_vitals_patient FOREIGN KEY (patient_id) REFERENCES patients(id),
    CONSTRAINT fk_vitals_recorded_by FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_vitals_patient_recorded (patient_id, recorded_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS medicines (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    medicine_code VARCHAR(30) NOT NULL UNIQUE,
    generic_name VARCHAR(150) NOT NULL,
    brand_name VARCHAR(150) NULL,
    dosage_form VARCHAR(80) NOT NULL,
    strength VARCHAR(80) NOT NULL,
    reorder_level INT UNSIGNED NOT NULL DEFAULT 10,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_medicines_name (generic_name, brand_name),
    INDEX idx_medicines_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS medicine_batches (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    medicine_id BIGINT UNSIGNED NOT NULL,
    batch_number VARCHAR(80) NOT NULL,
    expiry_date DATE NOT NULL,
    quantity_received INT UNSIGNED NOT NULL,
    quantity_available INT UNSIGNED NOT NULL,
    purchase_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    selling_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_batches_medicine FOREIGN KEY (medicine_id) REFERENCES medicines(id),
    UNIQUE KEY uq_medicine_batch (medicine_id, batch_number),
    INDEX idx_batches_expiry_stock (expiry_date, quantity_available)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS prescriptions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    prescription_number VARCHAR(30) NOT NULL UNIQUE,
    consultation_id BIGINT UNSIGNED NOT NULL UNIQUE,
    patient_id BIGINT UNSIGNED NOT NULL,
    doctor_id BIGINT UNSIGNED NOT NULL,
    status ENUM('issued', 'partially_dispensed', 'dispensed', 'cancelled') NOT NULL DEFAULT 'issued',
    issued_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dispensed_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_prescriptions_consultation FOREIGN KEY (consultation_id) REFERENCES consultations(id),
    CONSTRAINT fk_prescriptions_patient FOREIGN KEY (patient_id) REFERENCES patients(id),
    CONSTRAINT fk_prescriptions_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id),
    INDEX idx_prescriptions_status_issued (status, issued_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS prescription_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    prescription_id BIGINT UNSIGNED NOT NULL,
    medicine_id BIGINT UNSIGNED NOT NULL,
    dosage VARCHAR(100) NOT NULL,
    frequency VARCHAR(100) NOT NULL,
    route VARCHAR(80) NOT NULL DEFAULT 'Oral',
    duration_days SMALLINT UNSIGNED NOT NULL,
    quantity_prescribed INT UNSIGNED NOT NULL,
    quantity_dispensed INT UNSIGNED NOT NULL DEFAULT 0,
    instructions VARCHAR(500) NULL,
    CONSTRAINT fk_items_prescription FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON DELETE CASCADE,
    CONSTRAINT fk_items_medicine FOREIGN KEY (medicine_id) REFERENCES medicines(id),
    INDEX idx_items_medicine (medicine_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS dispensing_records (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    prescription_item_id BIGINT UNSIGNED NOT NULL,
    medicine_batch_id BIGINT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    dispensed_by BIGINT UNSIGNED NULL,
    dispensed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_dispensing_item FOREIGN KEY (prescription_item_id) REFERENCES prescription_items(id),
    CONSTRAINT fk_dispensing_batch FOREIGN KEY (medicine_batch_id) REFERENCES medicine_batches(id),
    CONSTRAINT fk_dispensing_user FOREIGN KEY (dispensed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_dispensing_date (dispensed_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lab_tests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    test_code VARCHAR(30) NOT NULL UNIQUE,
    test_name VARCHAR(150) NOT NULL,
    category VARCHAR(100) NOT NULL,
    sample_type VARCHAR(100) NOT NULL,
    result_unit VARCHAR(50) NULL,
    reference_range VARCHAR(150) NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_lab_tests_category_status (category,status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lab_orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(30) NOT NULL UNIQUE,
    consultation_id BIGINT UNSIGNED NULL,
    patient_id BIGINT UNSIGNED NOT NULL,
    doctor_id BIGINT UNSIGNED NOT NULL,
    priority ENUM('routine','urgent','stat') NOT NULL DEFAULT 'routine',
    clinical_notes VARCHAR(1000) NULL,
    status ENUM('ordered','collected','in_progress','completed','cancelled') NOT NULL DEFAULT 'ordered',
    collected_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    ordered_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_lab_orders_consultation FOREIGN KEY (consultation_id) REFERENCES consultations(id),
    CONSTRAINT fk_lab_orders_patient FOREIGN KEY (patient_id) REFERENCES patients(id),
    CONSTRAINT fk_lab_orders_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id),
    INDEX idx_lab_orders_status_priority (status,priority,ordered_at),
    INDEX idx_lab_orders_patient (patient_id,ordered_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lab_order_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lab_order_id BIGINT UNSIGNED NOT NULL,
    lab_test_id BIGINT UNSIGNED NOT NULL,
    result_value VARCHAR(500) NULL,
    result_unit VARCHAR(50) NULL,
    reference_range VARCHAR(150) NULL,
    abnormal_flag ENUM('normal','high','low','critical','not_applicable') NULL,
    result_notes VARCHAR(1000) NULL,
    verified_by BIGINT UNSIGNED NULL,
    verified_at TIMESTAMP NULL,
    CONSTRAINT fk_lab_items_order FOREIGN KEY (lab_order_id) REFERENCES lab_orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_lab_items_test FOREIGN KEY (lab_test_id) REFERENCES lab_tests(id),
    CONSTRAINT fk_lab_items_verified_by FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uq_lab_order_test (lab_order_id,lab_test_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wards (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ward_code VARCHAR(20) NOT NULL UNIQUE,
    ward_name VARCHAR(120) NOT NULL,
    ward_type VARCHAR(80) NOT NULL,
    gender_restriction ENUM('any','male','female') NOT NULL DEFAULT 'any',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rooms (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ward_id SMALLINT UNSIGNED NOT NULL,
    room_number VARCHAR(30) NOT NULL,
    room_type VARCHAR(80) NOT NULL,
    daily_rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('active','inactive','maintenance') NOT NULL DEFAULT 'active',
    CONSTRAINT fk_rooms_ward FOREIGN KEY (ward_id) REFERENCES wards(id),
    UNIQUE KEY uq_ward_room (ward_id,room_number)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS beds (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_id BIGINT UNSIGNED NOT NULL,
    bed_number VARCHAR(30) NOT NULL,
    status ENUM('available','occupied','maintenance','inactive') NOT NULL DEFAULT 'available',
    CONSTRAINT fk_beds_room FOREIGN KEY (room_id) REFERENCES rooms(id),
    UNIQUE KEY uq_room_bed (room_id,bed_number),
    INDEX idx_beds_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admissions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admission_number VARCHAR(30) NOT NULL UNIQUE,
    patient_id BIGINT UNSIGNED NOT NULL,
    attending_doctor_id BIGINT UNSIGNED NOT NULL,
    current_bed_id BIGINT UNSIGNED NULL,
    admission_date DATETIME NOT NULL,
    expected_discharge_date DATE NULL,
    admission_reason VARCHAR(1000) NOT NULL,
    status ENUM('admitted','discharged','cancelled') NOT NULL DEFAULT 'admitted',
    discharge_date DATETIME NULL,
    discharge_summary TEXT NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_admissions_patient FOREIGN KEY (patient_id) REFERENCES patients(id),
    CONSTRAINT fk_admissions_doctor FOREIGN KEY (attending_doctor_id) REFERENCES doctors(id),
    CONSTRAINT fk_admissions_bed FOREIGN KEY (current_bed_id) REFERENCES beds(id),
    CONSTRAINT fk_admissions_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_admissions_status_date (status,admission_date),
    INDEX idx_admissions_patient (patient_id,admission_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bed_transfers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admission_id BIGINT UNSIGNED NOT NULL,
    from_bed_id BIGINT UNSIGNED NULL,
    to_bed_id BIGINT UNSIGNED NOT NULL,
    reason VARCHAR(500) NULL,
    transferred_by BIGINT UNSIGNED NULL,
    transferred_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_transfers_admission FOREIGN KEY (admission_id) REFERENCES admissions(id),
    CONSTRAINT fk_transfers_from_bed FOREIGN KEY (from_bed_id) REFERENCES beds(id),
    CONSTRAINT fk_transfers_to_bed FOREIGN KEY (to_bed_id) REFERENCES beds(id),
    CONSTRAINT fk_transfers_user FOREIGN KEY (transferred_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS service_catalog (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    service_code VARCHAR(30) NOT NULL UNIQUE,
    service_name VARCHAR(150) NOT NULL,
    category VARCHAR(100) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_services_category_status (category,status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS invoices (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(30) NOT NULL UNIQUE,
    patient_id BIGINT UNSIGNED NOT NULL,
    appointment_id BIGINT UNSIGNED NULL,
    admission_id BIGINT UNSIGNED NULL,
    invoice_date DATE NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status ENUM('issued','partially_paid','paid','cancelled') NOT NULL DEFAULT 'issued',
    notes VARCHAR(1000) NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_invoices_patient FOREIGN KEY (patient_id) REFERENCES patients(id),
    CONSTRAINT fk_invoices_appointment FOREIGN KEY (appointment_id) REFERENCES appointments(id),
    CONSTRAINT fk_invoices_admission FOREIGN KEY (admission_id) REFERENCES admissions(id),
    CONSTRAINT fk_invoices_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_invoices_status_date (status,invoice_date),
    INDEX idx_invoices_patient_date (patient_id,invoice_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS invoice_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id BIGINT UNSIGNED NOT NULL,
    service_id BIGINT UNSIGNED NULL,
    description VARCHAR(255) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    line_total DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_invoice_items_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    CONSTRAINT fk_invoice_items_service FOREIGN KEY (service_id) REFERENCES service_catalog(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    receipt_number VARCHAR(30) NOT NULL UNIQUE,
    invoice_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_method ENUM('cash','card','upi','bank_transfer','insurance') NOT NULL,
    reference_number VARCHAR(100) NULL,
    notes VARCHAR(500) NULL,
    received_by BIGINT UNSIGNED NULL,
    paid_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id),
    CONSTRAINT fk_payments_user FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_payments_date (paid_at)
) ENGINE=InnoDB;

INSERT INTO roles (name, display_name) VALUES
    ('administrator', 'Administrator'), ('receptionist', 'Receptionist'),
    ('doctor', 'Doctor'), ('nurse', 'Nurse'), ('laboratory', 'Laboratory Staff'),
    ('pharmacist', 'Pharmacist'), ('accountant', 'Accountant')
ON DUPLICATE KEY UPDATE display_name = VALUES(display_name);

INSERT INTO system_settings (setting_key, setting_value) VALUES
    ('hospital_name', 'PassionCore Hospital'),
    ('hospital_address', ''),
    ('hospital_phone', ''),
    ('hospital_email', ''),
    ('currency_symbol', '₹')
ON DUPLICATE KEY UPDATE setting_key = VALUES(setting_key);
