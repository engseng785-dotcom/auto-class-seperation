-- Auto Class Separation System Database
-- Create database
CREATE DATABASE IF NOT EXISTS auto_class_separation;
USE auto_class_separation;

-- Users table for admin authentication
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Class groups table
CREATE TABLE class_groups (
    id INT PRIMARY KEY AUTO_INCREMENT,
    group_name VARCHAR(100) NOT NULL,
    priority INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Subjects table
CREATE TABLE subjects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    subject_name VARCHAR(100) NOT NULL,
    subject_code VARCHAR(20) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Students table
CREATE TABLE students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_name VARCHAR(100) NOT NULL,
    class VARCHAR(20) NOT NULL,
    student_no VARCHAR(20) UNIQUE NOT NULL,
    gender ENUM('male', 'female') NOT NULL,
    race ENUM('melayu', 'cina', 'indian', 'other') NOT NULL,
    religion ENUM('islam', 'buddhism', 'christianity', 'hinduism', 'other') NOT NULL,
    class_group_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_group_id) REFERENCES class_groups(id) ON DELETE SET NULL
);

-- Score lines table for class group assignment
CREATE TABLE score_lines (
    id INT PRIMARY KEY AUTO_INCREMENT,
    class_group_id INT NOT NULL,
    subject_id INT NOT NULL,
    min_score DECIMAL(5,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_group_id) REFERENCES class_groups(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    UNIQUE KEY unique_class_subject (class_group_id, subject_id)
);

-- Student marks table
CREATE TABLE student_marks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    mark DECIMAL(5,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    UNIQUE KEY unique_student_subject (student_id, subject_id)
);

-- Insert default admin user (password: admin123)
-- NOTE: bcrypt hashes include a random salt; this specific hash was generated for the plaintext "admin123".
INSERT INTO users (username, password, email) VALUES ('admin', '$2y$10$h8lpyMr7KjJTrMjY.dRmZ.HccDsCkTT7S.fxh3jHja4cOTktlCaJ6', 'admin@system.com');

-- Insert default subjects
INSERT INTO subjects (subject_name, subject_code) VALUES
('Bahasa Chinese', 'BC'),
('Bahasa Melayu', 'BM'),
('Bahasa Tamil', 'BT'),
('English', 'ENG'),
('Geografi', 'GEO'),
('Mathematics', 'MATH'),
('Pendidikan Islam', 'PI'),
('Pendidikan Jasmani dan Kesihatan', 'PJK'),
('Pendidikan Moral', 'PM'),
('Pendidikan Seni Visual', 'PSV'),
('Reka Bentuk dan Teknologi', 'RBT'),
('Science', 'SCI'),
('Sejarah', 'SEJ');

-- Insert default class groups
INSERT INTO class_groups (group_name, priority) VALUES
('Sains Tulen', 1),
('Perdagangan', 2),
('Sastera', 3);
