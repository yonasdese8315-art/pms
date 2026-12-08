-- ============================================================
-- CareStream PMS — Complete Database Schema + Demo Data
-- Version: June 2026
-- ============================================================
-- Installation:
--   1. Create database: CREATE DATABASE pms CHARACTER SET utf8;
--   2. Import this file in phpMyAdmin or run:
--      mysql -u root pms < database.sql
-- ============================================================
--
-- DESIGN NOTES
-- ─────────────────────────────────────────────────────────────
-- All system actors (staff AND patients) share ONE users table.
-- Role is determined by the `role` column (ENUM includes 'patient').
-- Patient-specific clinical data lives in the `patients` table,
-- linked back to users via users.patient_id (nullable FK).
-- This eliminates the previously redundant patient_users table.
-- ============================================================

CREATE DATABASE IF NOT EXISTS pms CHARACTER SET utf8 COLLATE utf8_general_ci;
USE pms;

-- ============================================================
-- TABLES
-- ============================================================

-- ── users ────────────────────────────────────────────────────
-- Single unified authentication table for ALL system actors.
-- Staff rows have patient_id = NULL.
-- Patient portal rows have patient_id pointing to patients.id.
CREATE TABLE IF NOT EXISTS users (
    id                     INT AUTO_INCREMENT PRIMARY KEY,
    full_name              VARCHAR(100) DEFAULT NULL,
    email                  VARCHAR(100) UNIQUE DEFAULT NULL,
    username               VARCHAR(50)  UNIQUE NOT NULL,
    password               VARCHAR(255) NOT NULL,
    role                   ENUM('admin','doctor','receptionist','pharmacist','lab_technician','patient') DEFAULT 'receptionist',
    -- patient_id links a patient-role user to their clinical record.
    -- NULL for all staff roles.
    patient_id             INT DEFAULT NULL,
    is_active              TINYINT(1) NOT NULL DEFAULT 1,
    reset_token_hash       VARCHAR(64) DEFAULT NULL,
    reset_token_expires_at DATETIME DEFAULT NULL,
    last_login             DATETIME DEFAULT NULL,
    created_at             TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ── patients ─────────────────────────────────────────────────
-- Clinical / demographic record for every registered patient.
-- A portal login is represented by a row in users where role='patient'
-- and users.patient_id = patients.id.
CREATE TABLE IF NOT EXISTS patients (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(100) NOT NULL,
    dob               DATE DEFAULT NULL,
    gender            ENUM('Male','Female') DEFAULT 'Male',
    phone             VARCHAR(20) DEFAULT NULL,
    address           TEXT DEFAULT NULL,
    blood_group       VARCHAR(5) DEFAULT NULL,
    is_walkin         TINYINT(1) NOT NULL DEFAULT 0,
    emergency_contact VARCHAR(150) DEFAULT NULL,
    allergies         TEXT DEFAULT NULL,
    status            ENUM('active','admitted','discharged') DEFAULT 'active',
    reg_token         VARCHAR(16) DEFAULT NULL,
    admitted_at       DATETIME DEFAULT NULL,
    discharged_at     DATETIME DEFAULT NULL,
    room_id           INT DEFAULT NULL,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Add FK from users.patient_id -> patients.id after patients table exists
ALTER TABLE users
    ADD CONSTRAINT IF NOT EXISTS fk_users_patient
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE SET NULL;

-- Add FK from patients.room_id -> rooms.id (added after rooms table below)

CREATE TABLE IF NOT EXISTS appointments (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    patient_id       INT NOT NULL,
    doctor_id        INT DEFAULT NULL,
    appointment_date DATETIME NOT NULL,
    reason           TEXT DEFAULT NULL,
    status           ENUM('pending','scheduled','confirmed','completed','cancelled') DEFAULT 'pending',
    requested_by     ENUM('patient','doctor','receptionist') DEFAULT 'receptionist',
    cancel_reason    TEXT DEFAULT NULL,
    extend_reason    TEXT DEFAULT NULL,
    confirmed_by     INT DEFAULT NULL,
    confirmed_at     DATETIME DEFAULT NULL,
    notes            TEXT DEFAULT NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id)  REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id)   REFERENCES users(id)    ON DELETE SET NULL,
    FOREIGN KEY (confirmed_by) REFERENCES users(id)   ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS rooms (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(20) NOT NULL UNIQUE,
    room_type   ENUM('General Ward','ICU','Maternity','Surgery','Private','Emergency') DEFAULT 'General Ward',
    capacity    INT DEFAULT 1,
    occupied    INT DEFAULT 0,
    status      ENUM('available','full','maintenance') DEFAULT 'available',
    notes       TEXT DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Now we can add the rooms FK to patients
ALTER TABLE patients
    ADD CONSTRAINT IF NOT EXISTS fk_patients_room
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS medical_records (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    patient_id          INT NOT NULL,
    doctor_id           INT DEFAULT NULL,
    appointment_id      INT DEFAULT NULL,
    diagnosis           TEXT NOT NULL,
    treatment_plan      TEXT DEFAULT NULL,
    prescribed_medicine VARCHAR(255) DEFAULT NULL,
    notes               TEXT DEFAULT NULL,
    visit_date          DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id)  REFERENCES users(id)    ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS prescriptions (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    patient_id   INT NOT NULL,
    doctor_id    INT NOT NULL,
    record_id    INT DEFAULT NULL,
    notes        TEXT DEFAULT NULL,
    status       ENUM('pending','dispensed','cancelled') DEFAULT 'pending',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    dispensed_at DATETIME DEFAULT NULL,
    dispensed_by INT DEFAULT NULL,
    FOREIGN KEY (patient_id)  REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id)   REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (dispensed_by) REFERENCES users(id)   ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS prescription_items (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    prescription_id INT NOT NULL,
    medicine_id     INT DEFAULT NULL,
    medicine_name   VARCHAR(100) NOT NULL,
    dosage          VARCHAR(100) DEFAULT NULL,
    frequency       VARCHAR(100) DEFAULT NULL,
    duration        VARCHAR(100) DEFAULT NULL,
    quantity        INT DEFAULT 1,
    FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS medicines (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    category   VARCHAR(100) DEFAULT NULL,
    quantity   INT DEFAULT 0,
    price      DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS billing (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    patient_id   INT NOT NULL,
    amount       DECIMAL(10,2) NOT NULL,
    description  TEXT DEFAULT NULL,
    billing_type ENUM('consultation','prescription','lab_test','room','emergency','other') DEFAULT 'other',
    ref_id       INT DEFAULT NULL,
    status       ENUM('pending','paid','cancelled') DEFAULT 'pending',
    paid_at      DATETIME DEFAULT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS emergency_cases (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    patient_id    INT NOT NULL,
    triage_level  ENUM('Red','Yellow','Green') NOT NULL DEFAULT 'Yellow',
    status        ENUM('active','discharged') DEFAULT 'active',
    notes         TEXT DEFAULT NULL,
    arrival_time  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    discharged_at DATETIME DEFAULT NULL,
    discharged_by INT DEFAULT NULL,
    FOREIGN KEY (patient_id)    REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (discharged_by) REFERENCES users(id)    ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS lab_tests (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    patient_id   INT NOT NULL,
    doctor_id    INT NOT NULL,
    test_name    VARCHAR(150) NOT NULL,
    status       ENUM('requested','in_progress','completed','cancelled') DEFAULT 'requested',
    result       TEXT DEFAULT NULL,
    notes        TEXT DEFAULT NULL,
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME DEFAULT NULL,
    completed_by INT DEFAULT NULL,
    FOREIGN KEY (patient_id)  REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id)   REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (completed_by) REFERENCES users(id)   ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS complaints (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    patient_id  INT NOT NULL,
    subject     VARCHAR(200) NOT NULL,
    message     TEXT NOT NULL,
    status      ENUM('open','in_review','resolved','closed') DEFAULT 'open',
    admin_reply TEXT DEFAULT NULL,
    replied_at  DATETIME DEFAULT NULL,
    replied_by  INT DEFAULT NULL,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (replied_by) REFERENCES users(id)    ON DELETE SET NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS audit_log (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT DEFAULT NULL,
    username   VARCHAR(100) DEFAULT NULL,
    role       VARCHAR(50) DEFAULT NULL,
    action     VARCHAR(255) NOT NULL,
    target     VARCHAR(255) DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================
-- INDEXES
-- ============================================================
ALTER TABLE billing         ADD INDEX IF NOT EXISTS idx_patient_status (patient_id, status);
ALTER TABLE prescriptions   ADD INDEX IF NOT EXISTS idx_patient_status (patient_id, status);
ALTER TABLE lab_tests       ADD INDEX IF NOT EXISTS idx_patient_status (patient_id, status);
ALTER TABLE appointments    ADD INDEX IF NOT EXISTS idx_patient_status (patient_id, status);
ALTER TABLE emergency_cases ADD INDEX IF NOT EXISTS idx_patient_status (patient_id, status);
ALTER TABLE patients        ADD INDEX IF NOT EXISTS idx_phone  (phone);
ALTER TABLE patients        ADD INDEX IF NOT EXISTS idx_status (status);
ALTER TABLE users           ADD INDEX IF NOT EXISTS idx_role   (role);
ALTER TABLE users           ADD INDEX IF NOT EXISTS idx_patient_id (patient_id);
ALTER TABLE audit_log       ADD INDEX IF NOT EXISTS idx_created (created_at);

-- ============================================================
-- DEMO STAFF ACCOUNTS
-- Passwords use bcrypt (password_hash with PASSWORD_DEFAULT)
-- ============================================================
-- admin       / Admin2026$
-- doctor      / Doctor2026$
-- reception   / Recept2026$
-- pharmacist  / Pharma2026$
-- labtech     / Labtech2026$

INSERT IGNORE INTO users (username, password, full_name, role, is_active, email) VALUES
('admin',      '$2y$10$pker8LYXcVWkgI6GGsYWV.7wLhJQbfwMnMTlm2zalIByp5zKB.3N.', 'Administrator',   'admin',          1, 'admin@carestream.local'),
('doctor',     '$2y$10$ZpavIKIPGrbKDa7nZ1C/tunSq/xImioouGDNgzIZM1pR1yr0OR8m2', 'Dr. Zemen Haile', 'doctor',         1, 'doctor@carestream.local'),
('reception',  '$2y$10$X0pAqWLKYem.ADMnF/b/FeDXk94hUWWt3543Gx2tSNuKxZnwONHhC', 'Yonas Tadesse',   'receptionist',   1, 'reception@carestream.local'),
('pharmacist', '$2y$10$d.rLLlCt2JoOE5mZmgNv8.G7ygtFBYv3t4iJ7J/lkSuWs2AJRZ9Eu', 'Abebe Girma',     'pharmacist',     1, 'pharmacist@carestream.local'),
('labtech',    '$2y$10$hooGky2WDMTsHO1Dzv0amuYFc1dXpMVNaqKcWJf04SVQJEILZkMtC', 'Yamlak Sira',     'lab_technician', 1, 'labtech@carestream.local');

-- ============================================================
-- DEMO ROOMS
-- ============================================================
INSERT IGNORE INTO rooms (room_number, room_type, capacity, occupied, status) VALUES
('W-101', 'General Ward', 4, 0, 'available'),
('W-102', 'General Ward', 4, 0, 'available'),
('ICU-1', 'ICU',          2, 0, 'available'),
('MAT-1', 'Maternity',    3, 0, 'available'),
('SUR-1', 'Surgery',      1, 0, 'available'),
('PVT-1', 'Private',      1, 0, 'available'),
('EMG-1', 'Emergency',    5, 0, 'available');

-- ============================================================
-- DEMO PATIENTS (3 sample patients for testing)
-- ============================================================
INSERT IGNORE INTO patients (id, name, dob, gender, phone, blood_group, status) VALUES
(1, 'Abeba Kebede', '1990-03-15', 'Female', '0912345678', 'A+', 'active'),
(2, 'Biruk Alemu',  '1985-07-22', 'Male',   '0923456789', 'O+', 'active'),
(3, 'Chaltu Mamo',  '2000-11-05', 'Female', '0934567890', 'B+', 'active');

-- ============================================================
-- DEMO PATIENT PORTAL ACCOUNTS (role = 'patient', linked via patient_id)
-- All use password: Patient2026$
-- ============================================================
INSERT IGNORE INTO users (username, password, email, full_name, role, patient_id, is_active) VALUES
('abeba1',  '$2y$10$D2xO3NvDueCaY1Y0fvxX6OYb.1ijFx22SIEx3cUYbcnH0/U6XDzkq', 'abeba1@carestream.local',  'Abeba Kebede', 'patient', 1, 1),
('biruk2',  '$2y$10$eOENPwMm6HnkVvVhW7DxLew/nHbUaJLBvCUDn.Eq/Ww9/Gl6ic9li', 'biruk2@carestream.local',  'Biruk Alemu',  'patient', 2, 1),
('chaltu3', '$2y$10$jLz8k59UXXtx2G.UjB2qXuSVIz5KC4z.tzoTF8lttk3suaiEWsVXe', 'chaltu3@carestream.local', 'Chaltu Mamo',  'patient', 3, 1);

-- ============================================================
-- DEMO MEDICINES (pharmacy inventory)
-- ============================================================
INSERT IGNORE INTO medicines (name, category, quantity, price) VALUES
('Paracetamol 500mg',  'Analgesic',         100, 5.00),
('Amoxicillin 250mg',  'Antibiotic',         80, 12.00),
('Ibuprofen 400mg',    'Anti-inflammatory',  60, 8.00),
('Metformin 500mg',    'Diabetes',           50, 6.00),
('Omeprazole 20mg',    'Antacid',            72, 10.00),
('Cetirizine 10mg',    'Antihistamine',      90, 4.00),
('Aspirin 100mg',      'Analgesic',          45, 3.50),
('Atorvastatin 20mg',  'Cholesterol',        30, 25.00);
