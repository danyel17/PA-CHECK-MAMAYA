-- STEP 1: Drop existing database and recreate from scratch
DROP DATABASE IF EXISTS daet_market_db;
CREATE DATABASE daet_market_db;
USE daet_market_db;

-- STEP 2: Create users table with ALL columns
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone_number VARCHAR(20),
    user_type ENUM('admin', 'vendor', 'staff') DEFAULT 'vendor',
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    email_verified BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    failed_login_attempts INT DEFAULT 0,
    account_locked_until TIMESTAMP NULL,
    INDEX idx_email (email),
    INDEX idx_status (status),
    INDEX idx_user_type (user_type)
);

-- STEP 3: Create vendors table for applications and renewals
CREATE TABLE vendors (
    vendor_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    vendor_name VARCHAR(255) NOT NULL,
    section VARCHAR(100) NOT NULL,
    application_type ENUM('new', 'renewal') NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    submitted_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_date TIMESTAMP NULL,
    reviewed_by INT NULL,
    admin_notes TEXT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_application_type (application_type),
    INDEX idx_section (section),
    INDEX idx_submitted_date (submitted_date)
);

-- STEP 4: Create vendor_documents table for file uploads
CREATE TABLE vendor_documents (
    document_id INT PRIMARY KEY AUTO_INCREMENT,
    vendor_id INT NOT NULL,
    document_name VARCHAR(255) NOT NULL,
    document_path VARCHAR(500) NOT NULL,
    document_type VARCHAR(50) NOT NULL,
    file_size INT NOT NULL,
    uploaded_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES vendors(vendor_id) ON DELETE CASCADE,
    INDEX idx_vendor_id (vendor_id),
    INDEX idx_document_type (document_type)
);

-- STEP 5: Create admin_profiles table for admin settings
CREATE TABLE admin_profiles (
    profile_id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT NOT NULL,
    profile_photo VARCHAR(500) NULL,
    site_name VARCHAR(255) DEFAULT 'Market Clearance Portal',
    site_logo VARCHAR(500) NULL,
    intro_video VARCHAR(500) NULL,
    intro_picture VARCHAR(500) NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE KEY unique_admin (admin_id)
);

-- STEP 6: Create login_sessions table
CREATE TABLE login_sessions (
    session_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    session_token VARCHAR(255) UNIQUE NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_token (session_token),
    INDEX idx_user_id (user_id),
    INDEX idx_expires (expires_at)
);

-- STEP 7: Create login_attempts table
CREATE TABLE login_attempts (
    attempt_id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45),
    success BOOLEAN DEFAULT FALSE,
    failure_reason VARCHAR(100),
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_ip (ip_address),
    INDEX idx_attempted_at (attempted_at),
    INDEX idx_success (success)
);

-- STEP 8: Create user_activity_log table
CREATE TABLE user_activity_log (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    activity_type VARCHAR(100) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_activity_type (activity_type),
    INDEX idx_created_at (created_at)
);

-- STEP 9: Insert default admin user
-- Password: admin (hashed with bcrypt)
INSERT INTO users (email, password_hash, full_name, user_type, email_verified, status) VALUES
('admin@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin', TRUE, 'active');

-- STEP 10: Insert default admin profile
INSERT INTO admin_profiles (admin_id, site_name) VALUES (1, 'Daet Public Market Clearance System');

-- STEP 11: Create media_files table for media management
CREATE TABLE IF NOT EXISTS media_files (
    media_id INT AUTO_INCREMENT PRIMARY KEY,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type ENUM('video', 'image') NOT NULL,
    file_size BIGINT NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    title VARCHAR(255) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    display_order INT DEFAULT 0,
    uploaded_by INT NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_file_type (file_type),
    INDEX idx_is_active (is_active),
    INDEX idx_display_order (display_order)
);

-- STEP 12: Insert default media files
INSERT INTO media_files (file_name, file_path, file_type, file_size, mime_type, title, description, uploaded_by, display_order) VALUES
('market_ad.mp4', 'assets/videos/market_ad.mp4', 'video', 0, 'video/mp4', 'Market Overview Video', 'Welcome video showcasing the Daet Public Market', 1, 1),
('market.jpg', 'assets/imgs/market.jpg', 'image', 0, 'image/jpeg', 'Market Price Update', 'Latest market prices and information', 1, 1);

-- STEP 13: Create uploads directory structure (this will be handled by PHP)
-- uploads/applications/ - for application documents
-- uploads/admin/ - for admin profile photos and site assets
-- assets/videos/ - for media management videos
-- assets/imgs/ - for media management images