-- ========================================================
-- Smart Classroom and Schedule Management System (SCSMS)
-- Database: scsms_db
-- ========================================================

CREATE DATABASE IF NOT EXISTS `scsms_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `scsms_db`;

-- Drop tables if existing (in reverse FK order)
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `problems`;
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `schedules`;
DROP TABLE IF EXISTS `sections`;
DROP TABLE IF EXISTS `courses`;
DROP TABLE IF EXISTS `classrooms`;
DROP TABLE IF EXISTS `users`;

-- 1. Users Table
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'teacher', 'student', 'maintenance') NOT NULL DEFAULT 'student',
  `department` VARCHAR(100) DEFAULT 'Bioinformatics Engineering',
  `phone` VARCHAR(30) DEFAULT NULL,
  `is_cr` TINYINT(1) NOT NULL DEFAULT 0,
  `cr_department` VARCHAR(100) DEFAULT NULL,
  `cr_batch` VARCHAR(50) DEFAULT NULL,
  `cr_semester` VARCHAR(50) DEFAULT NULL,
  `cr_section` VARCHAR(50) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Classrooms Table
CREATE TABLE `classrooms` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `room_number` VARCHAR(30) NOT NULL UNIQUE,
  `building` VARCHAR(100) NOT NULL,
  `floor` VARCHAR(20) NOT NULL,
  `capacity` INT NOT NULL,
  `projector` TINYINT(1) DEFAULT 0,
  `ac` TINYINT(1) DEFAULT 0,
  `computer` TINYINT(1) DEFAULT 0,
  `whiteboard` TINYINT(1) DEFAULT 1,
  `status` ENUM('active', 'maintenance') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Courses Table
CREATE TABLE `courses` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `course_name` VARCHAR(150) NOT NULL,
  `course_code` VARCHAR(30) NOT NULL UNIQUE,
  `credit` DECIMAL(3,1) DEFAULT 3.0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Sections Table
CREATE TABLE `sections` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `section_name` VARCHAR(50) NOT NULL,
  `batch` VARCHAR(50) NOT NULL,
  `department` VARCHAR(100) DEFAULT 'Bioinformatics Engineering',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Schedules Table
CREATE TABLE `schedules` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `course_id` INT NOT NULL,
  `teacher_id` INT NOT NULL,
  `classroom_id` INT NOT NULL,
  `section_id` INT NOT NULL,
  `day` ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday') NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`classroom_id`) REFERENCES `classrooms`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`section_id`) REFERENCES `sections`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Bookings Table
CREATE TABLE `bookings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `classroom_id` INT NOT NULL,
  `date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `purpose` TEXT NOT NULL,
  `expected_attendance` INT DEFAULT 30,
  `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
  `admin_remarks` TEXT DEFAULT NULL,
  `cr_department` VARCHAR(100) DEFAULT NULL,
  `cr_batch` VARCHAR(50) DEFAULT NULL,
  `cr_semester` VARCHAR(50) DEFAULT NULL,
  `cr_section` VARCHAR(50) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`classroom_id`) REFERENCES `classrooms`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Problems Table (Complaint Reporting & Tracking)
CREATE TABLE `problems` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `reported_by` INT NOT NULL,
  `classroom_id` INT NOT NULL,
  `category` ENUM('Projector', 'AC', 'Electrical', 'Furniture', 'Cleanliness', 'Other') NOT NULL,
  `description` TEXT NOT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `priority` ENUM('Low', 'Medium', 'High', 'Urgent') DEFAULT 'Medium',
  `status` ENUM('Reported', 'Assigned', 'In Progress', 'Resolved') DEFAULT 'Reported',
  `assigned_to` INT DEFAULT NULL,
  `resolution_notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`reported_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`classroom_id`) REFERENCES `classrooms`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Notifications Table
