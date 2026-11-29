-- =========================================================================
-- AJMVPS CENTRAL HOSTEL MANAGEMENT SYSTEM - DATABASE SCHEMA
-- Organization: अहमदनगर जिल्हा मराठा विद्या प्रसारक समाज, अहमदनगर
-- Database Name: hostel_management
-- B.Sc. Computer Science Final-Year Project
-- =========================================================================

CREATE DATABASE IF NOT EXISTS `hostel_management` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `hostel_management`;

-- 1. ADMINS TABLE
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) UNIQUE NOT NULL,
  `email` VARCHAR(100) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20),
  `role` VARCHAR(50) DEFAULT 'Chief Warden',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. ROOMS TABLE
CREATE TABLE IF NOT EXISTS `rooms` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `room_number` VARCHAR(20) UNIQUE NOT NULL,
  `block_name` VARCHAR(50) NOT NULL,
  `floor` VARCHAR(20) NOT NULL,
  `capacity` INT NOT NULL DEFAULT 2,
  `occupied_beds` INT NOT NULL DEFAULT 0,
  `room_type` VARCHAR(50) NOT NULL DEFAULT 'Double Sharing AC',
  `status` ENUM('Available', 'Full', 'Maintenance') DEFAULT 'Available',
  `monthly_rent` INT NOT NULL DEFAULT 4000,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. STUDENTS TABLE
CREATE TABLE IF NOT EXISTS `students` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` VARCHAR(50) UNIQUE NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `mobile` VARCHAR(20) NOT NULL,
  `parent_name` VARCHAR(100) NOT NULL,
  `parent_mobile` VARCHAR(20) NOT NULL,
  `course` VARCHAR(100) NOT NULL,
  `year_of_study` VARCHAR(20) NOT NULL,
  `gender` ENUM('Male', 'Female', 'Other') NOT NULL DEFAULT 'Male',
  `blood_group` VARCHAR(10) DEFAULT 'O+',
  `address` TEXT,
  `photo` VARCHAR(255) DEFAULT 'assets/avatar-default.png',
  `admission_date` DATE NOT NULL,
  `room_number` VARCHAR(20) NULL,
  `bed_number` VARCHAR(20) NULL,
  `status` ENUM('Active', 'Alumni', 'Suspended') DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. ROOM ALLOCATIONS TABLE
CREATE TABLE IF NOT EXISTS `room_allocations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `room_id` INT NOT NULL,
  `room_number` VARCHAR(20) NOT NULL,
  `bed_number` VARCHAR(20) NOT NULL,
  `allocation_date` DATE NOT NULL,
  `checkout_date` DATE NULL,
  `status` ENUM('Allocated', 'Vacated') DEFAULT 'Allocated',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. ATTENDANCE TABLE
CREATE TABLE IF NOT EXISTS `attendance` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `room_number` VARCHAR(20) NOT NULL,
  `attendance_date` DATE NOT NULL,
  `status` ENUM('Present', 'Absent', 'On Leave', 'Late') DEFAULT 'Present',
  `remarks` VARCHAR(255) NULL,
  `marked_by` VARCHAR(50) DEFAULT 'Warden',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. MESS MENU TABLE
CREATE TABLE IF NOT EXISTS `mess` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `day_of_week` ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday') UNIQUE NOT NULL,
  `breakfast` TEXT NOT NULL,
  `lunch` TEXT NOT NULL,
  `snacks` TEXT NOT NULL,
  `dinner` TEXT NOT NULL,
  `mess_timings` VARCHAR(255) DEFAULT 'B: 7:30-9:30 AM | L: 12:30-2:30 PM | S: 5:00-6:30 PM | D: 8:00-10:00 PM',
  `monthly_mess_fee` INT NOT NULL DEFAULT 3500,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. FEES TABLE
CREATE TABLE IF NOT EXISTS `fees` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `room_number` VARCHAR(20) NOT NULL,
  `academic_year` VARCHAR(20) NOT NULL DEFAULT '2024-2025',
  `hostel_fee` INT NOT NULL DEFAULT 45000,
  `mess_fee` INT NOT NULL DEFAULT 35000,
  `total_fee` INT NOT NULL DEFAULT 80000,
  `paid_amount` INT NOT NULL DEFAULT 50000,
  `due_amount` INT NOT NULL DEFAULT 30000,
  `payment_status` ENUM('Paid', 'Pending', 'Overdue') DEFAULT 'Pending',
  `due_date` DATE NOT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. PAYMENTS TABLE
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `fee_id` INT NULL,
  `receipt_no` VARCHAR(50) UNIQUE NOT NULL,
  `amount` INT NOT NULL,
  `payment_type` ENUM('Hostel Fee', 'Mess Fee', 'Security Deposit', 'Full Payment') DEFAULT 'Hostel Fee',
  `payment_method` ENUM('UPI', 'Net Banking', 'Debit Card', 'Credit Card', 'Cash') DEFAULT 'UPI',
  `transaction_id` VARCHAR(100) NOT NULL,
  `payment_date` DATE NOT NULL,
  `status` ENUM('Success', 'Pending', 'Failed') DEFAULT 'Success',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`fee_id`) REFERENCES `fees`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. COMPLAINTS TABLE
CREATE TABLE IF NOT EXISTS `complaints` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `student_name` VARCHAR(100) NOT NULL,
  `room_number` VARCHAR(20) NOT NULL,
  `category` ENUM('Electrical', 'Plumbing', 'Wi-Fi / Internet', 'Carpentry', 'Cleaning / Washroom', 'Mess / Food', 'Other') NOT NULL,
  `subject` VARCHAR(150) NOT NULL,
  `description` TEXT NOT NULL,
  `priority` ENUM('Normal', 'Urgent', 'Emergency') DEFAULT 'Normal',
  `status` ENUM('Pending', 'In Progress', 'Resolved', 'Rejected') DEFAULT 'Pending',
  `warden_remarks` TEXT NULL,
  `filed_date` DATE NOT NULL,
  `resolved_date` DATE NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. NOTICES TABLE
CREATE TABLE IF NOT EXISTS `notices` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `category` VARCHAR(50) DEFAULT 'General',
  `priority` ENUM('Normal', 'Important', 'High Alert') DEFAULT 'Normal',
  `content` TEXT NOT NULL,
  `posted_by` VARCHAR(100) DEFAULT 'Chief Warden Office',
  `posted_date` DATE NOT NULL,
  `expiry_date` DATE NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
