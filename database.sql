-- Overseas Employment and Visa Assistance Portal Database Schema
-- Production Ready MySQL Schema for cPanel Deployment
-- Database: `overseas_agency_db`

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+08:00"; -- Philippine Standard Time

-- --------------------------------------------------------

-- Table structure for table `users`
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `role` ENUM('client', 'admin') DEFAULT 'client',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('active', 'suspended') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table structure for table `jobs`
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(100) NOT NULL,
  `country` VARCHAR(50) NOT NULL,
  `category` VARCHAR(55) NOT NULL,
  `salary_range` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `requirements` TEXT NOT NULL,
  `slots` INT DEFAULT 10,
  `status` ENUM('active', 'closed') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table structure for table `applications`
CREATE TABLE IF NOT EXISTS `applications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `tracking_number` VARCHAR(15) NOT NULL UNIQUE,
  `job_id` INT DEFAULT NULL,
  `country` VARCHAR(50) NOT NULL,
  `visa_category` VARCHAR(50) NOT NULL,
  `status` ENUM('Pending', 'Reviewing', 'Documentation', 'Visa Approved', 'Completed', 'Rejected') DEFAULT 'Pending',
  `passport_no` VARCHAR(50) NOT NULL,
  `cv_path` VARCHAR(255) DEFAULT NULL,
  `passport_path` VARCHAR(255) DEFAULT NULL,
  `current_step` INT DEFAULT 1, -- 1: Submission, 2: Document Review, 3: Visa Application, 4: Pre-Departure, 5: Dispatched
  `step_name` VARCHAR(100) DEFAULT 'Application Submitted',
  `step_description` VARCHAR(255) DEFAULT 'Your basic application details have been received and are waiting for admin verification.',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`job_id`) REFERENCES `jobs`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table structure for table `payments`
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `application_id` INT NOT NULL,
  `tracking_number` VARCHAR(15) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_date` DATE NOT NULL,
  `payment_proof_path` VARCHAR(255) NOT NULL,
  `status` ENUM('Unverified', 'Verified', 'Rejected') DEFAULT 'Unverified',
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table structure for table `documents`
CREATE TABLE IF NOT EXISTS `documents` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `application_id` INT NOT NULL,
  `document_type` ENUM('Passport', 'Resume', 'NBI Clearance', 'Medical Exam', 'Diploma/Proof of Education', 'Other') NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `status` ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
  `remarks` VARCHAR(255) DEFAULT NULL,
  `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table structure for table `notifications`
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `title` VARCHAR(100) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Seeding Sample Data

-- Seed Admins and Users (Passwords are hashed values of: Password123)
-- Admin
INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `phone`, `role`, `created_at`, `status`) VALUES
(1, 'Admin Officer', 'admin@globetrek.ph', '$2y$10$eE0o9YlF2YmR1Sre8qT19O69fAt5jD7iM9/E7n8mHREjR5y9u7F9y', '+639171234567', 'admin', NOW(), 'active'),
(2, 'Juan Dela Cruz', 'juan@gmail.com', '$2y$10$eE0o9YlF2YmR1Sre8qT19O69fAt5jD7iM9/E7n8mHREjR5y9u7F9y', '+639189876543', 'client', NOW(), 'active'),
(3, 'Maria Santos', 'maria@gmail.com', '$2y$10$eE0o9YlF2YmR1Sre8qT19O69fAt5jD7iM9/E7n8mHREjR5y9u7F9y', '+639191112222', 'client', NOW(), 'active');

-- Seed Jobs
INSERT INTO `jobs` (`id`, `title`, `country`, `category`, `salary_range`, `description`, `requirements`, `slots`, `status`) VALUES
(1, 'Registered General Nurse', 'United Kingdom', 'Healthcare', '£2,800 - £3,500 / Month', 'We are looking for registered general nurses to join top-tier NHS trust hospitals in London and Birmingham. Excellent shift differential options and comprehensive accommodation support are included.', 'NMC Registration in progress or IELTS score 7.0 / OET grade B minimum. At least 1-2 years hospital experience.', 15, 'active'),
(2, 'Heavy Equipment Operator', 'Canada', 'Skilled Trades', 'CAD $3,800 - $4,800 / Month', 'Urgent requirement for skilled heavy equipment operators (excavators, bulldozers, backhoes) for infrastructure projects in Alberta and British Columbia.', 'Valid heavy driving license. Minimum 3 years verifiable experience in raw site grading & excavation. Basic English.', 10, 'active'),
(3, 'Hospitality Guest Relations Associate', 'Dubai', 'Hospitality', 'AED 4,000 - 5,500 / Month', 'Luxury 5-star resort hotel in Palm Jumeirah is hiring dynamic Guest Relations Officers. Accommodation, dining, flight tickets, and tips are of top tier quality.', 'Excellent conversational English. Pleasant presentation. Past hotel or airline frontdesk experience highly preferred.', 20, 'active'),
(4, 'Structural Welder (Sub-Arc)', 'Australia', 'Skilled Trades', 'AUD $4,500 - $6,000 / Month', 'Top engineering heavy industry firm in Western Australia requires high-quality welders for mining infrastructure setups.', 'ASME IX or equivalent welding certifications. Experience with MiG/TiG and heavy plate structures.', 8, 'active'),
(5, 'IT Systems Administrator', 'United States', 'Technology', 'USD $5,000 - $6,500 / Month', 'Sponsorship available for experienced System Engineers to handle critical IT infrastructure, security configurations, and active directory systems in Texas.', 'Bachelors Degree in CompSci/IT. Certified holding CCNA or Microsoft Azure Engineer licenses. Solid migration background.', 5, 'active');

-- Seed Applications
INSERT INTO `applications` (`id`, `user_id`, `tracking_number`, `job_id`, `country`, `visa_category`, `status`, `passport_no`, `cv_path`, `passport_path`, `current_step`, `step_name`, `step_description`) VALUES
(1, 2, 'GT-2026-641920', 2, 'Canada', 'Work Visa', 'Documentation', 'P1234567A', 'uploads/resumes/juan_cv.pdf', 'uploads/passports/juan_passport.jpg', 2, 'Document Processing', 'Your educational background proof and employment certificates are being gathered for labor validation.'),
(2, 3, 'GT-2026-958210', 1, 'United Kingdom', 'Skilled Worker Visa', 'Visa Approved', 'P9876543B', 'uploads/resumes/maria_cv.pdf', 'uploads/passports/maria_passport.jpg', 4, 'Pre-Departure Orientation', 'Excellent news! Your UK visa sticker has been stamped. Prepare for PDOS guidelines.');

-- Seed Payments
INSERT INTO `payments` (`id`, `application_id`, `tracking_number`, `amount`, `payment_date`, `payment_proof_path`, `status`, `notes`) VALUES
(1, 1, 'GT-2026-641920', 15000.00, '2026-05-10', 'uploads/payments/proof1.jpg', 'Verified', 'Assistance downpayment received'),
(2, 2, 'GT-2026-958210', 25000.00, '2026-05-15', 'uploads/payments/proof2.jpg', 'Verified', 'Total full contract documentation fees');

-- Seed Documents
INSERT INTO `documents` (`id`, `application_id`, `document_type`, `file_path`, `status`, `remarks`) VALUES
(1, 1, 'Passport', 'uploads/passports/juan_passport.jpg', 'Approved', 'Valid until 2032'),
(2, 1, 'Resume', 'uploads/resumes/juan_cv.pdf', 'Pending', 'Awaiting original copy upload'),
(3, 2, 'Passport', 'uploads/passports/maria_passport.jpg', 'Approved', 'Verified sticker matching');

-- Seed Notifications
INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `is_read`) VALUES
(1, 2, 'Application Received', 'Welcome to GlobeTrek! Your application for Canada Heavy Equipment Operator has been logged.', 1),
(2, 2, 'Document Upload Approved', 'The scan of your passport was verified and approved by our processing officer.', 0),
(3, 3, 'Visa Approved', 'Success! Your UK general visa is approved. Check your dashboard for the briefing.', 0);

COMMIT;
