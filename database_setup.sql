-- ============================================================
-- Uduvi Shop Management System — Database Setup
-- Run this in phpMyAdmin or MySQL CLI if auto-creation fails
-- ============================================================

CREATE DATABASE IF NOT EXISTS `uduvi_shop`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `uduvi_shop`;

-- Users table
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `username`      VARCHAR(50) UNIQUE NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name`     VARCHAR(100) NOT NULL,
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin: username=admin, password=admin123
INSERT IGNORE INTO `users` (`username`, `password_hash`, `full_name`)
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Shop Manager');

-- Weeks table
CREATE TABLE IF NOT EXISTS `weeks` (
  `id`                  INT AUTO_INCREMENT PRIMARY KEY,
  `week_label`          VARCHAR(50) NOT NULL,
  `week_start`          DATE NOT NULL,
  `week_end`            DATE NOT NULL,
  `month`               INT NOT NULL,
  `year`                INT NOT NULL,
  `opening_stock_value` DECIMAL(15,2) DEFAULT 0.00,
  `created_at`          TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Purchases table
CREATE TABLE IF NOT EXISTS `purchases` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `week_id`       INT NOT NULL,
  `item_name`     VARCHAR(200) NOT NULL,
  `quantity`      DECIMAL(15,3) NOT NULL,
  `unit`          VARCHAR(50) DEFAULT 'pcs',
  `unit_cost`     DECIMAL(15,2) NOT NULL,
  `total_cost`    DECIMAL(15,2) NOT NULL,
  `purchase_date` DATE NOT NULL,
  `notes`         TEXT,
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`week_id`) REFERENCES `weeks`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sales table
CREATE TABLE IF NOT EXISTS `sales` (
  `id`           INT AUTO_INCREMENT PRIMARY KEY,
  `week_id`      INT NOT NULL,
  `item_name`    VARCHAR(200) NOT NULL,
  `quantity`     DECIMAL(15,3) NOT NULL,
  `unit`         VARCHAR(50) DEFAULT 'pcs',
  `unit_price`   DECIMAL(15,2) NOT NULL,
  `total_amount` DECIMAL(15,2) NOT NULL,
  `sale_date`    DATE NOT NULL,
  `notes`        TEXT,
  `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`week_id`) REFERENCES `weeks`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Expenses table
CREATE TABLE IF NOT EXISTS `expenses` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `week_id`       INT NOT NULL,
  `expense_name`  VARCHAR(200) NOT NULL,
  `category`      VARCHAR(100) DEFAULT 'other',
  `amount`        DECIMAL(15,2) NOT NULL,
  `expense_date`  DATE NOT NULL,
  `notes`         TEXT,
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`week_id`) REFERENCES `weeks`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Remains / Weekend Settlement table
CREATE TABLE IF NOT EXISTS `remains` (
  `id`                INT AUTO_INCREMENT PRIMARY KEY,
  `week_id`           INT NOT NULL UNIQUE,
  `total_sales`       DECIMAL(15,2) DEFAULT 0.00,
  `total_purchases`   DECIMAL(15,2) DEFAULT 0.00,
  `total_expenses`    DECIMAL(15,2) DEFAULT 0.00,
  `gross_profit`      DECIMAL(15,2) DEFAULT 0.00,
  `amount_to_restock` DECIMAL(15,2) DEFAULT 0.00,
  `amount_to_manager` DECIMAL(15,2) DEFAULT 0.00,
  `payment_method`    ENUM('cash','mobile','both') DEFAULT 'cash',
  `cash_amount`       DECIMAL(15,2) DEFAULT 0.00,
  `mobile_amount`     DECIMAL(15,2) DEFAULT 0.00,
  `savings`           DECIMAL(15,2) DEFAULT 0.00,
  `extra_notes`       TEXT,
  `settled_at`        TIMESTAMP NULL,
  `created_at`        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`week_id`) REFERENCES `weeks`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Monthly summary cache (optional, computed dynamically in app)
CREATE TABLE IF NOT EXISTS `monthly_summary` (
  `id`              INT AUTO_INCREMENT PRIMARY KEY,
  `month`           INT NOT NULL,
  `year`            INT NOT NULL,
  `total_sales`     DECIMAL(15,2) DEFAULT 0.00,
  `total_purchases` DECIMAL(15,2) DEFAULT 0.00,
  `total_profit`    DECIMAL(15,2) DEFAULT 0.00,
  `total_to_manager`DECIMAL(15,2) DEFAULT 0.00,
  `total_savings`   DECIMAL(15,2) DEFAULT 0.00,
  `updated_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `month_year` (`month`, `year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add total_expenses column to remains table if it doesn't exist
ALTER TABLE `remains` ADD COLUMN `total_expenses` DECIMAL(15,2) DEFAULT 0.00 AFTER `total_purchases`;

-- Update existing rows with total_expenses from expenses table
UPDATE remains 
SET total_expenses = (
  SELECT COALESCE(SUM(amount), 0) 
  FROM expenses 
  WHERE week_id = remains.week_id
);

-- Update gross_profit to include expenses: Sales - (Purchases + Expenses)
UPDATE remains 
SET gross_profit = total_sales - (total_purchases + total_expenses);
