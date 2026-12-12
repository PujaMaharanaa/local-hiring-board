<?php
/**
 * Database Schema & Automatic Initialization Helpers
 * Creates missing tables, seeds default categories/admin, and optional demo data.
 */

if (!function_exists('get_required_tables')) {
    function get_required_tables(): array
    {
        return [
            'categories',
            'workers',
            'employers',
            'admins',
            'jobs',
            'applications',
            'messages',
        ];
    }
}

if (!function_exists('get_table_definitions')) {
    function get_table_definitions(): array
    {
        return [
            'categories' => "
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
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'workers' => "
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
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'employers' => "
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
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'admins' => "
                CREATE TABLE IF NOT EXISTS `admins` (
                  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `name` VARCHAR(120) NOT NULL,
                  `email` VARCHAR(160) NOT NULL,
                  `password` VARCHAR(255) NOT NULL,
                  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `uq_admins_email` (`email`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'jobs' => "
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
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'applications' => "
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
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'messages' => "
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
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
        ];
    }
}

if (!function_exists('get_missing_tables')) {
    function get_missing_tables(mysqli $conn, string $dbName): array
    {
        $existing = [];
        $stmt = $conn->prepare(
            "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ?"
        );
        $stmt->bind_param('s', $dbName);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $existing[] = strtolower($row['TABLE_NAME']);
        }
        $stmt->close();

        $missing = [];
        foreach (get_required_tables() as $table) {
            if (!in_array(strtolower($table), $existing, true)) {
                $missing[] = $table;
            }
        }
        return $missing;
    }
}

if (!function_exists('seed_default_categories_and_admin')) {
    function seed_default_categories_and_admin(mysqli $conn): void
    {
        $categories = [
            ['Electrician', 'electrician', '⚡', 'Residential & commercial wiring, panel repairs, lighting'],
            ['Plumber', 'plumber', '🔧', 'Pipe fitting, leak repairs, bathroom & kitchen installation'],
            ['Carpenter', 'carpenter', '🪚', 'Furniture making, framing, doors, cabinets & woodwork'],
            ['Painter', 'painter', '🎨', 'Interior/exterior painting, waterproofing & wall finishes'],
            ['Mechanic', 'mechanic', '🔩', 'Auto repair, bike servicing, engine diagnostics'],
            ['Driver', 'driver', '🚚', 'Commercial delivery, personal chauffeur, heavy vehicle driving'],
            ['Cleaner', 'cleaner', '🧹', 'Home deep cleaning, office sanitation, post-construction cleanup'],
            ['Mason', 'mason', '🧱', 'Brickwork, tiling, plastering & concrete construction'],
            ['Welder', 'welder', '🔥', 'Metal fabrication, gate welding, structural steel work'],
            ['AC & Appliance Tech', 'ac-appliance-tech', '❄️', 'AC servicing, refrigerator, washing machine repair'],
            ['Security Guard', 'security-guard', '🛡️', 'Building security, night patrol, event safety'],
            ['Delivery & Helper', 'delivery-helper', '📦', 'Warehouse loading, courier runs, moving assistance'],
        ];

        $stmt = $conn->prepare(
            "INSERT IGNORE INTO `categories` (`name`, `slug`, `icon`, `description`) VALUES (?, ?, ?, ?)"
        );
        foreach ($categories as $cat) {
            $stmt->bind_param('ssss', $cat[0], $cat[1], $cat[2], $cat[3]);
            $stmt->execute();
        }
        $stmt->close();

        // Seed default admin if none exists
        $countRes = $conn->query("SELECT COUNT(*) AS cnt FROM `admins`");
        $row = $countRes ? $countRes->fetch_assoc() : ['cnt' => 0];
        if ((int)($row['cnt'] ?? 0) === 0) {
            $adminName = 'System Administrator';
            $adminEmail = 'admin@localhire.com';
            $adminHash = password_hash('Admin@123', PASSWORD_DEFAULT);
            $admStmt = $conn->prepare(
                "INSERT INTO `admins` (`name`, `email`, `password`) VALUES (?, ?, ?)"
            );
            $admStmt->bind_param('sss', $adminName, $adminEmail, $adminHash);
            $admStmt->execute();
            $admStmt->close();
        }
    }
}

if (!function_exists('ensure_schema_initialized')) {
    function ensure_schema_initialized(mysqli $conn, string $dbName): array
    {
        $missing = get_missing_tables($conn, $dbName);
        if (!empty($missing)) {
            $defs = get_table_definitions();
            foreach (get_required_tables() as $table) {
                if (in_array($table, $missing, true) && isset($defs[$table])) {
                    $conn->query($defs[$table]);
                }
            }
        }
        seed_default_categories_and_admin($conn);
        return $missing;
    }
}

if (!function_exists('seed_sample_data')) {
    function seed_sample_data(mysqli $conn): bool
    {
        // Only seed demo records if jobs table is empty
        $res = $conn->query("SELECT COUNT(*) AS cnt FROM `jobs`");
        $row = $res ? $res->fetch_assoc() : ['cnt' => 0];
        if ((int)($row['cnt'] ?? 0) > 0) {
            return false;
        }

        // Map category name => id
        $catMap = [];
        $catRes = $conn->query("SELECT id, name FROM `categories`");
        while ($catRes && $c = $catRes->fetch_assoc()) {
            $catMap[$c['name']] = (int)$c['id'];
        }

        $demoPass = password_hash('Demo@123', PASSWORD_DEFAULT);

        // 1. Employers
        $employers = [
            ['Metro Build Contractors', 'employer@localhire.com', '9876543210', 'Downtown / Sector 14', 'Construction & Renovation', 'Commercial & residential renovation contractors hiring skilled trades daily.'],
            ['Sparkle Facility Services', 'sparkle@localhire.com', '9876501234', 'Westside Business Park', 'Facility Management', 'Trusted office and apartment maintenance company.'],
            ['SwiftMove Logistics', 'swiftmove@localhire.com', '9811223344', 'Industrial Area Phase 2', 'Transport & Warehousing', 'Local goods transport, warehouse loading, and last-mile delivery team.'],
        ];

        $empIds = [];
        $empStmt = $conn->prepare(
            "INSERT IGNORE INTO `employers` (`business_name`, `email`, `phone`, `password`, `business_location`, `business_type`, `description`)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ($employers as $e) {
            $empStmt->bind_param('sssssss', $e[0], $e[1], $e[2], $demoPass, $e[3], $e[4], $e[5]);
            $empStmt->execute();
        }
        $empStmt->close();

        $empRes = $conn->query("SELECT id, email FROM `employers`");
        while ($empRes && $er = $empRes->fetch_assoc()) {
            $empIds[$er['email']] = (int)$er['id'];
        }

        // 2. Workers
        $workers = [
            ['Rajesh Kumar', 'worker@localhire.com', '9822334455', 'Downtown / Sector 14', 'House wiring, MCB panel setup, inverter installation, ceiling fans', '5 Years', 'Electrician', 'Experienced licensed electrician available for daily gigs and monthly projects.'],
            ['Suresh Patel', 'suresh.plumber@localhire.com', '9833445566', 'North Market', 'PVC & CPVC piping, bathroom fittings, motor pump repair', '4 Years', 'Plumber', 'Reliable plumber specializing in residential leak repairs and new installations.'],
            ['Vikram Singh', 'vikram.driver@localhire.com', '9844556677', 'Industrial Area Phase 2', 'Light commercial truck driving, route navigation, loading supervision', '6 Years', 'Driver', 'Valid commercial license holder with clean driving record.'],
        ];

        $wrkStmt = $conn->prepare(
            "INSERT IGNORE INTO `workers` (`name`, `email`, `phone`, `password`, `location`, `skills`, `experience`, `category_id`, `job_category`, `bio`)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ($workers as $w) {
            $catId = $catMap[$w[6]] ?? null;
            $wrkStmt->bind_param('sssssssiss', $w[0], $w[1], $w[2], $demoPass, $w[3], $w[4], $w[5], $catId, $w[6], $w[7]);
            $wrkStmt->execute();
        }
        $wrkStmt->close();

        $wrkIds = [];
        $wrkRes = $conn->query("SELECT id, email FROM `workers`");
        while ($wrkRes && $wr = $wrkRes->fetch_assoc()) {
            $wrkIds[$wr['email']] = (int)$wr['id'];
        }

        // 3. Jobs
        $emp1 = $empIds['employer@localhire.com'] ?? reset($empIds);
        $emp2 = $empIds['sparkle@localhire.com'] ?? $emp1;
        $emp3 = $empIds['swiftmove@localhire.com'] ?? $emp1;

        $jobs = [
            [$emp1, 'Electrician', 'Residential Wiring & Panel Electrician', 'Downtown / Sector 14', 'Full-time', '$650 - $900 / month', 2, '2+ Years', "We need two experienced electricians for an apartment renovation site.\n\nResponsibilities:\n- Concealed wiring and switchboard installation\n- Distribution board (MCB/RCCB) setup\n- Testing and fault troubleshooting\n\nTools and safety gear provided on site.", '9876543210'],
            [$emp1, 'Plumber', 'Urgent Commercial Pipe Fitter & Plumber', 'North Market', 'Daily Wage', '$45 / day', 2, '1-3 Years', "Immediate requirement for bathroom and kitchen plumbing installation at a new commercial complex.\n\nRequirements:\n- CPVC/UPVC pipe fitting experience\n- Sanitary ware installation\n- Punctual and able to work with site supervisor.", '9876543210'],
            [$emp1, 'Carpenter', 'Custom Door & Cabinet Carpenter', 'Downtown / Sector 14', 'Contract', '$55 / day', 1, '3+ Years', "Seeking a skilled finish carpenter for modular kitchen cabinets, wooden doors, and hardware fitting for a 3-week project.", '9876543210'],
            [$emp2, 'AC & Appliance Tech', 'AC Servicing & Gas Refill Technician', 'Westside Business Park', 'Full-time', '$700 - $950 / month', 2, '2+ Years', "Join our facility maintenance crew handling split and window AC preventive servicing, compressor checks, and repairs across client offices.", '9876501234'],
            [$emp2, 'Cleaner', 'Office Deep Cleaning Staff (Day Shift)', 'Westside Business Park', 'Part-time', '$380 / month', 3, 'Entry Level', "Morning shift (7:00 AM - 12:00 PM) cleaning staff needed for corporate office floors, glass partitions, and pantry areas.", '9876501234'],
            [$emp3, 'Driver', 'Local Delivery Van Driver (Commercial License)', 'Industrial Area Phase 2', 'Full-time', '$600 - $800 / month', 2, '2+ Years', "Deliver packaged hardware and supplies within city limits. Must hold a valid LMV/Commercial driving license and know local routes.", '9811223344'],
            [$emp3, 'Delivery & Helper', 'Warehouse Loading & Packing Helpers', 'Industrial Area Phase 2', 'One-time Gig', '$35 / day', 4, 'Entry Level', "Short-term warehouse helpers needed for stock sorting, box labeling, and loading delivery vans. Weekly payouts available.", '9811223344'],
            [$emp1, 'Painter', 'Interior Wall & Texture Painter', 'Eastside Colony', 'Daily Wage', '$42 / day', 2, '1+ Year', "Looking for neat interior painters for primer, putty, and two-coat emulsion painting of residential flats.", '9876543210'],
        ];

        $jobStmt = $conn->prepare(
            "INSERT INTO `jobs` (`employer_id`, `category_id`, `title`, `category_name`, `location`, `job_type`, `salary_range`, `workers_needed`, `experience_required`, `description`, `contact_phone`)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ($jobs as $j) {
            $catId = $catMap[$j[1]] ?? null;
            $jobStmt->bind_param(
                'iisssssisss',
                $j[0], $catId, $j[2], $j[1], $j[3], $j[4], $j[5], $j[6], $j[7], $j[8], $j[9]
            );
            $jobStmt->execute();
        }
        $jobStmt->close();

        // 4. Sample application so worker/employer dashboards show live activity
        $firstJobRes = $conn->query("SELECT id FROM `jobs` ORDER BY id ASC LIMIT 1");
        $firstJob = $firstJobRes ? $firstJobRes->fetch_assoc() : null;
        $worker1 = $wrkIds['worker@localhire.com'] ?? null;
        if ($firstJob && $worker1) {
            $note = 'I have 5 years of residential wiring and MCB panel experience and live near Sector 14. Ready to start immediately.';
            $appStmt = $conn->prepare(
                "INSERT IGNORE INTO `applications` (`job_id`, `worker_id`, `cover_note`, `status`) VALUES (?, ?, ?, 'pending')"
            );
            $jid = (int)$firstJob['id'];
            $appStmt->bind_param('iis', $jid, $worker1, $note);
            $appStmt->execute();
            $appStmt->close();
        }

        return true;
    }
}
