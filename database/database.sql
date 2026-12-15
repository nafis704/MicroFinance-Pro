-- ==========================================================
-- MicroFinance Pro - NGO Microfinance Field Officer System
-- Course: CSE 315 - Software Engineering (Group 08)
-- Database Schema & Realistic Fictional Seed Data
-- ==========================================================

CREATE DATABASE IF NOT EXISTS `microfinance_pro`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `microfinance_pro`;

-- ----------------------------------------------------------
-- 1. USERS TABLE (Branch Managers & Field Officers)
-- Demo password for all accounts: "password"
-- ----------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `username` VARCHAR(60) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('branch_manager', 'field_officer') NOT NULL DEFAULT 'field_officer',
  `phone` VARCHAR(30) DEFAULT NULL,
  `branch_name` VARCHAR(100) NOT NULL DEFAULT 'Dhaka Central Branch',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 2. BORROWERS TABLE
-- ----------------------------------------------------------
CREATE TABLE `borrowers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `borrower_code` VARCHAR(30) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  `assigned_officer_id` INT UNSIGNED NOT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_borrowers_code` (`borrower_code`),
  KEY `idx_borrowers_officer` (`assigned_officer_id`),
  KEY `idx_borrowers_name` (`full_name`),
  CONSTRAINT `fk_borrowers_officer` FOREIGN KEY (`assigned_officer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 3. LOANS TABLE
-- ----------------------------------------------------------
CREATE TABLE `loans` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `loan_code` VARCHAR(30) NOT NULL,
  `borrower_id` INT UNSIGNED NOT NULL,
  `officer_id` INT UNSIGNED NOT NULL,
  `loan_amount` DECIMAL(12,2) NOT NULL,
  `total_repayable` DECIMAL(12,2) NOT NULL,
  `instalment_amount` DECIMAL(12,2) NOT NULL,
  `total_paid` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `remaining_balance` DECIMAL(12,2) NOT NULL,
  `start_date` DATE NOT NULL,
  `due_date` DATE NOT NULL,
  `next_due_date` DATE DEFAULT NULL,
  `status` ENUM('active', 'completed', 'overdue') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_loans_code` (`loan_code`),
  KEY `idx_loans_borrower` (`borrower_id`),
  KEY `idx_loans_officer` (`officer_id`),
  KEY `idx_loans_status` (`status`),
  KEY `idx_loans_next_due` (`next_due_date`),
  CONSTRAINT `fk_loans_borrower` FOREIGN KEY (`borrower_id`) REFERENCES `borrowers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_loans_officer` FOREIGN KEY (`officer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 4. PAYMENTS TABLE
-- ----------------------------------------------------------
CREATE TABLE `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `transaction_uuid` CHAR(36) NOT NULL,
  `receipt_number` VARCHAR(40) NOT NULL,
  `loan_id` INT UNSIGNED NOT NULL,
  `borrower_id` INT UNSIGNED NOT NULL,
  `officer_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `payment_date` DATE NOT NULL,
  `payment_method` ENUM('cash', 'mobile_money', 'bank_transfer') NOT NULL DEFAULT 'cash',
  `sync_status` ENUM('synced', 'pending', 'failed') NOT NULL DEFAULT 'synced',
  `is_offline` TINYINT(1) NOT NULL DEFAULT 0,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payments_uuid` (`transaction_uuid`),
  UNIQUE KEY `uq_payments_receipt` (`receipt_number`),
  KEY `idx_payments_loan` (`loan_id`),
  KEY `idx_payments_borrower` (`borrower_id`),
  KEY `idx_payments_officer` (`officer_id`),
  KEY `idx_payments_date` (`payment_date`),
  CONSTRAINT `fk_payments_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_borrower` FOREIGN KEY (`borrower_id`) REFERENCES `borrowers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_officer` FOREIGN KEY (`officer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 5. NOTIFICATIONS TABLE
-- ----------------------------------------------------------
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `borrower_id` INT UNSIGNED DEFAULT NULL,
  `type` ENUM('payment_confirmation', 'overdue_reminder', 'sync_success', 'sync_failure') NOT NULL,
  `channel` ENUM('in_app', 'sms_simulated') NOT NULL DEFAULT 'in_app',
  `title` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user` (`user_id`),
  KEY `idx_notifications_borrower` (`borrower_id`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_notifications_borrower` FOREIGN KEY (`borrower_id`) REFERENCES `borrowers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 6. SYNC LOGS TABLE
-- ----------------------------------------------------------
CREATE TABLE `sync_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `officer_id` INT UNSIGNED NOT NULL,
  `transaction_uuid` CHAR(36) NOT NULL,
  `action` VARCHAR(50) NOT NULL DEFAULT 'offline_payment_sync',
  `status` ENUM('success', 'duplicate', 'failed') NOT NULL,
  `details` VARCHAR(255) DEFAULT NULL,
  `synced_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sync_officer` (`officer_id`),
  KEY `idx_sync_uuid` (`transaction_uuid`),
  CONSTRAINT `fk_sync_officer` FOREIGN KEY (`officer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- SEED DATA (1 Branch Manager, 3 Field Officers, 15 Borrowers)
-- Password for all demo users: "password"
-- ==========================================================

INSERT INTO `users` (`id`, `full_name`, `username`, `email`, `password_hash`, `role`, `phone`, `branch_name`, `status`) VALUES
(1, 'Tariqul Islam', 'manager1', 'manager@microfinancepro.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'branch_manager', '+8801711000001', 'Dhaka Central Branch', 'active'),
(2, 'Farhana Akter', 'officer1', 'farhana@microfinancepro.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'field_officer', '+8801711000002', 'Dhaka Central Branch', 'active'),
(3, 'Mahmudul Hasan', 'officer2', 'mahmudul@microfinancepro.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'field_officer', '+8801711000003', 'Dhaka Central Branch', 'active'),
(4, 'Nusrat Jahan', 'officer3', 'nusrat@microfinancepro.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'field_officer', '+8801711000004', 'Dhaka Central Branch', 'active');

INSERT INTO `borrowers` (`id`, `borrower_code`, `full_name`, `phone`, `address`, `assigned_officer_id`, `status`) VALUES
(1, 'BRW-1001', 'Rahima Begum', '+8801812000101', '12 Mirpur Road, Dhaka', 2, 'active'),
(2, 'BRW-1002', 'Karim Mia', '+8801812000102', '45 Mohammadpur, Dhaka', 2, 'active'),
(3, 'BRW-1003', 'Salma Khatun', '+8801812000103', '88 Savar Bazar, Dhaka', 2, 'active'),
(4, 'BRW-1004', 'Jamal Uddin', '+8801812000104', '19Uttara Sector 7, Dhaka', 2, 'active'),
(5, 'BRW-1005', 'Amina Bibi', '+8801812000105', '34 Badda Link Road, Dhaka', 2, 'active'),
(6, 'BRW-1006', 'Rafiqul Islam', '+8801812000106', '77 Rampura, Dhaka', 3, 'active'),
(7, 'BRW-1007', 'Nasrin Sultana', '+8801812000107', '23 Jatrabari, Dhaka', 3, 'active'),
(8, 'BRW-1008', 'Sohel Rana', '+8801812000108', '56 Demra, Dhaka', 3, 'active'),
(9, 'BRW-1009', 'Taslima Akter', '+8801812000109', '11 Keraniganj, Dhaka', 3, 'active'),
(10, 'BRW-1010', 'Mizanur Rahman', '+8801812000110', '92 Tongi, Gazipur', 3, 'active'),
(11, 'BRW-1011', 'Halima Begum', '+8801812000111', '14 Narayanganj Sadar', 4, 'active'),
(12, 'BRW-1012', 'Belal Hossain', '+8801812000112', '63 Fatullah, Narayanganj', 4, 'active'),
(13, 'BRW-1013', 'Roksana Parvin', '+8801812000113', '29 Ashulia, Savar', 4, 'active'),
(14, 'BRW-1014', 'kamrul Hasan', '+8801812000114', '41 Dhamrai, Dhaka', 4, 'active'),
(15, 'BRW-1015', 'Shirin Akter', '+8801812000115', '08 Gazipur Chowrasta', 4, 'active');

INSERT INTO `loans` (`id`, `loan_code`, `borrower_id`, `officer_id`, `loan_amount`, `total_repayable`, `instalment_amount`, `total_paid`, `remaining_balance`, `start_date`, `due_date`, `next_due_date`, `status`) VALUES
(1, 'LN-2026-001', 1, 2, 20000.00, 22000.00, 1100.00, 8800.00, 13200.00, '2026-09-01', '2027-02-01', '2026-12-20', 'active'),
(2, 'LN-2026-002', 2, 2, 15000.00, 16500.00, 1100.00, 16500.00, 0.00, '2026-06-01', '2026-11-01', NULL, 'completed'),
(3, 'LN-2026-003', 3, 2, 30000.00, 33000.00, 1650.00, 6600.00, 26400.00, '2026-08-15', '2027-01-15', '2026-12-01', 'overdue'),
(4, 'LN-2026-004', 4, 2, 25000.00, 27500.00, 1375.00, 11000.00, 16500.00, '2026-09-10', '2027-02-10', '2026-12-22', 'active'),
(5, 'LN-2026-005', 5, 2, 10000.00, 11000.00, 550.00, 2200.00, 8800.00, '2026-10-01', '2027-03-01', '2026-12-05', 'overdue'),
(6, 'LN-2026-006', 6, 3, 40000.00, 44000.00, 2200.00, 17600.00, 26400.00, '2026-08-01', '2027-01-01', '2026-12-18', 'active'),
(7, 'LN-2026-007', 7, 3, 18000.00, 19800.00, 990.00, 19800.00, 0.00, '2026-05-15', '2026-10-15', NULL, 'completed'),
(8, 'LN-2026-008', 8, 3, 22000.00, 24200.00, 1210.00, 4840.00, 19360.00, '2026-09-20', '2027-02-20', '2026-12-03', 'overdue'),
(9, 'LN-2026-009', 9, 3, 12000.00, 13200.00, 660.00, 5280.00, 7920.00, '2026-10-05', '2027-03-05', '2026-12-25', 'active'),
(10, 'LN-2026-010', 10, 3, 35000.00, 38500.00, 1925.00, 11550.00, 26950.00, '2026-09-01', '2027-02-01', '2026-12-21', 'active'),
(11, 'LN-2026-011', 11, 4, 28000.00, 30800.00, 1540.00, 9240.00, 21560.00, '2026-09-12', '2027-02-12', '2026-12-19', 'active'),
(12, 'LN-2026-012', 12, 4, 16000.00, 17600.00, 880.00, 3520.00, 14080.00, '2026-10-10', '2027-03-10', '2026-12-02', 'overdue'),
(13, 'LN-2026-013', 13, 4, 20000.00, 22000.00, 1100.00, 22000.00, 0.00, '2026-05-01', '2026-10-01', NULL, 'completed'),
(14, 'LN-2026-014', 14, 4, 24000.00, 26400.00, 1320.00, 7920.00, 18480.00, '2026-09-25', '2027-02-25', '2026-12-24', 'active'),
(15, 'LN-2026-015', 15, 4, 15000.00, 16500.00, 825.00, 4950.00, 11550.00, '2026-10-15', '2027-03-15', '2026-12-26', 'active');

INSERT INTO `payments` (`transaction_uuid`, `receipt_number`, `loan_id`, `borrower_id`, `officer_id`, `amount`, `payment_date`, `payment_method`, `sync_status`, `is_offline`, `notes`) VALUES
('550e8400-e29b-41d4-a716-446655440001', 'RCP-20261201-001', 1, 1, 2, 1100.00, '2026-12-01', 'cash', 'synced', 0, 'Weekly instalment collected'),
('550e8400-e29b-41d4-a716-446655440002', 'RCP-20261208-002', 1, 1, 2, 1100.00, '2026-12-08', 'cash', 'synced', 1, 'Collected offline in field'),
('550e8400-e29b-41d4-a716-446655440003', 'RCP-20261209-003', 4, 4, 2, 1375.00, '2026-12-09', 'cash', 'synced', 0, 'On-time instalment'),
('550e8400-e29b-41d4-a716-446655440004', 'RCP-20261210-004', 6, 6, 3, 2200.00, '2026-12-10', 'mobile_money', 'synced', 0, 'bKash transfer verified'),
('550e8400-e29b-41d4-a716-446655440005', 'RCP-20261211-005', 9, 9, 3, 660.00, '2026-12-11', 'cash', 'synced', 1, 'Synced from offline queue'),
('550e8400-e29b-41d4-a716-446655440006', 'RCP-20261212-006', 10, 10, 3, 1925.00, '2026-12-12', 'cash', 'synced', 0, 'Regular collection'),
('550e8400-e29b-41d4-a716-446655440007', 'RCP-20261213-007', 11, 11, 4, 1540.00, '2026-12-13', 'cash', 'synced', 0, 'Regular collection'),
('550e8400-e29b-41d4-a716-446655440008', 'RCP-20261214-008', 14, 14, 4, 1320.00, '2026-12-14', 'cash', 'synced', 1, 'Collected offline in Dhamrai'),
('550e8400-e29b-41d4-a716-446655440009', 'RCP-20261215-009', 15, 15, 4, 825.00, '2026-12-15', 'cash', 'synced', 0, 'Collected at Gazipur Chowrasta');

INSERT INTO `notifications` (`user_id`, `borrower_id`, `type`, `channel`, `title`, `message`, `is_read`) VALUES
(2, 1, 'payment_confirmation', 'sms_simulated', 'SMS Confirmation Sent (Simulated)', 'Dear Rahima Begum, your instalment of BDT 1,100.00 (Receipt: RCP-20261208-002) has been received.', 0),
(2, 3, 'overdue_reminder', 'sms_simulated', 'Overdue Reminder (Simulated)', 'Dear Salma Khatun, your loan LN-2026-003 instalment of BDT 1,650.00 was due on 2026-12-01.', 0),
(1, NULL, 'sync_success', 'in_app', 'Offline Sync Completed', 'Field Officer Farhana Akter synced 1 offline transaction.', 1);

INSERT INTO `sync_logs` (`officer_id`, `transaction_uuid`, `action`, `status`, `details`) VALUES
(2, '550e8400-e29b-41d4-a716-446655440002', 'offline_payment_sync', 'success', 'Synced receipt RCP-20261208-002'),
(3, '550e8400-e29b-41d4-a716-446655440005', 'offline_payment_sync', 'success', 'Synced receipt RCP-20261211-005'),
(4, '550e8400-e29b-41d4-a716-446655440008', 'offline_payment_sync', 'success', 'Synced receipt RCP-20261214-008');
