<?php

declare(strict_types=1);

$dbHost = getenv('SSBOOK_DB_HOST') ?: 'localhost';
$dbUser = getenv('SSBOOK_DB_USER') ?: 'root';
$dbPass = getenv('SSBOOK_DB_PASS') ?: '';
$dbName = getenv('SSBOOK_DB_NAME') ?: 'ssbook';

mysqli_report(MYSQLI_REPORT_OFF);

$conn = @mysqli_connect($dbHost, $dbUser, $dbPass);
if (!$conn) {
    http_response_code(500);
    die('Database server connection failed. Please ensure MySQL/MariaDB is running.');
}

mysqli_set_charset($conn, 'utf8mb4');

$escapedDb = mysqli_real_escape_string($conn, $dbName);
if (!@mysqli_select_db($conn, $dbName)) {
    mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS `{$escapedDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    if (!mysqli_select_db($conn, $dbName)) {
        http_response_code(500);
        die('Failed to select or create the ssbook database.');
    }
}

/**
 * Ensures all required tables and columns exist without harming existing rows.
 */
function ensure_ssbook_schema(mysqli $conn): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $ordersCheck = mysqli_query($conn, "SHOW TABLES LIKE 'orders'");
    $booksColCheck = mysqli_query($conn, "SHOW COLUMNS FROM `books` LIKE 'status'");
    $usersColCheck = mysqli_query($conn, "SHOW COLUMNS FROM `users` LIKE 'department'");

    if (
        $ordersCheck && mysqli_num_rows($ordersCheck) > 0 &&
        $booksColCheck && mysqli_num_rows($booksColCheck) > 0 &&
        $usersColCheck && mysqli_num_rows($usersColCheck) > 0
    ) {
        return;
    }

    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `users` (
        `id` INT NOT NULL AUTO_INCREMENT,
        `fullname` VARCHAR(100) NOT NULL,
        `email` VARCHAR(100) NOT NULL,
        `password` VARCHAR(255) NOT NULL,
        `department` VARCHAR(100) NOT NULL DEFAULT 'Computer Science (CSE)',
        `phone` VARCHAR(30) NOT NULL DEFAULT '',
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `books` (
        `id` INT NOT NULL AUTO_INCREMENT,
        `user_id` INT NULL,
        `title` VARCHAR(200) NOT NULL,
        `author` VARCHAR(150) NOT NULL DEFAULT 'Unknown Author',
        `isbn` VARCHAR(50) NOT NULL,
        `category` VARCHAR(100) NOT NULL DEFAULT 'General / Other',
        `price` DECIMAL(10,2) NOT NULL,
        `bulk_price` DECIMAL(10,2) NULL DEFAULT NULL,
        `condition_type` VARCHAR(50) NOT NULL,
        `description` TEXT NULL,
        `image` VARCHAR(255) NULL DEFAULT NULL,
        `image_path` VARCHAR(255) NOT NULL DEFAULT '',
        `status` VARCHAR(20) NOT NULL DEFAULT 'available',
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $userColumns = [
        'department' => "VARCHAR(100) NOT NULL DEFAULT 'Computer Science (CSE)'",
        'phone' => "VARCHAR(30) NOT NULL DEFAULT ''",
        'created_at' => "TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP",
    ];
    foreach ($userColumns as $col => $def) {
        $res = mysqli_query($conn, "SHOW COLUMNS FROM `users` LIKE '{$col}'");
        if ($res && mysqli_num_rows($res) === 0) {
            mysqli_query($conn, "ALTER TABLE `users` ADD COLUMN `{$col}` {$def}");
        }
    }

    // Ensure password column can hold bcrypt hashes (255 chars)
    mysqli_query($conn, "ALTER TABLE `users` MODIFY COLUMN `password` VARCHAR(255) NOT NULL");

    $bookColumns = [
        'user_id' => "INT NULL",
        'author' => "VARCHAR(150) NOT NULL DEFAULT 'Unknown Author'",
        'category' => "VARCHAR(100) NOT NULL DEFAULT 'General / Other'",
        'bulk_price' => "DECIMAL(10,2) NULL DEFAULT NULL",
        'description' => "TEXT NULL",
        'image_path' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'status' => "VARCHAR(20) NOT NULL DEFAULT 'available'",
        'created_at' => "TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP",
    ];
    foreach ($bookColumns as $col => $def) {
        $res = mysqli_query($conn, "SHOW COLUMNS FROM `books` LIKE '{$col}'");
        if ($res && mysqli_num_rows($res) === 0) {
            mysqli_query($conn, "ALTER TABLE `books` ADD COLUMN `{$col}` {$def}");
        }
    }

    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `wishlist` (
        `id` INT NOT NULL AUTO_INCREMENT,
        `user_id` INT NOT NULL,
        `book_id` INT NOT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_wishlist_user_book` (`user_id`, `book_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `orders` (
        `id` INT NOT NULL AUTO_INCREMENT,
        `book_id` INT NOT NULL,
        `buyer_id` INT NOT NULL,
        `seller_id` INT NULL,
        `quantity_type` VARCHAR(20) NOT NULL DEFAULT 'single',
        `offered_price` DECIMAL(10,2) NOT NULL,
        `message` TEXT NULL,
        `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

ensure_ssbook_schema($conn);
