-- FocusBridge Part-2 Database Schema
-- Database: fb-part2
-- Compatible with MySQL 8.x / MariaDB 10.x (XAMPP)

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- Database
-- --------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `fb-part2new`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `fb-part2new`;

-- --------------------------------------------------------
-- Users & Authentication
-- Roles used by the app:
--   - student: normal student
--   - teacher: normal teacher
--   - cr: approved student (Class Representative)
-- NOTE: Admin is NOT stored in DB (fixed credentials: admin/admin).
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `student_id` VARCHAR(50) NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('student','teacher','cr') NOT NULL DEFAULT 'student',
  `department` VARCHAR(20) NULL,
  `batch` VARCHAR(20) NULL,
  `section` VARCHAR(20) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_academic` (`department`,`batch`,`section`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- CR Request Workflow
-- Student submits request -> Admin approves/rejects.
-- On approval: student promoted to role='cr'
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cr_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `request_message` TEXT NULL,
  `admin_note` TEXT NULL,
  `reviewed_by` VARCHAR(50) NULL, -- typically 'admin'
  `requested_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reviewed_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cr_requests_student` (`student_id`),
  KEY `idx_cr_requests_status` (`status`),
  CONSTRAINT `fk_cr_requests_student`
    FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Teacher Uploads: Lectures
-- Visibility rule (final design):
--   Lectures are visible to students only if they match at least one target
--   (department, batch, section) row for that lecture.
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `lectures` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NULL,
  `subject` VARCHAR(120) NOT NULL,
  `file_path` VARCHAR(500) NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `file_type` VARCHAR(20) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
  `download_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_public` TINYINT(1) NOT NULL DEFAULT 1, -- legacy flag; app should use targets
  `uploaded_by` INT UNSIGNED NOT NULL, -- teacher user_id
  `upload_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lectures_uploaded_by` (`uploaded_by`),
  KEY `idx_lectures_subject` (`subject`),
  CONSTRAINT `fk_lectures_uploaded_by`
    FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lecture_targets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lecture_id` INT UNSIGNED NOT NULL,
  `department` VARCHAR(20) NOT NULL,
  `batch` VARCHAR(20) NOT NULL,
  `section` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_lecture_target` (`lecture_id`,`department`,`batch`,`section`),
  KEY `idx_lecture_targets_filter` (`department`,`batch`,`section`),
  CONSTRAINT `fk_lecture_targets_lecture`
    FOREIGN KEY (`lecture_id`) REFERENCES `lectures` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Teacher Uploads: Assignments
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `assignments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NULL,
  `subject` VARCHAR(120) NOT NULL,
  `file_path` VARCHAR(500) NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `file_type` VARCHAR(20) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
  `due_date` DATE NOT NULL,
  `max_marks` INT UNSIGNED NOT NULL DEFAULT 0,
  `download_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_public` TINYINT(1) NOT NULL DEFAULT 1, -- legacy flag; app should use targets
  `uploaded_by` INT UNSIGNED NOT NULL, -- teacher user_id
  `upload_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_assignments_uploaded_by` (`uploaded_by`),
  KEY `idx_assignments_subject` (`subject`),
  KEY `idx_assignments_due_date` (`due_date`),
  CONSTRAINT `fk_assignments_uploaded_by`
    FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `assignment_targets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `assignment_id` INT UNSIGNED NOT NULL,
  `department` VARCHAR(20) NOT NULL,
  `batch` VARCHAR(20) NOT NULL,
  `section` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_assignment_target` (`assignment_id`,`department`,`batch`,`section`),
  KEY `idx_assignment_targets_filter` (`department`,`batch`,`section`),
  CONSTRAINT `fk_assignment_targets_assignment`
    FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- CR Content: Notices
-- Filtered by department/batch/section via helper_functions.php
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `content` TEXT NOT NULL,
  `notice_type` VARCHAR(50) NOT NULL DEFAULT 'text',
  `priority` ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `department` VARCHAR(20) NULL,
  `batch` VARCHAR(20) NULL,
  `section` VARCHAR(20) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` INT UNSIGNED NOT NULL, -- CR user_id
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notices_active` (`is_active`),
  KEY `idx_notices_priority` (`priority`),
  KEY `idx_notices_academic` (`department`,`batch`,`section`),
  KEY `idx_notices_created_by` (`created_by`),
  CONSTRAINT `fk_notices_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- CR Content: Notes Uploads
-- Filtered by department/batch/section via helper_functions.php
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uploaded_by` INT UNSIGNED NOT NULL, -- CR user_id
  `subject` VARCHAR(120) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NULL,
  `tags` VARCHAR(255) NULL,
  `file_path` VARCHAR(500) NOT NULL,
  `file_type` VARCHAR(20) NOT NULL,
  `department` VARCHAR(20) NULL,
  `batch` VARCHAR(20) NULL,
  `section` VARCHAR(20) NULL,
  `upload_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notes_uploaded_by` (`uploaded_by`),
  KEY `idx_notes_subject` (`subject`),
  KEY `idx_notes_academic` (`department`,`batch`,`section`),
  CONSTRAINT `fk_notes_uploaded_by`
    FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- CR Content: Quotes
