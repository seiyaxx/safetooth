CREATE DATABASE IF NOT EXISTS safetooth_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE safetooth_db;

DROP TABLE IF EXISTS tooth_history;
DROP TABLE IF EXISTS tooth_conditions;
DROP TABLE IF EXISTS dental_records;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS invoice_items;
DROP TABLE IF EXISTS invoices;
DROP TABLE IF EXISTS treatments;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS patient_files;
DROP TABLE IF EXISTS patients;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    username VARCHAR(60) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    contact_number VARCHAR(30) DEFAULT NULL,
    role ENUM('Admin','Dentist','Staff','Patient') NOT NULL DEFAULT 'Patient',
    profile_picture VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_role (role),
    INDEX idx_user_active (is_active)
);

CREATE TABLE patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    first_name VARCHAR(80) NOT NULL,
    last_name VARCHAR(80) NOT NULL,
    birth_date DATE DEFAULT NULL,
    gender VARCHAR(20) DEFAULT NULL,
    contact_number VARCHAR(30) DEFAULT NULL,
    email VARCHAR(120) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    medical_history TEXT DEFAULT NULL,
    allergies TEXT DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_patient_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_patient_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_patient_name (last_name, first_name),
    INDEX idx_patient_gender (gender)
);

CREATE TABLE patient_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    uploaded_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_patient_files_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_patient_files_user FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_patient_files_patient (patient_id)
);

CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    dentist_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM('Pending','Approved','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
    purpose VARCHAR(255) NOT NULL,
    notes TEXT DEFAULT NULL,
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_appointment_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_appointment_dentist FOREIGN KEY (dentist_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_appointment_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_appointment_date (appointment_date),
    INDEX idx_appointment_dentist_time (dentist_id, appointment_date, appointment_time)
);

CREATE TABLE dental_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    dentist_id INT DEFAULT NULL,
    visit_date DATE DEFAULT NULL,
    record_notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_dental_record_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_dental_record_dentist FOREIGN KEY (dentist_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_dental_record_patient (patient_id)
);

CREATE TABLE tooth_conditions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    tooth_number INT NOT NULL,
    condition_status ENUM('healthy','decayed','filled','missing','extracted') NOT NULL DEFAULT 'healthy',
    notes TEXT DEFAULT NULL,
    condition_date DATE DEFAULT NULL,
    updated_by INT DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_tooth_condition_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_tooth_condition_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uniq_tooth_per_patient (patient_id, tooth_number),
    INDEX idx_tooth_condition_status (condition_status)
);

CREATE TABLE tooth_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    tooth_number INT NOT NULL,
    condition_status ENUM('healthy','decayed','filled','missing','extracted') NOT NULL,
    notes TEXT DEFAULT NULL,
    changed_by INT DEFAULT NULL,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tooth_history_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_tooth_history_user FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_tooth_history_lookup (patient_id, tooth_number, changed_at)
);

CREATE TABLE treatments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    treatment_name VARCHAR(150) NOT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    description TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_treatment_name (treatment_name)
);

CREATE TABLE invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    payment_status ENUM('Paid','Unpaid','Partial') NOT NULL DEFAULT 'Unpaid',
    notes TEXT DEFAULT NULL,
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_invoice_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_invoice_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_invoice_status (payment_status)
);

CREATE TABLE invoice_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_id INT NOT NULL,
    treatment_id INT DEFAULT NULL,
    description VARCHAR(255) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_invoice_item_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    CONSTRAINT fk_invoice_item_treatment FOREIGN KEY (treatment_id) REFERENCES treatments(id) ON DELETE SET NULL,
    INDEX idx_invoice_item_invoice (invoice_id)
);

CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_id INT NOT NULL,
    amount_paid DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    payment_method VARCHAR(60) NOT NULL DEFAULT 'Cash',
    received_by INT DEFAULT NULL,
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payment_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    CONSTRAINT fk_payment_user FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_payment_date (payment_date)
);

CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info','success','warning') NOT NULL DEFAULT 'info',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_notification_user (user_id, is_read)
);

CREATE TABLE password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    email VARCHAR(120) NOT NULL,
    token VARCHAR(120) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_password_reset_email (email)
);

