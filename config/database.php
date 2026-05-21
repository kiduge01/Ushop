<?php
// config/database.php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'uduvi_shop');

function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            // Try to create the database
            $tmp = new mysqli(DB_HOST, DB_USER, DB_PASS);
            if ($tmp->connect_error) {
                die('<div style="font-family:sans-serif;padding:40px;color:#c0392b;background:#fff5f5;border-radius:8px;margin:40px auto;max-width:600px;">
                    <h2>⚠️ Database Connection Failed</h2>
                    <p>Could not connect to MySQL. Please ensure MySQL is running and credentials in <code>config/database.php</code> are correct.</p>
                    <p>Error: ' . htmlspecialchars($tmp->connect_error) . '</p>
                </div>');
            }
            $tmp->query("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $tmp->close();
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        }
        $conn->set_charset('utf8mb4');
        initializeDB($conn);
    }
    return $conn;
}

function initializeDB($conn) {
    $sql = "
    CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) UNIQUE NOT NULL,
        `password_hash` VARCHAR(255) NOT NULL,
        `full_name` VARCHAR(100) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;

    CREATE TABLE IF NOT EXISTS `weeks` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `week_label` VARCHAR(50) NOT NULL,
        `week_start` DATE NOT NULL,
        `week_end` DATE NOT NULL,
        `month` INT NOT NULL,
        `year` INT NOT NULL,
        `opening_stock_value` DECIMAL(15,2) DEFAULT 0.00,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;

    CREATE TABLE IF NOT EXISTS `purchases` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `week_id` INT NOT NULL,
        `item_name` VARCHAR(200) NOT NULL,
        `quantity` DECIMAL(15,3) NOT NULL,
        `unit` VARCHAR(50) DEFAULT 'pcs',
        `unit_cost` DECIMAL(15,2) NOT NULL,
        `total_cost` DECIMAL(15,2) NOT NULL,
        `purchase_date` DATE NOT NULL,
        `notes` TEXT,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`week_id`) REFERENCES `weeks`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB;

    CREATE TABLE IF NOT EXISTS `sales` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `week_id` INT NOT NULL,
        `total_amount` DECIMAL(15,2) NOT NULL,
        `sale_date` DATE NOT NULL,
        `notes` TEXT,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`week_id`) REFERENCES `weeks`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB;

    CREATE TABLE IF NOT EXISTS `remains` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `week_id` INT NOT NULL UNIQUE,
        `total_sales` DECIMAL(15,2) DEFAULT 0.00,
        `total_purchases` DECIMAL(15,2) DEFAULT 0.00,
        `gross_profit` DECIMAL(15,2) DEFAULT 0.00,
        `amount_to_restock` DECIMAL(15,2) DEFAULT 0.00,
        `amount_to_manager` DECIMAL(15,2) DEFAULT 0.00,
        `payment_method` ENUM('cash','mobile','both') DEFAULT 'cash',
        `cash_amount` DECIMAL(15,2) DEFAULT 0.00,
        `mobile_amount` DECIMAL(15,2) DEFAULT 0.00,
        `savings` DECIMAL(15,2) DEFAULT 0.00,
        `extra_notes` TEXT,
        `settled_at` TIMESTAMP NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`week_id`) REFERENCES `weeks`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB;

    CREATE TABLE IF NOT EXISTS `monthly_summary` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `month` INT NOT NULL,
        `year` INT NOT NULL,
        `total_sales` DECIMAL(15,2) DEFAULT 0.00,
        `total_purchases` DECIMAL(15,2) DEFAULT 0.00,
        `total_profit` DECIMAL(15,2) DEFAULT 0.00,
        `total_to_manager` DECIMAL(15,2) DEFAULT 0.00,
        `total_savings` DECIMAL(15,2) DEFAULT 0.00,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `month_year` (`month`, `year`)
    ) ENGINE=InnoDB;
    ";

    foreach (explode(';', $sql) as $query) {
        $query = trim($query);
        if (!empty($query)) {
            $conn->query($query);
        }
    }

    // Insert default admin user if not exists
    $check = $conn->query("SELECT id FROM users LIMIT 1");
    if ($check && $check->num_rows === 0) {
        $hash = password_hash('admin123', PASSWORD_BCRYPT);
        $conn->query("INSERT INTO users (username, password_hash, full_name) VALUES ('admin', '$hash', 'Shop Manager')");
    }
}