-- ============================================================================
-- Local Blue-Collar & Gig Hiring Board
-- Complete MySQL Database Schema & Initial Data
-- Database: local_hiring_board
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `local_hiring_board`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `local_hiring_board`;

-- ----------------------------------------------------------------------------
-- 1. Job Categories
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `icon` VARCHAR(32) NOT NULL DEFAULT '🔧',
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`name`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Workers
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `workers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `location` VARCHAR(150) NOT NULL,
  `skills` TEXT NOT NULL,
  `experience` VARCHAR(100) NOT NULL,
  `category_id` INT UNSIGNED DEFAULT NULL,
  `job_category` VARCHAR(100) NOT NULL,
  `bio` TEXT DEFAULT NULL,
  `availability` ENUM('Available', 'Busy', 'Part-Time') NOT NULL DEFAULT 'Available',
  `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_workers_email` (`email`),
  KEY `idx_workers_location` (`location`),
  KEY `idx_workers_category` (`category_id`),
  CONSTRAINT `fk_workers_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Employers
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `employers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_name` VARCHAR(160) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `business_location` VARCHAR(160) NOT NULL,
  `business_type` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_employers_email` (`email`),
  KEY `idx_employers_location` (`business_location`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Admins
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Jobs
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employer_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(180) NOT NULL,
  `category_name` VARCHAR(100) NOT NULL,
  `location` VARCHAR(150) NOT NULL,
  `job_type` ENUM('Full-time', 'Part-time', 'Daily Wage', 'Contract', 'One-time Gig') NOT NULL DEFAULT 'Full-time',
  `salary_range` VARCHAR(100) NOT NULL,
  `workers_needed` INT UNSIGNED NOT NULL DEFAULT 1,
  `experience_required` VARCHAR(100) NOT NULL DEFAULT 'Entry Level',
  `description` TEXT NOT NULL,
  `contact_phone` VARCHAR(30) DEFAULT NULL,
  `status` ENUM('open', 'closed') NOT NULL DEFAULT 'open',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_jobs_employer` (`employer_id`),
  KEY `idx_jobs_category` (`category_id`),
  KEY `idx_jobs_location` (`location`),
  KEY `idx_jobs_status` (`status`),
  CONSTRAINT `fk_jobs_employer`
    FOREIGN KEY (`employer_id`) REFERENCES `employers` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_jobs_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Applications
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `applications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `job_id` INT UNSIGNED NOT NULL,
  `worker_id` INT UNSIGNED NOT NULL,
  `cover_note` TEXT DEFAULT NULL,
  `status` ENUM('pending', 'accepted', 'rejected') NOT NULL DEFAULT 'pending',
  `employer_note` VARCHAR(255) DEFAULT NULL,
  `applied_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_applications_job_worker` (`job_id`, `worker_id`),
  KEY `idx_applications_worker` (`worker_id`),
  KEY `idx_applications_status` (`status`),
  CONSTRAINT `fk_applications_job`
    FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_applications_worker`
    FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Messages (Employer <-> Worker Direct Contact)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employer_id` INT UNSIGNED NOT NULL,
  `worker_id` INT UNSIGNED NOT NULL,
  `job_id` INT UNSIGNED DEFAULT NULL,
  `sender_role` ENUM('employer', 'worker') NOT NULL DEFAULT 'employer',
  `subject` VARCHAR(160) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_messages_employer` (`employer_id`),
  KEY `idx_messages_worker` (`worker_id`),
  KEY `idx_messages_job` (`job_id`),
  CONSTRAINT `fk_messages_employer`
    FOREIGN KEY (`employer_id`) REFERENCES `employers` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_messages_worker`
    FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_messages_job`
    FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Seed Default Job Categories
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `categories` (`name`, `slug`, `icon`, `description`) VALUES
('Electrician', 'electrician', '⚡', 'Residential & commercial wiring, panel repairs, lighting'),
('Plumber', 'plumber', '🔧', 'Pipe fitting, leak repairs, bathroom & kitchen installation'),
('Carpenter', 'carpenter', '🪚', 'Furniture making, framing, doors, cabinets & woodwork'),
('Painter', 'painter', '🎨', 'Interior/exterior painting, waterproofing & wall finishes'),
('Mechanic', 'mechanic', '🔩', 'Auto repair, bike servicing, engine diagnostics'),
('Driver', 'driver', '🚚', 'Commercial delivery, personal chauffeur, heavy vehicle driving'),
('Cleaner', 'cleaner', '🧹', 'Home deep cleaning, office sanitation, post-construction cleanup'),
('Mason', 'mason', '🧱', 'Brickwork, tiling, plastering & concrete construction'),
('Welder', 'welder', '🔥', 'Metal fabrication, gate welding, structural steel work'),
('AC & Appliance Tech', 'ac-appliance-tech', '❄️', 'AC servicing, refrigerator, washing machine repair'),
('Security Guard', 'security-guard', '🛡️', 'Building security, night patrol, event safety'),
('Delivery & Helper', 'delivery-helper', '📦', 'Warehouse loading, courier runs, moving assistance');
