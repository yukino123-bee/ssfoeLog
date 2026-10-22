-- ============================================================================
-- Communifund Assistance System Complete Database Setup Script
-- ============================================================================
-- This script creates the complete Communifund Assistance System database with all tables
-- Run this FIRST before running seeders.sql
-- ============================================================================

-- Drop existing database if needed (uncomment to use)
-- DROP DATABASE IF EXISTS communifund_assistance;

-- Optional database initialization (uncomment or run against target database):
-- CREATE DATABASE IF NOT EXISTS comunifund;
-- USE comunifund;

-- ============================================================================
-- SECTION 1: CORE TABLES
-- ============================================================================

-- Users Table (for all user types: admin, client)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    phone VARCHAR(20) NULL,
    address TEXT NULL,
    profile_image VARCHAR(255) DEFAULT 'public/assets/img/default-avatar.png',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login_at DATETIME NULL,
    last_login_ip VARCHAR(45) NULL,
    INDEX idx_email (email),
    INDEX idx_role (role)
);

-- Browsers an administrator approved for sign-in without a code (30 days)
CREATE TABLE IF NOT EXISTS admin_trusted_devices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    label VARCHAR(255) NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_used_at DATETIME NULL,
    expires_at DATETIME NOT NULL,
    UNIQUE KEY uq_token (token_hash),
    INDEX idx_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;



-- ============================================================================
-- SECTION 2: MAIN REQUESTS TABLE (Master)
-- ============================================================================

CREATE TABLE IF NOT EXISTS requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference_number VARCHAR(32) UNIQUE NOT NULL,
    user_id INT NULL,
    fullname VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    request_type VARCHAR(50) NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'completed') DEFAULT 'pending',
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_reference (reference_number),
    INDEX idx_status (status),
    INDEX idx_type (request_type),
    INDEX idx_created (created_at DESC)
);

-- ============================================================================
-- SECTION 3: PROGRAM-SPECIFIC DETAIL TABLES
-- ============================================================================

-- Educational Assistance Details
CREATE TABLE IF NOT EXISTS req_educational (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    age INT,
    sex VARCHAR(20),
    contact VARCHAR(50),
    address TEXT,
    school VARCHAR(255),
    schoolType VARCHAR(50),
    enrollment_path VARCHAR(255),
    registration_path VARCHAR(255),
    indigency_path VARCHAR(255),
    schoolid_path VARCHAR(255),
    validid_path VARCHAR(255),
    grades_path VARCHAR(255),
    statement_path VARCHAR(255),
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
    INDEX idx_request (request_id)
);

-- Medical Assistance Details
CREATE TABLE IF NOT EXISTS req_medical (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    age INT,
    sex VARCHAR(20),
    contact VARCHAR(50),
    address TEXT,
    patientName VARCHAR(255),
    patientAge INT,
    patientSex VARCHAR(20),
    medicalCertificate_path VARCHAR(255),
    barangayIndigency_path VARCHAR(255),
    validId1_path VARCHAR(255),
    validId2_path VARCHAR(255),
    hospitalBill_path VARCHAR(255),
    authorization_path VARCHAR(255),
    letterRequest_path VARCHAR(255),
    socialCaseStudy_path VARCHAR(255),
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
    INDEX idx_request (request_id)
);

-- Burial Assistance Details
CREATE TABLE IF NOT EXISTS req_burial (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    age INT,
    sex VARCHAR(20),
    contact VARCHAR(50),
    address TEXT,
    deceasedName VARCHAR(255),
    deceasedAge INT,
    deceasedSex VARCHAR(20),
    dateOfDeath DATE,
    placeOfDeath VARCHAR(255),
    causeOfDeath VARCHAR(255),
    deathCertificate_path VARCHAR(255),
    barangayIndigency_path VARCHAR(255),
    validId_path VARCHAR(255),
    letterRequest_path VARCHAR(255),
    socialCaseStudy_path VARCHAR(255),
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
    INDEX idx_request (request_id)
);

-- Employment Assistance Details
CREATE TABLE IF NOT EXISTS req_employment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    age INT,
    sex VARCHAR(20),
    contact VARCHAR(50),
    address TEXT,
    employmentType VARCHAR(50),
    pds_path VARCHAR(255),
    resume_path VARCHAR(255),
    recommendation_path VARCHAR(255),
    endorsement_path VARCHAR(255),
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
    INDEX idx_request (request_id)
);

-- Transportation Assistance Details
CREATE TABLE IF NOT EXISTS req_transportation (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    age INT,
    sex VARCHAR(20),
    contact VARCHAR(50),
    address TEXT,
    purpose VARCHAR(255),
    destination VARCHAR(255),
    travelDate DATE,
    driverName VARCHAR(255),
    driverContact VARCHAR(50),
    driverLicense VARCHAR(255),
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
    INDEX idx_request (request_id)
);

