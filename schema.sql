-- Create database
CREATE DATABASE IF NOT EXISTS attendance_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE attendance_db;

-- Users table for authentication
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    employee_id VARCHAR(20) UNIQUE,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(employee_id) ON DELETE SET NULL
);

-- Employees table
CREATE TABLE IF NOT EXISTS employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    department VARCHAR(50) NOT NULL,
    position VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Attendance table
CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) NOT NULL,
    date DATE NOT NULL,
    time_in TIME DEFAULT NULL,
    time_out TIME DEFAULT NULL,
    status ENUM('Present', 'Late', 'Absent', 'Half Day') DEFAULT 'Present',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(employee_id) ON DELETE CASCADE,
    UNIQUE KEY unique_employee_date (employee_id, date)
);

-- Insert sample employees
INSERT INTO employees (employee_id, first_name, last_name, email, department, position) VALUES
('EMP001', 'John', 'Doe', 'john.doe@company.com', 'IT', 'Software Developer'),
('EMP002', 'Jane', 'Smith', 'jane.smith@company.com', 'HR', 'HR Manager'),
('EMP003', 'Mike', 'Johnson', 'mike.johnson@company.com', 'Finance', 'Accountant'),
('EMP004', 'Sarah', 'Wilson', 'sarah.wilson@company.com', 'Marketing', 'Marketing Specialist'),
('EMP005', 'David', 'Brown', 'david.brown@company.com', 'IT', 'System Administrator');

-- Insert sample users (password is 'password123' for all)
-- admin123 password jy admin na
INSERT INTO users (username, email, password_hash, role, employee_id, first_name, last_name) VALUES
('admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL, 'System', 'Administrator'),
('john.doe', 'john.doe@company.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'EMP001', 'John', 'Doe'),
('jane.smith', 'jane.smith@company.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'EMP002', 'Jane', 'Smith'),
('mike.johnson', 'mike.johnson@company.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'EMP003', 'Mike', 'Johnson'),
('sarah.wilson', 'sarah.wilson@company.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'EMP004', 'Sarah', 'Wilson'),
('david.brown', 'david.brown@company.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'EMP005', 'David', 'Brown');

-- Insert sample attendance data
INSERT INTO attendance (employee_id, date, time_in, time_out, status) VALUES
('EMP001', '2024-01-15', '08:00:00', '17:00:00', 'Present'),
('EMP002', '2024-01-15', '08:30:00', '17:30:00', 'Late'),
('EMP003', '2024-01-15', '08:15:00', '17:15:00', 'Present'),
('EMP001', '2024-01-16', '08:05:00', '17:05:00', 'Present'),
('EMP002', '2024-01-16', '09:00:00', '13:00:00', 'Half Day');
