-- Migration: Add role column to admins table
-- Run this SQL to add role-based access control to your existing database
-- Execute this after your initial setup

-- Add role column to admins table (VARCHAR with default)
ALTER TABLE admins
ADD COLUMN role ENUM('super_admin', 'manager', 'hr', 'staff') NOT NULL DEFAULT 'staff'
AFTER password;

-- Create index for faster role lookups
CREATE INDEX idx_role ON admins(role);

-- Update existing admin to super_admin (the first user you created)
UPDATE admins SET role = 'super_admin' WHERE id = 1;

-- Insert demo users with different roles (password: demo123 for all)
-- Password hash for 'demo123' is: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi

-- Manager user
INSERT INTO admins (username, email, password, role) VALUES
('manager', 'manager@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager');

-- HR user
INSERT INTO admins (username, email, password, role) VALUES
('hr', 'hr@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'hr');

-- Staff user
INSERT INTO admins (username, email, password, role) VALUES
('staff', 'staff@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff');

-- Verify the changes
-- SELECT id, username, role FROM admins;
