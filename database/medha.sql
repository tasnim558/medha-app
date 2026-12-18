-- MEDHA — AI Powered Education Platform
-- Database Schema (MySQL 8+ / MariaDB compatible for XAMPP & InfinityFree)
-- Database Name: medha



-- 1. Users Table (Only TWO roles: student, teacher)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `role` ENUM('student', 'teacher') NOT NULL,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(160) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(30) DEFAULT NULL,
    `avatar` VARCHAR(255) DEFAULT NULL,
    `remember_token` VARCHAR(100) DEFAULT NULL,
    `reset_token` VARCHAR(100) DEFAULT NULL,
    `reset_expires_at` DATETIME DEFAULT NULL,
    `preferred_lang` ENUM('en', 'bn') DEFAULT 'en',
    `preferred_theme` ENUM('light', 'dark') DEFAULT 'light',
    `sound_enabled` TINYINT(1) DEFAULT 1,
    `sound_volume` TINYINT UNSIGNED DEFAULT 50,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_role` (`role`),
    INDEX `idx_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Student Profiles
CREATE TABLE IF NOT EXISTS `student_profiles` (
    `user_id` INT UNSIGNED PRIMARY KEY,
    `education_level` VARCHAR(80) NOT NULL,
    `class_semester` VARCHAR(80) NOT NULL,
    `bio` TEXT DEFAULT NULL,
    CONSTRAINT `fk_student_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Teacher Profiles
CREATE TABLE IF NOT EXISTS `teacher_profiles` (
    `user_id` INT UNSIGNED PRIMARY KEY,
    `qualification` VARCHAR(120) NOT NULL,
    `institution` VARCHAR(160) NOT NULL,
    `current_study_status` VARCHAR(120) NOT NULL,
    `teaching_subjects` VARCHAR(255) NOT NULL,
    `teaching_classes` VARCHAR(255) NOT NULL,
    `teaching_experience` VARCHAR(80) NOT NULL,
    `bio` TEXT DEFAULT NULL,
    CONSTRAINT `fk_teacher_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Classrooms
CREATE TABLE IF NOT EXISTS `classrooms` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `teacher_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `subject` VARCHAR(100) NOT NULL,
    `class_level` VARCHAR(80) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `join_code` VARCHAR(16) NOT NULL UNIQUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_classrooms_teacher` (`teacher_id`),
    CONSTRAINT `fk_classroom_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Classroom Enrollments
CREATE TABLE IF NOT EXISTS `classroom_enrollments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `classroom_id` INT UNSIGNED NOT NULL,
    `student_id` INT UNSIGNED NOT NULL,
    `joined_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_classroom_student` (`classroom_id`, `student_id`),
    CONSTRAINT `fk_enroll_classroom` FOREIGN KEY (`classroom_id`) REFERENCES `classrooms`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_enroll_student` FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Announcements (Teacher -> Classroom Students)
CREATE TABLE IF NOT EXISTS `announcements` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `classroom_id` INT UNSIGNED NOT NULL,
    `teacher_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(180) NOT NULL,
    `content` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_ann_classroom` (`classroom_id`),
    CONSTRAINT `fk_ann_classroom` FOREIGN KEY (`classroom_id`) REFERENCES `classrooms`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ann_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Online Classes (External Zoom / Google Meet links)
CREATE TABLE IF NOT EXISTS `online_classes` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `classroom_id` INT UNSIGNED NOT NULL,
    `teacher_id` INT UNSIGNED NOT NULL,
    `topic` VARCHAR(180) NOT NULL,
    `platform` ENUM('Zoom', 'Google Meet', 'Other') DEFAULT 'Google Meet',
    `meeting_link` VARCHAR(500) NOT NULL,
    `scheduled_at` DATETIME NOT NULL,
    `duration_minutes` SMALLINT UNSIGNED DEFAULT 60,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_online_classroom` (`classroom_id`),
    CONSTRAINT `fk_online_classroom` FOREIGN KEY (`classroom_id`) REFERENCES `classrooms`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_online_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Digital Library Books (With separate cover image & PDF file paths)
CREATE TABLE IF NOT EXISTS `books` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `teacher_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `author` VARCHAR(140) NOT NULL,
    `class_level` VARCHAR(80) NOT NULL,
    `subject` VARCHAR(100) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `cover_image_path` VARCHAR(255) DEFAULT NULL,
    `pdf_file_path` VARCHAR(255) NOT NULL,
    `downloads_count` INT UNSIGNED DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_books_teacher` (`teacher_id`),
    INDEX `idx_books_subject` (`subject`),
    INDEX `idx_books_class` (`class_level`),
    CONSTRAINT `fk_books_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Study Timeline (Student)
CREATE TABLE IF NOT EXISTS `study_timeline` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(180) NOT NULL,
    `subject` VARCHAR(100) DEFAULT NULL,
    `target_date` DATE NOT NULL,
    `status` ENUM('pending', 'in_progress', 'completed') DEFAULT 'pending',
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_timeline_student` (`student_id`),
    CONSTRAINT `fk_timeline_student` FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Study Routine (Student)
CREATE TABLE IF NOT EXISTS `study_routines` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT UNSIGNED NOT NULL,
    `day_of_week` ENUM('Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday') NOT NULL,
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `subject` VARCHAR(120) NOT NULL,
    `activity` VARCHAR(180) DEFAULT NULL,
    `is_ai_generated` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_routine_student` (`student_id`),
    CONSTRAINT `fk_routine_student` FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Student Notes
CREATE TABLE IF NOT EXISTS `notes` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(180) NOT NULL,
    `subject` VARCHAR(100) DEFAULT NULL,
    `content` LONGTEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_notes_student` (`student_id`),
    CONSTRAINT `fk_notes_student` FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Learning Evaluations (AI Quiz / Assessment Results)
CREATE TABLE IF NOT EXISTS `learning_evaluations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT UNSIGNED NOT NULL,
    `subject` VARCHAR(100) NOT NULL,
    `topic` VARCHAR(160) NOT NULL,
    `score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `total_questions` SMALLINT UNSIGNED NOT NULL DEFAULT 5,
    `ai_feedback` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_eval_student` (`student_id`),
    CONSTRAINT `fk_eval_student` FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. AI Chat Sessions & Messages (Global & Context-Aware AI)
CREATE TABLE IF NOT EXISTS `ai_chats` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(180) NOT NULL DEFAULT 'New Chat',
    `context_type` VARCHAR(50) DEFAULT 'global',
    `context_ref_id` INT UNSIGNED DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_aichat_user` (`user_id`),
    CONSTRAINT `fk_aichat_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_messages` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `chat_id` INT UNSIGNED NOT NULL,
    `sender` ENUM('user', 'ai') NOT NULL,
    `message` LONGTEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_aimsg_chat` (`chat_id`),
    CONSTRAINT `fk_aimsg_chat` FOREIGN KEY (`chat_id`) REFERENCES `ai_chats`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Notifications
CREATE TABLE IF NOT EXISTS `notifications` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(180) NOT NULL,
    `message` TEXT NOT NULL,
    `type` ENUM('info', 'success', 'warning', 'announcement', 'class') DEFAULT 'info',
    `is_read` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_notif_user` (`user_id`, `is_read`),
    CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Classroom Assignments & Submission Access Control
CREATE TABLE IF NOT EXISTS `assignments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `classroom_id` INT UNSIGNED NOT NULL,
    `teacher_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `instructions` TEXT DEFAULT NULL,
    `due_date` DATE DEFAULT NULL,
    `submission_open` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_assign_class` (`classroom_id`),
    CONSTRAINT `fk_assign_class` FOREIGN KEY (`classroom_id`) REFERENCES `classrooms`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_assign_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `assignment_submissions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `assignment_id` INT UNSIGNED NOT NULL,
    `student_id` INT UNSIGNED NOT NULL,
    `answer_text` LONGTEXT DEFAULT NULL,
    `file_path` VARCHAR(255) DEFAULT NULL,
    `status` ENUM('submitted', 'reviewed') DEFAULT 'submitted',
    `feedback` TEXT DEFAULT NULL,
    `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_assign_student` (`assignment_id`, `student_id`),
    CONSTRAINT `fk_sub_assign` FOREIGN KEY (`assignment_id`) REFERENCES `assignments`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sub_student` FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Tuition / Available to Teach Posts
CREATE TABLE IF NOT EXISTS `tuition_posts` (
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
    INDEX `idx_tuition_active` (`is_active`),
    CONSTRAINT `fk_tuition_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