CREATE TABLE `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('booking', 'problem', 'schedule', 'general') DEFAULT 'general',
  `link` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Data
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `department`, `phone`) VALUES
(1, 'System Administrator', 'admin@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'admin', 'Dept of CS & Mathematics', '+880 1711 000001'),
(2, 'Prof. Dr. Md. Rakib Hassan', 'rakib@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'teacher', 'Dept of CS & Mathematics', '+880 1857-488046'),
(3, 'Mr. Md. Sayeed Iftekhar Yousuf', 'imsayeed@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'teacher', 'Dept of CS & Mathematics', '+880 2996-666846'),
(4, 'Prof. Muhammad Mustagis Billah', 'mustagis@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'teacher', 'Dept of CS & Mathematics', '+880 1711-234501'),
(5, 'Dr. Machbah Uddin', 'machbah.csm@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'teacher', 'Dept of CS & Mathematics', '+880 1711-234502'),
(6, 'Dr. Mohammad Aminul Islam', 'amin@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'teacher', 'Dept of CS & Mathematics', '+880 1711-234503'),
(7, 'Mr. Jaionto Karmokar', 'jaionto@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'teacher', 'Dept of CS & Mathematics', '+880 1711-234504'),
(8, 'Dr. Md. Jahangir Alam', 'jahangiralam.csm@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'teacher', 'Dept of CS & Mathematics', '+880 1711-234505'),
(9, 'Mr. G.M Waliullah', 'waliullah.csm@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'teacher', 'Dept of CS & Mathematics', '+880 1711-234506'),
(10, 'Mr. Md. Saif Uddin', 'saifuddin.csm@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'teacher', 'Dept of CS & Mathematics', '+880 1711-234507'),
(11, 'Mr. Md. Sakhawat Hossain', 'sakhawat.csm@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'teacher', 'Dept of CS & Mathematics', '+880 1711-234508'),
(12, 'Mr. Mostofa Kamal Rafat', 'rafat.csm@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'teacher', 'Dept of CS & Mathematics', '+880 1711-234509'),
(13, 'Mr. Raihan Kabir Rifat', 'rifat.csm@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'teacher', 'Dept of CS & Mathematics', '+880 1711-234510'),
(14, 'Mr. S. M. Abdullah Ashik', 'ashik.csm@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'teacher', 'Dept of CS & Mathematics', '+880 1711-234511'),
(15, 'Mr. Sheikh Fazle Rabbi', 'fazle.rabbi@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'teacher', 'Dept of CS & Mathematics', '+880 1711-234512'),
(16, 'Nasrin Sultana', 'nasrin.sultana@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'teacher', 'Dept of CS & Mathematics', '+880 1711-234513'),
(17, 'Mohammad Hasan', 'teacher@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'teacher', 'Dept of CS & Mathematics', '+880 1711 000002'),
(18, 'Engr. Md. Tohidul Islam', 'tohidul.ues@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'maintenance', 'University Engineering Section (UES)', '+880 1711-888001'),
(19, 'Engr. Mohammad Khurshed Alam', 'khurshed.ues@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'maintenance', 'University Engineering Section (UES)', '+880 1711-888002'),
(20, 'Engr. Kazi Luthfor Rahman', 'luthfor.ues@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'maintenance', 'University Engineering Section (UES)', '+880 1711-888003'),
(21, 'Mr. Benoy Kumar Ghosh', 'benoy.ues@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'maintenance', 'University Engineering Section (UES)', '+880 1711-888004'),
(22, 'Engr. Md. Abdul Hakim', 'abdulhakim.ues@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'maintenance', 'University Engineering Section (UES)', '+880 1711-888005'),
(23, 'Mr. Md. Hafizul Islam', 'hafizul.ims@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'maintenance', 'Instrument Maintenance Section (IMS)', '+880 1711-888006'),
(24, 'Mr. Md. Abdullah Shafik', 'shafik.ues@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'maintenance', 'University Engineering Section (UES)', '+880 1711-888007'),
(25, 'Rafiqul Islam', 'maintenance@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'maintenance', 'Engineering Workshop & Maintenance', '+880 1711 000006'),
(26, 'Jarif Ayman', '2409001@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409001'),
(27, 'Fahim Abrar', '2409002@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409002'),
(28, 'Mushfika Jannat Meghla', '2409003@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409003'),
(29, 'Nazia fariha khan', '2409004@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409004'),
(30, 'Marzia Binte Aziz', '2409005@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409005'),
(31, 'Mony Akter Nipa', '2409006@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409006'),
(32, 'Ahsun Ul Haque Piyas', '2409007@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409007'),
(33, 'MD.Sakibul Islam Beg Sworon', '2409008@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409008'),
(34, 'Jemima Rashid Esha', '2409009@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409009'),
(35, 'Tanzid Ahmed', '2409010@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409010'),
(36, 'Md. Istiaque Hossain', '2409011@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409011'),
(37, 'Raihan Karim', '2409012@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409012'),
(38, 'Tahsin Ahmed', '2409013@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409013'),
(39, 'Mohammad Al amin Bhuiyan', '2409014@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409014'),
(40, 'Tanvirul Islam', '2409015@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409015'),
(41, 'Md.Mahinul Islam Mahin', '2409016@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409016'),
(42, 'Naimuzzaman Naim', '2409017@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409017'),
(43, 'Amit Hasan Ovi', '2409018@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409018'),
(44, 'MD. Foysal Mahmud', '2409019@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409019'),
(45, 'Md.Montasir Hossen Tanvir', '2409020@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409020'),
(46, 'Md. Farshid Hasan Torafder', '2409021@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409021'),
(47, 'Mahpara Tasnim Sneha', '2409022@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409022'),
(48, 'Md. Sowaib Abdullah', '2409023@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409023'),
(49, 'Anik Basak', '2409024@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409024'),
(50, 'Sifat Jahan Tasmia', '2409025@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409025'),
(51, 'Shahadat Hossen', '2409026@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409026'),
(52, 'Shantu Datta', '2409027@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409027'),
(53, 'Mohammad Ataul Hasan', '2409028@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409028'),
(54, 'Tahsin Abrar', '2409029@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409029'),
(55, 'Anindyo Sarker', '2409030@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 409030'),
(56, 'Demo Student', 'student@bau.edu.bd', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'student', 'Bioinformatics Engineering', '+880 1711 000004');

-- Assign default CR privilege for Batch 04 Section A
UPDATE `users` SET `is_cr` = 1, `cr_department` = 'Bioinformatics Engineering', `cr_batch` = 'Batch 04', `cr_semester` = 'Level 1, Semester 1', `cr_section` = 'Section A' WHERE `id` = 51;

-- Classrooms (matching PDF sample data)
INSERT INTO `classrooms` (`id`, `room_number`, `building`, `floor`, `capacity`, `projector`, `ac`, `computer`, `whiteboard`, `status`) VALUES
(1, 'Room 204', 'Academic Complex', '2nd Floor', 50, 1, 1, 1, 1, 'active'),
(2, 'Room 301', 'Academic Complex', '3rd Floor', 60, 1, 1, 0, 1, 'active'),
(3, 'Room 302', 'Academic Complex', '3rd Floor', 40, 1, 0, 1, 1, 'active'),
(4, 'Room 401', 'Engineering Faculty', '4th Floor', 70, 1, 1, 1, 1, 'active'),
(5, 'Room 105', 'Agricultural Engineering', '1st Floor', 30, 0, 0, 0, 1, 'maintenance'),
(6, 'Gallery 1', 'Central Auditorium', 'Ground Floor', 120, 1, 1, 1, 1, 'active');

-- Courses
INSERT INTO `courses` (`id`, `course_name`, `course_code`, `credit`) VALUES
(1, 'Internet Programming', 'CSM 2224', 3.0),
(2, 'Bioinformatics Algorithms', 'BIE 2201', 3.0),
(3, 'Applied Mathematics', 'MAT 2103', 3.0),
(4, 'Database Management Systems', 'CSE 2210', 3.0);

-- Sections
INSERT INTO `sections` (`id`, `section_name`, `batch`, `department`) VALUES
(1, 'Section A', 'Batch 04 (L-1, S-1)', 'Bioinformatics Engineering'),
(2, 'Section B', 'Batch 04 (L-1, S-1)', 'Bioinformatics Engineering'),
(3, 'Section A (Senior)', '2023-24 (L-2, S-2)', 'Bioinformatics Engineering'),
(4, 'Section CSE-1', '2023-24', 'Computer Science & Mathematics');

-- Schedules (matches Scenario 1 in PDF with CSM faculty)
INSERT INTO `schedules` (`id`, `course_id`, `teacher_id`, `classroom_id`, `section_id`, `day`, `start_time`, `end_time`) VALUES
(1, 1, 3, 1, 1, 'Monday', '10:00:00', '11:30:00'),
(2, 2, 2, 2, 2, 'Monday', '14:00:00', '15:00:00'),
(3, 4, 5, 3, 1, 'Tuesday', '09:00:00', '10:30:00'),
(4, 1, 3, 1, 1, 'Wednesday', '11:30:00', '13:00:00'),
(5, 3, 6, 4, 1, 'Thursday', '14:00:00', '15:30:00');

-- Bookings (requested by CR)
INSERT INTO `bookings` (`id`, `user_id`, `classroom_id`, `date`, `start_time`, `end_time`, `purpose`, `expected_attendance`, `status`, `admin_remarks`, `cr_department`, `cr_batch`, `cr_semester`, `cr_section`) VALUES
(1, 51, 4, '2026-10-10', '14:00:00', '16:00:00', 'Extra Class on Internet Programming Frameworks (Batch 04)', 45, 'pending', NULL, 'Bioinformatics Engineering', 'Batch 04', 'Level 1, Semester 1', 'Section A'),
(2, 51, 1, '2026-10-12', '11:00:00', '12:30:00', 'Bioinformatics Seminar Presentation (Batch 04)', 35, 'approved', 'Approved. Audio system arranged.', 'Bioinformatics Engineering', 'Batch 04', 'Level 1, Semester 1', 'Section A');

-- Problems (matching Scenario 2 in PDF)
INSERT INTO `problems` (`id`, `reported_by`, `classroom_id`, `category`, `description`, `image`, `priority`, `status`, `assigned_to`, `resolution_notes`) VALUES
(1, 51, 3, 'Projector', 'The projector in Room 302 is not displaying an image before lab session. Power LED blinking yellow.', NULL, 'High', 'Assigned', 25, NULL),
(2, 3, 5, 'AC', 'AC unit leaking water and making loud fan noise.', NULL, 'Medium', 'In Progress', 20, 'Compressor inspected. Replacement fan bearing ordered.'),
(3, 44, 2, 'Furniture', 'Two student armchairs in the back row have broken writing pads.', NULL, 'Low', 'Resolved', 18, 'Replaced writing pad supports with new wooden fittings.');

-- Notifications
INSERT INTO `notifications` (`user_id`, `message`, `type`, `link`, `is_read`) VALUES
(51, 'Your room booking request for Room 204 on 2026-10-12 has been approved.', 'booking', 'student/index.php#booking-history', 0),
(51, 'Your reported issue regarding Projector in Room 302 has been assigned to technician Rafiqul Islam.', 'problem', 'student/complaints.php', 0),
(25, 'You have been assigned a new problem ticket: Room 302 (Projector).', 'problem', 'maintenance/index.php', 0),
(1, 'New room booking request submitted by CR Shahadat Hossen for Room 401.', 'booking', 'admin/bookings.php', 0);
