-- ============================================================
-- Daily Attendance Management System - MySQL Schema
-- ============================================================
-- Run this file in phpMyAdmin or via: mysql -u root -p < schema.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS `attendance_db`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `attendance_db`;

-- ------------------------------------------------------------
-- Admin users (Admin / Supervisor login)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(60) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('Admin','Supervisor') NOT NULL DEFAULT 'Supervisor',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Default credentials:
--   Admin       -> username: admin       password: admin123
--   Supervisor  -> username: supervisor  password: super123
INSERT INTO `admins` (`username`, `password_hash`, `role`) VALUES
  ('admin',      '$2y$10$Q9N6f8oXJp3bxz3a3hHGAOQc4n8d8e2hL7p3K2zN5sH9wJ3vG7w7C', 'Admin'),
  ('supervisor', '$2y$10$nMv0gE5xH8C0o8x5l1cJ3OQwR2vK6mE1pH8tF4zS6mB9xN0vQ2yIu', 'Supervisor')
ON DUPLICATE KEY UPDATE username = VALUES(username);

-- NOTE: Hashes above are placeholders. The included file
-- `setup_admin.php` will (re)generate proper hashes on first run.

-- ------------------------------------------------------------
-- Workers / employees (Mistry, Helper, General)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `role` ENUM('Mistry','Helper','General') NOT NULL DEFAULT 'General',
  `photo_path` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_users_name` (`name`),
  INDEX `idx_users_role` (`role`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Daily attendance records
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `attendance` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `date` DATE NOT NULL,
  `in_time` TIME DEFAULT NULL,
  `in_photo` VARCHAR(255) DEFAULT NULL,
  `out_time` TIME DEFAULT NULL,
  `out_photo` VARCHAR(255) DEFAULT NULL,
  `hazri` TINYINT NOT NULL DEFAULT 1,
  `latitude` DECIMAL(10,7) DEFAULT NULL,
  `longitude` DECIMAL(10,7) DEFAULT NULL,
  `is_manual` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_attendance_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_att_date` (`date`),
  INDEX `idx_att_user` (`user_id`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Sample workers (optional, comment out if not needed)
-- ------------------------------------------------------------
INSERT INTO `users` (`name`, `role`) VALUES
  ('Ramesh Kumar',   'Mistry'),
  ('Suresh Patel',   'Helper'),
  ('Anil Sharma',    'General'),
  ('Mahesh Yadav',   'Mistry'),
  ('Dinesh Singh',   'Helper');
