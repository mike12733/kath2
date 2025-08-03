-- LNHS Documents Request Portal Database
-- Compatible with phpMyAdmin/XAMPP

CREATE DATABASE IF NOT EXISTS lnhs_portal;
USE lnhs_portal;

-- Users table (for both admin and regular users)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    user_type ENUM('admin', 'student', 'alumni') NOT NULL,
    student_id VARCHAR(20),
    contact_number VARCHAR(15),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Document types table
CREATE TABLE document_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) DEFAULT 0.00,
    processing_days INT DEFAULT 3,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Document requests table
CREATE TABLE document_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    document_type_id INT NOT NULL,
    purpose TEXT NOT NULL,
    additional_notes TEXT,
    status ENUM('pending', 'approved', 'processing', 'completed', 'rejected') DEFAULT 'pending',
    admin_notes TEXT,
    processed_by INT,
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (document_type_id) REFERENCES document_types(id),
    FOREIGN KEY (processed_by) REFERENCES users(id)
);

-- Notifications table
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, email, password, full_name, user_type) VALUES 
('admin', 'admin@lnhs.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin');

-- Insert default document types
INSERT INTO document_types (name, description, price, processing_days) VALUES 
('Transcript of Records', 'Official academic transcript', 150.00, 5),
('Certificate of Enrollment', 'Proof of current enrollment', 50.00, 2),
('Certificate of Good Moral Character', 'Good moral character certificate', 50.00, 3),
('Diploma', 'Official diploma copy', 200.00, 7),
('Certificate of Graduation', 'Graduation certificate', 100.00, 3),
('Form 137', 'Student permanent record', 100.00, 5),
('Certificate of Transfer Credential', 'Transfer credential certificate', 75.00, 3),
('Honorable Dismissal', 'Honorable dismissal certificate', 75.00, 3);

-- Create indexes for better performance
CREATE INDEX idx_user_type ON users(user_type);
CREATE INDEX idx_request_status ON document_requests(status);
CREATE INDEX idx_request_user ON document_requests(user_id);
CREATE INDEX idx_notifications_user ON notifications(user_id, is_read);