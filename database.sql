-- LNHS Documents Request Portal Database
-- Compatible with phpMyAdmin in XAMPP

-- Create database
CREATE DATABASE IF NOT EXISTS lnhs_documents_portal;
USE lnhs_documents_portal;

-- Users table (admin, students, alumni)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    user_type ENUM('admin', 'student', 'alumni') NOT NULL,
    student_id VARCHAR(20) NULL,
    graduation_year INT NULL,
    contact_number VARCHAR(20) NULL,
    address TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Document types table
CREATE TABLE document_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT NULL,
    processing_fee DECIMAL(10,2) DEFAULT 0.00,
    processing_days INT DEFAULT 3,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Document requests table
CREATE TABLE document_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    document_type_id INT NOT NULL,
    purpose VARCHAR(255) NOT NULL,
    quantity INT DEFAULT 1,
    status ENUM('pending', 'approved', 'rejected', 'processing', 'completed') DEFAULT 'pending',
    admin_notes TEXT NULL,
    request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_date TIMESTAMP NULL,
    completed_date TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (document_type_id) REFERENCES document_types(id) ON DELETE CASCADE
);

-- Notifications table
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert default admin user
INSERT INTO users (username, password, full_name, email, user_type) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@lnhs.edu.ph', 'admin');

-- Insert default document types
INSERT INTO document_types (name, description, processing_fee, processing_days) VALUES 
('Transcript of Records', 'Official academic transcript showing all subjects and grades', 150.00, 5),
('Certificate of Enrollment', 'Certificate confirming current enrollment status', 50.00, 2),
('Certificate of Graduation', 'Certificate confirming graduation from LNHS', 100.00, 3),
('Certificate of Good Moral Character', 'Certificate attesting to student\'s good moral character', 75.00, 3),
('Certificate of Transfer', 'Certificate for students transferring to another school', 125.00, 4),
('Diploma Copy', 'Certified copy of graduation diploma', 200.00, 7),
('Certificate of Completion', 'Certificate for completed programs or courses', 80.00, 3),
('Certificate of Attendance', 'Certificate confirming attendance in specific events', 30.00, 1);

-- Insert sample students and alumni
INSERT INTO users (username, password, full_name, email, user_type, student_id, graduation_year, contact_number, address) VALUES 
('student1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Juan Dela Cruz', 'juan.delacruz@student.lnhs.edu.ph', 'student', '2024-001', 2024, '09123456789', '123 Main St., Barangay 1, City'),
('alumni1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Maria Santos', 'maria.santos@alumni.lnhs.edu.ph', 'alumni', '2020-045', 2020, '09987654321', '456 Oak Ave., Barangay 2, City');