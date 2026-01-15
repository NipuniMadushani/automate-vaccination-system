--
-- Table structure for table `appointments`
--
DROP TABLE IF EXISTS `appointments`;
CREATE TABLE `appointments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `parent_id` int(11) NOT NULL,
  `child_id` int(11) NOT NULL,
  `hospital_id` int(11) NOT NULL,
  `vaccine_id` int(11) NOT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `status` enum('pending','approved','rejected','completed') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `parent_id` (`parent_id`),
  KEY `child_id` (`child_id`),
  KEY `hospital_id` (`hospital_id`),
  KEY `vaccine_id` (`vaccine_id`),
  CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointments_ibfk_3` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointments_ibfk_4` FOREIGN KEY (`vaccine_id`) REFERENCES `vaccines` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointments`
--

--
-- Table structure for table `children`
--
DROP TABLE IF EXISTS `children`;
CREATE TABLE `children` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `parent_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `date_of_birth` date NOT NULL,
  `gender` enum('male','female','other') NOT NULL,
  `birth_weight` decimal(5,2) DEFAULT NULL,
  `blood_group` varchar(5) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `parent_id` (`parent_id`),
  CONSTRAINT `children_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `children`
--

--
-- Table structure for table `hospital_notification_settings`
--
DROP TABLE IF EXISTS `hospital_notification_settings`;
CREATE TABLE `hospital_notification_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `hospital_id` int(11) NOT NULL,
  `new_appointment` tinyint(1) DEFAULT 1,
  `appointment_reminder` tinyint(1) DEFAULT 1,
  `appointment_cancellation` tinyint(1) DEFAULT 1,
  `vaccination_reminder` tinyint(1) DEFAULT 1,
  `stock_alert` tinyint(1) DEFAULT 1,
  `stock_threshold` int(11) DEFAULT 10,
  `email_notifications` tinyint(1) DEFAULT 1,
  `sms_notifications` tinyint(1) DEFAULT 0,
  `reminder_days_before` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_hospital` (`hospital_id`),
  CONSTRAINT `hospital_notification_settings_ibfk_1` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hospital_notification_settings`
--

--
-- Table structure for table `hospital_staff`
--
DROP TABLE IF EXISTS `hospital_staff`;
CREATE TABLE `hospital_staff` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `hospital_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `role` enum('doctor','nurse','receptionist','technician') NOT NULL,
  `shift` enum('morning','evening','night') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_unique` (`email`),
  KEY `hospital_id` (`hospital_id`),
  CONSTRAINT `hospital_staff_ibfk_1` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hospital_staff`
--

--
-- Table structure for table `hospital_vaccination_schedule`
--
DROP TABLE IF EXISTS `hospital_vaccination_schedule`;
CREATE TABLE `hospital_vaccination_schedule` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `hospital_id` int(11) NOT NULL,
  `vaccine_id` int(11) NOT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `max_slots` int(11) NOT NULL DEFAULT 20,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_schedule` (`hospital_id`,`vaccine_id`,`day_of_week`),
  KEY `vaccine_id` (`vaccine_id`),
  CONSTRAINT `hospital_vaccination_schedule_ibfk_1` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hospital_vaccination_schedule_ibfk_2` FOREIGN KEY (`vaccine_id`) REFERENCES `vaccines` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hospital_vaccination_schedule`
--

--
-- Table structure for table `hospital_vaccines`
--
DROP TABLE IF EXISTS `hospital_vaccines`;
CREATE TABLE `hospital_vaccines` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `hospital_id` int(11) NOT NULL,
  `vaccine_id` int(11) NOT NULL,
  `quantity` int(11) DEFAULT 0,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_hospital_vaccine` (`hospital_id`,`vaccine_id`),
  KEY `vaccine_id` (`vaccine_id`),
  CONSTRAINT `hospital_vaccines_ibfk_1` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hospital_vaccines_ibfk_2` FOREIGN KEY (`vaccine_id`) REFERENCES `vaccines` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hospital_vaccines`
--

--
-- Table structure for table `hospital_working_hours`
--
DROP TABLE IF EXISTS `hospital_working_hours`;
CREATE TABLE `hospital_working_hours` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `hospital_id` int(11) NOT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `is_closed` tinyint(1) DEFAULT 0,
  `max_appointments` int(11) NOT NULL DEFAULT 50,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_hospital_day` (`hospital_id`,`day_of_week`),
  CONSTRAINT `hospital_working_hours_ibfk_1` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hospital_working_hours`
--

--
-- Table structure for table `hospitals`
--
DROP TABLE IF EXISTS `hospitals`;
CREATE TABLE `hospitals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `address` text NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','inactive') DEFAULT 'active',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hospitals`
--
INSERT INTO `hospitals` VALUES('1', 'City General Hospital', '123 Main Street, City Center', '011-23456789', 'info@cityhospital.com', 'Dr. Sharma', NULL, NULL, '2025-12-21 14:06:27', 'active');
INSERT INTO `hospitals` VALUES('2', 'Children Health Center', '456 Park Avenue, West City', '011-34567890', 'contact@childrenhealth.com', 'Dr. Patel', NULL, NULL, '2025-12-21 14:06:27', 'active');
INSERT INTO `hospitals` VALUES('3', 'Community Medical Center', '789 Market Road, East City', '011-45678901', 'admin@communitymed.com', 'Dr. Gupta', NULL, NULL, '2025-12-21 14:06:27', 'active');
INSERT INTO `hospitals` VALUES('4', 'Public Health Clinic', '321 Health Street, North City', '011-56789012', 'clinic@publichealth.com', 'Dr. Singh', NULL, NULL, '2025-12-21 14:06:27', 'active');

