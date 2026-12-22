-- Seed data for NEUST Peñaranda Off-Campus Academic Scheduling System
USE `acadsync_db`;

-- Default Administrator (password: admin123) and Faculty Viewer (password: viewer123)
INSERT INTO `users` (`name`, `email`, `password`, `role`, `is_active`) VALUES
('System Administrator', 'admin@neust.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
('Faculty Viewer', 'faculty@neust.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'faculty', 1);

-- Note: Both seeded users use password 'password' hash above; we will also provide a PHP seed script or update hashes in setup.php.

INSERT INTO `academic_periods` (`academic_year_label`, `semester`, `start_date`, `end_date`, `status`) VALUES
('2026-2027', '1st Semester', '2026-08-10', '2026-12-18', 'active'),
('2026-2027', '2nd Semester', '2027-01-18', '2027-05-28', 'draft');

INSERT INTO `programs` (`code`, `name`) VALUES
('BSIT', 'Bachelor of Science in Information Technology'),
('BSBA', 'Bachelor of Science in Business Administration'),
('BSED', 'Bachelor of Secondary Education');

INSERT INTO `sections` (`program_id`, `year_level`, `section_name`) VALUES
(1, 1, 'BSIT-1A'),
(1, 2, 'BSIT-2A'),
(1, 3, 'BSIT-3A'),
(2, 1, 'BSBA-1A'),
(3, 1, 'BSED-1A');

INSERT INTO `rooms` (`room_code`, `building`, `capacity`, `room_type`, `is_active`) VALUES
('RM-101', 'Main Building', 45, 'classroom', 1),
('RM-102', 'Main Building', 45, 'classroom', 1),
('COMP-LAB1', 'IT Building', 40, 'laboratory', 1),
('COMP-LAB2', 'IT Building', 40, 'laboratory', 1);

INSERT INTO `faculty` (`employee_number`, `full_name`, `position`, `employment_status`, `field_of_specialization`, `is_active`) VALUES
('EMP-001', 'Prof. Juan Dela Cruz', 'Assistant Professor II', 'Full-Time', 'Information Technology', 1),
('EMP-002', 'Prof. Maria Santos', 'Instructor III', 'Full-Time', 'Computer Science & Programming', 1),
('EMP-003', 'Prof. Jose Reyes', 'Instructor I', 'Part-Time', 'Business Management', 1),
('EMP-004', 'Dr. Elena Bautista', 'Associate Professor I', 'Full-Time', 'Professional Education', 1);

INSERT INTO `subjects` (`subject_code`, `subject_name`, `units`, `duration_mode`, `default_duration_minutes`, `session_type`) VALUES
('IT-101', 'Introduction to Computing', 3.00, 'unit_based', 180, 'lecture'),
('IT-102', 'Computer Programming 1', 3.00, 'fixed', 180, 'laboratory'),
('IT-201', 'Data Structures and Algorithms', 3.00, 'unit_based', 180, 'lecture'),
('GE-101', 'Understanding the Self', 3.00, 'unit_based', 180, 'lecture'),
('BA-101', 'Principles of Management', 3.00, 'unit_based', 180, 'lecture');

INSERT INTO `course_offerings` (`subject_id`, `section_id`, `academic_period_id`, `offering_code`) VALUES
(1, 1, 1, 'IT101-1A'),
(2, 1, 1, 'IT102-1A'),
(3, 2, 1, 'IT201-2A'),
(4, 1, 1, 'GE101-1A'),
(5, 4, 1, 'BA101-1A');

INSERT INTO `faculty_loads` (`faculty_id`, `academic_period_id`, `required_hours`, `maximum_hours`, `approved_hours`) VALUES
(1, 1, 18.00, 24.00, 18.00),
(2, 1, 18.00, 24.00, 18.00),
(3, 1, 12.00, 15.00, 12.00);

INSERT INTO `schedules` (`course_offering_id`, `room_id`, `day_of_week`, `start_time`, `end_time`, `start_date`, `end_date`, `session_type`, `delivery_mode`, `status`, `notes`) VALUES
(1, 1, 'Monday', '08:00:00', '11:00:00', '2026-08-10', '2026-12-18', 'lecture', 'onsite', 'published', 'Regular lecture'),
(2, 3, 'Tuesday', '13:00:00', '16:00:00', '2026-08-10', '2026-12-18', 'laboratory', 'onsite', 'published', 'Computer lab session'),
(3, 4, 'Wednesday', '09:00:00', '12:00:00', '2026-08-10', '2026-12-18', 'lecture', 'onsite', 'published', 'BSIT-2A major'),
(4, 2, 'Thursday', '10:00:00', '11:30:00', '2026-08-10', '2026-12-18', 'lecture', 'onsite', 'published', 'General education');

INSERT INTO `schedule_faculty` (`schedule_id`, `faculty_id`, `assignment_role`) VALUES
(1, 1, 'Lead Instructor'),
(2, 2, 'Lab Instructor'),
(3, 1, 'Lead Instructor'),
(4, 4, 'Instructor');

INSERT INTO `faculty_other_assignments` (`faculty_id`, `academic_period_id`, `assignment_type`, `description`, `units_or_hours`, `start_date`, `end_date`) VALUES
(1, 1, 'research', 'Campus Scheduling Automation Study', 3.00, '2026-08-10', '2026-12-18'),
(1, 1, 'consultation', 'Student Academic Advising', 2.00, '2026-08-10', '2026-12-18');