INSERT INTO users (full_name, email, username, password, contact_number, role, is_active) VALUES
('System Administrator', 'admin@safetooth.com', 'admin', '$2y$12$O4SiOvGvHk5Cq6hBD9fmhuInE5PmE.kyYkF2mTh1aFJtMPywrAqce', '09170000001', 'Admin', 1),
('Dr. Amelia Cruz', 'dentist@safetooth.com', 'dentist', '$2y$12$K.ir3M6lxT82Y8V7Ewpj6urAtBlNLWSHUm5HQV9732nFJyIk2xVV2', '09170000002', 'Dentist', 1),
('Clinic Staff', 'staff@safetooth.com', 'staff', '$2y$12$9ZiPo1EHJVNqv3Y2ktBv4uiCG8vGIUh.Zh82mCHkmCcBBYAz3YwWe', '09170000003', 'Staff', 1),
('Patient Demo', 'patient@safetooth.com', 'patient', '$2y$12$ZrkgOhXGXj7HTs9jibOQsuiNo/4OLSoGygKnnHK7pXjlw85Ouzluu', '09170000004', 'Patient', 1);

INSERT INTO patients (user_id, first_name, last_name, birth_date, gender, contact_number, email, address, medical_history, allergies, notes, created_by) VALUES
(4, 'Patient', 'Demo', '1998-04-12', 'Female', '09170000004', 'patient@safetooth.com', '123 Sample Street', 'No major systemic disease.', 'Penicillin', 'Needs quarterly cleaning follow-up.', 1),
(NULL, 'John', 'Santos', '1989-10-05', 'Male', '09175551234', 'john@example.com', '45 Dental Ave', 'Hypertension controlled by medication.', 'None', 'Previous root canal treatment.', 1),
(NULL, 'Maria', 'Lopez', '1993-07-21', 'Female', '09179998888', 'maria@example.com', '88 Smile Blvd', 'Pregnancy-safe treatment only.', 'Latex', 'Orthodontic consultation planned.', 2);

INSERT INTO appointments (patient_id, dentist_id, appointment_date, appointment_time, status, purpose, notes, created_by) VALUES
(1, 2, CURDATE(), '09:00:00', 'Approved', 'Routine Checkup', 'Bring previous X-ray', 1),
(2, 2, CURDATE(), '11:00:00', 'Pending', 'Tooth Restoration', 'Needs occlusal assessment', 1),
(3, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00:00', 'Completed', 'Orthodontic Consultation', 'Discuss aligner options', 1);

INSERT INTO dental_records (patient_id, dentist_id, visit_date, record_notes) VALUES
(1, 2, CURDATE(), 'Initial oral examination completed.'),
(2, 2, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'Caries assessment and treatment planning.');

INSERT INTO tooth_conditions (patient_id, tooth_number, condition_status, notes, condition_date, updated_by) VALUES
(1, 8, 'filled', 'Composite filling intact.', CURDATE(), 2),
(1, 14, 'decayed', 'Needs restoration.', CURDATE(), 2),
(2, 30, 'missing', 'Previously extracted.', CURDATE(), 2),
(3, 9, 'healthy', 'No concerns.', CURDATE(), 2);

INSERT INTO tooth_history (patient_id, tooth_number, condition_status, notes, changed_by, changed_at) VALUES
(1, 8, 'filled', 'Composite filling intact.', 2, NOW()),
(1, 14, 'decayed', 'Needs restoration.', 2, NOW()),
(2, 30, 'missing', 'Previously extracted.', 2, NOW());

INSERT INTO treatments (treatment_name, price, description) VALUES
('Dental Cleaning', 1200.00, 'Routine oral prophylaxis'),
('Tooth Filling', 1800.00, 'Composite restoration'),
('Tooth Extraction', 2500.00, 'Simple extraction procedure'),
('Root Canal Therapy', 8500.00, 'Endodontic treatment'),
('Teeth Whitening', 5000.00, 'Cosmetic whitening treatment'),
('Orthodontic Consultation', 1000.00, 'Initial braces or aligner assessment');

INSERT INTO invoices (patient_id, total_amount, payment_status, notes, created_by) VALUES
(1, 3000.00, 'Partial', 'Cleaning plus filling', 1),
(2, 2500.00, 'Unpaid', 'Extraction estimate', 1);

INSERT INTO invoice_items (invoice_id, treatment_id, description, amount) VALUES
(1, 1, 'Dental Cleaning', 1200.00),
(1, 2, 'Tooth Filling', 1800.00),
(2, 3, 'Tooth Extraction', 2500.00);

INSERT INTO payments (invoice_id, amount_paid, payment_method, received_by, payment_date) VALUES
(1, 1500.00, 'Cash', 3, NOW()),
(1, 500.00, 'GCash', 3, NOW());

INSERT INTO notifications (user_id, title, message, type, is_read) VALUES
(NULL, 'Appointment Reminder', 'Patients with today appointments should be prepared for arrival.', 'info', 0),
(NULL, 'Payment Alert', 'Invoice #2 remains unpaid and may require follow-up.', 'warning', 0),
(2, 'Follow-up Needed', 'Review tooth #14 for Patient Demo during the next visit.', 'success', 0);
