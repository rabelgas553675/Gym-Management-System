-- ============================================
-- Gym Management System
-- Database: gym_db
-- Safe to run on EXISTING database (no errors)
-- ============================================

CREATE DATABASE IF NOT EXISTS gym_db;
USE gym_db;

-- ============================================
-- TABLES (skipped if already exist)
-- ============================================

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff') DEFAULT 'staff',
    last_login DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    address TEXT NOT NULL,
    gender ENUM('Male','Female','Other') NOT NULL,
    birthdate DATE NOT NULL,
    membership_type ENUM('Monthly','Quarterly','Semi-Annual','Annual') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    fee DECIMAL(10,2) NOT NULL,
    status ENUM('Active','Expired','Suspended') DEFAULT 'Active',
    photo VARCHAR(255) DEFAULT NULL,
    qr_code VARCHAR(255) DEFAULT NULL,
    added_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    method ENUM('Cash','GCash','Bank Transfer','Card') DEFAULT 'Cash',
    notes TEXT,
    recorded_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================
-- NEW: attendance table for Time In / Time Out
-- ============================================

CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    time_in DATETIME NOT NULL,
    time_out DATETIME NULL,
    duration_minutes INT NULL COMMENT 'Computed when member times out',
    date DATE NOT NULL COMMENT 'Date of visit (for quick filtering)',
    notes VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
);

-- ============================================
-- ADD MISSING COLUMNS (safe if already exist)
-- ============================================

ALTER TABLE members ADD COLUMN IF NOT EXISTS photo   VARCHAR(255) DEFAULT NULL;
ALTER TABLE members ADD COLUMN IF NOT EXISTS qr_code VARCHAR(255) DEFAULT NULL;

-- ============================================
-- USERS  |  Password: Admin@123
-- ============================================

INSERT IGNORE INTO users (name, email, password, role) VALUES
('Administrator', 'admin@gym.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Staff User',    'staff@gym.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff');

-- ============================================
-- MEMBERS  |  INSERT IGNORE = skips duplicates
-- ============================================

INSERT IGNORE INTO members (first_name, last_name, email, phone, address, gender, birthdate, membership_type, start_date, end_date, fee, status, added_by) VALUES
('Juan',   'Dela Cruz', 'juan@email.com',   '09171234567', '123 Rizal St, Davao City',     'Male',   '1995-03-15', 'Monthly',     '2026-02-01', '2026-03-01', 800.00,  'Active',  1),
('Maria',  'Santos',    'maria@email.com',  '09281234567', '456 Mabini Ave, Davao City',   'Female', '1998-07-22', 'Quarterly',   '2026-01-01', '2026-04-01', 2100.00, 'Active',  1),
('Carlos', 'Reyes',     'carlos@email.com', '09391234567', '789 Bonifacio Rd, Davao City', 'Male',   '1992-11-08', 'Annual',      '2025-03-01', '2026-03-01', 7500.00, 'Active',  1),
('Ana',    'Garcia',    'ana@email.com',    '09501234567', '321 Luna St, Davao City',      'Female', '2000-05-30', 'Monthly',     '2025-12-01', '2026-01-01', 800.00,  'Expired', 1),
('Pedro',  'Lim',       'pedro@email.com',  '09611234567', '654 Quezon Blvd, Davao City',  'Male',   '1988-09-14', 'Semi-Annual', '2025-09-01', '2026-03-01', 4000.00, 'Active',  1);

-- ============================================
-- PAYMENTS
-- ============================================

INSERT IGNORE INTO payments (member_id, amount, payment_date, method, notes, recorded_by) VALUES
(1, 800.00,  '2026-02-01', 'Cash',          'February payment',    1),
(2, 2100.00, '2026-01-01', 'GCash',         'Q1 payment',          1),
(3, 7500.00, '2025-03-01', 'Bank Transfer', 'Annual membership',   1),
(5, 4000.00, '2025-09-01', 'Cash',          'Semi-annual payment', 1);
