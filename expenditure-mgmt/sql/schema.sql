-- =====================================================================
-- Daily Expenditure Management System - Schema
-- MySQL 5.7+ / MariaDB 10+
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `expenditure_db`
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE `expenditure_db`;

-- ---------------------------------------------------------------------
-- Users
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `expenditures`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `name`       VARCHAR(100)  NOT NULL,
    `email`      VARCHAR(150)  NOT NULL UNIQUE,
    `password`   VARCHAR(255)  NOT NULL,
    `role`       ENUM('admin','operator') NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (`role`)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Expenditures
-- ---------------------------------------------------------------------
CREATE TABLE `expenditures` (
    `id`                INT AUTO_INCREMENT PRIMARY KEY,
    `head`              VARCHAR(150) NOT NULL,
    `description`       TEXT NULL,
    `amount`            DECIMAL(12,2) NOT NULL,
    `bill_file`         VARCHAR(255) NULL,
    `operator_id`       INT NOT NULL,
    `status`            ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    `admin_id`          INT NULL,
    `admin_remarks`     TEXT NULL,
    `approved_at`       TIMESTAMP NULL,
    `payment_status`    ENUM('pending','paid') NOT NULL DEFAULT 'pending',
    `expenditure_date`  DATE NOT NULL,
    `created_at`        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_exp_operator FOREIGN KEY (`operator_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT fk_exp_admin    FOREIGN KEY (`admin_id`)    REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX (`head`),
    INDEX (`status`),
    INDEX (`payment_status`),
    INDEX (`expenditure_date`)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Payments
-- ---------------------------------------------------------------------
CREATE TABLE `payments` (
    `id`                INT AUTO_INCREMENT PRIMARY KEY,
    `expenditure_id`    INT NOT NULL,
    `amount`            DECIMAL(12,2) NOT NULL,
    `payment_method`    VARCHAR(50) NULL,
    `reference_number`  VARCHAR(100) NULL,
    `payment_date`      DATE NOT NULL,
    `notes`             TEXT NULL,
    `paid_by`           INT NOT NULL,
    `created_at`        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pay_exp   FOREIGN KEY (`expenditure_id`) REFERENCES `expenditures`(`id`) ON DELETE CASCADE,
    CONSTRAINT fk_pay_admin FOREIGN KEY (`paid_by`)        REFERENCES `users`(`id`),
    INDEX (`payment_date`)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Seed default users
-- Passwords below are BCrypt hashes.
--   admin@expense.com    -> Admin@123
--   operator@expense.com -> Operator@123
--
-- If your MySQL cannot handle these hashes, run `php sql/seed.php` from
-- the CLI to insert freshly generated hashes.
-- ---------------------------------------------------------------------
INSERT INTO `users` (`name`, `email`, `password`, `role`) VALUES
('Administrator', 'admin@expense.com',    '$2y$10$JIWJ7Xc7yv1kO2Ay0oW4wu2Ka.zk7ZbrDCq1O2QfN8T04X0RyOZK.', 'admin'),
('Operator One',  'operator@expense.com', '$2y$10$AKz.yjkYhAyPKwYyAOX18OZ4dyF/GtM.hMuTZ.WsfAtqQ.7NnCPdi', 'operator');

-- ---------------------------------------------------------------------
-- Sample expenditures (optional demo data)
-- ---------------------------------------------------------------------
INSERT INTO `expenditures` (`head`, `description`, `amount`, `operator_id`, `status`, `admin_id`, `approved_at`, `payment_status`, `expenditure_date`) VALUES
('Office Supplies', 'Stationery and printer paper', 2450.00, 2, 'approved', 1, NOW(), 'paid',    CURDATE() - INTERVAL 5 DAY),
('Fuel',            'Diesel for delivery van',      3800.00, 2, 'approved', 1, NOW(), 'pending', CURDATE() - INTERVAL 3 DAY),
('Internet Bill',   'Monthly broadband',            1499.00, 2, 'approved', 1, NOW(), 'paid',    CURDATE() - INTERVAL 10 DAY),
('Repairs',         'AC servicing',                 1200.00, 2, 'pending',  NULL, NULL, 'pending', CURDATE() - INTERVAL 1 DAY);

INSERT INTO `payments` (`expenditure_id`, `amount`, `payment_method`, `reference_number`, `payment_date`, `paid_by`) VALUES
(1, 2450.00, 'UPI',           'UPI-0001-XYZ',  CURDATE() - INTERVAL 4 DAY, 1),
(3, 1499.00, 'Bank Transfer', 'NEFT-88221',    CURDATE() - INTERVAL 9 DAY, 1);
