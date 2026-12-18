<?php
/**
 * MEDHA — PDO Database Connection
 */

require_once __DIR__ . '/config.php';

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
          if ($pdo === null) {
        $host = trim((string)DB_HOST);
        $port = (int)DB_PORT;
        $dbname = trim((string)DB_NAME);

        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            // Auto-ensure newer tables exist so pages never crash with Fatal error
            $pdo->exec("CREATE TABLE IF NOT EXISTS `assignments` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `classroom_id` INT UNSIGNED NOT NULL,
                `teacher_id` INT UNSIGNED NOT NULL,
                `title` VARCHAR(200) NOT NULL,
                `instructions` TEXT DEFAULT NULL,
                `due_date` DATE DEFAULT NULL,
                `submission_open` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_assign_class` (`classroom_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `assignment_submissions` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `assignment_id` INT UNSIGNED NOT NULL,
                `student_id` INT UNSIGNED NOT NULL,
                `answer_text` LONGTEXT DEFAULT NULL,
                `file_path` VARCHAR(255) DEFAULT NULL,
                `status` ENUM('submitted', 'reviewed') DEFAULT 'submitted',
                `feedback` TEXT DEFAULT NULL,
                `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY `uk_assign_student` (`assignment_id`, `student_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `tuition_posts` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `teacher_id` INT UNSIGNED NOT NULL,
                `teacher_name` VARCHAR(120) NOT NULL,
                `qualification_summary` VARCHAR(200) NOT NULL,
                `subjects` VARCHAR(255) NOT NULL,
                `class_levels` VARCHAR(255) NOT NULL,
                `teaching_mode` ENUM('Online', 'Offline', 'Both') DEFAULT 'Both',
                `location` VARCHAR(200) DEFAULT NULL,
                `schedule_days` VARCHAR(160) DEFAULT NULL,
                `monthly_fee` VARCHAR(80) DEFAULT 'Negotiable',
                `phone` VARCHAR(40) NOT NULL,
                `description` TEXT DEFAULT NULL,
                `is_active` TINYINT(1) DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_tuition_teacher` (`teacher_id`),
                INDEX `idx_tuition_active` (`is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                } catch (PDOException $e) {
            die('Database connection failed: ' . $e->getMessage());
        }
    }
    return $pdo;
}