--
-- Table structure for table `parent_requests`
--
DROP TABLE IF EXISTS `parent_requests`;
CREATE TABLE `parent_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `parent_id` int(11) NOT NULL,
  `child_id` int(11) DEFAULT NULL,
  `request_type` enum('account_update','child_info','appointment_change','other') NOT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `contact_preference` enum('email','phone','any') DEFAULT 'email',
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `parent_id` (`parent_id`),
  KEY `child_id` (`child_id`),
  CONSTRAINT `parent_requests_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `parent_requests_ibfk_2` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `parent_requests`
--

--
-- Table structure for table `reminder_logs`
--
DROP TABLE IF EXISTS `reminder_logs`;
CREATE TABLE `reminder_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `child_id` int(11) NOT NULL,
  `parent_email` varchar(100) NOT NULL,
  `parent_phone` varchar(15) DEFAULT NULL,
  `vaccinations_count` int(11) DEFAULT 0,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `child_id` (`child_id`),
  CONSTRAINT `reminder_logs_ibfk_1` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reminder_logs`
--

--
-- Table structure for table `users`
--
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `user_type` enum('admin','parent','hospital') NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','inactive') DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--
INSERT INTO `users` VALUES('1', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@vaccination.com', 'admin', 'System Administrator', '1234567890', NULL, NULL, '2025-12-21 14:06:27', 'active');

--
-- Table structure for table `vaccination_schedule`
--
DROP TABLE IF EXISTS `vaccination_schedule`;
CREATE TABLE `vaccination_schedule` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `child_id` int(11) NOT NULL,
  `vaccine_id` int(11) NOT NULL,
  `scheduled_date` date NOT NULL,
  `status` enum('pending','completed','missed') DEFAULT 'pending',
  `hospital_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `child_id` (`child_id`),
  KEY `vaccine_id` (`vaccine_id`),
  KEY `hospital_id` (`hospital_id`),
  CONSTRAINT `vaccination_schedule_ibfk_1` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  CONSTRAINT `vaccination_schedule_ibfk_2` FOREIGN KEY (`vaccine_id`) REFERENCES `vaccines` (`id`) ON DELETE CASCADE,
  CONSTRAINT `vaccination_schedule_ibfk_3` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vaccination_schedule`
--

--
-- Table structure for table `vaccines`
--
DROP TABLE IF EXISTS `vaccines`;
CREATE TABLE `vaccines` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `recommended_age_months` int(11) NOT NULL,
  `dosage` varchar(50) DEFAULT NULL,
  `manufacturer` varchar(100) DEFAULT NULL,
  `status` enum('available','unavailable') DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vaccines`
--
INSERT INTO `vaccines` VALUES('1', 'BCG', 'Bacillus Calmette-Guérin vaccine for tuberculosis', '0', '0.05ml', 'Serum Institute', 'available', '2025-12-21 14:06:27');
INSERT INTO `vaccines` VALUES('2', 'OPV-0', 'Oral Polio Vaccine at birth', '0', '2 drops', 'Bharat Biotech', 'available', '2025-12-21 14:06:27');
INSERT INTO `vaccines` VALUES('3', 'Hepatitis B-1', 'First dose of Hepatitis B vaccine', '0', '0.5ml', 'Serum Institute', 'available', '2025-12-21 14:06:27');
INSERT INTO `vaccines` VALUES('4', 'OPV-1 & Pentavalent-1', 'First dose of Polio and Pentavalent vaccine', '6', '0.5ml + 2 drops', 'Various', 'available', '2025-12-21 14:06:27');
INSERT INTO `vaccines` VALUES('5', 'OPV-2 & Pentavalent-2', 'Second dose of Polio and Pentavalent vaccine', '10', '0.5ml + 2 drops', 'Various', 'available', '2025-12-21 14:06:27');
INSERT INTO `vaccines` VALUES('6', 'OPV-3 & Pentavalent-3', 'Third dose of Polio and Pentavalent vaccine', '14', '0.5ml + 2 drops', 'Various', 'available', '2025-12-21 14:06:27');
INSERT INTO `vaccines` VALUES('7', 'Measles-1', 'First dose of Measles vaccine', '9', '0.5ml', 'Serum Institute', 'available', '2025-12-21 14:06:27');
INSERT INTO `vaccines` VALUES('8', 'Vitamin A-1', 'First dose of Vitamin A', '9', '1ml', 'Government Supply', 'available', '2025-12-21 14:06:27');
INSERT INTO `vaccines` VALUES('9', 'DPT Booster-1', 'First booster of DPT vaccine', '16', '0.5ml', 'Various', 'available', '2025-12-21 14:06:27');
INSERT INTO `vaccines` VALUES('10', 'Measles-2', 'Second dose of Measles vaccine', '16', '0.5ml', 'Serum Institute', 'available', '2025-12-21 14:06:27');
INSERT INTO `vaccines` VALUES('11', 'OPV Booster', 'Booster dose of Polio vaccine', '16', '2 drops', 'Bharat Biotech', 'available', '2025-12-21 14:06:27');
INSERT INTO `vaccines` VALUES('12', 'Vitamin A-2', 'Second dose of Vitamin A', '16', '1ml', 'Government Supply', 'available', '2025-12-21 14:06:27');
INSERT INTO `vaccines` VALUES('13', 'DPT Booster-2', 'Second booster of DPT vaccine', '24', '0.5ml', 'Various', 'available', '2025-12-21 14:06:27');

