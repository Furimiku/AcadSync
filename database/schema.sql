-- Centralized Academic Scheduling and Faculty Workload Management System
-- NEUST Peñaranda Off-Campus
-- Database Schema (MySQL 8 / MariaDB 10.11+)

CREATE DATABASE IF NOT EXISTS `acadsync_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `acadsync_db`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `document_generations`;
DROP TABLE IF EXISTS `schedule_change_logs`;
DROP TABLE IF EXISTS `official_time_entries`;
DROP TABLE IF EXISTS `official_time_records`;
DROP TABLE IF EXISTS `faculty_other_assignments`;
DROP TABLE IF EXISTS `schedule_faculty`;
DROP TABLE IF EXISTS `schedules`;
DROP TABLE IF EXISTS `faculty_loads`;
DROP TABLE IF EXISTS `course_offerings`;
DROP TABLE IF EXISTS `academic_periods`;
DROP TABLE IF EXISTS `subjects`;
DROP TABLE IF EXISTS `rooms`;
DROP TABLE IF EXISTS `sections`;
DROP TABLE IF EXISTS `programs`;
DROP TABLE IF EXISTS `faculty`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'faculty', 'program_head', 'viewer') NOT NULL DEFAULT 'viewer',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `faculty` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `employee_number` VARCHAR(50) NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `position` VARCHAR(100) NOT NULL DEFAULT 'Instructor I',
    `employment_status` VARCHAR(80) NOT NULL DEFAULT 'Full-Time',
    `field_of_specialization` VARCHAR(150) NOT NULL DEFAULT '',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_faculty_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `programs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(30) NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_programs_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sections` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `program_id` INT UNSIGNED NOT NULL,
    `year_level` TINYINT UNSIGNED NOT NULL,
    `section_name` VARCHAR(50) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_section_program_year_name` (`program_id`, `year_level`, `section_name`),
    CONSTRAINT `fk_sections_program` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rooms` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `room_code` VARCHAR(50) NOT NULL,
    `building` VARCHAR(100) NULL,
    `capacity` SMALLINT UNSIGNED NULL,
    `room_type` ENUM('classroom', 'laboratory', 'lecture_hall', 'other') NOT NULL DEFAULT 'classroom',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_rooms_code` (`room_code`),
    KEY `idx_rooms_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `subjects` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `subject_code` VARCHAR(40) NOT NULL,
    `subject_name` VARCHAR(180) NOT NULL,
    `units` DECIMAL(4,2) NOT NULL DEFAULT 3.00,
    `duration_mode` ENUM('fixed', 'unit_based') NOT NULL DEFAULT 'unit_based',
    `default_duration_minutes` SMALLINT UNSIGNED NULL,
    `session_type` ENUM('lecture', 'laboratory', 'other') NOT NULL DEFAULT 'lecture',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_subjects_code` (`subject_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `academic_periods` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `academic_year_label` VARCHAR(30) NOT NULL,
    `semester` VARCHAR(40) NOT NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `status` ENUM('draft', 'active', 'archived') NOT NULL DEFAULT 'draft',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_academic_period` (`academic_year_label`, `semester`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `course_offerings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `subject_id` INT UNSIGNED NOT NULL,
    `section_id` INT UNSIGNED NOT NULL,
    `academic_period_id` INT UNSIGNED NOT NULL,
    `offering_code` VARCHAR(50) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_offering_subject_section_period` (`subject_id`, `section_id`, `academic_period_id`),
    KEY `idx_offerings_period` (`academic_period_id`),
    KEY `idx_offerings_section` (`section_id`),
    CONSTRAINT `fk_offerings_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_offerings_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_offerings_period` FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `faculty_loads` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `faculty_id` INT UNSIGNED NOT NULL,
    `academic_period_id` INT UNSIGNED NOT NULL,
    `required_hours` DECIMAL(5,2) NULL,
    `maximum_hours` DECIMAL(5,2) NULL,
    `approved_hours` DECIMAL(5,2) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_faculty_load_period` (`faculty_id`, `academic_period_id`),
    CONSTRAINT `fk_faculty_loads_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_faculty_loads_period` FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `schedules` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `course_offering_id` INT UNSIGNED NOT NULL,
    `room_id` INT UNSIGNED NULL,
    `day_of_week` ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday') NOT NULL,
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `session_type` ENUM('lecture', 'laboratory', 'other') NOT NULL DEFAULT 'lecture',
    `delivery_mode` ENUM('onsite', 'hybrid', 'online') NOT NULL DEFAULT 'onsite',
    `status` ENUM('draft', 'published', 'cancelled') NOT NULL DEFAULT 'draft',
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_schedules_offering` (`course_offering_id`),
    KEY `idx_schedules_room_day` (`room_id`, `day_of_week`),
    KEY `idx_schedules_day_time` (`day_of_week`, `start_time`, `end_time`),
    KEY `idx_schedules_dates` (`start_date`, `end_date`),
    KEY `idx_schedules_status` (`status`),
    CONSTRAINT `fk_schedules_offering` FOREIGN KEY (`course_offering_id`) REFERENCES `course_offerings` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_schedules_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `schedule_faculty` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `schedule_id` INT UNSIGNED NOT NULL,
    `faculty_id` INT UNSIGNED NOT NULL,
    `assignment_role` VARCHAR(60) NULL DEFAULT 'Instructor',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_schedule_faculty` (`schedule_id`, `faculty_id`),
    KEY `idx_sf_faculty` (`faculty_id`),
    CONSTRAINT `fk_sf_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_sf_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `faculty_other_assignments` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `faculty_id` INT UNSIGNED NOT NULL,
    `academic_period_id` INT UNSIGNED NOT NULL,
    `assignment_type` ENUM('research', 'extension', 'consultation', 'accreditation', 'supervision_monitoring', 'other') NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `units_or_hours` DECIMAL(5,2) NULL,
    `start_date` DATE NULL,
    `end_date` DATE NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_foa_faculty_period` (`faculty_id`, `academic_period_id`),
    CONSTRAINT `fk_foa_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_foa_period` FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `official_time_records` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `faculty_id` INT UNSIGNED NOT NULL,
    `academic_period_id` INT UNSIGNED NOT NULL,
    `status` ENUM('draft', 'reviewed', 'approved') NOT NULL DEFAULT 'draft',
    `generated_at` DATETIME NULL,
    `generated_by` INT UNSIGNED NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_otr_faculty_period` (`faculty_id`, `academic_period_id`),
    CONSTRAINT `fk_otr_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_otr_period` FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_otr_user` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `official_time_entries` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `official_time_record_id` INT UNSIGNED NOT NULL,
    `day_of_week` ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday') NOT NULL,
    `am_in` TIME NULL,
    `am_out` TIME NULL,
    `pm_in` TIME NULL,
    `pm_out` TIME NULL,
    `total_hours` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ote_record_day` (`official_time_record_id`, `day_of_week`),
    CONSTRAINT `fk_ote_record` FOREIGN KEY (`official_time_record_id`) REFERENCES `official_time_records` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `schedule_change_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `schedule_id` INT UNSIGNED NOT NULL,
    `changed_by` INT UNSIGNED NULL,
    `action` VARCHAR(50) NOT NULL,
    `before_data` LONGTEXT NULL,
    `after_data` LONGTEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_scl_schedule` (`schedule_id`),
    KEY `idx_scl_user` (`changed_by`),
    KEY `idx_scl_created` (`created_at`),
    CONSTRAINT `fk_scl_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `document_generations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `document_type` ENUM('room_utilization', 'official_time', 'student_program', 'faculty_program') NOT NULL,
    `academic_period_id` INT UNSIGNED NOT NULL,
    `subject_reference` VARCHAR(50) NULL,
    `reference_id` INT UNSIGNED NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `generated_by` INT UNSIGNED NULL,
    `generated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_dg_type_period` (`document_type`, `academic_period_id`),
    CONSTRAINT `fk_dg_period` FOREIGN KEY (`academic_period_id`) REFERENCES `academic_periods` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_dg_user` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