-- Request status audit trail (admin updates)
CREATE TABLE IF NOT EXISTS request_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    action_by INT NOT NULL,
    status_from VARCHAR(32) NULL,
    status_to VARCHAR(32) NOT NULL,
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
    FOREIGN KEY (action_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_request (request_id),
    INDEX idx_created (created_at DESC)
);



-- ============================================================================
-- SECTION 4: ADMIN-SPECIFIC TABLES
-- ============================================================================

-- Programs Table (Configurable programs managed by admins)
CREATE TABLE IF NOT EXISTS programs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL UNIQUE,
    description TEXT,
    icon VARCHAR(100),
    category VARCHAR(100),
    status ENUM('active', 'inactive') DEFAULT 'active',
    required_documents JSON COMMENT 'JSON array of required document types',
    custom_fields JSON COMMENT 'JSON object of additional fields',
    stats_total INT DEFAULT 0,
    stats_pending INT DEFAULT 0,
    stats_approved INT DEFAULT 0,
    stats_rejected INT DEFAULT 0,
    stats_completed INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_name (name)
);

-- Admin Info Table (Extended admin profile information)
CREATE TABLE IF NOT EXISTS admin_info (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    department VARCHAR(100),
    position VARCHAR(100),
    phone VARCHAR(20),
    bio TEXT,
    last_activity TIMESTAMP NULL,
    login_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id)
);

-- Audit Logs Table (Track all security-sensitive operations)
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    resource_type VARCHAR(50) NOT NULL,
    resource_id INT DEFAULT NULL,
    details JSON,
    ip_address VARCHAR(45) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_resource (resource_type, resource_id),
    INDEX idx_created (created_at),
    INDEX idx_ip_address (ip_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Program Stats Cache Table (For faster dashboard queries)
CREATE TABLE IF NOT EXISTS program_stats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    program_id INT NOT NULL,
    date DATE NOT NULL,
    submissions_count INT DEFAULT 0,
    approvals_count INT DEFAULT 0,
    rejections_count INT DEFAULT 0,
    completions_count INT DEFAULT 0,
    avg_approval_days DECIMAL(5,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_program_date (program_id, date),
    FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE CASCADE,
    INDEX idx_date (date)
);

-- ============================================================================
-- SECTION 5: TABLE SUMMARY
-- ============================================================================
/*
CORE TABLES:
  - users: All user accounts (admin and client)
  - requests: Master request/application records

PROGRAM DETAIL TABLES:
  - req_educational: Educational assistance details
  - req_medical: Medical assistance details
  - req_burial: Burial assistance details
  - req_employment: Employment assistance details
  - req_transportation: Transportation assistance details

ADMIN TABLES:
  - programs: Configurable program definitions
  - admin_info: Extended admin information
  - audit_logs: Admin action audit trail
  - program_stats: Program statistics cache

TOTAL: 11 tables
*/

-- ============================================================================
-- SECTION 5: NEW FEATURES
-- ============================================================================

CREATE TABLE IF NOT EXISTS announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    priority ENUM('Normal', 'High', 'Urgent') DEFAULT 'Normal',
    audience ENUM('All Beneficiaries', 'Approved Applicants', 'Pending Review') DEFAULT 'All Beneficiaries',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_priority (priority),
    INDEX idx_created (created_at DESC)
);

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    message VARCHAR(255) NOT NULL,
    link VARCHAR(255) NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created (created_at DESC)
);

CREATE TABLE IF NOT EXISTS inquiries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    subject VARCHAR(255),
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_created (created_at DESC),
    INDEX idx_is_read (is_read)
);

CREATE TABLE IF NOT EXISTS client_apply_access (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    mobile_number VARCHAR(20) NULL,
    referral_code VARCHAR(32) NOT NULL UNIQUE,
    access_pin VARCHAR(12) NULL,
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    admin_note TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_mobile (mobile_number),
    INDEX idx_status (status)
);

CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS otp_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    target VARCHAR(255) NOT NULL,
    channel ENUM('sms', 'email') NOT NULL,
    network VARCHAR(50) NULL,
    otp_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    attempts INT DEFAULT 0,
    is_verified TINYINT(1) DEFAULT 0,
    ip_address VARCHAR(45) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_target (target),
    INDEX idx_ip (ip_address),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================================
-- VERIFICATION QUERY
-- ============================================================================
SHOW TABLES;
SELECT COUNT(*) as total_tables FROM information_schema.tables WHERE table_schema = DATABASE();