-- Filtered by department/batch/section via helper_functions.php
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `quotes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `quote_text` TEXT NOT NULL,
  `author` VARCHAR(120) NULL,
  `category` VARCHAR(50) NOT NULL DEFAULT 'general',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `department` VARCHAR(20) NULL,
  `batch` VARCHAR(20) NULL,
  `section` VARCHAR(20) NULL,
  `created_by` INT UNSIGNED NOT NULL, -- CR user_id
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_quotes_featured` (`is_featured`),
  KEY `idx_quotes_category` (`category`),
  KEY `idx_quotes_academic` (`department`,`batch`,`section`),
  KEY `idx_quotes_created_by` (`created_by`),
  CONSTRAINT `fk_quotes_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Favorites for quotes
CREATE TABLE IF NOT EXISTS `user_favorites` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `quote_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_quote` (`user_id`,`quote_id`),
  KEY `idx_fav_quote` (`quote_id`),
  CONSTRAINT `fk_fav_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_fav_quote`
    FOREIGN KEY (`quote_id`) REFERENCES `quotes` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- CR Content: Exams / Schedules
-- Filtered by department/batch/section via helper_functions.php
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `exams` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subject` VARCHAR(120) NOT NULL,
  `exam_type` VARCHAR(50) NOT NULL DEFAULT 'exam', -- exam/assignment/tutorial/quiz
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NULL,
  `exam_date` DATE NOT NULL,
  `exam_time` TIME NOT NULL,
  `duration` INT UNSIGNED NOT NULL DEFAULT 60,
  `location` VARCHAR(120) NULL,
  `department` VARCHAR(20) NULL,
  `batch` VARCHAR(20) NULL,
  `section` VARCHAR(20) NULL,
  `status` ENUM('upcoming','ongoing','completed','cancelled') NOT NULL DEFAULT 'upcoming',
  `created_by` INT UNSIGNED NOT NULL, -- CR user_id
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_exams_date_status` (`exam_date`,`status`),
  KEY `idx_exams_academic` (`department`,`batch`,`section`),
  KEY `idx_exams_created_by` (`created_by`),
  CONSTRAINT `fk_exams_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Student Work Tracker (sessions)
-- Used by tracker.php + student_dashboard.php
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `subject` VARCHAR(120) NOT NULL,
  `activity_type` VARCHAR(50) NOT NULL DEFAULT 'Study',
  `notes` TEXT NULL,
  `duration` INT UNSIGNED NOT NULL DEFAULT 0, -- minutes
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sessions_user_created` (`user_id`,`created_at`),
  CONSTRAINT `fk_sessions_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Teacher Work Tracker
-- Used by teacher_work_tracker.php
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `teacher_work_sessions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `teacher_id` INT UNSIGNED NOT NULL,
  `subject` VARCHAR(120) NOT NULL,
  `activity_type` VARCHAR(80) NOT NULL,
  `notes` TEXT NULL,
  `duration` INT UNSIGNED NOT NULL DEFAULT 0, -- minutes
  `session_date` DATE NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_teacher_work_teacher_date` (`teacher_id`,`session_date`),
  CONSTRAINT `fk_teacher_work_teacher`
    FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Attendance
-- Used by attendance_sheet.php
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `attendance` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `teacher_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `subject` VARCHAR(120) NOT NULL,
  `class_date` DATE NOT NULL,
  `status` ENUM('present','absent','late','excused') NOT NULL DEFAULT 'absent',
  `notes` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_attendance_row` (`teacher_id`,`student_id`,`subject`,`class_date`),
  KEY `idx_attendance_teacher_date` (`teacher_id`,`class_date`),
  KEY `idx_attendance_student_date` (`student_id`,`class_date`),
  CONSTRAINT `fk_attendance_teacher`
    FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attendance_student`
    FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Optional seed examples (safe to delete)
-- --------------------------------------------------------
-- INSERT INTO users (name, email, student_id, password, role, department, batch, section)
-- VALUES ('Demo Student', 'student@example.com', 'S-001', '$2y$10$replace_with_hash', 'student', 'CSE', '60', 'A');


