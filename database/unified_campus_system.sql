-- Unified Campus System Database Schema
-- This database contains all campuses and users in a single unified system

CREATE DATABASE IF NOT EXISTS `unified_campus_system` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `unified_campus_system`;

-- Campuses table
CREATE TABLE `campuses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) NOT NULL UNIQUE,
  `api_url` varchar(500) NOT NULL,
  `api_key` varchar(100) DEFAULT NULL,
  `api_secret` varchar(100) DEFAULT NULL,
  `college_code` varchar(50) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_code` (`code`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Users table
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL UNIQUE,
  `username` varchar(100) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `role` enum('super_admin','campus_admin','staff','student') NOT NULL DEFAULT 'student',
  `campus_id` int(11) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email` (`email`),
  KEY `idx_username` (`username`),
  KEY `idx_role` (`role`),
  KEY `idx_campus_id` (`campus_id`),
  KEY `idx_status` (`status`),
  FOREIGN KEY (`campus_id`) REFERENCES `campuses`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Students table (campus-specific student data)
CREATE TABLE `students` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `campus_id` int(11) NOT NULL,
  `student_id` varchar(50) NOT NULL,
  `program` varchar(255) DEFAULT NULL,
  `year_of_study` int(2) DEFAULT NULL,
  `semester` varchar(50) DEFAULT NULL,
  `id_card_number` varchar(100) DEFAULT NULL,
  `qr_code` varchar(255) DEFAULT NULL,
  `status` enum('active','graduated','suspended','withdrawn') DEFAULT 'active',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_student_campus` (`user_id`, `campus_id`),
  KEY `idx_student_id` (`student_id`),
  KEY `idx_campus_id` (`campus_id`),
  KEY `idx_status` (`status`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`campus_id`) REFERENCES `campuses`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Staff table (campus-specific staff data)
CREATE TABLE `staff` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `campus_id` int(11) NOT NULL,
  `employee_id` varchar(50) NOT NULL,
  `department` varchar(255) DEFAULT NULL,
  `position` varchar(255) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `id_card_number` varchar(100) DEFAULT NULL,
  `qr_code` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive','terminated') DEFAULT 'active',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_staff_campus` (`user_id`, `campus_id`),
  KEY `idx_employee_id` (`employee_id`),
  KEY `idx_campus_id` (`campus_id`),
  KEY `idx_status` (`status`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`campus_id`) REFERENCES `campuses`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- System settings table
CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL UNIQUE,
  `setting_value` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Activity logs table
CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `campus_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_campus_id` (`campus_id`),
  KEY `idx_action` (`action`),
  KEY `idx_created_at` (`created_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  FOREIGN KEY (`campus_id`) REFERENCES `campuses`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default campuses with correct API endpoints and keys
INSERT INTO `campuses` (`name`, `code`, `api_url`, `logo`, `address`, `phone`, `email`, `api_key`, `api_secret`, `college_code`) VALUES
('Mikwambe Campus', 'MIKWAMBE', 'https://ccohas.co.tz/sms/Students/', 'images/mikwambe.png', 'Mikwambe, Tanzania', '+255-XXX-XXXX', 'info@mikwambe.edu', 'QR_CODE', '40@Exodosqrco_mk', 'HAS139P'),
('Arusha Campus', 'ARUSHA', 'https://accohas.ac.tz/amis/Students/', 'images/arusha.png', 'Arusha, Tanzania', '+255-XXX-XXXX', 'info@arusha.edu', 'QR_CODE', '40@Exodosqrco_ar', 'REG/HAS/237'),
('Dodoma Campus', 'DODOMA', 'https://ccohasdom.ac.tz/amis/Students/', 'images/dodoma.png', 'Dodoma, Tanzania', '+255-XXX-XXXX', 'info@dodoma.edu', 'QR_CODE', '40@Exodosqrco_do', 'REG/HAS/195'),
('Kigamboni Campus', 'KIGAMBONI', 'http://kiccohas.ac.tz/kgmboni/Students/', 'images/kigamboni.png', 'Kigamboni, Tanzania', '+255-XXX-XXXX', 'info@kigamboni.edu', 'QR_CODE', '40@Exodosqrco_kg', 'HAS168P'),
('Mwanza Campus', 'MWANZA', 'https://bokatz.com/amis/Students/', 'images/mwanza.png', 'Mwanza, Tanzania', '+255-XXX-XXXX', 'info@mwanza.edu', 'QR_CODE', '40@Exodosqrco_mw', 'REG/HAS/212');

-- Insert super admin user
INSERT INTO `users` (`name`, `email`, `username`, `password`, `role`, `campus_id`) VALUES
('Super Administrator', 'admin@unified-campus.edu', 'superadmin', MD5('admin123'), 'super_admin', NULL);

-- Insert system settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
('system_name', 'Unified Campus Identity Management System', 'Name of the system'),
('system_version', '1.0.0', 'Current system version'),
('default_timezone', 'Africa/Dar_es_Salaam', 'Default system timezone'),
('session_timeout', '3600', 'Session timeout in seconds'),
('max_login_attempts', '5', 'Maximum login attempts before lockout'),
('id_card_template', 'default', 'Default ID card template'),
('qr_code_size', '200', 'QR code size in pixels');
