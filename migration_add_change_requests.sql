-- Migration: Add mark and class modification request tables
-- This script adds support for staff to request changes to student marks and classes (requires admin approval)

USE auto_class_separation;

-- Table for mark modification requests
CREATE TABLE IF NOT EXISTS mark_change_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    staff_user_id INT NOT NULL,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    old_mark DECIMAL(5,2),
    new_mark DECIMAL(5,2) NOT NULL,
    reason TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    admin_user_id INT,
    admin_note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL,
    FOREIGN KEY (staff_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Table for class modification requests (extends existing class_change_requests)
-- Note: We'll keep the existing class_change_requests table and create a unified view

-- Add class_group_id to class_change_requests if not exists
ALTER TABLE class_change_requests 
ADD COLUMN IF NOT EXISTS from_class_group_id INT NULL AFTER from_class,
ADD COLUMN IF NOT EXISTS to_class_group_id INT NULL AFTER to_class,
ADD COLUMN IF NOT EXISTS change_type ENUM('class', 'marks') DEFAULT 'class' AFTER id;

-- Update existing records to have change_type = 'class'
UPDATE class_change_requests SET change_type = 'class' WHERE change_type IS NULL OR change_type = '';

-- Add indexes for better performance
CREATE INDEX IF NOT EXISTS idx_mark_req_status ON mark_change_requests(status);
CREATE INDEX IF NOT EXISTS idx_mark_req_staff ON mark_change_requests(staff_user_id);
CREATE INDEX IF NOT EXISTS idx_class_req_status ON class_change_requests(status);
CREATE INDEX IF NOT EXISTS idx_class_req_staff ON class_change_requests(staff_user_id);

-- Create a unified view for all change requests (optional, for easier querying)
CREATE OR REPLACE VIEW all_change_requests AS
SELECT 
    'mark' AS request_type,
    r.id,
    r.staff_user_id,
    r.student_id,
    r.subject_id,
    NULL AS from_class,
    NULL AS to_class,
    r.old_mark,
    r.new_mark,
    r.reason,
    r.status,
    r.admin_user_id,
    r.admin_note,
    r.created_at,
    r.reviewed_at
FROM mark_change_requests r
UNION ALL
SELECT 
    'class' AS request_type,
    r.id,
    r.staff_user_id,
    r.student_id,
    NULL AS subject_id,
    r.from_class,
    r.to_class,
    NULL AS old_mark,
    NULL AS new_mark,
    r.reason,
    r.status,
    r.admin_user_id,
    r.admin_note,
    r.created_at,
    r.reviewed_at
FROM class_change_requests r
ORDER BY created_at DESC;
