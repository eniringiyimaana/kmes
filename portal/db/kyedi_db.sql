-- Adminer 5.5.1 MariaDB 11.4.10-MariaDB dump

SET NAMES utf8;
SET time_zone = '+00:00';
SET foreign_key_checks = 0;
SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';

SET NAMES utf8mb4;

DROP TABLE IF EXISTS `accounts`;
CREATE TABLE `accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `account_code` varchar(20) NOT NULL,
  `account_name` varchar(100) NOT NULL,
  `account_type` enum('asset','liability','equity','income','expense') NOT NULL,
  `category` varchar(50) DEFAULT 'general',
  `description` text DEFAULT NULL,
  `balance` decimal(15,2) DEFAULT 0.00,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_account_code` (`account_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `accounts` (`id`, `account_code`, `account_name`, `account_type`, `category`, `description`, `balance`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1,	'1000',	'Cash Account',	'asset',	'cash',	NULL,	0.00,	1,	NULL,	'2026-08-25 10:01:24',	'2026-08-25 10:01:24'),
(2,	'1100',	'Bank Account',	'asset',	'bank',	NULL,	0.00,	1,	NULL,	'2026-08-25 10:01:24',	'2026-08-25 10:01:24'),
(3,	'1200',	'Savings Account',	'asset',	'savings',	NULL,	0.00,	1,	NULL,	'2026-08-25 10:01:24',	'2026-08-25 10:01:24'),
(4,	'2000',	'Accounts Payable',	'liability',	'payables',	NULL,	0.00,	1,	NULL,	'2026-08-25 10:01:24',	'2026-08-25 10:01:24'),
(5,	'3000',	'Equity',	'equity',	'equity',	NULL,	0.00,	1,	NULL,	'2026-08-25 10:01:24',	'2026-08-25 10:01:24'),
(6,	'4000',	'Income',	'income',	'income',	NULL,	0.00,	1,	NULL,	'2026-08-25 10:01:24',	'2026-08-25 10:01:24'),
(7,	'5000',	'Expenses',	'expense',	'expense',	NULL,	0.00,	1,	NULL,	'2026-08-25 10:01:24',	'2026-08-25 10:01:24'),
(8,	'ACC-001',	'Cash',	'asset',	'general',	'Petty cash in hand',	0.00,	1,	NULL,	'2026-09-10 14:09:26',	'2026-09-10 14:09:26'),
(9,	'ACC-002',	'Bank Account',	'asset',	'general',	'Main operating account',	0.00,	1,	NULL,	'2026-09-10 14:09:26',	'2026-09-10 14:09:26'),
(10,	'ACC-003',	'Savings Revenue',	'income',	'general',	'Interest earned on savings',	0.00,	1,	NULL,	'2026-09-10 14:09:26',	'2026-09-10 14:09:26');

DROP TABLE IF EXISTS `action_items`;
CREATE TABLE `action_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `meeting_id` int(11) DEFAULT NULL,
  `title` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `responsible_person_id` int(11) NOT NULL,
  `deadline` date NOT NULL,
  `priority` enum('low','medium','high','critical') DEFAULT 'medium',
  `status` enum('pending','in_progress','completed','overdue','cancelled') DEFAULT 'pending',
  `completion_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `meeting_id` (`meeting_id`),
  KEY `responsible_person_id` (`responsible_person_id`),
  CONSTRAINT `action_items_ibfk_1` FOREIGN KEY (`meeting_id`) REFERENCES `meetings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `action_items_ibfk_2` FOREIGN KEY (`responsible_person_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `activities`;
CREATE TABLE `activities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `activity_code` varchar(20) NOT NULL,
  `project_id` int(11) DEFAULT NULL,
  `budget_id` int(11) DEFAULT NULL,
  `activity_type` varchar(50) NOT NULL DEFAULT 'other',
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `objectives` text DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `venue` varchar(200) DEFAULT NULL,
  `district` varchar(50) DEFAULT NULL,
  `sub_county` varchar(50) DEFAULT NULL,
  `parish` varchar(50) DEFAULT NULL,
  `village` varchar(50) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `status` enum('planned','confirmed','in_progress','completed','cancelled','postponed') DEFAULT 'planned',
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `budget` decimal(12,2) DEFAULT 0.00,
  `actual_cost` decimal(12,2) DEFAULT 0.00,
  `attendees_expected` int(11) DEFAULT 0,
  `attendees_actual` int(11) DEFAULT 0,
  `organizer` varchar(100) DEFAULT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `contact_email` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `outcomes` text DEFAULT NULL,
  `recommendations` text DEFAULT NULL,
  `follow_up_actions` text DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `document_path` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_activity_code` (`activity_code`),
  KEY `activity_type` (`activity_type`),
  KEY `status` (`status`),
  KEY `start_date` (`start_date`),
  KEY `district` (`district`),
  KEY `created_by` (`created_by`),
  KEY `project_id` (`project_id`),
  KEY `budget_id` (`budget_id`),
  CONSTRAINT `activities_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `activities_ibfk_2` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `activities_ibfk_3` FOREIGN KEY (`budget_id`) REFERENCES `budgets` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `activities` (`id`, `activity_code`, `project_id`, `budget_id`, `activity_type`, `title`, `description`, `objectives`, `start_date`, `end_date`, `start_time`, `end_time`, `location`, `venue`, `district`, `sub_county`, `parish`, `village`, `latitude`, `longitude`, `status`, `priority`, `budget`, `actual_cost`, `attendees_expected`, `attendees_actual`, `organizer`, `contact_person`, `contact_phone`, `contact_email`, `notes`, `outcomes`, `recommendations`, `follow_up_actions`, `photo_path`, `document_path`, `created_by`, `created_at`, `updated_at`) VALUES
(2,	'EVT-2026-00001',	NULL,	NULL,	'other',	'Demo',	NULL,	NULL,	'2026-09-19',	'2026-09-23',	'05:05:00',	'19:06:00',	'Kitebiika',	'Office Premises',	'Kyankwanzi',	'Kisaala',	'Luwuuna',	'Kitebika',	NULL,	NULL,	'planned',	'medium',	5000.00,	0.00,	5,	0,	'Loic Emma',	'Niringiyimaana Emmanuel',	'0703497337',	'emmanuelniringiyimaana@gmail.com',	'N/A',	NULL,	NULL,	NULL,	NULL,	NULL,	1,	'2026-09-12 13:05:34',	'2026-09-12 13:11:16');

DROP TABLE IF EXISTS `activity_checklist`;
CREATE TABLE `activity_checklist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `activity_id` int(11) NOT NULL,
  `item` varchar(200) NOT NULL,
  `completed` tinyint(1) DEFAULT 0,
  `completed_by` int(11) DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `activity_id` (`activity_id`),
  KEY `activity_checklist_ibfk_2` (`completed_by`),
  CONSTRAINT `activity_checklist_ibfk_1` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `activity_checklist_ibfk_2` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `activity_participants`;
CREATE TABLE `activity_participants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `activity_id` int(11) NOT NULL,
  `contact_id` int(11) DEFAULT NULL,
  `participant_name` varchar(100) DEFAULT NULL,
  `participant_email` varchar(100) DEFAULT NULL,
  `participant_phone` varchar(20) DEFAULT NULL,
  `organization` varchar(100) DEFAULT NULL,
  `role` enum('attendee','speaker','facilitator','organizer','observer','vip') DEFAULT 'attendee',
  `attended` tinyint(1) DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `activity_id` (`activity_id`),
  KEY `contact_id` (`contact_id`),
  CONSTRAINT `activity_participants_ibfk_1` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `activity_participants_ibfk_2` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `activity_resources`;
CREATE TABLE `activity_resources` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `activity_id` int(11) NOT NULL,
  `resource_name` varchar(100) NOT NULL,
  `resource_type` enum('document','photo','video','equipment','material','other') DEFAULT 'document',
  `file_path` varchar(255) DEFAULT NULL,
  `document_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `activity_id` (`activity_id`),
  KEY `document_id` (`document_id`),
  CONSTRAINT `activity_resources_ibfk_1` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `activity_resources_ibfk_2` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `activity_types`;
CREATE TABLE `activity_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type_code` varchar(20) NOT NULL,
  `type_name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `color` varchar(7) DEFAULT '#3B82F6',
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_type_code` (`type_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `activity_types` (`id`, `type_code`, `type_name`, `description`, `color`, `is_active`, `display_order`, `created_at`) VALUES
(1,	'event',	'Event',	'General events and gatherings',	'#3B82F6',	1,	1,	'2026-09-01 13:51:22'),
(2,	'field_visit',	'Field Visit',	'Field monitoring and evaluation visits',	'#10B981',	1,	2,	'2026-09-01 13:51:22'),
(3,	'meeting',	'Meeting',	'Internal or external meetings',	'#8B5CF6',	1,	3,	'2026-09-01 13:51:22'),
(4,	'training',	'Training',	'Training sessions and capacity building',	'#F59E0B',	1,	4,	'2026-09-01 13:51:22'),
(5,	'workshop',	'Workshop',	'Workshops and hands-on sessions',	'#EF4444',	1,	5,	'2026-09-01 13:51:22'),
(6,	'seminar',	'Seminar',	'Seminars and presentations',	'#EC4899',	1,	6,	'2026-09-01 13:51:22'),
(7,	'conference',	'Conference',	'Conferences and large gatherings',	'#6366F1',	1,	7,	'2026-09-01 13:51:22'),
(8,	'other',	'Other',	'Other activity types',	'#6B7280',	1,	8,	'2026-09-01 13:51:22');

DROP TABLE IF EXISTS `agriculture_activities`;
CREATE TABLE `agriculture_activities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `activity_name` varchar(100) NOT NULL,
  `activity_date` date NOT NULL,
  `description` text DEFAULT NULL,
  `cost` decimal(15,2) DEFAULT 0.00,
  `status` enum('planned','in_progress','completed') DEFAULT 'planned',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `agriculture_activities_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `agriculture_projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `agriculture_harvests`;
CREATE TABLE `agriculture_harvests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `harvest_date` date NOT NULL,
  `quantity_harvested` decimal(10,2) NOT NULL,
  `unit` varchar(20) DEFAULT 'kg',
  `revenue` decimal(15,2) DEFAULT 0.00,
  `customer_name` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `agriculture_harvests_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `agriculture_projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `agriculture_inputs`;
CREATE TABLE `agriculture_inputs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `input_name` varchar(100) NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `unit` varchar(20) DEFAULT 'kg',
  `cost` decimal(15,2) DEFAULT 0.00,
  `input_date` date NOT NULL,
  `supplier` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `agriculture_inputs_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `agriculture_projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `agriculture_projects`;
CREATE TABLE `agriculture_projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_code` varchar(20) NOT NULL,
  `project_name` varchar(100) NOT NULL,
  `enterprise_id` int(11) DEFAULT NULL,
  `crop_type` varchar(50) NOT NULL,
  `land_size` decimal(10,2) DEFAULT 0.00,
  `planting_date` date NOT NULL,
  `expected_harvest` decimal(10,2) DEFAULT 0.00,
  `actual_harvest` decimal(10,2) DEFAULT 0.00,
  `status` enum('planned','planted','growing','harvested','completed') DEFAULT 'planned',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_project_code` (`project_code`),
  KEY `idx_enterprise` (`enterprise_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `announcements`;
CREATE TABLE `announcements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `content` text NOT NULL,
  `announcement_type` varchar(50) DEFAULT 'general',
  `target_roles` varchar(255) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `status` enum('draft','published','archived') DEFAULT 'draft',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `apprenticeships`;
CREATE TABLE `apprenticeships` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `apprentice_id` int(11) NOT NULL,
  `mentor_id` int(11) DEFAULT NULL,
  `skill_id` int(11) NOT NULL,
  `organization_name` varchar(100) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('active','completed','withdrawn','suspended') DEFAULT 'active',
  `attendance_record` text DEFAULT NULL,
  `progress_notes` text DEFAULT NULL,
  `assessment_result` text DEFAULT NULL,
  `completion_verified` tinyint(1) DEFAULT 0,
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `apprentice_id` (`apprentice_id`),
  KEY `mentor_id` (`mentor_id`),
  KEY `skill_id` (`skill_id`),
  CONSTRAINT `apprenticeships_ibfk_1` FOREIGN KEY (`apprentice_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `apprenticeships_ibfk_2` FOREIGN KEY (`mentor_id`) REFERENCES `members` (`id`) ON DELETE SET NULL,
  CONSTRAINT `apprenticeships_ibfk_3` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `assets`;
CREATE TABLE `assets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `asset_code` varchar(20) NOT NULL,
  `asset_type` enum('asset','inventory','equipment','furniture','vehicle','electronics','other') NOT NULL DEFAULT 'asset',
  `name` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `serial_number` varchar(100) DEFAULT NULL,
  `model` varchar(100) DEFAULT NULL,
  `manufacturer` varchar(100) DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `purchase_price` decimal(12,2) DEFAULT 0.00,
  `current_value` decimal(12,2) DEFAULT 0.00,
  `depreciation_rate` decimal(5,2) DEFAULT 0.00,
  `warranty_expiry` date DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `project_id` int(11) DEFAULT NULL,
  `status` enum('available','in_use','under_repair','disposed','lost') DEFAULT 'available',
  `condition` enum('excellent','good','fair','poor') DEFAULT 'good',
  `quantity` int(11) DEFAULT 1,
  `unit` varchar(20) DEFAULT 'piece',
  `reorder_level` int(11) DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `asset_number` varchar(20) DEFAULT NULL,
  `asset_name` varchar(100) DEFAULT NULL,
  `category` varchar(50) DEFAULT NULL,
  `purchase_cost` decimal(15,2) DEFAULT 0.00,
  `responsible_person_id` int(11) DEFAULT NULL,
  `enterprise_id` int(11) DEFAULT NULL,
  `disposal_date` date DEFAULT NULL,
  `disposal_value` decimal(15,2) DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_asset_code` (`asset_code`),
  UNIQUE KEY `idx_asset_number` (`asset_number`),
  KEY `asset_type` (`asset_type`),
  KEY `status` (`status`),
  KEY `assigned_to` (`assigned_to`),
  KEY `project_id` (`project_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `assets_ibfk_1` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `assets_ibfk_2` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `assets_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `asset_categories`;
CREATE TABLE `asset_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_code` varchar(20) NOT NULL,
  `category_name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `color` varchar(7) DEFAULT '#3B82F6',
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `category_key` varchar(50) DEFAULT NULL,
  `icon` varchar(50) DEFAULT 'fa-box',
  `depreciation_rate` decimal(5,2) DEFAULT 0.00,
  `useful_life_years` int(11) DEFAULT 5,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_category_code` (`category_code`),
  UNIQUE KEY `idx_category_name` (`category_name`),
  UNIQUE KEY `idx_category_key` (`category_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `asset_categories` (`id`, `category_code`, `category_name`, `description`, `color`, `is_active`, `display_order`, `sort_order`, `created_at`, `category_key`, `icon`, `depreciation_rate`, `useful_life_years`) VALUES
(1,	'asset',	'Asset',	'General assets',	'#3B82F6',	1,	1,	0,	'2026-09-01 13:51:22',	NULL,	'fa-box',	0.00,	5),
(2,	'inventory',	'Inventory',	'Inventory items',	'#10B981',	1,	2,	0,	'2026-09-01 13:51:22',	NULL,	'fa-box',	0.00,	5),
(3,	'equipment',	'Equipment',	'Equipment and tools',	'#F59E0B',	1,	3,	0,	'2026-09-01 13:51:22',	NULL,	'fa-box',	0.00,	5),
(4,	'furniture',	'Furniture',	'Furniture items',	'#8B5CF6',	1,	4,	0,	'2026-09-01 13:51:22',	NULL,	'fa-box',	0.00,	5),
(5,	'vehicle',	'Vehicle',	'Vehicles',	'#EF4444',	1,	5,	0,	'2026-09-01 13:51:22',	NULL,	'fa-box',	0.00,	5),
(6,	'electronics',	'Electronics',	'Electronic devices',	'#06B6D4',	1,	6,	0,	'2026-09-01 13:51:22',	NULL,	'fa-box',	0.00,	5),
(7,	'other',	'Other',	'Other items',	'#6B7280',	1,	7,	0,	'2026-09-01 13:51:22',	NULL,	'fa-box',	0.00,	5);

DROP TABLE IF EXISTS `asset_maintenance`;
CREATE TABLE `asset_maintenance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `asset_id` int(11) NOT NULL,
  `maintenance_type` enum('routine','repair','inspection','upgrade') DEFAULT 'routine',
  `description` text DEFAULT NULL,
  `maintenance_date` date NOT NULL,
  `cost` decimal(12,2) DEFAULT 0.00,
  `performed_by` varchar(100) DEFAULT NULL,
  `next_due_date` date DEFAULT NULL,
  `status` enum('scheduled','in_progress','completed','cancelled') DEFAULT 'scheduled',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `next_maintenance_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `asset_id` (`asset_id`),
  CONSTRAINT `asset_maintenance_ibfk_1` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `asset_transactions`;
CREATE TABLE `asset_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `asset_id` int(11) NOT NULL,
  `transaction_type` enum('check_out','check_in','transfer','disposal','return') NOT NULL,
  `from_user_id` int(11) DEFAULT NULL,
  `to_user_id` int(11) DEFAULT NULL,
  `from_location` varchar(200) DEFAULT NULL,
  `to_location` varchar(200) DEFAULT NULL,
  `transaction_date` date NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `asset_id` (`asset_id`),
  KEY `from_user_id` (`from_user_id`),
  KEY `to_user_id` (`to_user_id`),
  KEY `asset_transactions_ibfk_4` (`created_by`),
  CONSTRAINT `asset_transactions_ibfk_1` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `asset_transactions_ibfk_2` FOREIGN KEY (`from_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `asset_transactions_ibfk_3` FOREIGN KEY (`to_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `asset_transactions_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `module` varchar(50) NOT NULL,
  `record_id` int(11) DEFAULT NULL,
  `old_values` text DEFAULT NULL,
  `new_values` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `idx_audit_logs_created_at` (`created_at`),
  CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `module`, `record_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES
(1,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36',	'2026-09-01 14:17:17'),
(2,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36',	'2026-09-01 14:38:12'),
(3,	NULL,	'failed_login',	'auth',	NULL,	NULL,	'Username: admin',	'127.0.0.1',	'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36',	'2026-09-02 05:22:18'),
(4,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36',	'2026-09-02 05:22:26'),
(5,	NULL,	'failed_login',	'auth',	NULL,	NULL,	'Username: admin',	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 10:27:19'),
(7,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 10:29:23'),
(8,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 11:00:00'),
(9,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 11:47:56'),
(10,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 12:17:10'),
(11,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 12:22:59'),
(12,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 12:45:51'),
(13,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 12:46:42'),
(14,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 12:47:10'),
(15,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 12:59:26'),
(16,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 13:11:01'),
(17,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 13:11:30'),
(18,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 13:12:46'),
(19,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 13:13:16'),
(20,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 13:35:18'),
(21,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 13:37:12'),
(22,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 13:44:51'),
(23,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 13:47:39'),
(24,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 14:19:38'),
(25,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 14:22:39'),
(26,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.8875',	'2026-09-02 14:22:55'),
(33,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36',	'2026-09-05 11:18:00'),
(34,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36',	'2026-09-09 05:15:59'),
(35,	1,	'updated_profile',	'profile',	1,	NULL,	'{\"email\":\"admin@kyedi.org\",\"name\":\"Super Administrator\",\"photo_updated\":true}',	'127.0.0.1',	NULL,	'2026-09-09 05:16:47'),
(36,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36',	'2026-09-09 13:37:06'),
(37,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36',	'2026-09-10 13:34:21'),
(38,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36',	'2026-09-12 05:32:08'),
(39,	1,	'created_member',	'members',	12,	NULL,	'{\"member_number\":\"2026-000002\",\"name\":\"Niringiyimaana Emmanuel\"}',	'127.0.0.1',	NULL,	'2026-09-12 07:36:43'),
(40,	1,	'updated_member',	'members',	12,	NULL,	'{\"member_id\":12,\"name\":\"Niringiyimaana Emmanuel\",\"fields\":[\"csrf_token\",\"first_name\",\"last_name\",\"other_name\",\"date_of_birth\",\"gender\",\"phone\",\"alternate_phone\",\"email\",\"village\",\"parish\",\"sub_county\",\"district\",\"education\",\"occupation\",\"previous_experience\",\"business_interests\",\"category_id\",\"status\",\"skills\"]}',	'127.0.0.1',	NULL,	'2026-09-12 07:37:31'),
(41,	NULL,	'failed_login',	'auth',	NULL,	NULL,	'Username: admin',	'127.0.0.1',	'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36',	'2026-09-12 10:06:29'),
(43,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36',	'2026-09-12 10:41:26'),
(45,	1,	'uploaded_document',	'documents',	1,	NULL,	'{\"title\":\"Proposal\"}',	'127.0.0.1',	NULL,	'2026-09-15 06:32:02'),
(46,	1,	'updated_document',	'documents',	1,	NULL,	'{\"title\":\"Proposal\"}',	'127.0.0.1',	NULL,	'2026-09-15 08:13:24'),
(49,	1,	'deleted_duplicate_contact',	'contacts',	10,	'{\"id\":\"10\",\"contact_code\":\"DON-2026-0001\",\"contact_type\":\"donor\",\"organization_name\":\"USAID Uganda\",\"contact_first_name\":null,\"contact_last_name\":null,\"contact_title\":null,\"email\":\"info@usaaid.org\",\"phone\":\"+256771000001\",\"phone_secondary\":null,\"website\":null,\"address\":null,\"district\":\"Kampala\",\"sub_county\":null,\"parish\":null,\"village\":null,\"country\":\"Uganda\",\"sector\":null,\"description\":null,\"objectives\":null,\"status\":\"active\",\"priority\":\"high\",\"date_of_birth\":null,\"gender\":null,\"national_id\":null,\"marital_status\":null,\"education_level\":null,\"occupation\":null,\"skills\":null,\"interests\":null,\"emergency_contact_name\":null,\"emergency_contact_phone\":null,\"emergency_contact_relation\":null,\"join_date\":null,\"exit_date\":null,\"notes\":null,\"photo_path\":null,\"document_path\":null,\"created_by\":null,\"created_at\":\"2026-09-10 17:09:26\",\"updated_at\":\"2026-09-10 17:09:26\"}',	NULL,	'127.0.0.1',	NULL,	'2026-09-15 14:00:43'),
(50,	1,	'deleted_duplicate_contact',	'contacts',	11,	'{\"id\":\"11\",\"contact_code\":\"PAR-2026-0001\",\"contact_type\":\"partner\",\"organization_name\":\"Mukono NGO Network\",\"contact_first_name\":null,\"contact_last_name\":null,\"contact_title\":null,\"email\":\"info@mukono-ngo.or.ug\",\"phone\":\"+256772000001\",\"phone_secondary\":null,\"website\":null,\"address\":null,\"district\":\"Mukono\",\"sub_county\":null,\"parish\":null,\"village\":null,\"country\":\"Uganda\",\"sector\":null,\"description\":null,\"objectives\":null,\"status\":\"active\",\"priority\":\"medium\",\"date_of_birth\":null,\"gender\":null,\"national_id\":null,\"marital_status\":null,\"education_level\":null,\"occupation\":null,\"skills\":null,\"interests\":null,\"emergency_contact_name\":null,\"emergency_contact_phone\":null,\"emergency_contact_relation\":null,\"join_date\":null,\"exit_date\":null,\"notes\":null,\"photo_path\":null,\"document_path\":null,\"created_by\":null,\"created_at\":\"2026-09-10 17:09:26\",\"updated_at\":\"2026-09-10 17:09:26\"}',	NULL,	'127.0.0.1',	NULL,	'2026-09-15 14:00:43'),
(51,	1,	'deleted_duplicate_contact',	'contacts',	12,	'{\"id\":\"12\",\"contact_code\":\"CUS-2026-0001\",\"contact_type\":\"customer\",\"organization_name\":\"John Traders Ltd\",\"contact_first_name\":null,\"contact_last_name\":null,\"contact_title\":null,\"email\":\"sales@johntraders.com\",\"phone\":\"+256773000001\",\"phone_secondary\":null,\"website\":null,\"address\":null,\"district\":\"Wakiso\",\"sub_county\":null,\"parish\":null,\"village\":null,\"country\":\"Uganda\",\"sector\":null,\"description\":null,\"objectives\":null,\"status\":\"active\",\"priority\":\"medium\",\"date_of_birth\":null,\"gender\":null,\"national_id\":null,\"marital_status\":null,\"education_level\":null,\"occupation\":null,\"skills\":null,\"interests\":null,\"emergency_contact_name\":null,\"emergency_contact_phone\":null,\"emergency_contact_relation\":null,\"join_date\":null,\"exit_date\":null,\"notes\":null,\"photo_path\":null,\"document_path\":null,\"created_by\":null,\"created_at\":\"2026-09-10 17:09:26\",\"updated_at\":\"2026-09-10 17:09:26\"}',	NULL,	'127.0.0.1',	NULL,	'2026-09-15 14:00:43'),
(90,	1,	'issued_certificate',	'certificates',	3,	NULL,	'{\"number\":\"\"}',	'127.0.0.1',	NULL,	'2026-09-17 12:34:00'),
(122,	NULL,	'failed_login',	'auth',	NULL,	NULL,	'Username: admin',	'127.0.0.1',	'curl/8.21.0',	'2026-09-24 13:32:54'),
(123,	NULL,	'failed_login',	'auth',	NULL,	NULL,	'Username: admin',	'127.0.0.1',	'curl/8.21.0',	'2026-09-24 13:34:25'),
(129,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'curl/8.21.0',	'2026-09-24 14:46:49'),
(131,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36',	'2026-09-26 08:50:34'),
(133,	1,	'created_loan_product',	'loans',	1,	NULL,	'{\"name\":\"Enterprise Growth Loan\"}',	'127.0.0.1',	NULL,	'2026-09-29 13:07:35'),
(145,	1,	'logout',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36',	'2026-10-15 13:04:53'),
(146,	1,	'login',	'auth',	NULL,	NULL,	NULL,	'127.0.0.1',	'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36',	'2026-10-15 13:05:04');

DROP TABLE IF EXISTS `beneficiaries`;
CREATE TABLE `beneficiaries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `beneficiary_number` varchar(20) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `district` varchar(50) DEFAULT NULL,
  `sub_county` varchar(50) DEFAULT NULL,
  `parish` varchar(50) DEFAULT NULL,
  `village` varchar(50) DEFAULT NULL,
  `education_level` enum('none','primary','secondary','tertiary','vocational','other') DEFAULT NULL,
  `employment_status` enum('employed','self_employed','unemployed','student','apprentice') DEFAULT NULL,
  `is_member` tinyint(1) DEFAULT 0,
  `member_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('active','inactive','graduated','transferred') DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_beneficiary_number` (`beneficiary_number`),
  KEY `member_id` (`member_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `beneficiaries_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL,
  CONSTRAINT `beneficiaries_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `beneficiary_programs`;
CREATE TABLE `beneficiary_programs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `beneficiary_id` int(11) NOT NULL,
  `program_id` int(11) NOT NULL,
  `enrollment_date` date NOT NULL,
  `completion_date` date DEFAULT NULL,
  `status` enum('enrolled','in_progress','completed','dropped','transferred') DEFAULT 'enrolled',
  `outcome_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `beneficiary_id` (`beneficiary_id`),
  KEY `program_id` (`program_id`),
  CONSTRAINT `beneficiary_programs_ibfk_1` FOREIGN KEY (`beneficiary_id`) REFERENCES `beneficiaries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `beneficiary_programs_ibfk_2` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `beneficiary_services`;
CREATE TABLE `beneficiary_services` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `beneficiary_id` int(11) NOT NULL,
  `service_type` varchar(100) NOT NULL,
  `service_date` date NOT NULL,
  `description` text DEFAULT NULL,
  `value` decimal(12,2) DEFAULT 0.00,
  `provided_by` int(11) DEFAULT NULL,
  `program_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `beneficiary_id` (`beneficiary_id`),
  KEY `provided_by` (`provided_by`),
  KEY `program_id` (`program_id`),
  CONSTRAINT `beneficiary_services_ibfk_1` FOREIGN KEY (`beneficiary_id`) REFERENCES `beneficiaries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `beneficiary_services_ibfk_2` FOREIGN KEY (`provided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `beneficiary_services_ibfk_3` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `budgets`;
CREATE TABLE `budgets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `budget_ref` varchar(30) NOT NULL,
  `title` varchar(100) NOT NULL,
  `budget_type` enum('organization','project','enterprise','department') NOT NULL,
  `source_id` int(11) DEFAULT NULL,
  `fiscal_year` varchar(20) NOT NULL,
  `total_amount` decimal(15,2) NOT NULL,
  `actual_spent` decimal(15,2) DEFAULT 0.00,
  `status` enum('draft','approved','active','closed') DEFAULT 'draft',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_budget_ref` (`budget_ref`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `budget_items`;
CREATE TABLE `budget_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `budget_id` int(11) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `category` varchar(50) NOT NULL,
  `planned_amount` decimal(15,2) NOT NULL,
  `actual_amount` decimal(15,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `title` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `budget_id` (`budget_id`),
  CONSTRAINT `budget_items_ibfk_1` FOREIGN KEY (`budget_id`) REFERENCES `budgets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `campaigns`;
CREATE TABLE `campaigns` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `campaign_code` varchar(20) NOT NULL,
  `campaign_name` varchar(200) NOT NULL,
  `campaign_type` enum('fundraising','awareness','advocacy','other') DEFAULT 'other',
  `description` text DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `target_amount` decimal(15,2) DEFAULT 0.00,
  `amount_raised` decimal(15,2) DEFAULT 0.00,
  `target_beneficiaries` int(11) DEFAULT 0,
  `beneficiaries_reached` int(11) DEFAULT 0,
  `status` enum('planning','active','completed','cancelled') DEFAULT 'planning',
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_campaign_code` (`campaign_code`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `campaigns_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `certificates`;
CREATE TABLE `certificates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `certificate_number` varchar(50) NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `contact_id` int(11) DEFAULT NULL,
  `program_id` int(11) DEFAULT NULL,
  `program_participant_id` int(11) DEFAULT NULL,
  `training_registration_id` int(11) DEFAULT NULL,
  `certificate_type` varchar(50) DEFAULT 'training',
  `issue_date` date NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `status` enum('draft','issued','revoked') DEFAULT 'draft',
  `issued_by` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_certificate_number` (`certificate_number`),
  KEY `member_id` (`member_id`),
  KEY `training_registration_id` (`training_registration_id`),
  KEY `idx_certificates_contact_id` (`contact_id`),
  KEY `idx_certificates_program_id` (`program_id`),
  KEY `idx_certificates_participant_id` (`program_participant_id`),
  CONSTRAINT `certificates_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `certificates_ibfk_2` FOREIGN KEY (`training_registration_id`) REFERENCES `training_registrations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `certificates` (`id`, `certificate_number`, `member_id`, `contact_id`, `program_id`, `program_participant_id`, `training_registration_id`, `certificate_type`, `issue_date`, `expiry_date`, `file_path`, `status`, `issued_by`, `notes`, `created_at`, `updated_at`) VALUES
(3,	'CERT-2026-00003',	1,	NULL,	NULL,	NULL,	NULL,	'training',	'2026-09-17',	NULL,	NULL,	'issued',	1,	'',	'2026-09-17 12:34:00',	'2026-09-17 13:11:18');

DROP TABLE IF EXISTS `committees`;
CREATE TABLE `committees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `committee_key` varchar(50) NOT NULL,
  `committee_name` varchar(100) NOT NULL,
  `committee_type` enum('standing','ad_hoc','executive','advisory') DEFAULT 'standing',
  `description` text DEFAULT NULL,
  `mandate` text DEFAULT NULL,
  `chairperson_id` int(11) DEFAULT NULL,
  `meeting_frequency` varchar(50) DEFAULT 'monthly',
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_committee_key` (`committee_key`),
  UNIQUE KEY `idx_committee_name` (`committee_name`),
  KEY `chairperson_id` (`chairperson_id`),
  CONSTRAINT `committees_ibfk_1` FOREIGN KEY (`chairperson_id`) REFERENCES `members` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `committees` (`id`, `committee_key`, `committee_name`, `committee_type`, `description`, `mandate`, `chairperson_id`, `meeting_frequency`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1,	'executive',	'Executive',	'executive',	'N/A',	'N/A',	12,	'monthly',	1,	1,	'2026-09-12 07:39:57',	'2026-09-12 07:39:57');

DROP TABLE IF EXISTS `committee_members`;
CREATE TABLE `committee_members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `committee_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `role` varchar(50) DEFAULT 'member',
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_committee_member` (`committee_id`,`member_id`),
  KEY `member_id` (`member_id`),
  CONSTRAINT `committee_members_ibfk_1` FOREIGN KEY (`committee_id`) REFERENCES `committees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `committee_members_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `contacts`;
CREATE TABLE `contacts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `contact_code` varchar(20) NOT NULL,
  `contact_type` enum('donor','partner','member','customer','beneficiary','volunteer','other') NOT NULL DEFAULT 'other',
  `organization_name` varchar(150) DEFAULT NULL,
  `contact_first_name` varchar(50) DEFAULT NULL,
  `contact_last_name` varchar(50) DEFAULT NULL,
  `contact_title` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `phone_secondary` varchar(20) DEFAULT NULL,
  `website` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `district` varchar(50) DEFAULT NULL,
  `sub_county` varchar(50) DEFAULT NULL,
  `parish` varchar(50) DEFAULT NULL,
  `village` varchar(50) DEFAULT NULL,
  `country` varchar(50) DEFAULT 'Uganda',
  `sector` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `objectives` text DEFAULT NULL,
  `status` enum('active','inactive','prospect','former','suspended') DEFAULT 'active',
  `priority` enum('low','medium','high','strategic') DEFAULT 'medium',
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `national_id` varchar(20) DEFAULT NULL,
  `marital_status` enum('single','married','divorced','widowed') DEFAULT NULL,
  `education_level` varchar(50) DEFAULT NULL,
  `occupation` varchar(100) DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `interests` text DEFAULT NULL,
  `emergency_contact_name` varchar(100) DEFAULT NULL,
  `emergency_contact_phone` varchar(20) DEFAULT NULL,
  `emergency_contact_relation` varchar(50) DEFAULT NULL,
  `join_date` date DEFAULT NULL,
  `exit_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `document_path` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_contact_code` (`contact_code`),
  KEY `contact_type` (`contact_type`),
  KEY `status` (`status`),
  KEY `email` (`email`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `contacts_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `contacts` (`id`, `contact_code`, `contact_type`, `organization_name`, `contact_first_name`, `contact_last_name`, `contact_title`, `email`, `phone`, `phone_secondary`, `website`, `address`, `district`, `sub_county`, `parish`, `village`, `country`, `sector`, `description`, `objectives`, `status`, `priority`, `date_of_birth`, `gender`, `national_id`, `marital_status`, `education_level`, `occupation`, `skills`, `interests`, `emergency_contact_name`, `emergency_contact_phone`, `emergency_contact_relation`, `join_date`, `exit_date`, `notes`, `photo_path`, `document_path`, `created_by`, `created_at`, `updated_at`) VALUES
(1,	'DON-2026-00001',	'donor',	'USAID Uganda',	NULL,	NULL,	NULL,	'info@usaaid.org',	'+256771000001',	NULL,	NULL,	NULL,	'Kampala',	NULL,	NULL,	NULL,	'Uganda',	NULL,	NULL,	NULL,	'active',	'high',	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	'2026-09-10 13:55:12',	'2026-09-15 14:00:43'),
(2,	'PAR-2026-00001',	'partner',	'Mukono NGO Network',	NULL,	NULL,	NULL,	'info@mukono-ngo.or.ug',	'+256772000001',	NULL,	NULL,	NULL,	'Mukono',	NULL,	NULL,	NULL,	'Uganda',	NULL,	NULL,	NULL,	'active',	'medium',	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	'2026-09-10 13:55:12',	'2026-09-15 14:00:43'),
(3,	'CUS-2026-00001',	'customer',	'John Traders Ltd',	NULL,	NULL,	NULL,	'sales@johntraders.com',	'+256773000001',	NULL,	NULL,	NULL,	'Wakiso',	NULL,	NULL,	NULL,	'Uganda',	NULL,	NULL,	NULL,	'active',	'medium',	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	'2026-09-10 13:55:12',	'2026-09-15 14:00:43'),
(14,	'MEM-2026-00001',	'member',	NULL,	'Super',	'Administrator',	NULL,	'admin@kyedi.org',	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	'Uganda',	NULL,	NULL,	NULL,	'active',	'medium',	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	'2026-09-09',	NULL,	NULL,	'uploads/photos/1788931007_b6e52f6b1d010234.jpg',	NULL,	1,	'2026-09-16 06:50:59',	'2026-09-16 06:50:59'),
(15,	'MEM-2026-00002',	'member',	NULL,	'Sarah',	'Namono',	NULL,	'sarah.demo@kyedi.local',	'0771000001',	NULL,	NULL,	NULL,	'Kampala',	NULL,	NULL,	'Nakawa',	'Uganda',	NULL,	NULL,	NULL,	'active',	'medium',	NULL,	'female',	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	'2026-01-15',	NULL,	NULL,	NULL,	NULL,	NULL,	'2026-09-16 06:50:59',	'2026-09-16 06:50:59'),
(17,	'MEM-2026-00004',	'member',	NULL,	'Mary',	'Kato',	NULL,	'mary.kato@example.com',	'+256771000003',	NULL,	NULL,	NULL,	'Kampala',	NULL,	NULL,	'Kawempe',	'Uganda',	NULL,	NULL,	NULL,	'active',	'medium',	NULL,	'female',	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	'2026-09-02',	NULL,	NULL,	NULL,	NULL,	NULL,	'2026-09-16 06:50:59',	'2026-09-16 06:50:59'),
(18,	'MEM-2026-00005',	'member',	NULL,	'Niringiyimaana',	'Emmanuel',	NULL,	'emmanuelniringiyimaana@gmail.com',	'0703497337',	'0706131928',	NULL,	NULL,	'Kyankwanzi',	'Kisaala',	'Luwuuna',	'Kitebika',	'Uganda',	NULL,	NULL,	NULL,	'active',	'medium',	'1999-12-25',	'male',	NULL,	NULL,	'BIST',	'CCR',	NULL,	'Cyber-Security',	NULL,	NULL,	NULL,	'2026-09-12',	NULL,	'Other name: Emmy',	NULL,	NULL,	1,	'2026-09-16 06:50:59',	'2026-09-16 06:50:59'),
(20,	'MEM-2026-00006',	'member',	NULL,	'John',	'Mukasa',	NULL,	'john.demo@kyedi.local',	'0771000002',	NULL,	NULL,	NULL,	'Kampala',	NULL,	NULL,	'Nakawa',	'Uganda',	NULL,	NULL,	NULL,	'active',	'medium',	NULL,	'female',	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	'2026-01-15',	NULL,	NULL,	NULL,	NULL,	NULL,	'2026-09-16 14:41:22',	'2026-09-16 14:41:22');

DROP TABLE IF EXISTS `contact_activities`;
CREATE TABLE `contact_activities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `contact_id` int(11) NOT NULL,
  `activity_type` enum('meeting','call','email','donation','volunteer','training','other') DEFAULT 'other',
  `activity_date` date NOT NULL,
  `subject` varchar(200) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `outcome` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `contact_id` (`contact_id`),
  KEY `activity_date` (`activity_date`),
  KEY `contact_activities_ibfk_2` (`created_by`),
  CONSTRAINT `contact_activities_ibfk_1` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `contact_activities_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `contact_relationships`;
CREATE TABLE `contact_relationships` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `contact_id` int(11) NOT NULL,
  `related_contact_id` int(11) NOT NULL,
  `relationship_type` enum('spouse','parent','child','sibling','colleague','referrer','other') DEFAULT 'other',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `contact_id` (`contact_id`),
  KEY `related_contact_id` (`related_contact_id`),
  CONSTRAINT `contact_relationships_ibfk_1` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `contact_relationships_ibfk_2` FOREIGN KEY (`related_contact_id`) REFERENCES `contacts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `contact_skills`;
CREATE TABLE `contact_skills` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `contact_id` int(11) NOT NULL,
  `skill_id` int(11) NOT NULL,
  `proficiency_level` enum('beginner','intermediate','advanced','expert') DEFAULT 'beginner',
  `certified` tinyint(1) DEFAULT 0,
  `certification_details` varchar(200) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `contact_id` (`contact_id`),
  KEY `skill_id` (`skill_id`),
  CONSTRAINT `contact_skills_ibfk_1` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `contact_skills_ibfk_2` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `contact_skills` (`id`, `contact_id`, `skill_id`, `proficiency_level`, `certified`, `certification_details`, `notes`, `created_at`) VALUES
(1,	1,	4,	'expert',	0,	NULL,	NULL,	'2026-09-10 14:09:26'),
(2,	1,	1,	'beginner',	0,	NULL,	NULL,	'2026-09-17 10:04:15'),
(4,	14,	4,	'beginner',	1,	NULL,	NULL,	'2026-09-17 11:08:04');

DROP TABLE IF EXISTS `contact_tags`;
CREATE TABLE `contact_tags` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tag_name` varchar(50) NOT NULL,
  `color` varchar(7) DEFAULT '#6B7280',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_tag_name` (`tag_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `contact_tag_map`;
CREATE TABLE `contact_tag_map` (
  `contact_id` int(11) NOT NULL,
  `tag_id` int(11) NOT NULL,
  PRIMARY KEY (`contact_id`,`tag_id`),
  KEY `tag_id` (`tag_id`),
  CONSTRAINT `contact_tag_map_ibfk_1` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `contact_tag_map_ibfk_2` FOREIGN KEY (`tag_id`) REFERENCES `contact_tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `contact_types`;
CREATE TABLE `contact_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type_code` varchar(20) NOT NULL,
  `type_name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_type_code` (`type_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `contact_types` (`id`, `type_code`, `type_name`, `description`, `is_active`, `display_order`, `created_at`) VALUES
(1,	'donor',	'Donor',	'Individuals or organizations that make financial contributions',	1,	1,	'2026-09-01 13:51:22'),
(2,	'partner',	'Partner',	'Partner organizations and collaborators',	1,	2,	'2026-09-01 13:51:22'),
(3,	'member',	'Member',	'Registered members of the organization (managed in the Members module)',	1,	3,	'2026-09-01 13:51:22'),
(4,	'customer',	'Customer',	'Customers who purchase goods or services',	1,	4,	'2026-09-01 13:51:22'),
(5,	'beneficiary',	'Beneficiary',	'Individuals who receive benefits or services',	1,	5,	'2026-09-01 13:51:22'),
(6,	'volunteer',	'Volunteer',	'Volunteers who contribute time and skills',	1,	6,	'2026-09-01 13:51:22'),
(7,	'other',	'Other',	'Other contact types',	1,	7,	'2026-09-01 13:51:22');

DROP TABLE IF EXISTS `customers`;
CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_number` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `alternate_phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `village` varchar(100) DEFAULT NULL,
  `parish` varchar(100) DEFAULT NULL,
  `sub_county` varchar(100) DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `customer_type` enum('farmer','household','business','contractor','community','other') DEFAULT 'other',
  `notes` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_customer_number` (`customer_number`),
  UNIQUE KEY `idx_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `documents`;
CREATE TABLE `documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_number` varchar(30) NOT NULL,
  `title` varchar(200) NOT NULL,
  `category_id` int(11) NOT NULL,
  `source_module` varchar(50) DEFAULT NULL,
  `source_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `source_type` enum('file','link') NOT NULL DEFAULT 'file',
  `external_url` varchar(2000) DEFAULT NULL,
  `external_provider` varchar(30) DEFAULT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` int(11) DEFAULT 0,
  `mime_type` varchar(100) DEFAULT NULL,
  `version_number` int(11) DEFAULT 1,
  `owner_id` int(11) DEFAULT NULL,
  `access_level` varchar(20) DEFAULT 'public',
  `status` enum('draft','published','archived') DEFAULT 'published',
  `view_count` int(11) DEFAULT 0,
  `download_count` int(11) DEFAULT 0,
  `uploaded_by` int(11) NOT NULL,
  `uploaded_at` datetime NOT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_document_number` (`document_number`),
  KEY `owner_id` (`owner_id`),
  KEY `uploaded_by` (`uploaded_by`),
  KEY `idx_documents_category` (`category_id`),
  KEY `source` (`source_module`,`source_id`),
  CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `document_categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `documents_ibfk_2` FOREIGN KEY (`owner_id`) REFERENCES `members` (`id`) ON DELETE SET NULL,
  CONSTRAINT `documents_ibfk_3` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `documents` (`id`, `document_number`, `title`, `category_id`, `source_module`, `source_id`, `description`, `source_type`, `external_url`, `external_provider`, `file_name`, `file_path`, `file_size`, `mime_type`, `version_number`, `owner_id`, `access_level`, `status`, `view_count`, `download_count`, `uploaded_by`, `uploaded_at`, `updated_at`) VALUES
(1,	'',	'Proposal',	4,	NULL,	NULL,	'N/A',	'file',	NULL,	NULL,	'budget_kukyala.pdf',	'uploads/documents/1789460004_5297d82d8a83cc56.pdf',	12823,	'application/pdf',	2,	NULL,	'public',	'published',	5,	1,	1,	'2026-09-15 09:32:02',	'2026-10-10 12:03:56'),
(11,	'DOC-2026-00001',	'House',	8,	NULL,	NULL,	'N/A',	'link',	'https://drive.google.com/file/d/1LloG5CV2F4A-RqFy4TAa34cZUdesy81P/view?usp=sharing',	'google_drive',	'House',	'',	0,	'0',	1,	12,	'public',	'published',	0,	0,	1,	'2026-10-10 16:05:20',	'2026-10-10 13:05:20');

DROP TABLE IF EXISTS `document_categories`;
CREATE TABLE `document_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `access_level` varchar(20) DEFAULT 'public',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_category_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `document_categories` (`id`, `category_name`, `description`, `access_level`, `is_active`, `created_at`, `updated_at`) VALUES
(1,	'Constitution',	'Organizational Constitution',	'protected',	1,	'2026-08-24 07:51:17',	'2026-08-24 07:51:17'),
(2,	'Policies',	'Organizational Policies',	'protected',	1,	'2026-08-24 07:51:17',	'2026-08-24 07:51:17'),
(3,	'Minutes',	'Meeting Minutes',	'protected',	1,	'2026-08-24 07:51:17',	'2026-08-24 07:51:17'),
(4,	'Reports',	'Organizational Reports',	'protected',	1,	'2026-08-24 07:51:17',	'2026-08-24 07:51:17'),
(5,	'Contracts',	'Contracts and Agreements',	'protected',	1,	'2026-08-24 07:51:17',	'2026-08-24 07:51:17'),
(6,	'Member Documents',	'Member-related Documents',	'private',	1,	'2026-08-24 07:51:17',	'2026-08-24 07:51:17'),
(7,	'Project Documents',	'Project-related Documents',	'protected',	1,	'2026-08-24 07:51:17',	'2026-08-24 07:51:17'),
(8,	'Activity Resources',	'Files attached to activities (participant lists, reports, photos)',	'public',	1,	'2026-09-19 07:57:50',	'2026-09-19 07:57:50');

DROP TABLE IF EXISTS `donations`;
CREATE TABLE `donations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `donation_number` varchar(20) NOT NULL,
  `donor_id` int(11) DEFAULT NULL,
  `donation_date` date NOT NULL,
  `amount` decimal(15,2) DEFAULT 0.00,
  `donation_type` enum('cash','in_kind','grant','pledge','other') DEFAULT 'cash',
  `description` text DEFAULT NULL,
  `program_id` int(11) DEFAULT NULL,
  `project_id` int(11) DEFAULT NULL,
  `payment_method` enum('cash','bank_transfer','check','mobile_money','other') DEFAULT 'cash',
  `reference_number` varchar(50) DEFAULT NULL,
  `receipt_issued` tinyint(1) DEFAULT 0,
  `receipt_number` varchar(30) DEFAULT NULL,
  `status` enum('pending','received','acknowledged','cancelled') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `contact_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_donation_number` (`donation_number`),
  KEY `donor_id` (`donor_id`),
  KEY `program_id` (`program_id`),
  KEY `project_id` (`project_id`),
  KEY `created_by` (`created_by`),
  KEY `idx_donations_contact_id` (`contact_id`),
  CONSTRAINT `donations_ibfk_1` FOREIGN KEY (`donor_id`) REFERENCES `donors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `donations_ibfk_2` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `donations_ibfk_3` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `donations_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `donations_ibfk_contact` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `donors`;
CREATE TABLE `donors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `donor_number` varchar(20) NOT NULL,
  `organization_name` varchar(100) DEFAULT NULL,
  `contact_first_name` varchar(50) DEFAULT NULL,
  `contact_last_name` varchar(50) DEFAULT NULL,
  `donor_type` enum('individual','organization','government','corporate','ngo','other') DEFAULT 'individual',
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `district` varchar(50) DEFAULT NULL,
  `country` varchar(50) DEFAULT 'Uganda',
  `website` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('active','inactive','prospect') DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_donor_number` (`donor_number`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `donors_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `enterprises`;
CREATE TABLE `enterprises` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `enterprise_number` varchar(20) NOT NULL,
  `enterprise_name` varchar(100) NOT NULL,
  `enterprise_type` varchar(50) DEFAULT 'other',
  `enterprise_type_id` int(11) NOT NULL,
  `description` text DEFAULT NULL,
  `business_plan` text DEFAULT NULL,
  `manager_id` int(11) DEFAULT NULL,
  `startup_capital` decimal(15,2) DEFAULT 0.00,
  `current_capital` decimal(15,2) DEFAULT 0.00,
  `total_revenue` decimal(15,2) DEFAULT 0.00,
  `total_expenses` decimal(15,2) DEFAULT 0.00,
  `net_profit` decimal(15,2) DEFAULT 0.00,
  `type_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`type_data`)),
  `status` enum('proposed','under_review','approved','active','suspended','closed') DEFAULT 'proposed',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_enterprise_number` (`enterprise_number`),
  KEY `enterprise_type_id` (`enterprise_type_id`),
  KEY `manager_id` (`manager_id`),
  CONSTRAINT `enterprises_ibfk_1` FOREIGN KEY (`enterprise_type_id`) REFERENCES `enterprise_types` (`id`) ON DELETE CASCADE,
  CONSTRAINT `enterprises_ibfk_2` FOREIGN KEY (`manager_id`) REFERENCES `members` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `enterprise_categories`;
CREATE TABLE `enterprise_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_key` varchar(50) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT 'fa-folder',
  `color` varchar(20) DEFAULT 'blue',
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_category_key` (`category_key`),
  UNIQUE KEY `idx_category_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `enterprise_members`;
CREATE TABLE `enterprise_members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `enterprise_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `role` varchar(50) DEFAULT 'member',
  `contribution` decimal(15,2) DEFAULT 0.00,
  `ownership_percentage` decimal(8,2) DEFAULT 0.00,
  `join_date` date NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_enterprise_member` (`enterprise_id`,`member_id`),
  KEY `member_id` (`member_id`),
  CONSTRAINT `enterprise_members_ibfk_1` FOREIGN KEY (`enterprise_id`) REFERENCES `enterprises` (`id`) ON DELETE CASCADE,
  CONSTRAINT `enterprise_members_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `enterprise_projects`;
CREATE TABLE `enterprise_projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `enterprise_id` int(11) NOT NULL,
  `project_name` varchar(100) DEFAULT NULL,
  `project_type` enum('agriculture','poultry','handcrafts','digital','construction','other') DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('planned','active','in_progress','completed','suspended') DEFAULT 'planned',
  `project_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`project_data`)),
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `budget` decimal(15,2) DEFAULT 0.00,
  `actual_cost` decimal(15,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `enterprise_id` (`enterprise_id`),
  CONSTRAINT `enterprise_projects_ibfk_1` FOREIGN KEY (`enterprise_id`) REFERENCES `enterprises` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `enterprise_transactions`;
CREATE TABLE `enterprise_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `enterprise_id` int(11) NOT NULL,
  `transaction_ref` varchar(30) NOT NULL,
  `transaction_type` enum('revenue','expense','investment','withdrawal') NOT NULL,
  `transaction_date` date NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(50) NOT NULL,
  `status` enum('pending','completed','cancelled') DEFAULT 'completed',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_transaction_ref` (`transaction_ref`),
  KEY `enterprise_id` (`enterprise_id`),
  CONSTRAINT `enterprise_transactions_ibfk_1` FOREIGN KEY (`enterprise_id`) REFERENCES `enterprises` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `enterprise_types`;
CREATE TABLE `enterprise_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type_key` varchar(50) NOT NULL,
  `type_name` varchar(50) NOT NULL,
  `category` varchar(50) DEFAULT 'general',
  `icon` varchar(50) DEFAULT 'fa-building',
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_type_name` (`type_name`),
  UNIQUE KEY `idx_type_key` (`type_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `enterprise_types` (`id`, `type_key`, `type_name`, `category`, `icon`, `description`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1,	'agriculture',	'Agriculture',	'agriculture',	'fa-tractor',	NULL,	1,	1,	'2026-08-24 07:51:17',	'2026-08-26 08:10:58'),
(2,	'poultry',	'Poultry',	'agriculture',	'fa-egg',	NULL,	1,	2,	'2026-08-24 07:51:17',	'2026-08-26 08:10:58'),
(3,	'bricklaying',	'Bricklaying',	'construction',	'fa-brick',	NULL,	1,	3,	'2026-08-24 07:51:17',	'2026-08-26 08:10:58'),
(4,	'digital_services',	'Digital Services',	'services',	'fa-laptop',	NULL,	1,	4,	'2026-08-24 07:51:17',	'2026-08-26 08:10:58'),
(5,	'handcrafts',	'Handcrafts',	'manufacturing',	'fa-scissors',	NULL,	1,	5,	'2026-08-24 07:51:17',	'2026-08-26 08:10:58'),
(6,	'small_business',	'Small Business',	'business',	'fa-store',	NULL,	1,	6,	'2026-08-24 07:51:17',	'2026-08-26 08:10:58'),
(7,	'joint_enterprise',	'Joint Enterprise',	'collective',	'fa-handshake',	NULL,	1,	7,	'2026-08-24 07:51:17',	'2026-08-26 08:10:58'),
(8,	'',	'Sole Proprietorship',	'general',	'fa-building',	'Single owner business',	1,	0,	'2026-09-10 14:09:26',	'2026-09-10 14:09:26');

DROP TABLE IF EXISTS `events`;
CREATE TABLE `events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_code` varchar(20) NOT NULL,
  `event_name` varchar(200) NOT NULL,
  `event_type` enum('meeting','training','workshop','seminar','conference','community','other') DEFAULT 'other',
  `description` text DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `venue` varchar(200) DEFAULT NULL,
  `district` varchar(50) DEFAULT NULL,
  `sub_county` varchar(50) DEFAULT NULL,
  `parish` varchar(50) DEFAULT NULL,
  `village` varchar(50) DEFAULT NULL,
  `organizer` varchar(100) DEFAULT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `contact_email` varchar(100) DEFAULT NULL,
  `budget` decimal(12,2) DEFAULT 0.00,
  `actual_cost` decimal(12,2) DEFAULT 0.00,
  `attendees_expected` int(11) DEFAULT 0,
  `attendees_actual` int(11) DEFAULT 0,
  `status` enum('planned','confirmed','in_progress','completed','cancelled','postponed') DEFAULT 'planned',
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `notes` text DEFAULT NULL,
  `outcomes` text DEFAULT NULL,
  `recommendations` text DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `document_path` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_event_code` (`event_code`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `events_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `field_visits`;
CREATE TABLE `field_visits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `visit_code` varchar(20) NOT NULL,
  `visit_date` date NOT NULL,
  `location` varchar(200) DEFAULT NULL,
  `district` varchar(50) DEFAULT NULL,
  `sub_county` varchar(50) DEFAULT NULL,
  `parish` varchar(50) DEFAULT NULL,
  `village` varchar(50) DEFAULT NULL,
  `purpose` text DEFAULT NULL,
  `objectives` text DEFAULT NULL,
  `findings` text DEFAULT NULL,
  `recommendations` text DEFAULT NULL,
  `follow_up_actions` text DEFAULT NULL,
  `conducted_by` int(11) DEFAULT NULL,
  `participants` text DEFAULT NULL,
  `status` enum('planned','completed','cancelled') DEFAULT 'planned',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_visit_code` (`visit_code`),
  KEY `conducted_by` (`conducted_by`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `field_visits_ibfk_1` FOREIGN KEY (`conducted_by`) REFERENCES `members` (`id`) ON DELETE SET NULL,
  CONSTRAINT `field_visits_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `financial_transactions`;
CREATE TABLE `financial_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transaction_ref` varchar(30) NOT NULL,
  `transaction_date` date NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `transaction_type` enum('income','expense','transfer') NOT NULL,
  `account_id` int(11) DEFAULT NULL,
  `category` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `reference_number` varchar(50) DEFAULT NULL,
  `source_type` varchar(50) DEFAULT NULL,
  `source_id` int(11) DEFAULT NULL,
  `enterprise_id` int(11) DEFAULT NULL,
  `project_id` int(11) DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT 'cash',
  `status` enum('pending','approved','completed','cancelled') DEFAULT 'pending',
  `requested_by` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `receipt_path` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_transaction_ref` (`transaction_ref`),
  KEY `idx_transactions_date` (`transaction_date`),
  KEY `idx_transactions_status` (`status`),
  KEY `idx_transactions_type` (`transaction_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `grants`;
CREATE TABLE `grants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `grant_number` varchar(20) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `funder_name` varchar(100) NOT NULL,
  `funder_contact` varchar(100) DEFAULT NULL,
  `funder_email` varchar(100) DEFAULT NULL,
  `funder_website` varchar(200) DEFAULT NULL,
  `grant_type` enum('government','foundation','corporate','multilateral','bilateral','other') DEFAULT 'other',
  `amount_requested` decimal(15,2) DEFAULT 0.00,
  `amount_awarded` decimal(15,2) DEFAULT 0.00,
  `amount_disbursed` decimal(15,2) DEFAULT 0.00,
  `currency` varchar(3) DEFAULT 'UGX',
  `application_date` date DEFAULT NULL,
  `submission_deadline` date DEFAULT NULL,
  `award_date` date DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `duration_months` int(11) DEFAULT 0,
  `program_id` int(11) DEFAULT NULL,
  `project_id` int(11) DEFAULT NULL,
  `manager_id` int(11) DEFAULT NULL,
  `status` enum('researching','drafting','submitted','under_review','approved','rejected','active','completed','closed','cancelled') DEFAULT 'researching',
  `priority` enum('low','medium','high','critical') DEFAULT 'medium',
  `proposal_document` varchar(255) DEFAULT NULL,
  `budget_document` varchar(255) DEFAULT NULL,
  `award_letter` varchar(255) DEFAULT NULL,
  `agreement_document` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_grant_number` (`grant_number`),
  KEY `program_id` (`program_id`),
  KEY `project_id` (`project_id`),
  KEY `manager_id` (`manager_id`),
  KEY `created_by` (`created_by`),
  KEY `idx_grants_status` (`status`),
  CONSTRAINT `grants_ibfk_1` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `grants_ibfk_2` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `grants_ibfk_3` FOREIGN KEY (`manager_id`) REFERENCES `members` (`id`) ON DELETE SET NULL,
  CONSTRAINT `grants_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `grant_milestones`;
CREATE TABLE `grant_milestones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `grant_id` int(11) NOT NULL,
  `milestone_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `completion_date` date DEFAULT NULL,
  `status` enum('pending','in_progress','completed','overdue','cancelled') DEFAULT 'pending',
  `deliverables` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `grant_id` (`grant_id`),
  CONSTRAINT `grant_milestones_ibfk_1` FOREIGN KEY (`grant_id`) REFERENCES `grants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `grant_reports`;
CREATE TABLE `grant_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `grant_id` int(11) NOT NULL,
  `report_number` varchar(30) NOT NULL,
  `report_type` enum('financial','narrative','technical','audit','final') NOT NULL,
  `reporting_period_start` date DEFAULT NULL,
  `reporting_period_end` date DEFAULT NULL,
  `submission_date` date DEFAULT NULL,
  `due_date` date NOT NULL,
  `status` enum('draft','submitted','accepted','rejected','overdue') DEFAULT 'draft',
  `document_path` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_report_number` (`report_number`),
  KEY `grant_id` (`grant_id`),
  CONSTRAINT `grant_reports_ibfk_1` FOREIGN KEY (`grant_id`) REFERENCES `grants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `impact_surveys`;
CREATE TABLE `impact_surveys` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `survey_code` varchar(20) NOT NULL,
  `survey_name` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `survey_type` enum('baseline','midline','endline','annual','special') DEFAULT 'baseline',
  `program_id` int(11) DEFAULT NULL,
  `project_id` int(11) DEFAULT NULL,
  `target_respondents` int(11) DEFAULT 0,
  `actual_respondents` int(11) DEFAULT 0,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('planning','in_progress','completed','cancelled') DEFAULT 'planning',
  `document_path` varchar(255) DEFAULT NULL,
  `key_findings` text DEFAULT NULL,
  `recommendations` text DEFAULT NULL,
  `conducted_by` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_survey_code` (`survey_code`),
  KEY `program_id` (`program_id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `impact_surveys_ibfk_1` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `impact_surveys_ibfk_2` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `inventory_categories`;
CREATE TABLE `inventory_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_key` varchar(50) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT 'fa-box',
  `color` varchar(20) DEFAULT 'blue',
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_category_key` (`category_key`),
  UNIQUE KEY `idx_category_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `inventory_items`;
CREATE TABLE `inventory_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `item_code` varchar(20) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `category` varchar(50) NOT NULL,
  `unit` varchar(20) DEFAULT 'piece',
  `current_quantity` decimal(10,2) DEFAULT 0.00,
  `minimum_quantity` decimal(10,2) DEFAULT 0.00,
  `location` varchar(100) DEFAULT NULL,
  `unit_cost` decimal(15,2) DEFAULT 0.00,
  `selling_price` decimal(15,2) DEFAULT 0.00,
  `enterprise_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive','discontinued') DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_item_code` (`item_code`),
  KEY `enterprise_id` (`enterprise_id`),
  CONSTRAINT `inventory_items_ibfk_1` FOREIGN KEY (`enterprise_id`) REFERENCES `enterprises` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `inventory_locations`;
CREATE TABLE `inventory_locations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `location_key` varchar(50) NOT NULL,
  `location_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_location_key` (`location_key`),
  UNIQUE KEY `idx_location_name` (`location_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `inventory_transactions`;
CREATE TABLE `inventory_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transaction_ref` varchar(30) NOT NULL,
  `item_id` int(11) NOT NULL,
  `transaction_type` enum('purchase','issue','return','adjustment') NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `unit_price` decimal(15,2) DEFAULT 0.00,
  `total_value` decimal(15,2) DEFAULT 0.00,
  `transaction_date` date NOT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `financial_transaction_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_transaction_ref` (`transaction_ref`),
  KEY `item_id` (`item_id`),
  KEY `idx_financial_transaction` (`financial_transaction_id`),
  CONSTRAINT `inventory_transactions_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `inventory_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inventory_transactions_ibfk_2` FOREIGN KEY (`financial_transaction_id`) REFERENCES `financial_transactions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `jobs`;
CREATE TABLE `jobs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `job_number` varchar(20) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `service_type_id` int(11) NOT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(255) NOT NULL,
  `estimated_workers` int(11) DEFAULT 1,
  `team_id` int(11) DEFAULT NULL,
  `team_leader_id` int(11) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('requested','quoted','approved','assigned','in_progress','completed','cancelled') DEFAULT 'requested',
  `quotation_amount` decimal(15,2) DEFAULT 0.00,
  `expenses_amount` decimal(15,2) DEFAULT 0.00,
  `revenue_amount` decimal(15,2) DEFAULT 0.00,
  `member_payment_total` decimal(15,2) DEFAULT 0.00,
  `completion_notes` text DEFAULT NULL,
  `customer_feedback` text DEFAULT NULL,
  `rating` int(1) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_job_number` (`job_number`),
  KEY `customer_id` (`customer_id`),
  KEY `service_type_id` (`service_type_id`),
  KEY `team_leader_id` (`team_leader_id`),
  KEY `idx_jobs_status` (`status`),
  KEY `idx_jobs_start_date` (`start_date`),
  CONSTRAINT `jobs_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `contacts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `jobs_ibfk_2` FOREIGN KEY (`service_type_id`) REFERENCES `service_types` (`id`) ON DELETE CASCADE,
  CONSTRAINT `jobs_ibfk_3` FOREIGN KEY (`team_leader_id`) REFERENCES `members` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `job_attendance`;
CREATE TABLE `job_attendance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `job_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `work_status` enum('present','absent','half_day') DEFAULT 'present',
  `notes` text DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `job_id` (`job_id`),
  KEY `member_id` (`member_id`),
  CONSTRAINT `job_attendance_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `job_attendance_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `job_members`;
CREATE TABLE `job_members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `job_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `role` varchar(50) DEFAULT 'worker',
  `payment_amount` decimal(15,2) DEFAULT 0.00,
  `payment_status` enum('pending','paid','partially_paid') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_job_member` (`job_id`,`member_id`),
  KEY `member_id` (`member_id`),
  CONSTRAINT `job_members_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `job_members_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `leadership_assignments`;
CREATE TABLE `leadership_assignments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `position_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('active','inactive','ended','pending') DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_position_member` (`position_id`,`member_id`),
  KEY `member_id` (`member_id`),
  CONSTRAINT `leadership_assignments_ibfk_1` FOREIGN KEY (`position_id`) REFERENCES `leadership_positions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `leadership_assignments_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `leadership_positions`;
CREATE TABLE `leadership_positions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `position_key` varchar(50) NOT NULL,
  `position_name` varchar(100) NOT NULL,
  `position_level` enum('executive','senior','mid','junior') DEFAULT 'mid',
  `category` varchar(50) DEFAULT 'general',
  `description` text DEFAULT NULL,
  `responsibilities` text DEFAULT NULL,
  `qualifications` text DEFAULT NULL,
  `is_elected` tinyint(1) DEFAULT 0,
  `term_years` int(11) DEFAULT 1,
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_position_key` (`position_key`),
  UNIQUE KEY `idx_position_name` (`position_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `leadership_positions` (`id`, `position_key`, `position_name`, `position_level`, `category`, `description`, `responsibilities`, `qualifications`, `is_elected`, `term_years`, `is_active`, `sort_order`, `created_by`, `created_at`, `updated_at`) VALUES
(1,	'chairperson',	'ChairPerson',	'executive',	'governance',	'N/A',	'N/A',	'N/A',	1,	1,	1,	0,	1,	'2026-09-12 07:38:59',	'2026-09-12 07:38:59');

DROP TABLE IF EXISTS `loans`;
CREATE TABLE `loans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_number` varchar(20) NOT NULL,
  `application_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `amount_disbursed` decimal(15,2) NOT NULL,
  `interest_rate` decimal(8,2) DEFAULT 0.00,
  `interest_amount` decimal(15,2) DEFAULT 0.00,
  `total_repayable` decimal(15,2) NOT NULL,
  `outstanding_balance` decimal(15,2) NOT NULL,
  `disbursement_date` date NOT NULL,
  `repayment_start_date` date NOT NULL,
  `repayment_end_date` date NOT NULL,
  `status` enum('active','completed','defaulted','written_off') DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_loan_number` (`loan_number`),
  KEY `application_id` (`application_id`),
  KEY `member_id` (`member_id`),
  CONSTRAINT `loans_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `loan_applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `loans_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `loan_applications`;
CREATE TABLE `loan_applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `application_ref` varchar(20) NOT NULL,
  `member_id` int(11) NOT NULL,
  `loan_product_id` int(11) NOT NULL,
  `amount_requested` decimal(15,2) NOT NULL,
  `purpose` text DEFAULT NULL,
  `repayment_period_months` int(11) DEFAULT 1,
  `status` enum('applied','under_review','approved','rejected','disbursed','active','completed','defaulted','written_off') DEFAULT 'applied',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `rejected_reason` text DEFAULT NULL,
  `disbursed_by` int(11) DEFAULT NULL,
  `disbursed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_application_ref` (`application_ref`),
  KEY `member_id` (`member_id`),
  KEY `loan_product_id` (`loan_product_id`),
  CONSTRAINT `loan_applications_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `loan_applications_ibfk_2` FOREIGN KEY (`loan_product_id`) REFERENCES `loan_products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `loan_products`;
CREATE TABLE `loan_products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `interest_rate` decimal(8,2) DEFAULT 0.00,
  `min_amount` decimal(15,2) DEFAULT 0.00,
  `max_amount` decimal(15,2) DEFAULT 0.00,
  `repayment_period_months` int(11) DEFAULT 1,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_product_name` (`product_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `loan_products` (`id`, `product_name`, `description`, `interest_rate`, `min_amount`, `max_amount`, `repayment_period_months`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1,	'Enterprise Growth Loan',	'Enterprise Growth Loan',	5.00,	100000.00,	5000000.00,	12,	1,	1,	'2026-09-29 13:07:35',	'2026-09-29 13:07:35');

DROP TABLE IF EXISTS `loan_repayments`;
CREATE TABLE `loan_repayments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` int(11) NOT NULL,
  `repayment_ref` varchar(30) NOT NULL,
  `amount_paid` decimal(15,2) NOT NULL,
  `principal_paid` decimal(15,2) NOT NULL,
  `interest_paid` decimal(15,2) DEFAULT 0.00,
  `payment_date` date NOT NULL,
  `balance_after` decimal(15,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT 'cash',
  `receipt_number` varchar(50) DEFAULT NULL,
  `received_by` int(11) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_repayment_ref` (`repayment_ref`),
  KEY `loan_id` (`loan_id`),
  KEY `received_by` (`received_by`),
  KEY `idx_loan_repayments_date` (`payment_date`),
  CONSTRAINT `loan_repayments_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE CASCADE,
  CONSTRAINT `loan_repayments_ibfk_2` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `meetings`;
CREATE TABLE `meetings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `meeting_code` varchar(20) NOT NULL,
  `title` varchar(200) NOT NULL,
  `meeting_type` varchar(50) NOT NULL DEFAULT 'meeting',
  `description` text DEFAULT NULL,
  `meeting_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `venue` varchar(255) DEFAULT NULL,
  `district` varchar(50) DEFAULT NULL,
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `organizer` varchar(100) DEFAULT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `contact_email` varchar(100) DEFAULT NULL,
  `agenda` text DEFAULT NULL,
  `status` enum('scheduled','in_progress','completed','cancelled','postponed') DEFAULT 'scheduled',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `minutes` text DEFAULT NULL,
  `action_items` text DEFAULT NULL,
  `decisions` text DEFAULT NULL,
  `resolution_text` text DEFAULT NULL,
  `resolution_status` enum('proposed','approved','rejected','pending') DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_meeting_code` (`meeting_code`),
  KEY `idx_meeting_type` (`meeting_type`),
  KEY `idx_meeting_date` (`meeting_date`),
  KEY `idx_meeting_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `meetings` (`id`, `meeting_code`, `title`, `meeting_type`, `description`, `meeting_date`, `start_time`, `end_time`, `location`, `venue`, `district`, `priority`, `organizer`, `contact_person`, `contact_phone`, `contact_email`, `agenda`, `status`, `notes`, `created_by`, `created_at`, `updated_at`, `minutes`, `action_items`, `decisions`, `resolution_text`, `resolution_status`) VALUES
(1,	'MTG-2026-00001',	'Demo meeting',	'meeting',	'N/A',	'2026-09-23',	'13:51:00',	'02:53:00',	'Kitebiika',	'Office Premises',	'Kyankwanzi',	'medium',	'Loic Emma',	'Niringiyimaana Emmanuel',	'0703497337',	'emmanuelniringiyimaana@gmail.com',	'N?A',	'scheduled',	'N/A',	1,	'2026-09-12 10:52:23',	'2026-09-12 10:52:23',	NULL,	NULL,	NULL,	NULL,	NULL);

DROP TABLE IF EXISTS `meeting_attendees`;
CREATE TABLE `meeting_attendees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `meeting_id` int(11) NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `status` enum('present','absent','excused') DEFAULT 'present',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `contact_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `attendee_name` varchar(100) DEFAULT NULL,
  `attendee_email` varchar(100) DEFAULT NULL,
  `role` enum('chairperson','secretary','member','observer','guest') DEFAULT 'member',
  `attended` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_meeting_member` (`meeting_id`,`member_id`),
  KEY `member_id` (`member_id`),
  KEY `idx_meeting_attendees_contact_id` (`contact_id`),
  CONSTRAINT `meeting_attendees_ibfk_1` FOREIGN KEY (`meeting_id`) REFERENCES `meetings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `meeting_attendees_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `meeting_attendees_ibfk_contact` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `meeting_attendees` (`id`, `meeting_id`, `member_id`, `status`, `notes`, `created_at`, `contact_id`, `user_id`, `attendee_name`, `attendee_email`, `role`, `attended`) VALUES
(1,	1,	3,	'present',	NULL,	'2026-09-12 11:47:29',	20,	NULL,	'John Mukasa',	NULL,	'member',	0),
(2,	1,	8,	'present',	NULL,	'2026-09-12 11:47:29',	17,	NULL,	'Mary Kato',	NULL,	'member',	0),
(3,	1,	12,	'present',	NULL,	'2026-09-12 11:47:29',	18,	NULL,	'Niringiyimaana Emmanuel',	NULL,	'member',	0),
(4,	1,	2,	'present',	NULL,	'2026-09-12 11:47:29',	15,	NULL,	'Sarah Namono',	NULL,	'member',	0),
(5,	1,	1,	'present',	NULL,	'2026-09-12 11:47:29',	14,	NULL,	'Super Administrator',	NULL,	'member',	0),
(7,	1,	NULL,	'present',	NULL,	'2026-09-12 12:46:10',	NULL,	NULL,	'Jane Dan',	'niringiyimaana@gmail.com',	'guest',	0);

DROP TABLE IF EXISTS `meeting_documents`;
CREATE TABLE `meeting_documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `meeting_id` int(11) NOT NULL,
  `document_name` varchar(200) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `document_type` enum('agenda','minutes','resolution','attachment','other') DEFAULT 'attachment',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `meeting_id` (`meeting_id`),
  CONSTRAINT `meeting_documents_ibfk_1` FOREIGN KEY (`meeting_id`) REFERENCES `meetings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `meeting_minutes`;
CREATE TABLE `meeting_minutes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `meeting_id` int(11) NOT NULL,
  `content` text DEFAULT NULL,
  `resolution` text DEFAULT NULL,
  `action_items` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `meeting_id` (`meeting_id`),
  CONSTRAINT `meeting_minutes_ibfk_1` FOREIGN KEY (`meeting_id`) REFERENCES `meetings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `meeting_types`;
CREATE TABLE `meeting_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type_code` varchar(20) NOT NULL,
  `type_name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `color` varchar(7) DEFAULT '#3B82F6',
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_type_code` (`type_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `meeting_types` (`id`, `type_code`, `type_name`, `description`, `color`, `is_active`, `display_order`, `created_at`) VALUES
(1,	'meeting',	'Meeting',	'General meeting',	'#3B82F6',	1,	1,	'2026-09-01 13:51:22'),
(2,	'resolution',	'Resolution',	'Formal resolution',	'#EF4444',	1,	2,	'2026-09-01 13:51:22'),
(3,	'board_meeting',	'Board Meeting',	'Board of directors meeting',	'#8B5CF6',	1,	3,	'2026-09-01 13:51:22'),
(4,	'team_meeting',	'Team Meeting',	'Team or department meeting',	'#10B981',	1,	4,	'2026-09-01 13:51:22'),
(5,	'stakeholder',	'Stakeholder',	'Stakeholder meeting',	'#F59E0B',	1,	5,	'2026-09-01 13:51:22'),
(6,	'other',	'Other',	'Other meeting types',	'#6B7280',	1,	6,	'2026-09-01 13:51:22');

DROP TABLE IF EXISTS `members`;
CREATE TABLE `members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_number` varchar(20) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `other_name` varchar(50) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `alternate_phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `village` varchar(100) DEFAULT NULL,
  `parish` varchar(100) DEFAULT NULL,
  `sub_county` varchar(100) DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `education` varchar(100) DEFAULT NULL,
  `occupation` varchar(100) DEFAULT NULL,
  `previous_experience` text DEFAULT NULL,
  `business_interests` text DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `status` enum('pending','active','suspended','inactive','exited') DEFAULT 'pending',
  `date_joined` date NOT NULL,
  `approval_date` date DEFAULT NULL,
  `membership_expiry` date DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `contact_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_member_number` (`member_number`),
  UNIQUE KEY `idx_phone` (`phone`),
  UNIQUE KEY `idx_email` (`email`),
  KEY `category_id` (`category_id`),
  KEY `created_by` (`created_by`),
  KEY `updated_by` (`updated_by`),
  KEY `idx_members_status` (`status`),
  KEY `idx_members_date_joined` (`date_joined`),
  KEY `idx_members_contact_id` (`contact_id`),
  CONSTRAINT `fk_members_contact` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `members_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `membership_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `members_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `members_ibfk_3` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `members` (`id`, `member_number`, `first_name`, `last_name`, `other_name`, `date_of_birth`, `gender`, `phone`, `alternate_phone`, `email`, `village`, `parish`, `sub_county`, `district`, `education`, `occupation`, `previous_experience`, `business_interests`, `category_id`, `status`, `date_joined`, `approval_date`, `membership_expiry`, `photo`, `created_by`, `updated_by`, `created_at`, `updated_at`, `contact_id`) VALUES
(1,	'2026-000001',	'Super',	'Administrator',	NULL,	NULL,	NULL,	'',	NULL,	'admin@kyedi.org',	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	NULL,	'active',	'2026-09-09',	NULL,	NULL,	'uploads/photos/1788931007_b6e52f6b1d010234.jpg',	1,	NULL,	'2026-09-09 05:16:47',	'2026-09-16 06:50:59',	14),
(2,	'MEM-2026-0001',	'Sarah',	'Namono',	NULL,	NULL,	'female',	'0771000001',	NULL,	'sarah.demo@kyedi.local',	'Nakawa',	NULL,	NULL,	'Kampala',	NULL,	NULL,	NULL,	NULL,	1,	'active',	'2026-01-15',	NULL,	NULL,	NULL,	NULL,	NULL,	'2026-09-10 13:55:12',	'2026-09-16 06:50:59',	15),
(3,	'MEM-2026-0002',	'John',	'Mukasa',	NULL,	NULL,	'female',	'0771000002',	NULL,	'john.demo@kyedi.local',	'Nakawa',	NULL,	NULL,	'Kampala',	NULL,	NULL,	NULL,	NULL,	1,	'active',	'2026-01-15',	NULL,	NULL,	NULL,	NULL,	NULL,	'2026-09-10 13:55:12',	'2026-09-16 14:41:22',	20),
(8,	'MEM-2026-0003',	'Mary',	'Kato',	NULL,	NULL,	'female',	'+256771000003',	NULL,	'mary.kato@example.com',	'Kawempe',	NULL,	NULL,	'Kampala',	NULL,	NULL,	NULL,	NULL,	2,	'active',	'2026-09-02',	NULL,	NULL,	NULL,	NULL,	NULL,	'2026-09-10 14:09:26',	'2026-09-16 06:50:59',	17),
(12,	'2026-000002',	'Niringiyimaana',	'Emmanuel',	'Emmy',	'1999-12-25',	'male',	'0703497337',	'0706131928',	'emmanuelniringiyimaana@gmail.com',	'Kitebika',	'Luwuuna',	'Kisaala',	'Kyankwanzi',	'BIST',	'CCR',	'CCR',	'Cyber-Security',	3,	'active',	'2026-09-12',	NULL,	NULL,	NULL,	1,	1,	'2026-09-12 07:36:43',	'2026-09-16 06:50:59',	18);

DROP TABLE IF EXISTS `membership_applications`;
CREATE TABLE `membership_applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `application_ref` varchar(20) NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `other_name` varchar(50) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `alternate_phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `village` varchar(100) DEFAULT NULL,
  `parish` varchar(100) DEFAULT NULL,
  `sub_county` varchar(100) DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `education` varchar(100) DEFAULT NULL,
  `occupation` varchar(100) DEFAULT NULL,
  `previous_experience` text DEFAULT NULL,
  `business_interests` text DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `status` enum('draft','submitted','under_review','approved','rejected','withdrawn') DEFAULT 'draft',
  `review_notes` text DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_application_ref` (`application_ref`),
  KEY `member_id` (`member_id`),
  KEY `category_id` (`category_id`),
  KEY `reviewed_by` (`reviewed_by`),
  KEY `approved_by` (`approved_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `membership_categories`;
CREATE TABLE `membership_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_category_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `membership_categories` (`id`, `category_name`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1,	'Ordinary Member',	'Regular member',	1,	'2026-08-24 07:51:17',	'2026-08-24 07:51:17'),
(2,	'Associate Member',	'Associate member',	1,	'2026-08-24 07:51:17',	'2026-08-24 07:51:17'),
(3,	'Youth Member',	'Youth member (under 30)',	1,	'2026-08-24 07:51:17',	'2026-08-24 07:51:17'),
(4,	'Senior Member',	'Senior member',	1,	'2026-08-24 07:51:17',	'2026-08-24 07:51:17'),
(5,	'Honorary Member',	'Honorary member',	1,	'2026-08-24 07:51:17',	'2026-08-24 07:51:17');

DROP TABLE IF EXISTS `member_skills`;
CREATE TABLE `member_skills` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `skill_id` int(11) NOT NULL,
  `skill_level` enum('beginner','intermediate','advanced','expert') DEFAULT 'beginner',
  `years_experience` decimal(4,1) DEFAULT 0.0,
  `training_completed` tinyint(1) DEFAULT 0,
  `certification` varchar(255) DEFAULT NULL,
  `verified` tinyint(1) DEFAULT 0,
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_member_skill` (`member_id`,`skill_id`),
  KEY `skill_id` (`skill_id`),
  CONSTRAINT `member_skills_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `member_skills_ibfk_2` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `member_skills` (`id`, `member_id`, `skill_id`, `skill_level`, `years_experience`, `training_completed`, `certification`, `verified`, `verified_by`, `verified_at`, `created_at`, `updated_at`) VALUES
(5,	12,	4,	'beginner',	0.0,	0,	NULL,	0,	NULL,	NULL,	'2026-09-12 07:37:31',	'2026-09-12 07:37:31'),
(6,	12,	2,	'beginner',	0.0,	0,	NULL,	0,	NULL,	NULL,	'2026-09-12 07:37:31',	'2026-09-12 07:37:31'),
(8,	1,	4,	'beginner',	0.0,	1,	'Capacity building program',	0,	NULL,	NULL,	'2026-09-17 11:08:04',	'2026-09-17 11:08:04');

DROP TABLE IF EXISTS `messages`;
CREATE TABLE `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sender_id` int(11) NOT NULL,
  `recipient_id` int(11) NOT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `is_archived` tinyint(1) DEFAULT 0,
  `is_deleted_by_sender` tinyint(1) DEFAULT 0,
  `is_deleted_by_recipient` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `sender_id` (`sender_id`),
  KEY `recipient_id` (`recipient_id`),
  KEY `parent_id` (`parent_id`),
  KEY `idx_recipient_id` (`recipient_id`),
  CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `messages_ibfk_3` FOREIGN KEY (`parent_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `messages` (`id`, `sender_id`, `recipient_id`, `subject`, `message`, `is_read`, `read_at`, `parent_id`, `is_archived`, `is_deleted_by_sender`, `is_deleted_by_recipient`, `created_at`) VALUES
(1,	1,	1,	'Welcome',	'Welcome to the system!',	1,	'2026-09-12 13:41:40',	NULL,	0,	0,	0,	'2026-09-01 21:00:00');

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `notification_type` varchar(50) DEFAULT 'system',
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user_read` (`user_id`,`is_read`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `outcomes`;
CREATE TABLE `outcomes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `outcome_code` varchar(20) NOT NULL,
  `outcome_name` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `outcome_type` enum('short_term','medium_term','long_term') DEFAULT 'short_term',
  `program_id` int(11) DEFAULT NULL,
  `project_id` int(11) DEFAULT NULL,
  `target_value` decimal(15,2) DEFAULT 0.00,
  `actual_value` decimal(15,2) DEFAULT 0.00,
  `unit_of_measure` varchar(50) DEFAULT NULL,
  `baseline_date` date DEFAULT NULL,
  `target_date` date DEFAULT NULL,
  `achievement_percentage` decimal(5,2) DEFAULT 0.00,
  `status` enum('not_started','in_progress','achieved','partially_achieved','not_achieved') DEFAULT 'not_started',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_outcome_code` (`outcome_code`),
  KEY `program_id` (`program_id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `outcomes_ibfk_1` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `outcomes_ibfk_2` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `partners`;
CREATE TABLE `partners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `partner_number` varchar(20) NOT NULL,
  `organization_name` varchar(100) NOT NULL,
  `contact_first_name` varchar(50) DEFAULT NULL,
  `contact_last_name` varchar(50) DEFAULT NULL,
  `partner_type` enum('government','ngo','private','international','community','other') DEFAULT 'other',
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `district` varchar(50) DEFAULT NULL,
  `country` varchar(50) DEFAULT 'Uganda',
  `website` varchar(100) DEFAULT NULL,
  `sector` varchar(100) DEFAULT NULL,
  `objectives` text DEFAULT NULL,
  `status` enum('active','inactive','former') DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_partner_number` (`partner_number`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `partners_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `permissions`;
CREATE TABLE `permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `permission_key` varchar(100) NOT NULL,
  `permission_name` varchar(100) NOT NULL,
  `module` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_permission_key` (`permission_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `permissions` (`id`, `permission_key`, `permission_name`, `module`, `description`, `created_at`) VALUES
(1,	'documents.view',	'View Documents',	'documents',	NULL,	'2026-09-01 14:38:32'),
(2,	'jobs.view',	'View Jobs',	'jobs',	NULL,	'2026-09-01 14:38:55'),
(3,	'notifications.view',	'View Notifications',	'notifications',	NULL,	'2026-09-01 14:39:30'),
(4,	'announcements.view',	'View Announcements',	'announcements',	NULL,	'2026-09-01 14:39:42'),
(5,	'suppliers.view',	'View Suppliers',	'suppliers',	NULL,	'2026-09-01 14:39:49'),
(6,	'procurement.view',	'View Procurement',	'procurement',	NULL,	'2026-09-01 14:39:53'),
(7,	'view_roles',	'',	'roles',	NULL,	'2026-09-01 14:52:42'),
(8,	'manage_settings',	'',	'settings',	NULL,	'2026-09-01 14:52:42'),
(9,	'view_settings',	'',	'settings',	NULL,	'2026-09-01 14:52:42'),
(10,	'manage_documents',	'',	'documents',	NULL,	'2026-09-01 14:52:42'),
(11,	'view_documents',	'',	'documents',	NULL,	'2026-09-01 14:52:42'),
(12,	'manage_projects',	'',	'projects',	NULL,	'2026-09-01 14:52:42'),
(13,	'view_projects',	'',	'projects',	NULL,	'2026-09-01 14:52:42'),
(14,	'manage_finance',	'',	'finance',	NULL,	'2026-09-01 14:52:42'),
(15,	'view_finance',	'',	'finance',	NULL,	'2026-09-01 14:52:42'),
(16,	'manage_inventory',	'',	'inventory',	NULL,	'2026-09-01 14:52:42'),
(17,	'view_inventory',	'',	'inventory',	NULL,	'2026-09-01 14:52:42'),
(18,	'manage_assets',	'',	'assets',	NULL,	'2026-09-01 14:52:42'),
(19,	'view_assets',	'',	'assets',	NULL,	'2026-09-01 14:52:42'),
(20,	'manage_beneficiaries',	'',	'beneficiaries',	NULL,	'2026-09-01 14:52:42'),
(21,	'view_beneficiaries',	'',	'beneficiaries',	NULL,	'2026-09-01 14:52:42'),
(22,	'manage_volunteers',	'',	'volunteers',	NULL,	'2026-09-01 14:52:42'),
(23,	'view_volunteers',	'',	'volunteers',	NULL,	'2026-09-01 14:52:42'),
(24,	'manage_donors',	'',	'donors',	NULL,	'2026-09-01 14:52:42'),
(25,	'view_donors',	'',	'donors',	NULL,	'2026-09-01 14:52:42'),
(26,	'manage_donations',	'',	'donations',	NULL,	'2026-09-01 14:52:42'),
(27,	'view_donations',	'',	'donations',	NULL,	'2026-09-01 14:52:42'),
(28,	'manage_grants',	'',	'grants',	NULL,	'2026-09-01 14:52:42'),
(29,	'view_grants',	'',	'grants',	NULL,	'2026-09-01 14:52:42'),
(30,	'manage_programs',	'',	'programs',	NULL,	'2026-09-01 14:52:42'),
(31,	'view_programs',	'',	'programs',	NULL,	'2026-09-01 14:52:42'),
(32,	'manage_activities',	'',	'activities',	NULL,	'2026-09-01 14:52:42'),
(33,	'view_activities',	'',	'activities',	NULL,	'2026-09-01 14:52:42'),
(34,	'manage_contacts',	'',	'contacts',	NULL,	'2026-09-01 14:52:42'),
(35,	'view_contacts',	'',	'contacts',	NULL,	'2026-09-01 14:52:42'),
(36,	'manage_meetings',	'',	'meetings',	NULL,	'2026-09-01 14:52:42'),
(37,	'view_meetings',	'',	'meetings',	NULL,	'2026-09-01 14:52:42'),
(38,	'manage_capacity_building',	'',	'capacity_building',	NULL,	'2026-09-01 14:52:42'),
(39,	'view_capacity_building',	'',	'capacity_building',	NULL,	'2026-09-01 14:52:42'),
(40,	'manage_jobs',	'',	'jobs',	NULL,	'2026-09-01 14:52:42'),
(41,	'view_jobs',	'',	'jobs',	NULL,	'2026-09-01 14:52:42'),
(42,	'manage_teams',	'',	'teams',	NULL,	'2026-09-01 14:52:42'),
(43,	'view_teams',	'',	'teams',	NULL,	'2026-09-01 14:52:42'),
(44,	'manage_customers',	'',	'customers',	NULL,	'2026-09-01 14:52:42'),
(45,	'view_customers',	'',	'customers',	NULL,	'2026-09-01 14:52:42'),
(46,	'manage_suppliers',	'',	'suppliers',	NULL,	'2026-09-01 14:52:42'),
(47,	'view_suppliers',	'',	'suppliers',	NULL,	'2026-09-01 14:52:42'),
(48,	'manage_procurement',	'',	'procurement',	NULL,	'2026-09-01 14:52:42'),
(49,	'view_procurement',	'',	'procurement',	NULL,	'2026-09-01 14:52:42'),
(50,	'manage_savings',	'',	'savings',	NULL,	'2026-09-01 14:52:42'),
(51,	'view_savings',	'',	'savings',	NULL,	'2026-09-01 14:52:42'),
(52,	'manage_loans',	'',	'loans',	NULL,	'2026-09-01 14:52:42'),
(53,	'view_loans',	'',	'loans',	NULL,	'2026-09-01 14:52:42'),
(54,	'manage_enterprises',	'',	'enterprises',	NULL,	'2026-09-01 14:52:42'),
(55,	'view_enterprises',	'',	'enterprises',	NULL,	'2026-09-01 14:52:42'),
(56,	'manage_events',	'',	'events',	NULL,	'2026-09-01 14:52:42'),
(57,	'view_events',	'',	'events',	NULL,	'2026-09-01 14:52:42'),
(58,	'manage_field_visits',	'',	'field_visits',	NULL,	'2026-09-01 14:52:42'),
(59,	'view_field_visits',	'',	'field_visits',	NULL,	'2026-09-01 14:52:42'),
(60,	'manage_campaigns',	'',	'campaigns',	NULL,	'2026-09-01 14:52:42'),
(61,	'view_campaigns',	'',	'campaigns',	NULL,	'2026-09-01 14:52:42'),
(62,	'manage_announcements',	'',	'announcements',	NULL,	'2026-09-01 14:52:42'),
(63,	'view_announcements',	'',	'announcements',	NULL,	'2026-09-01 14:52:42'),
(64,	'manage_notifications',	'',	'notifications',	NULL,	'2026-09-01 14:52:42'),
(65,	'view_notifications',	'',	'notifications',	NULL,	'2026-09-01 14:52:42'),
(66,	'manage_partners',	'',	'partners',	NULL,	'2026-09-01 14:52:42'),
(67,	'view_partners',	'',	'partners',	NULL,	'2026-09-01 14:52:42'),
(68,	'manage_apprenticeships',	'',	'apprenticeships',	NULL,	'2026-09-01 14:52:42'),
(69,	'view_apprenticeships',	'',	'apprenticeships',	NULL,	'2026-09-01 14:52:42'),
(70,	'manage_certificates',	'',	'certificates',	NULL,	'2026-09-01 14:52:42'),
(71,	'view_certificates',	'',	'certificates',	NULL,	'2026-09-01 14:52:42'),
(72,	'manage_reports',	'',	'reports',	NULL,	'2026-09-01 14:52:42'),
(73,	'view_reports',	'',	'reports',	NULL,	'2026-09-01 14:52:42'),
(74,	'leadership.view',	'View Leadership',	'leadership',	NULL,	'2026-09-01 14:59:35'),
(75,	'leadership.create',	'Create Leadership',	'leadership',	NULL,	'2026-09-01 14:59:35'),
(76,	'leadership.edit',	'Edit Leadership',	'leadership',	NULL,	'2026-09-01 14:59:35'),
(77,	'leadership.delete',	'Delete Leadership',	'leadership',	NULL,	'2026-09-01 14:59:35'),
(78,	'committees.view',	'View Committees',	'committees',	NULL,	'2026-09-01 14:59:35'),
(79,	'committees.create',	'Create Committees',	'committees',	NULL,	'2026-09-01 14:59:35'),
(80,	'committees.edit',	'Edit Committees',	'committees',	NULL,	'2026-09-01 14:59:35'),
(81,	'committees.delete',	'Delete Committees',	'committees',	NULL,	'2026-09-01 14:59:35'),
(82,	'admin.view',	'View Admin',	'admin',	NULL,	'2026-09-01 15:02:32'),
(83,	'admin.settings',	'Admin Settings',	'admin',	NULL,	'2026-09-01 15:02:32'),
(84,	'admin.users',	'Manage Users',	'admin',	NULL,	'2026-09-01 15:02:32'),
(85,	'admin.roles',	'Manage Roles',	'admin',	NULL,	'2026-09-01 15:02:32'),
(86,	'admin.permissions',	'Manage Permissions',	'admin',	NULL,	'2026-09-01 15:02:32'),
(87,	'admin.audit',	'View Audit Logs',	'admin',	NULL,	'2026-09-01 15:02:32'),
(88,	'view_dashboard',	'View Dashboard',	'dashboard',	NULL,	'2026-09-01 15:02:32'),
(89,	'manage_members',	'Manage Members',	'members',	NULL,	'2026-09-01 15:02:32'),
(90,	'view_members',	'View Members',	'members',	NULL,	'2026-09-01 15:02:32'),
(91,	'members.create',	'Create Members',	'members',	NULL,	'2026-09-01 15:02:32'),
(92,	'members.edit',	'Edit Members',	'members',	NULL,	'2026-09-01 15:02:32'),
(93,	'members.delete',	'Delete Members',	'members',	NULL,	'2026-09-01 15:02:32'),
(94,	'manage_users',	'Manage Users',	'users',	NULL,	'2026-09-01 15:02:32'),
(95,	'view_users',	'View Users',	'users',	NULL,	'2026-09-01 15:02:32'),
(96,	'users.create',	'Create Users',	'users',	NULL,	'2026-09-01 15:02:32'),
(97,	'users.edit',	'Edit Users',	'users',	NULL,	'2026-09-01 15:02:32'),
(98,	'users.delete',	'Delete Users',	'users',	NULL,	'2026-09-01 15:02:32'),
(99,	'manage_roles',	'Manage Roles',	'roles',	NULL,	'2026-09-01 15:02:32'),
(100,	'documents.create',	'Create Documents',	'documents',	NULL,	'2026-09-01 15:02:32'),
(101,	'documents.edit',	'Edit Documents',	'documents',	NULL,	'2026-09-01 15:02:32'),
(102,	'documents.delete',	'Delete Documents',	'documents',	NULL,	'2026-09-01 15:02:32'),
(103,	'projects.create',	'Create Projects',	'projects',	NULL,	'2026-09-01 15:02:32'),
(104,	'projects.edit',	'Edit Projects',	'projects',	NULL,	'2026-09-01 15:02:32'),
(105,	'projects.delete',	'Delete Projects',	'projects',	NULL,	'2026-09-01 15:02:32'),
(106,	'finance.create',	'Create Finance',	'finance',	NULL,	'2026-09-01 15:02:32'),
(107,	'finance.edit',	'Edit Finance',	'finance',	NULL,	'2026-09-01 15:02:32'),
(108,	'finance.delete',	'Delete Finance',	'finance',	NULL,	'2026-09-01 15:02:32'),
(109,	'inventory.create',	'Create Inventory',	'inventory',	NULL,	'2026-09-01 15:02:32'),
(110,	'inventory.edit',	'Edit Inventory',	'inventory',	NULL,	'2026-09-01 15:02:32'),
(111,	'inventory.delete',	'Delete Inventory',	'inventory',	NULL,	'2026-09-01 15:02:32'),
(112,	'assets.create',	'Create Assets',	'assets',	NULL,	'2026-09-01 15:02:32'),
(113,	'assets.edit',	'Edit Assets',	'assets',	NULL,	'2026-09-01 15:02:32'),
(114,	'assets.delete',	'Delete Assets',	'assets',	NULL,	'2026-09-01 15:02:32'),
(115,	'beneficiaries.create',	'Create Beneficiaries',	'beneficiaries',	NULL,	'2026-09-01 15:02:32'),
(116,	'beneficiaries.edit',	'Edit Beneficiaries',	'beneficiaries',	NULL,	'2026-09-01 15:02:32'),
(117,	'beneficiaries.delete',	'Delete Beneficiaries',	'beneficiaries',	NULL,	'2026-09-01 15:02:32'),
(118,	'volunteers.create',	'Create Volunteers',	'volunteers',	NULL,	'2026-09-01 15:02:32'),
(119,	'volunteers.edit',	'Edit Volunteers',	'volunteers',	NULL,	'2026-09-01 15:02:32'),
(120,	'volunteers.delete',	'Delete Volunteers',	'volunteers',	NULL,	'2026-09-01 15:02:32'),
(121,	'donors.create',	'Create Donors',	'donors',	NULL,	'2026-09-01 15:02:32'),
(122,	'donors.edit',	'Edit Donors',	'donors',	NULL,	'2026-09-01 15:02:32'),
(123,	'donors.delete',	'Delete Donors',	'donors',	NULL,	'2026-09-01 15:02:32'),
(124,	'donations.create',	'Create Donations',	'donations',	NULL,	'2026-09-01 15:02:32'),
(125,	'donations.edit',	'Edit Donations',	'donations',	NULL,	'2026-09-01 15:02:32'),
(126,	'donations.delete',	'Delete Donations',	'donations',	NULL,	'2026-09-01 15:02:32'),
(127,	'grants.create',	'Create Grants',	'grants',	NULL,	'2026-09-01 15:02:32'),
(128,	'grants.edit',	'Edit Grants',	'grants',	NULL,	'2026-09-01 15:02:32'),
(129,	'grants.delete',	'Delete Grants',	'grants',	NULL,	'2026-09-01 15:02:32'),
(130,	'programs.create',	'Create Programs',	'programs',	NULL,	'2026-09-01 15:02:32'),
(131,	'programs.edit',	'Edit Programs',	'programs',	NULL,	'2026-09-01 15:02:32'),
(132,	'programs.delete',	'Delete Programs',	'programs',	NULL,	'2026-09-01 15:02:32'),
(133,	'activities.create',	'Create Activities',	'activities',	NULL,	'2026-09-01 15:02:32'),
(134,	'activities.edit',	'Edit Activities',	'activities',	NULL,	'2026-09-01 15:02:32'),
(135,	'activities.delete',	'Delete Activities',	'activities',	NULL,	'2026-09-01 15:02:32'),
(136,	'contacts.create',	'Create Contacts',	'contacts',	NULL,	'2026-09-01 15:02:32'),
(137,	'contacts.edit',	'Edit Contacts',	'contacts',	NULL,	'2026-09-01 15:02:32'),
(138,	'contacts.delete',	'Delete Contacts',	'contacts',	NULL,	'2026-09-01 15:02:32'),
(139,	'meetings.create',	'Create Meetings',	'meetings',	NULL,	'2026-09-01 15:02:32'),
(140,	'meetings.edit',	'Edit Meetings',	'meetings',	NULL,	'2026-09-01 15:02:32'),
(141,	'meetings.delete',	'Delete Meetings',	'meetings',	NULL,	'2026-09-01 15:02:32'),
(142,	'capacity_building.create',	'Create Capacity Building',	'capacity_building',	NULL,	'2026-09-01 15:02:32'),
(143,	'capacity_building.edit',	'Edit Capacity Building',	'capacity_building',	NULL,	'2026-09-01 15:02:32'),
(144,	'capacity_building.delete',	'Delete Capacity Building',	'capacity_building',	NULL,	'2026-09-01 15:02:32'),
(145,	'jobs.create',	'Create Jobs',	'jobs',	NULL,	'2026-09-01 15:02:32'),
(146,	'jobs.edit',	'Edit Jobs',	'jobs',	NULL,	'2026-09-01 15:02:32'),
(147,	'jobs.delete',	'Delete Jobs',	'jobs',	NULL,	'2026-09-01 15:02:32'),
(148,	'teams.create',	'Create Teams',	'teams',	NULL,	'2026-09-01 15:02:32'),
(149,	'teams.edit',	'Edit Teams',	'teams',	NULL,	'2026-09-01 15:02:32'),
(150,	'teams.delete',	'Delete Teams',	'teams',	NULL,	'2026-09-01 15:02:32'),
(151,	'customers.create',	'Create Customers',	'customers',	NULL,	'2026-09-01 15:02:32'),
(152,	'customers.edit',	'Edit Customers',	'customers',	NULL,	'2026-09-01 15:02:32'),
(153,	'customers.delete',	'Delete Customers',	'customers',	NULL,	'2026-09-01 15:02:32'),
(154,	'suppliers.create',	'Create Suppliers',	'suppliers',	NULL,	'2026-09-01 15:02:32'),
(155,	'suppliers.edit',	'Edit Suppliers',	'suppliers',	NULL,	'2026-09-01 15:02:32'),
(156,	'suppliers.delete',	'Delete Suppliers',	'suppliers',	NULL,	'2026-09-01 15:02:32'),
(157,	'procurement.create',	'Create Procurement',	'procurement',	NULL,	'2026-09-01 15:02:32'),
(158,	'procurement.edit',	'Edit Procurement',	'procurement',	NULL,	'2026-09-01 15:02:32'),
(159,	'procurement.delete',	'Delete Procurement',	'procurement',	NULL,	'2026-09-01 15:02:32'),
(160,	'savings.create',	'Create Savings',	'savings',	NULL,	'2026-09-01 15:02:32'),
(161,	'savings.edit',	'Edit Savings',	'savings',	NULL,	'2026-09-01 15:02:32'),
(162,	'savings.delete',	'Delete Savings',	'savings',	NULL,	'2026-09-01 15:02:32'),
(163,	'loans.create',	'Create Loans',	'loans',	NULL,	'2026-09-01 15:02:32'),
(164,	'loans.edit',	'Edit Loans',	'loans',	NULL,	'2026-09-01 15:02:32'),
(165,	'loans.delete',	'Delete Loans',	'loans',	NULL,	'2026-09-01 15:02:32'),
(166,	'enterprises.create',	'Create Enterprises',	'enterprises',	NULL,	'2026-09-01 15:02:32'),
(167,	'enterprises.edit',	'Edit Enterprises',	'enterprises',	NULL,	'2026-09-01 15:02:32'),
(168,	'enterprises.delete',	'Delete Enterprises',	'enterprises',	NULL,	'2026-09-01 15:02:32'),
(169,	'events.create',	'Create Events',	'events',	NULL,	'2026-09-01 15:02:32'),
(170,	'events.edit',	'Edit Events',	'events',	NULL,	'2026-09-01 15:02:32'),
(171,	'events.delete',	'Delete Events',	'events',	NULL,	'2026-09-01 15:02:32'),
(172,	'field_visits.create',	'Create Field Visits',	'field_visits',	NULL,	'2026-09-01 15:02:32'),
(173,	'field_visits.edit',	'Edit Field Visits',	'field_visits',	NULL,	'2026-09-01 15:02:32'),
(174,	'field_visits.delete',	'Delete Field Visits',	'field_visits',	NULL,	'2026-09-01 15:02:32'),
(175,	'campaigns.create',	'Create Campaigns',	'campaigns',	NULL,	'2026-09-01 15:02:32'),
(176,	'campaigns.edit',	'Edit Campaigns',	'campaigns',	NULL,	'2026-09-01 15:02:32'),
(177,	'campaigns.delete',	'Delete Campaigns',	'campaigns',	NULL,	'2026-09-01 15:02:32'),
(178,	'announcements.create',	'Create Announcements',	'announcements',	NULL,	'2026-09-01 15:02:32'),
(179,	'announcements.edit',	'Edit Announcements',	'announcements',	NULL,	'2026-09-01 15:02:32'),
(180,	'announcements.delete',	'Delete Announcements',	'announcements',	NULL,	'2026-09-01 15:02:32'),
(181,	'partners.create',	'Create Partners',	'partners',	NULL,	'2026-09-01 15:02:32'),
(182,	'partners.edit',	'Edit Partners',	'partners',	NULL,	'2026-09-01 15:02:32'),
(183,	'partners.delete',	'Delete Partners',	'partners',	NULL,	'2026-09-01 15:02:32'),
(184,	'apprenticeships.create',	'Create Apprenticeships',	'apprenticeships',	NULL,	'2026-09-01 15:02:32'),
(185,	'apprenticeships.edit',	'Edit Apprenticeships',	'apprenticeships',	NULL,	'2026-09-01 15:02:32'),
(186,	'apprenticeships.delete',	'Delete Apprenticeships',	'apprenticeships',	NULL,	'2026-09-01 15:02:32'),
(187,	'certificates.create',	'Create Certificates',	'certificates',	NULL,	'2026-09-01 15:02:32'),
(188,	'certificates.edit',	'Edit Certificates',	'certificates',	NULL,	'2026-09-01 15:02:32'),
(189,	'certificates.delete',	'Delete Certificates',	'certificates',	NULL,	'2026-09-01 15:02:32'),
(190,	'resolutions.view',	'View Resolutions',	'resolutions',	NULL,	'2026-09-01 15:02:32'),
(191,	'resolutions.create',	'Create Resolutions',	'resolutions',	NULL,	'2026-09-01 15:02:32'),
(192,	'resolutions.edit',	'Edit Resolutions',	'resolutions',	NULL,	'2026-09-01 15:02:32'),
(193,	'resolutions.delete',	'Delete Resolutions',	'resolutions',	NULL,	'2026-09-01 15:02:32'),
(194,	'training.view',	'View Training',	'training',	NULL,	'2026-09-01 15:02:32'),
(195,	'training.create',	'Create Training',	'training',	NULL,	'2026-09-01 15:02:32'),
(196,	'training.edit',	'Edit Training',	'training',	NULL,	'2026-09-01 15:02:32'),
(197,	'training.delete',	'Delete Training',	'training',	NULL,	'2026-09-01 15:02:32'),
(198,	'skills.view',	'View Skills',	'skills',	NULL,	'2026-09-01 15:02:32'),
(199,	'skills.create',	'Create Skills',	'skills',	NULL,	'2026-09-01 15:02:32'),
(200,	'skills.edit',	'Edit Skills',	'skills',	NULL,	'2026-09-01 15:02:32'),
(201,	'skills.delete',	'Delete Skills',	'skills',	NULL,	'2026-09-01 15:02:32'),
(202,	'impact.view',	'View Impact',	'impact',	NULL,	'2026-09-01 15:02:32'),
(203,	'impact.create',	'Create Impact',	'impact',	NULL,	'2026-09-01 15:02:32'),
(204,	'impact.edit',	'Edit Impact',	'impact',	NULL,	'2026-09-01 15:02:32'),
(205,	'impact.delete',	'Delete Impact',	'impact',	NULL,	'2026-09-01 15:02:32'),
(206,	'settings.manage',	'Manage Settings',	'admin',	NULL,	'2026-09-02 10:58:57'),
(207,	'audit_logs.view',	'View Audit Logs',	'admin',	NULL,	'2026-09-02 10:58:57'),
(208,	'activities.view',	'View Activities',	'activities',	NULL,	'2026-09-02 12:45:51'),
(209,	'apprenticeships.view',	'View Apprenticeships',	'apprenticeships',	NULL,	'2026-09-02 12:45:51'),
(210,	'assets.view',	'View Assets',	'assets',	NULL,	'2026-09-02 12:45:51'),
(211,	'beneficiaries.view',	'View Beneficiaries',	'beneficiaries',	NULL,	'2026-09-02 12:45:51'),
(212,	'campaigns.view',	'View Campaigns',	'campaigns',	NULL,	'2026-09-02 12:45:51'),
(213,	'certificates.view',	'View Certificates',	'certificates',	NULL,	'2026-09-02 12:45:51'),
(214,	'contacts.view',	'View Contacts',	'contacts',	NULL,	'2026-09-02 12:45:51'),
(215,	'customers.view',	'View Customers',	'customers',	NULL,	'2026-09-02 12:45:51'),
(216,	'donations.view',	'View Donations',	'donations',	NULL,	'2026-09-02 12:45:51'),
(217,	'donors.view',	'View Donors',	'donors',	NULL,	'2026-09-02 12:45:51'),
(218,	'enterprises.view',	'View Enterprises',	'enterprises',	NULL,	'2026-09-02 12:45:51'),
(219,	'events.view',	'View Events',	'events',	NULL,	'2026-09-02 12:45:51'),
(220,	'field_visits.view',	'View Field Visits',	'field_visits',	NULL,	'2026-09-02 12:45:51'),
(221,	'finance.view',	'View Finance',	'finance',	NULL,	'2026-09-02 12:45:51'),
(222,	'grants.view',	'View Grants',	'grants',	NULL,	'2026-09-02 12:45:51'),
(223,	'inventory.view',	'View Inventory',	'inventory',	NULL,	'2026-09-02 12:45:51'),
(224,	'jobs.approve',	'Approve Jobs',	'jobs',	NULL,	'2026-09-02 12:45:51'),
(225,	'loans.approve',	'Approve Loans',	'loans',	NULL,	'2026-09-02 12:45:51'),
(226,	'loans.repay',	'Repay Loans',	'loans',	NULL,	'2026-09-02 12:45:51'),
(227,	'loans.view',	'View Loans',	'loans',	NULL,	'2026-09-02 12:45:51'),
(228,	'meetings.view',	'View Meetings',	'meetings',	NULL,	'2026-09-02 12:45:51'),
(229,	'members.approve',	'Approve Members',	'members',	NULL,	'2026-09-02 12:45:51'),
(230,	'members.view',	'View Members',	'members',	NULL,	'2026-09-02 12:45:51'),
(231,	'notifications.create',	'Create Notifications',	'notifications',	NULL,	'2026-09-02 12:45:51'),
(232,	'notifications.delete',	'Delete Notifications',	'notifications',	NULL,	'2026-09-02 12:45:51'),
(233,	'notifications.edit',	'Edit Notifications',	'notifications',	NULL,	'2026-09-02 12:45:51'),
(234,	'partners.add',	'Add Partners',	'partners',	NULL,	'2026-09-02 12:45:51'),
(235,	'partners.view',	'View Partners',	'partners',	NULL,	'2026-09-02 12:45:51'),
(236,	'procurement.approve',	'Approve Procurement',	'procurement',	NULL,	'2026-09-02 12:45:51'),
(237,	'projects.view',	'View Projects',	'projects',	NULL,	'2026-09-02 12:45:51'),
(238,	'reports.export',	'Export Reports',	'reports',	NULL,	'2026-09-02 12:45:51'),
(239,	'reports.view',	'View Reports',	'reports',	NULL,	'2026-09-02 12:45:51'),
(240,	'savings.deposit',	'Deposit Savings',	'savings',	NULL,	'2026-09-02 12:45:51'),
(241,	'savings.view',	'View Savings',	'savings',	NULL,	'2026-09-02 12:45:51'),
(242,	'savings.withdraw',	'Withdraw Savings',	'savings',	NULL,	'2026-09-02 12:45:51'),
(243,	'teams.view',	'View Teams',	'teams',	NULL,	'2026-09-02 12:45:51'),
(244,	'volunteers.view',	'View Volunteers',	'volunteers',	NULL,	'2026-09-02 12:45:51');

DROP TABLE IF EXISTS `poultry_feed_records`;
CREATE TABLE `poultry_feed_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `feed_date` date NOT NULL,
  `feed_type` varchar(50) NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `unit` varchar(20) DEFAULT 'kg',
  `cost` decimal(15,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `poultry_feed_records_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `poultry_projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `poultry_health_records`;
CREATE TABLE `poultry_health_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `record_date` date NOT NULL,
  `record_type` enum('vaccination','medication','checkup','incident') NOT NULL,
  `description` text NOT NULL,
  `affected_count` int(11) DEFAULT 0,
  `recovered_count` int(11) DEFAULT 0,
  `cost` decimal(15,2) DEFAULT 0.00,
  `status` enum('ongoing','resolved','critical') DEFAULT 'ongoing',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `poultry_health_records_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `poultry_projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `poultry_projects`;
CREATE TABLE `poultry_projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_code` varchar(20) NOT NULL,
  `project_name` varchar(100) NOT NULL,
  `enterprise_id` int(11) DEFAULT NULL,
  `breed_type` varchar(50) NOT NULL,
  `total_acquired` int(11) DEFAULT 0,
  `current_stock` int(11) DEFAULT 0,
  `total_sold` int(11) DEFAULT 0,
  `mortality_count` int(11) DEFAULT 0,
  `acquisition_cost` decimal(15,2) DEFAULT 0.00,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('active','suspended','completed') DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_project_code` (`project_code`),
  KEY `idx_enterprise` (`enterprise_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `poultry_stock`;
CREATE TABLE `poultry_stock` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `stock_date` date NOT NULL,
  `quantity_added` int(11) NOT NULL,
  `current_quantity` int(11) NOT NULL,
  `cost_per_unit` decimal(15,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `poultry_stock_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `poultry_projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `poultry_transactions`;
CREATE TABLE `poultry_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `transaction_type` enum('sale','expense','purchase') NOT NULL,
  `transaction_date` date NOT NULL,
  `quantity` int(11) DEFAULT 0,
  `unit_price` decimal(15,2) DEFAULT 0.00,
  `amount` decimal(15,2) NOT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `customer_phone` varchar(20) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('pending','completed','cancelled') DEFAULT 'completed',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_project` (`project_id`),
  KEY `idx_type` (`transaction_type`),
  CONSTRAINT `poultry_transactions_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `poultry_projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `procurement_items`;
CREATE TABLE `procurement_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `request_id` int(11) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `unit` varchar(20) DEFAULT 'piece',
  `unit_price` decimal(15,2) NOT NULL,
  `total_price` decimal(15,2) NOT NULL,
  `delivered_quantity` decimal(10,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `request_id` (`request_id`),
  CONSTRAINT `procurement_items_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `procurement_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `procurement_requests`;
CREATE TABLE `procurement_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `request_ref` varchar(20) NOT NULL,
  `title` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `requested_by` int(11) NOT NULL,
  `requested_at` datetime NOT NULL,
  `status` enum('draft','submitted','reviewed','approved','rejected','ordered','delivered','paid') DEFAULT 'draft',
  `estimated_cost` decimal(15,2) DEFAULT 0.00,
  `actual_cost` decimal(15,2) DEFAULT 0.00,
  `supplier_id` int(11) DEFAULT NULL,
  `delivery_date` date DEFAULT NULL,
  `invoice_number` varchar(50) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_request_ref` (`request_ref`),
  KEY `requested_by` (`requested_by`),
  KEY `supplier_id` (`supplier_id`),
  KEY `approved_by` (`approved_by`),
  CONSTRAINT `procurement_requests_ibfk_1` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  CONSTRAINT `procurement_requests_ibfk_2` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `procurement_requests_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `programs`;
CREATE TABLE `programs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `program_code` varchar(20) NOT NULL,
  `program_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `budget` decimal(15,2) DEFAULT 0.00,
  `funding_source` varchar(100) DEFAULT NULL,
  `status` enum('planning','active','paused','completed','cancelled') DEFAULT 'planning',
  `objective` text DEFAULT NULL,
  `target_beneficiaries` int(11) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_program_code` (`program_code`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `programs_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `program_participants`;
CREATE TABLE `program_participants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `program_id` int(11) NOT NULL,
  `contact_id` int(11) DEFAULT NULL,
  `participant_name` varchar(100) DEFAULT NULL,
  `participant_email` varchar(100) DEFAULT NULL,
  `participant_phone` varchar(20) DEFAULT NULL,
  `registration_date` date DEFAULT NULL,
  `status` enum('registered','attended','completed','dropped','no_show') DEFAULT 'registered',
  `attendance_rate` decimal(5,2) DEFAULT 0.00,
  `score` decimal(5,2) DEFAULT NULL,
  `certificate_issued` tinyint(1) DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `program_id` (`program_id`),
  KEY `contact_id` (`contact_id`),
  CONSTRAINT `program_participants_ibfk_1` FOREIGN KEY (`program_id`) REFERENCES `training_programs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `program_participants_ibfk_2` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `program_participants` (`id`, `program_id`, `contact_id`, `participant_name`, `participant_email`, `participant_phone`, `registration_date`, `status`, `attendance_rate`, `score`, `certificate_issued`, `notes`, `created_at`) VALUES
(12,	5,	14,	'',	'',	'',	'2026-09-17',	'registered',	100.00,	90.00,	0,	'',	'2026-09-17 11:19:43');

DROP TABLE IF EXISTS `program_types`;
CREATE TABLE `program_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type_code` varchar(20) NOT NULL,
  `type_name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `color` varchar(7) DEFAULT '#3B82F6',
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_type_code` (`type_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `program_types` (`id`, `type_code`, `type_name`, `description`, `color`, `is_active`, `display_order`, `created_at`) VALUES
(1,	'training',	'Training',	'General training programs',	'#3B82F6',	1,	1,	'2026-09-17 06:56:37'),
(2,	'apprenticeship',	'Apprenticeship',	'Apprenticeship programs',	'#10B981',	1,	2,	'2026-09-17 06:56:37'),
(3,	'workshop',	'Workshop',	'Workshops and hands-on sessions',	'#F59E0B',	1,	3,	'2026-09-17 06:56:37'),
(4,	'seminar',	'Seminar',	'Seminars and presentations',	'#8B5CF6',	1,	4,	'2026-09-17 06:56:37'),
(5,	'course',	'Course',	'Structured courses',	'#EF4444',	1,	5,	'2026-09-17 06:56:37'),
(6,	'other',	'Other',	'Other capacity building',	'#6B7280',	1,	6,	'2026-09-17 06:56:37');

DROP TABLE IF EXISTS `projects`;
CREATE TABLE `projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_code` varchar(20) NOT NULL,
  `project_name` varchar(200) DEFAULT NULL,
  `objectives` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `manager_id` int(11) DEFAULT NULL,
  `funding_source` varchar(100) DEFAULT NULL,
  `budget_total` decimal(15,2) DEFAULT 0.00,
  `actual_spent` decimal(15,2) DEFAULT 0.00,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('proposed','approved','planning','active','on_hold','completed','cancelled','closed') DEFAULT 'planning',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `progress_percentage` int(11) DEFAULT 0,
  `risks` text DEFAULT NULL,
  `outcomes` text DEFAULT NULL,
  `final_report` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `project_type` varchar(50) DEFAULT NULL,
  `title` varchar(200) DEFAULT NULL,
  `priority` enum('low','medium','high','critical') DEFAULT 'medium',
  `budget` decimal(12,2) DEFAULT 0.00,
  `funds_raised` decimal(12,2) DEFAULT 0.00,
  `funding_goal` decimal(12,2) DEFAULT 0.00,
  `actual_cost` decimal(12,2) DEFAULT 0.00,
  `beneficiary_target` int(11) DEFAULT 0,
  `beneficiary_actual` int(11) DEFAULT 0,
  `location` varchar(200) DEFAULT NULL,
  `district` varchar(50) DEFAULT NULL,
  `sub_county` varchar(50) DEFAULT NULL,
  `parish` varchar(50) DEFAULT NULL,
  `village` varchar(50) DEFAULT NULL,
  `organizer` varchar(100) DEFAULT NULL,
  `challenges` text DEFAULT NULL,
  `lessons_learned` text DEFAULT NULL,
  `partner_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_project_code` (`project_code`),
  KEY `manager_id` (`manager_id`),
  KEY `idx_projects_status` (`status`),
  KEY `idx_projects_partner_id` (`partner_id`),
  CONSTRAINT `projects_ibfk_1` FOREIGN KEY (`manager_id`) REFERENCES `members` (`id`) ON DELETE SET NULL,
  CONSTRAINT `projects_ibfk_partner` FOREIGN KEY (`partner_id`) REFERENCES `contacts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `project_activities`;
CREATE TABLE `project_activities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `activity_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('planned','in_progress','completed','cancelled') DEFAULT 'planned',
  `progress_percentage` int(11) DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `project_activities_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `project_members`;
CREATE TABLE `project_members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `role` varchar(50) DEFAULT 'member',
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_project_member` (`project_id`,`member_id`),
  KEY `member_id` (`member_id`),
  CONSTRAINT `project_members_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_members_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `project_milestones`;
CREATE TABLE `project_milestones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `completed_date` date DEFAULT NULL,
  `status` enum('pending','in_progress','completed','overdue') DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `project_milestones_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `project_team`;
CREATE TABLE `project_team` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `contact_id` int(11) DEFAULT NULL,
  `role` varchar(50) DEFAULT NULL,
  `assigned_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  KEY `user_id` (`user_id`),
  KEY `contact_id` (`contact_id`),
  CONSTRAINT `project_team_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_team_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `project_team_ibfk_3` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `project_types`;
CREATE TABLE `project_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type_key` varchar(50) NOT NULL,
  `type_name` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT 'fa-folder',
  `category` varchar(50) DEFAULT 'general',
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `display_order` int(11) GENERATED ALWAYS AS (`sort_order`) VIRTUAL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_type_key` (`type_key`),
  UNIQUE KEY `idx_type_name` (`type_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `project_updates`;
CREATE TABLE `project_updates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `update_date` date NOT NULL,
  `title` varchar(200) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `progress_percent` int(11) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  KEY `update_date` (`update_date`),
  KEY `project_updates_ibfk_2` (`created_by`),
  CONSTRAINT `project_updates_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_updates_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `public_contact_messages`;
CREATE TABLE `public_contact_messages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `subject` varchar(180) NOT NULL,
  `message` text NOT NULL,
  `consent_given` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('new','read','archived') NOT NULL DEFAULT 'new',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_public_message_status` (`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `public_contact_messages` (`id`, `name`, `email`, `phone`, `subject`, `message`, `consent_given`, `status`, `created_at`) VALUES
(3,	'Preview Visitor',	'preview.visitor@example.invalid',	NULL,	'Preview enquiry — sample only',	'This is a sample message for reviewing the protected website inbox. It is not a real enquiry and can be archived or deleted.',	1,	'new',	'2026-09-24 10:43:59'),
(4,	'Preview Partner',	'preview.partner@example.invalid',	NULL,	'Preview partnership note — sample only',	'This is a sample message for reviewing the protected website inbox. It is not a real enquiry and can be archived or deleted.',	1,	'read',	'2026-09-24 10:43:59'),
(5,	'Niringiyimaana Emmanuel',	'emmanuelniringiyimaana@gmail.com',	'0703497337',	'Re: Testing',	'Share as much detail as is useful. We will review your message and respond when we can. Please do not send a National ID or NIN through this form.',	1,	'read',	'2026-09-29 12:48:08');

DROP TABLE IF EXISTS `public_gallery`;
CREATE TABLE `public_gallery` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category` varchar(40) NOT NULL DEFAULT 'agriculture',
  `label` varchar(80) NOT NULL DEFAULT '',
  `title` varchar(200) NOT NULL,
  `date_label` varchar(40) NOT NULL DEFAULT '',
  `location` varchar(120) NOT NULL DEFAULT '',
  `description` text NOT NULL,
  `detail` text NOT NULL,
  `impact` varchar(160) NOT NULL DEFAULT '',
  `members` varchar(500) NOT NULL DEFAULT '',
  `image_url` varchar(500) NOT NULL DEFAULT '',
  `fallback_url` varchar(500) NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_public_gallery_list` (`is_active`,`sort_order`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `public_gallery` (`id`, `category`, `label`, `title`, `date_label`, `location`, `description`, `detail`, `impact`, `members`, `image_url`, `fallback_url`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1,	'brick',	'Brick & Construction',	'Kiln Firing & Quality Inspection at Luwuuna Clay Quarry',	'October 2025',	'Luwuuna Central',	'Youth bricklaying team inspecting newly fired burnt clay bricks prepared for community classroom construction.',	'The enterprise team supervised a full clamp-kiln firing cycle, then sorted and graded every batch for cracks and uniformity before dispatch to a community classroom site.',	'14,000 bricks delivered',	'Ssemakula Peter, Kato Brian',	'https://images.unsplash.com/photo-1541888946425-d81bb19240f5?auto=format&fit=crop&w=900&q=70',	'https://picsum.photos/seed/kyedi-kiln/900/600',	1,	0,	'2026-10-12 14:31:22',	'2026-10-12 14:31:22'),
(2,	'agriculture',	'Agriculture & Poultry',	'Daily Table Egg Sorting & Packaging Routine',	'September 2025',	'Buleega',	'Poultry flock supervisor Nabirye Harriet candling and grading eggs from the 250-layer demonstration flock.',	'Each morning the duty roster candles, grades and packs the previous day lay.',	'210+ table eggs daily',	'Nabirye Harriet, Namono Sarah',	'https://images.unsplash.com/photo-1548550023-2bdb3c5beed7?auto=format&fit=crop&w=900&q=70',	'https://picsum.photos/seed/kyedi-eggs/900/600',	1,	1,	'2026-10-12 14:31:22',	'2026-10-12 14:31:22'),
(3,	'labour',	'Farm Labour Brigades',	'Farm Labour Brigade Preparing Valley Farmlands',	'September 2025',	'Luwuuna East',	'Fourteen youth brigade workers clearing land and preparing planting furrows under formal client contracts.',	'A 14-member brigade cleared valley plots and logged every shift on the public muster roll.',	'42 acres prepared this season',	'Mugisha Emmanuel, Brigade Team A',	'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=900&q=70',	'https://picsum.photos/seed/kyedi-valley/900/600',	1,	2,	'2026-10-12 14:31:22',	'2026-10-12 14:31:22'),
(4,	'governance',	'Governance & Assembly',	'Annual General Assembly & Constitution Inauguration',	'January 2025',	'Luwuuna Central',	'38 founding and ordinary youth members meeting to ratify the KYEDI Constitution 2025 and fund custody rules.',	'Members debated and adopted the constitution clause by clause, then elected the executive committee.',	'Constitution unanimously ratified',	'Executive Committee, 38 members',	'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=900&q=70',	'https://picsum.photos/seed/kyedi-assembly/900/600',	1,	3,	'2026-10-12 14:31:22',	'2026-10-12 14:31:22'),
(5,	'crafts',	'Handcrafts & Fiber',	'Eco-Fiber Basket Weaving Guild in Kasozi Village',	'August 2025',	'Kasozi',	'Young mothers and artisan members preparing wild palm leaves and banana fibers for durable shopping baskets.',	'Nine guild artisans split, dry and weave palm and banana fiber into shopping baskets and mats.',	'145 items completed',	'Nakalema Rose, Fiber Guild',	'https://images.unsplash.com/photo-1452860606245-08befc0ff44b?auto=format&fit=crop&w=900&q=70',	'https://picsum.photos/seed/kyedi-baskets/900/600',	1,	4,	'2026-10-12 14:31:22',	'2026-10-12 14:31:22'),
(6,	'digital',	'Digital Hub & Skills',	'Solar-Powered Computer Literacy & Document Bureau',	'July 2025',	'Kisala Trading Centre',	'Youth practicing computer typesetting, spreadsheet records, and government portal registrations.',	'Running on a solar inverter, the bureau offers typing, printing and guided URA, NIRA and UNEB portal services.',	'310 clients assisted monthly',	'Nalubega Joanita, Digital Team',	'https://images.unsplash.com/photo-1517694712202-14aa839e6e14?auto=format&fit=crop&w=900&q=70',	'https://picsum.photos/seed/kyedi-bureau/900/600',	1,	5,	'2026-10-12 14:31:22',	'2026-10-12 14:31:22');

DROP TABLE IF EXISTS `public_leadership`;
CREATE TABLE `public_leadership` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `page` enum('team','board') NOT NULL DEFAULT 'team',
  `kind` enum('person','role') NOT NULL DEFAULT 'person',
  `office` varchar(200) NOT NULL,
  `monogram` varchar(10) NOT NULL DEFAULT '',
  `name` varchar(160) NOT NULL DEFAULT '',
  `outside_title` varchar(200) NOT NULL DEFAULT '',
  `responsibility` text NOT NULL,
  `bio` text NOT NULL,
  `photo_path` varchar(500) NOT NULL DEFAULT '',
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `consent_confirmed` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_public_leadership_page` (`page`,`kind`,`is_published`,`sort_order`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `public_leadership` (`id`, `page`, `kind`, `office`, `monogram`, `name`, `outside_title`, `responsibility`, `bio`, `photo_path`, `sort_order`, `is_published`, `consent_confirmed`, `created_at`, `updated_at`) VALUES
(1,	'team',	'person',	'Chairperson',	'CH',	'',	'',	'Chairs the General Assembly and Executive Committee, provides overall leadership and represents KYEDI in official engagements.',	'',	'',	0,	1,	0,	'2026-10-15 13:22:03',	'2026-10-15 13:22:03'),
(2,	'team',	'person',	'Vice Chairperson',	'VC',	'',	'',	'Deputises for the Chairperson, supports oversight of decisions and follows up agreed action points.',	'',	'',	1,	1,	0,	'2026-10-15 13:22:03',	'2026-10-15 13:22:03'),
(3,	'team',	'person',	'General Secretary',	'GS',	'',	'',	'Keeps official records, correspondence, the membership register and meeting documentation.',	'',	'',	2,	1,	0,	'2026-10-15 13:22:03',	'2026-10-15 13:22:03'),
(4,	'team',	'person',	'Assistant Secretary',	'AS',	'',	'',	'Supports records, meeting notices and minutes, and helps members with official information.',	'',	'',	3,	1,	0,	'2026-10-15 13:22:03',	'2026-10-15 13:22:03'),
(5,	'team',	'person',	'Treasurer',	'TR',	'',	'',	'Maintains income and expenditure records, coordinates savings and reports on accountability.',	'',	'',	4,	1,	0,	'2026-10-15 13:22:03',	'2026-10-15 13:22:03'),
(6,	'team',	'role',	'Communications & ICT',	'CI',	'',	'',	'Website, social media, digital records and practical ICT skills training.',	'',	'media/2026/10/0e5bf6435fe4504a.png',	10,	1,	1,	'2026-10-15 13:22:03',	'2026-10-15 13:59:17'),
(7,	'team',	'role',	'Enterprise & investment',	'EI',	'',	'',	'Income-generating activities, market linkages and responsible business practice.',	'',	'',	11,	1,	0,	'2026-10-15 13:22:03',	'2026-10-15 13:22:03'),
(8,	'team',	'role',	'Finance & savings',	'FS',	'',	'',	'Savings groups, budgeting, financial records and accountability.',	'',	'',	12,	1,	0,	'2026-10-15 13:22:03',	'2026-10-15 13:22:03'),
(9,	'team',	'role',	'Membership & training',	'MT',	'',	'',	'Recruitment, induction, member support and practical skills training.',	'',	'',	13,	1,	0,	'2026-10-15 13:22:03',	'2026-10-15 13:22:03'),
(10,	'team',	'role',	'Monitoring & reporting',	'MR',	'',	'',	'Tracking activities, results and lessons so members and partners can see progress.',	'',	'',	14,	1,	0,	'2026-10-15 13:22:03',	'2026-10-15 13:22:03'),
(11,	'team',	'role',	'Safeguarding & welfare',	'SW',	'',	'',	'Protecting participants, responding to concerns and supporting member wellbeing.',	'',	'',	15,	1,	0,	'2026-10-15 13:22:03',	'2026-10-15 13:22:03'),
(12,	'board',	'role',	'Chairperson',	'CH',	'Niringiyimaana Emmanuel',	'',	'Chairs the General Assembly and the Executive Committee, provides overall leadership and represents KYEDI in official engagements.',	'',	'media/2026/10/5c7dd9f7f69e7bcc.png',	0,	1,	1,	'2026-10-15 13:22:03',	'2026-10-15 14:07:59'),
(13,	'board',	'person',	'Vice Chairperson',	'VC',	'',	'',	'Deputises for the Chairperson, supports the oversight of decisions and follows up on agreed action points.',	'',	'media/2026/10/92bf79bedc66d2b4.png',	1,	1,	1,	'2026-10-15 13:22:03',	'2026-10-15 14:09:24'),
(14,	'board',	'person',	'General Secretary',	'GS',	'',	'',	'Keeps official records and correspondence, maintains the membership register and prepares meeting documentation.',	'',	'',	2,	1,	0,	'2026-10-15 13:22:03',	'2026-10-15 13:22:03'),
(15,	'board',	'person',	'Assistant Secretary',	'AS',	'',	'',	'Supports records, meeting notices and minutes, and helps members obtain official information.',	'',	'',	3,	1,	0,	'2026-10-15 13:22:03',	'2026-10-15 13:22:03'),
(16,	'board',	'person',	'Treasurer',	'TR',	'',	'',	'Maintains income and expenditure records, coordinates the savings work and reports to members on accountability.',	'',	'',	4,	1,	0,	'2026-10-15 13:22:03',	'2026-10-15 13:22:03'),
(17,	'board',	'role',	'General Assembly',	'GA',	'',	'',	'The supreme authority of the organisation. All members take part, approve the constitution and elect the Executive Committee.',	'',	'',	10,	1,	0,	'2026-10-15 13:22:03',	'2026-10-15 13:22:03'),
(18,	'board',	'role',	'Executive Committee',	'EC',	'',	'',	'Elected offices that lead day-to-day management, take decisions between General Assembly meetings and keep the records.',	'',	'',	11,	1,	0,	'2026-10-15 13:22:03',	'2026-10-15 13:22:03'),
(19,	'board',	'role',	'Functional committees',	'FC',	'',	'',	'Finance and savings, enterprise, membership and training, ICT and communications, and safeguarding groups that support the offices.',	'',	'',	12,	1,	0,	'2026-10-15 13:22:03',	'2026-10-15 13:22:03');

DROP TABLE IF EXISTS `public_marketplace_orders`;
CREATE TABLE `public_marketplace_orders` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_reference` varchar(40) NOT NULL,
  `product_id` int(10) unsigned DEFAULT NULL,
  `product_title` varchar(200) NOT NULL,
  `category` varchar(40) NOT NULL DEFAULT 'brick',
  `unit` varchar(60) NOT NULL DEFAULT 'Units',
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `unit_price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `delivery_mode` varchar(20) NOT NULL DEFAULT 'delivery',
  `delivery_fee` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `client_name` varchar(160) NOT NULL,
  `phone` varchar(50) NOT NULL,
  `village` varchar(120) NOT NULL DEFAULT '',
  `required_date` date DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `consent_given` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('received','processing','ready_dispatch','completed','cancelled') NOT NULL DEFAULT 'received',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_marketplace_order_ref` (`order_reference`),
  KEY `idx_marketplace_order_status` (`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `public_marketplace_orders` (`id`, `order_reference`, `product_id`, `product_title`, `category`, `unit`, `quantity`, `unit_price`, `subtotal`, `delivery_mode`, `delivery_fee`, `total_amount`, `client_name`, `phone`, `village`, `required_date`, `instructions`, `consent_given`, `status`, `created_at`, `updated_at`) VALUES
(1,	'KYEDI-ORD-2026-0089',	1,	'Standard Fired Clay Construction Bricks (14,000 Bricks)',	'brick',	'Bricks',	14000,	250.00,	3500000.00,	'delivery',	30000.00,	3530000.00,	'St. Jude Primary School (Management Committee)',	'+256 772 000 111',	'Luwuuna Central',	'2026-10-20',	'Deliver to the school gate; offload with the brigade.',	1,	'processing',	'2026-10-14 11:33:45',	'2026-10-14 14:31:34'),
(2,	'KYEDI-ORD-2026-0090',	5,	'Ox-Ploughing & Deep Furrowing Brigade (4 Acres)',	'labour',	'Acres',	4,	60000.00,	240000.00,	'delivery',	30000.00,	270000.00,	'Kizito Robert (Smallholder Farmer)',	'+256 702 000 222',	'Kasozi',	'2026-10-18',	'Bring the oxen before 8am; valley plot behind the road.',	1,	'processing',	'2026-10-14 11:33:45',	'2026-10-14 11:33:45'),
(3,	'KYEDI-ORD-2026-0091',	3,	'Fresh Candled Table Eggs (20 Crates, 30 Eggs each)',	'poultry',	'Crates (30 eggs each)',	20,	12500.00,	250000.00,	'delivery',	15000.00,	265000.00,	'Ntwetwe Central Grocery Retailers',	'+256 751 000 333',	'Ntwetwe Town',	'2026-10-16',	'Weekly standing order; pack in padded trays.',	1,	'received',	'2026-10-14 11:33:45',	'2026-10-14 11:33:45'),
(4,	'KYEDI-ORD-2026-0092',	7,	'Digital Typing, SACCO Roster Binding & Lamination (65 Pages & Certificates)',	'digital',	'Pages',	65,	500.00,	32500.00,	'pickup',	0.00,	32500.00,	'Kyankwanzi Community Coffee Cooperative',	'+256 773 000 444',	'Kisala Trading Centre',	'2026-10-15',	'Bind in blue; laminate 12 membership passes.',	1,	'completed',	'2026-10-14 11:33:45',	'2026-10-14 11:33:45');

DROP TABLE IF EXISTS `public_marketplace_products`;
CREATE TABLE `public_marketplace_products` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category` varchar(40) NOT NULL DEFAULT 'brick',
  `title` varchar(200) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `short_desc` varchar(500) NOT NULL DEFAULT '',
  `detail` text NOT NULL,
  `unit` varchar(60) NOT NULL DEFAULT 'Units',
  `price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `min_qty` int(10) unsigned NOT NULL DEFAULT 1,
  `delivery_fee` decimal(14,2) NOT NULL DEFAULT 30000.00,
  `image_url` varchar(500) NOT NULL DEFAULT '',
  `fallback_url` varchar(500) NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_marketplace_product_slug` (`slug`),
  KEY `idx_marketplace_product_list` (`is_active`,`sort_order`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `public_marketplace_products` (`id`, `category`, `title`, `slug`, `short_desc`, `detail`, `unit`, `price`, `min_qty`, `delivery_fee`, `image_url`, `fallback_url`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1,	'brick',	'Standard Fired Clay Construction Bricks (230x110x75mm)',	'standard-fired-clay-bricks',	'High-compression red bricks fired in eco-kilns using coffee husks. Uniform dimensions with low moisture absorption.',	'Burnt at sustained clamp-kiln temperatures and graded for cracks and ring before dispatch. Pallets are banded and shrink-wrapped. A standard pallet carries 14,000 bricks at UGX 540,000; single bricks are sold at UGX 250 for small household repairs. Delivery by tractor or van across Luwuuna Parish, Kisala and Ntwetwe.',	'Bricks',	250.00,	100,	30000.00,	'https://images.unsplash.com/photo-1541888946425-d81bb19240f5?auto=format&fit=crop&w=900&q=70',	'https://picsum.photos/seed/kyedi-bricks/900/600',	1,	0,	'2026-10-14 11:33:45',	'2026-10-14 11:33:45'),
(2,	'brick',	'Sun-Cured Raw Clay Blocks (Interlocking / Solid)',	'sun-cured-clay-blocks',	'Dense conditioned clay blocks cured under shaded racks. Suitable for interior partition walls and garden edging.',	'Pressed in dual-steel moulds for straight edges and uniform mass, then slow-cured to prevent shrinkage cracks. Popular for non-load-bearing partitions, latrine slabs and compound boundary walls. Sold per block; bulk orders are counted on site with the brigade captain.',	'Blocks',	160.00,	50,	30000.00,	'https://images.unsplash.com/photo-1504307651254-35680f356dfd?auto=format&fit=crop&w=900&q=70',	'https://picsum.photos/seed/kyedi-blocks/900/600',	1,	1,	'2026-10-14 11:33:45',	'2026-10-14 11:33:45'),
(3,	'poultry',	'Fresh Candled Table Eggs (Standard 30-Egg Crate)',	'fresh-table-egg-crate',	'Daily gathered, shell-candled eggs from our 250-layer demonstration flock in Buleega village. Calcium-rich and graded A.',	'Collected each morning, candled for cracks and graded into padded 30-egg crates with trays. Reserve weekly to guarantee supply from the demonstration unit. Pickup is free at the KYEDI Youth Farm Compound, or delivered chilled within the trading centres.',	'Crates (30 eggs each)',	15000.00,	1,	15000.00,	'https://images.unsplash.com/photo-1548550023-2bdb3c5beed7?auto=format&fit=crop&w=900&q=70',	'https://picsum.photos/seed/kyedi-eggs/900/600',	1,	2,	'2026-10-14 11:33:45',	'2026-10-14 11:33:45'),
(4,	'poultry',	'Enriched Organic Poultry Manure (50kg Bag)',	'organic-poultry-manure',	'Deep-litter composted poultry manure packed in breathable sacks. High in nitrogen and organic matter.',	'Well-rotted deep-litter manure sieved and bagged in 50kg sacks. Ideal for banana, coffee and vegetable gardens across Kisala. Sold per bag; delivery available by bodaboda or van for larger orders.',	'Bags (50kg)',	10000.00,	2,	15000.00,	'https://images.unsplash.com/photo-1466692476868-aef1dfb1e735?auto=format&fit=crop&w=900&q=70',	'https://picsum.photos/seed/kyedi-manure/900/600',	1,	3,	'2026-10-14 11:33:45',	'2026-10-14 11:33:45'),
(5,	'labour',	'Ox-Ploughing & Deep Furrowing Brigade',	'ox-ploughing-brigade',	'Trained youth brigade with pairs of draught oxen for seasonal planting of maize, beans and groundnuts.',	'A disciplined team opens land and sets planting furrows to depth, then rakes and levels. Acreage is measured on site with GPS or tape and counter-signed by the farmer before work begins. Work is executed under strict safety briefings and logged on the public muster roll.',	'Acres',	60000.00,	1,	30000.00,	'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=900&q=70',	'https://picsum.photos/seed/kyedi-plough/900/600',	1,	4,	'2026-10-14 11:33:45',	'2026-10-14 11:33:45'),
(6,	'labour',	'Manual Bush Clearing & Contour Weeding',	'bush-clearing-weeding',	'Youth labour squad with slashers, hoes and sprayers for land clearing and harvest weeding.',	'Clears thicket, stumps and contour weeds and can follow up with crop weeding in maize, banana or coffee gardens. Squads of 5-15 youth are sized to the acreage. Transparent per-acre rate under the 70% direct wage rule (EX-RES-2026-012).',	'Acres',	50000.00,	1,	30000.00,	'https://images.unsplash.com/photo-1464226184884-fa280b87c399?auto=format&fit=crop&w=900&q=70',	'https://picsum.photos/seed/kyedi-clearing/900/600',	1,	5,	'2026-10-14 11:33:45',	'2026-10-14 11:33:45'),
(7,	'digital',	'SACCO / Group Ledger Typesetting & Document Lamination',	'digital-typesetting-lamination',	'Solar-powered digital typing of constitution booklets, membership passes, certificates and government e-citizen submissions.',	'Typesetting, formatting, binding and lamination of SACCO ledgers, constitutions, passes and certificates, plus guided URA, NIRA and UNEB online submissions. Priced per page for typing; lamination of finished pages is arranged with the bureau officer.',	'Pages',	500.00,	1,	0.00,	'https://images.unsplash.com/photo-1517694712202-14aa839e6e14?auto=format&fit=crop&w=900&q=70',	'https://picsum.photos/seed/kyedi-bureau/900/600',	1,	6,	'2026-10-14 11:33:45',	'2026-10-14 11:33:45'),
(8,	'crafts',	'Eco Banana-Fiber Shopping Totes & Home Baskets',	'eco-banana-fiber-baskets',	'Durable, chemical-free handwoven tote bags and laundry baskets created by young mothers in Kasozi.',	'Handwoven from wild palm and banana fibre and coloured with natural plant roots and bark extracts. Each piece is unique and built for daily market and household use. Sold per piece; larger guild orders are quoted by the weaving coordinator.',	'Pieces',	15000.00,	1,	15000.00,	'https://images.unsplash.com/photo-1452860606245-08befc0ff44b?auto=format&fit=crop&w=900&q=70',	'https://picsum.photos/seed/kyedi-baskets/900/600',	1,	7,	'2026-10-14 11:33:45',	'2026-10-14 11:33:45');

DROP TABLE IF EXISTS `public_newsletter_subscriptions`;
CREATE TABLE `public_newsletter_subscriptions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `topic` varchar(60) NOT NULL DEFAULT 'all',
  `consent_given` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','unsubscribed','archived') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_newsletter_email` (`email`),
  KEY `idx_newsletter_status` (`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `public_newsletter_subscriptions` (`id`, `name`, `email`, `topic`, `consent_given`, `status`, `created_at`, `updated_at`) VALUES
(1,	'Niringiyimaana Emmanuel',	'emmanuelniringiyimaana@gmail.com',	'all',	1,	'active',	'2026-10-10 13:27:20',	'2026-10-10 13:27:20');

DROP TABLE IF EXISTS `public_programs`;
CREATE TABLE `public_programs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `category` varchar(40) NOT NULL DEFAULT 'agriculture',
  `description` text NOT NULL,
  `features` text NOT NULL,
  `status_label` varchar(60) NOT NULL DEFAULT 'Active & Operating',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_public_program_list` (`is_active`,`sort_order`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `public_programs` (`id`, `title`, `category`, `description`, `features`, `status_label`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1,	'Agriculture, Poultry & Agro-Livestock',	'agriculture',	'Hands-on production of commercial layers, local poultry multiplication, vegetable nursery beds, and sustainable soil management in Luwuuna.',	'250-layer demonstration unit\nVaccination & biosecurity protocols\nDaily table egg distribution',	'Active & Operating',	1,	0,	'2026-10-12 10:59:47',	'2026-10-12 10:59:47'),
(2,	'Brick Production, Masonry & Construction',	'enterprises',	'Eco-conscious hand-moulded fired clay bricks and basic masonry training for youth, directly supplying local school and community home construction.',	'Over 14,000 bricks moulded per batch\nPractical mason apprenticeship\nZero youth idle time',	'Active & Operating',	1,	1,	'2026-10-12 10:59:47',	'2026-10-12 10:59:47'),
(3,	'Farm Labour & Agro-Service Brigade',	'agriculture',	'Organized mobile youth teams offering land preparation, weeding, ox-ploughing, and harvesting services to smallholder farmers under guaranteed fair-wage contracts.',	'70% direct wage pay to youth\n15% equipment fund & 15% reserve\nOver 42 acres prepared',	'Active & Operating',	1,	2,	'2026-10-12 10:59:47',	'2026-10-12 10:59:47'),
(4,	'Savings & Investment Education',	'savings',	'Instilling disciplined financial literacy. Ordinary members commit to saving at least UGX 5,000 monthly in personal ledgers strictly protected from operational budgets.',	'Individual member passbooks\nSeparation of funds mandate\nEmergency mutual solidarity',	'Active & Expanding',	1,	3,	'2026-10-12 10:59:47',	'2026-10-12 10:59:47'),
(5,	'Digital Services & Rural Information Hub',	'skills',	'Operating the Kisala Digital Bureau to bridge the rural-urban digital divide, offering typing, government e-citizen portal support, and basic ICT training.',	'Solar-backed computing power\nTyping & spreadsheet classes\nNIRA / URA portal assistance',	'Active & Operating',	1,	4,	'2026-10-12 10:59:47',	'2026-10-12 10:59:47'),
(6,	'Handcrafts & Women\'s Fiber Guild',	'enterprises',	'Empowering young women and single mothers through palm-leaf basket weaving, banana fiber mat production, and local garment stitching for craft markets.',	'9 female artisan members\nEco-friendly natural fibers\nDirect household income',	'Active & Operating',	1,	5,	'2026-10-12 10:59:47',	'2026-10-12 10:59:47');

DROP TABLE IF EXISTS `public_site_settings`;
CREATE TABLE `public_site_settings` (
  `id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `organization_name` varchar(120) NOT NULL DEFAULT 'KYEDI',
  `tagline` varchar(180) NOT NULL DEFAULT 'Building stronger possibilities.',
  `hero_eyebrow` varchar(160) NOT NULL DEFAULT 'Skills · Enterprise · Community',
  `hero_title` varchar(180) NOT NULL DEFAULT 'Building the capacity for better futures.',
  `hero_text` text NOT NULL,
  `about_summary` text NOT NULL,
  `contact_email` varchar(150) DEFAULT NULL,
  `contact_phone` varchar(50) DEFAULT NULL,
  `contact_address` varchar(255) DEFAULT NULL,
  `facebook_url` varchar(255) DEFAULT NULL,
  `linkedin_url` varchar(255) DEFAULT NULL,
  `x_url` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `instagram_url` varchar(255) DEFAULT NULL,
  `youtube_url` varchar(255) DEFAULT NULL,
  `dashboard_figures_public` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `public_site_settings` (`id`, `organization_name`, `tagline`, `hero_eyebrow`, `hero_title`, `hero_text`, `about_summary`, `contact_email`, `contact_phone`, `contact_address`, `facebook_url`, `linkedin_url`, `x_url`, `updated_at`, `instagram_url`, `youtube_url`, `dashboard_figures_public`) VALUES
(1,	'Kisala Youth Enterprise & Development Initiative',	'Young People. Shared Opportunity. Sustainable Enterprise.',	'Youth-led · Skills · Savings · Enterprise',	'Young people. Shared opportunity. Sustainable enterprise.',	'KYEDI is a youth-led community organization in Luwuuna Parish, Kisala Sub-County, empowering young people through practical skills, responsible savings, enterprise and collective action.',	'KYEDI is a community-based, youth-focused non-profit organisation empowering young people through enterprise, practical skills, savings, innovation and community development.',	'info@kyedi.org / secretariat@kyedi.org',	'+256 772 104 220',	'Luwuuna Parish, Kisala Sub-County,\nNtwetwe County, Kyankwanzi District,\nRepublic of Uganda',	NULL,	NULL,	NULL,	'2026-10-10 14:17:28',	NULL,	NULL,	0);

DROP TABLE IF EXISTS `public_team_applications`;
CREATE TABLE `public_team_applications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(160) NOT NULL,
  `gender` varchar(20) NOT NULL DEFAULT '',
  `phone` varchar(50) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `village` varchar(160) NOT NULL,
  `pathway` varchar(80) NOT NULL DEFAULT '',
  `target_role` varchar(200) NOT NULL DEFAULT '',
  `availability` varchar(120) NOT NULL DEFAULT '',
  `skills` text DEFAULT NULL,
  `motivation` text NOT NULL,
  `consent_given` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('new','reviewed','archived') NOT NULL DEFAULT 'new',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_public_team_app_status` (`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `public_team_openings`;
CREATE TABLE `public_team_openings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `unit_label` varchar(160) NOT NULL,
  `engagement_type` varchar(40) NOT NULL DEFAULT 'enterprise',
  `title` varchar(200) NOT NULL,
  `location` varchar(160) NOT NULL DEFAULT '',
  `intake_label` varchar(160) NOT NULL DEFAULT '',
  `terms` text NOT NULL,
  `responsibilities` text NOT NULL,
  `eligibility` text NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_public_opening_list` (`is_active`,`sort_order`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `public_team_openings` (`id`, `unit_label`, `engagement_type`, `title`, `location`, `intake_label`, `terms`, `responsibilities`, `eligibility`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1,	'Luwuuna Demonstration Poultry & Layer Unit',	'enterprise',	'Assistant Poultry Unit Caretaker & Flock Supervisor',	'KYEDI Youth Farm Compound, Luwuuna Parish',	'Ongoing Intake (Quarterly Cohort)',	'Direct egg sales dividend share + daily enterprise shift stipend',	'Supervise daily morning and afternoon layer flock feeding (32kg layers mash)\nConduct shell candling, grading, and packaging of over 210 table eggs daily\nMaintain drinker disinfection and strict footbath biosecurity protocols',	'KYEDI Ordinary Member in good standing (or eligible youth applicant aged 18–35)\nDemonstrated diligence and passion for commercial poultry husbandry',	1,	0,	'2026-10-12 11:28:47',	'2026-10-12 11:28:47'),
(2,	'KYEDI Farm Labour & Agro-Service Brigade',	'enterprise',	'Farm Labour Brigade Field Coordinator',	'Luwuuna Farmlands, Kisala Sub-County',	'Immediate Openings for Planting Season',	'Guaranteed 70% direct wage pay per client contract (EX-RES-2026-012)',	'Mobilize and coordinate 14-member youth labour teams for client farm assignments\nMeasure field acreage, inspect land clearing conditions, and assign safety gear\nMaintain daily brigade muster rolls and verify task completion with the farmer',	'Practical experience in ox-ploughing, land clearing, or knapsack chemical spraying\nStrong peer leadership and dispute resolution skills among rural youth',	1,	1,	'2026-10-12 11:28:47',	'2026-10-12 11:28:47'),
(3,	'Agriculture & Crops Demonstration',	'volunteer',	'Volunteer Agronomist & Organic Extension Mentor',	'Luwuuna Parish & Kyankwanzi District',	'Open for Q4 Season',	'Field transport facilitation stipend + official volunteer certificate',	'Train youth cohorts on seedbed spacing, compost manure formulation, and crop hygiene\nConduct weekly farm walks to inspect vegetable demonstration nursery beds\nProvide basic soil testing guidance and advise on low-cost organic pest deterrents',	'Certificate, Diploma, or Degree in Agriculture, Agronomy, or Rural Development\nAvailability for 2 half-days per week or weekend coaching sessions',	1,	2,	'2026-10-12 11:28:47',	'2026-10-12 11:28:47'),
(4,	'Kisala Digital Bureau & Secretarial Center',	'enterprise',	'Digital Bureau & e-Citizen Service Assistant',	'Kisala Trading Centre, Main Road',	'Rolling Admission',	'Bureau service commission share + free ICT apprenticeship',	'Assist local residents with computer typesetting, official photocopying, and scanning\nGuide community members through online government portal forms (URA, NIRA, UNEB)\nMonitor solar battery inverter systems and ensure device security',	'Basic typing skills (minimum 25 WPM) and familiarity with Microsoft Office / PDF tools\nFriendly, patient customer service demeanor with community elders',	1,	3,	'2026-10-12 11:28:47',	'2026-10-12 11:28:47'),
(5,	'Luwuuna Youth Handcraft & Fiber Guild',	'volunteer',	'Handcraft & Fiber Guild Master Artisan Trainer',	'Luwuuna Community Hall, Kasozi Village',	'Open Intake',	'Artisan workshop materials allowance + sales commission bonus',	'Train young mothers in traditional banana-fiber drying, splitting, and tight weaving\nIntroduce modern color dyeing using sustainable local plant roots and extracts\nInspect finished shopping baskets and decorative mats for export standard finishing',	'Proven expertise in traditional Ugandan fiber weaving and craft design\nEmpathetic mentoring style for young rural mothers and single parents',	1,	4,	'2026-10-12 11:28:47',	'2026-10-12 11:28:47'),
(6,	'KYEDI Secretariat & Financial Records',	'volunteer',	'Volunteer Community Bookkeeping & Records Mentor',	'KYEDI Secretariat, Kisala',	'Immediate Opening',	'Volunteer fellowship certificate + lunch & field travel allowance',	'Assist Treasurer Ssenabulya David with reconciling physical cash receipt vouchers\nCross-check member savings account passbooks against the master KIMES ledger\nDeliver practical bookkeeping workshops for youth enterprise team captains',	'Background in accounting, SACCO finance, business administration, or commerce\nHigh personal integrity and confidentiality clearance',	1,	5,	'2026-10-12 11:28:47',	'2026-10-12 11:28:47');

DROP TABLE IF EXISTS `public_updates`;
CREATE TABLE `public_updates` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(160) NOT NULL,
  `title` varchar(200) NOT NULL,
  `excerpt` text NOT NULL,
  `content` longtext NOT NULL,
  `category` varchar(80) NOT NULL DEFAULT 'Update',
  `author_name` varchar(120) NOT NULL DEFAULT 'Editorial Desk',
  `status` enum('draft','published','archived') NOT NULL DEFAULT 'draft',
  `published_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_public_update_slug` (`slug`),
  KEY `idx_public_update_publication` (`status`,`published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `public_updates` (`id`, `slug`, `title`, `excerpt`, `content`, `category`, `author_name`, `status`, `published_at`, `created_at`, `updated_at`) VALUES
(1,	'preview-building-foundational-skills',	'Preview: Building Foundational Skills Together',	'A sample public update showing how KYEDI can share practical learning, reflection and next steps.',	'This is demonstration content for reviewing the public website. It is not an account of an actual KYEDI activity or measured result.\r\n\r\nA future approved update could describe a community learning session, the skills participants practiced, questions they raised and the agreed next steps. The final version should be reviewed and approved before publication.',	'Sample update',	'Editorial Desk',	'published',	'2026-09-22 13:43:00',	'2026-09-24 10:43:59',	'2026-09-24 13:19:23'),
(2,	'preview-strengthening-education-teams',	'Preview: Strengthening Education Teams Through Shared Practice',	'A sample story about how a public education update can connect practical support, teamwork and reflection.',	'This is demonstration content for reviewing the public website. It is not an account of an actual KYEDI activity or measured result.\n\nA future approved story could explain a training exchange for community education teams, the questions participants discussed and how learning will be followed up. Any names, locations or results would require approval before publication.',	'Sample update',	'Editorial Desk',	'published',	'2026-09-18 13:43:59',	'2026-09-24 10:43:59',	'2026-09-24 10:43:59'),
(3,	'preview-enterprise-development',	'Preview: Enterprise Development Starts with a Clear Plan',	'A sample update showing how an enterprise idea can move from discussion to responsible action.',	'This is demonstration content for reviewing the public website. It is not an account of an actual KYEDI enterprise or measured result.\n\nA future approved update could share the planning questions behind a lawful enterprise: the customer, the skills required, the resources available, the risks to manage and the learning that will guide the next decision.',	'Sample update',	'Editorial Desk',	'published',	'2026-09-12 13:43:59',	'2026-09-24 10:43:59',	'2026-09-24 10:43:59'),
(4,	'preview-responsible-savings',	'Preview: Responsible Savings for Shared Growth',	'A sample public story about building confidence through financial literacy, discipline and shared decisions.',	'This is demonstration content for reviewing the public website. It is not financial advice and does not describe a verified KYEDI savings activity.\n\nA future approved story could explain how members discuss goals, record contributions responsibly and make decisions together. The exact policy and any financial figures would be published only after formal approval.',	'Sample update',	'Editorial Desk',	'published',	'2026-09-05 13:43:59',	'2026-09-24 10:43:59',	'2026-09-24 10:43:59'),
(5,	'preview-digital-skills',	'Preview: Digital Skills Opening New Doors',	'A sample update for previewing how KYEDI could introduce practical digital learning and enterprise support.',	'This is demonstration content for reviewing the public website. It is not an account of an actual KYEDI training session or measured result.\r\n\r\nA future approved story could share a practical digital exercise, a question from a learner and a reflection on what made the activity useful. Personal information would not be included.',	'Sample update',	'Editorial Desk',	'published',	'2026-08-28 13:43:00',	'2026-09-24 10:43:59',	'2026-09-24 13:55:02'),
(6,	'preview-community-partnership',	'Preview: Building Stronger Local Partnerships',	'A sample story showing how community voices, public services and local enterprise can work together.',	'This is demonstration content for reviewing the public website. It is not an account of an actual partnership or measured result.\r\n\r\nA future approved update could describe a community conversation, the priorities shared by participants and the next practical step. Partner names and locations would be published only with permission.',	'Sample update',	'Editorial Desk',	'published',	'2026-10-10 18:00:00',	'2026-09-24 10:43:59',	'2026-10-10 14:28:30'),
(7,	'preview-draft-reflection',	'Preview draft: What We Are Learning',	'A draft item for previewing the protected website publishing workflow. It is not visible on the public website.',	'This is a fictional draft used to preview the admin publishing workflow. Replace or archive it before launch.',	'Sample draft',	'Editorial Desk',	'draft',	NULL,	'2026-09-24 10:43:59',	'2026-09-24 10:43:59');

DROP TABLE IF EXISTS `public_update_media`;
CREATE TABLE `public_update_media` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `update_id` int(10) unsigned NOT NULL,
  `media_type` enum('image','video') NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `file_size` bigint(20) unsigned NOT NULL DEFAULT 0,
  `alt_text` varchar(255) DEFAULT NULL,
  `caption` varchar(500) DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_public_update_media_path` (`file_path`),
  KEY `idx_public_update_media_update` (`update_id`,`sort_order`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `public_update_media` (`id`, `update_id`, `media_type`, `file_path`, `original_name`, `mime_type`, `file_size`, `alt_text`, `caption`, `sort_order`, `created_at`) VALUES
(5,	6,	'image',	'media/2026/10/20261010-4fce7f6d9e8c9d52ac5dc6e3.png',	'Youth Enterprise and Development Initiative (1).png',	'image/png',	216826,	NULL,	NULL,	0,	'2026-10-10 14:28:30'),
(6,	1,	'image',	'media/2026/10/20261010-5aa215b9a136074772065a25.webp',	'Youth Enterprise and Development Initiative.webp',	'image/webp',	208912,	NULL,	NULL,	0,	'2026-10-10 14:30:01');

DROP TABLE IF EXISTS `resolutions`;
CREATE TABLE `resolutions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `resolution_code` varchar(20) NOT NULL,
  `meeting_id` int(11) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `proposed_by` int(11) DEFAULT NULL,
  `seconded_by` int(11) DEFAULT NULL,
  `status` enum('proposed','approved','rejected','withdrawn') DEFAULT 'proposed',
  `resolution_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_resolution_code` (`resolution_code`),
  KEY `meeting_id` (`meeting_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `resolutions_ibfk_1` FOREIGN KEY (`meeting_id`) REFERENCES `meetings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `resolutions_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role_name` varchar(50) NOT NULL,
  `role_description` text DEFAULT NULL,
  `is_system` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_role_name` (`role_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`id`, `role_name`, `role_description`, `is_system`, `is_active`, `created_at`, `updated_at`) VALUES
(1,	'Super Admin',	NULL,	1,	1,	'2026-09-01 14:52:42',	'2026-09-01 14:52:42'),
(2,	'Admin',	NULL,	1,	1,	'2026-09-01 14:52:42',	'2026-09-01 14:52:42'),
(3,	'Manager',	NULL,	0,	1,	'2026-09-01 14:52:42',	'2026-09-01 14:52:42'),
(4,	'Staff',	NULL,	0,	1,	'2026-09-01 14:52:42',	'2026-09-01 14:52:42'),
(5,	'Member',	NULL,	0,	1,	'2026-09-01 14:52:42',	'2026-09-01 14:52:42');

DROP TABLE IF EXISTS `role_permissions`;
CREATE TABLE `role_permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role_id` int(11) NOT NULL,
  `permission_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_role_permission` (`role_id`,`permission_id`),
  KEY `permission_id` (`permission_id`),
  CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES
(197,	3,	33,	'2026-09-01 14:52:42'),
(198,	3,	63,	'2026-09-01 14:52:42'),
(199,	3,	69,	'2026-09-01 14:52:42'),
(200,	3,	19,	'2026-09-01 14:52:42'),
(201,	3,	21,	'2026-09-01 14:52:42'),
(202,	3,	61,	'2026-09-01 14:52:42'),
(203,	3,	39,	'2026-09-01 14:52:42'),
(204,	3,	71,	'2026-09-01 14:52:42'),
(205,	3,	35,	'2026-09-01 14:52:42'),
(206,	3,	45,	'2026-09-01 14:52:42'),
(207,	3,	11,	'2026-09-01 14:52:42'),
(208,	3,	27,	'2026-09-01 14:52:42'),
(209,	3,	25,	'2026-09-01 14:52:42'),
(210,	3,	55,	'2026-09-01 14:52:42'),
(211,	3,	57,	'2026-09-01 14:52:42'),
(212,	3,	59,	'2026-09-01 14:52:42'),
(213,	3,	15,	'2026-09-01 14:52:42'),
(214,	3,	29,	'2026-09-01 14:52:42'),
(215,	3,	17,	'2026-09-01 14:52:42'),
(216,	3,	41,	'2026-09-01 14:52:42'),
(217,	3,	53,	'2026-09-01 14:52:42'),
(218,	3,	37,	'2026-09-01 14:52:42'),
(219,	3,	65,	'2026-09-01 14:52:42'),
(220,	3,	67,	'2026-09-01 14:52:42'),
(221,	3,	49,	'2026-09-01 14:52:42'),
(222,	3,	31,	'2026-09-01 14:52:42'),
(223,	3,	13,	'2026-09-01 14:52:42'),
(224,	3,	73,	'2026-09-01 14:52:42'),
(225,	3,	7,	'2026-09-01 14:52:42'),
(226,	3,	51,	'2026-09-01 14:52:42'),
(227,	3,	9,	'2026-09-01 14:52:42'),
(228,	3,	47,	'2026-09-01 14:52:42'),
(229,	3,	43,	'2026-09-01 14:52:42'),
(230,	3,	23,	'2026-09-01 14:52:42'),
(260,	4,	33,	'2026-09-01 14:52:42'),
(261,	4,	63,	'2026-09-01 14:52:42'),
(262,	4,	69,	'2026-09-01 14:52:42'),
(263,	4,	19,	'2026-09-01 14:52:42'),
(264,	4,	21,	'2026-09-01 14:52:42'),
(265,	4,	61,	'2026-09-01 14:52:42'),
(266,	4,	39,	'2026-09-01 14:52:42'),
(267,	4,	71,	'2026-09-01 14:52:42'),
(268,	4,	35,	'2026-09-01 14:52:42'),
(269,	4,	45,	'2026-09-01 14:52:42'),
(270,	4,	11,	'2026-09-01 14:52:42'),
(271,	4,	27,	'2026-09-01 14:52:42'),
(272,	4,	25,	'2026-09-01 14:52:42'),
(273,	4,	55,	'2026-09-01 14:52:42'),
(274,	4,	57,	'2026-09-01 14:52:42'),
(275,	4,	59,	'2026-09-01 14:52:42'),
(276,	4,	15,	'2026-09-01 14:52:42'),
(277,	4,	29,	'2026-09-01 14:52:42'),
(278,	4,	17,	'2026-09-01 14:52:42'),
(279,	4,	41,	'2026-09-01 14:52:42'),
(280,	4,	53,	'2026-09-01 14:52:42'),
(281,	4,	37,	'2026-09-01 14:52:42'),
(282,	4,	65,	'2026-09-01 14:52:42'),
(283,	4,	67,	'2026-09-01 14:52:42'),
(284,	4,	49,	'2026-09-01 14:52:42'),
(285,	4,	31,	'2026-09-01 14:52:42'),
(286,	4,	13,	'2026-09-01 14:52:42'),
(287,	4,	73,	'2026-09-01 14:52:42'),
(288,	4,	7,	'2026-09-01 14:52:42'),
(289,	4,	51,	'2026-09-01 14:52:42'),
(290,	4,	9,	'2026-09-01 14:52:42'),
(291,	4,	47,	'2026-09-01 14:52:42'),
(292,	4,	43,	'2026-09-01 14:52:42'),
(293,	4,	23,	'2026-09-01 14:52:42'),
(341,	1,	133,	'2026-09-01 15:02:32'),
(342,	1,	135,	'2026-09-01 15:02:32'),
(343,	1,	134,	'2026-09-01 15:02:32'),
(344,	1,	87,	'2026-09-01 15:02:32'),
(345,	1,	86,	'2026-09-01 15:02:32'),
(346,	1,	85,	'2026-09-01 15:02:32'),
(347,	1,	83,	'2026-09-01 15:02:32'),
(348,	1,	84,	'2026-09-01 15:02:32'),
(349,	1,	82,	'2026-09-01 15:02:32'),
(350,	1,	178,	'2026-09-01 15:02:32'),
(351,	1,	180,	'2026-09-01 15:02:32'),
(352,	1,	179,	'2026-09-01 15:02:32'),
(353,	1,	4,	'2026-09-01 15:02:32'),
(354,	1,	184,	'2026-09-01 15:02:32'),
(355,	1,	186,	'2026-09-01 15:02:32'),
(356,	1,	185,	'2026-09-01 15:02:32'),
(357,	1,	112,	'2026-09-01 15:02:32'),
(358,	1,	114,	'2026-09-01 15:02:32'),
(359,	1,	113,	'2026-09-01 15:02:32'),
(360,	1,	115,	'2026-09-01 15:02:32'),
(361,	1,	117,	'2026-09-01 15:02:32'),
(362,	1,	116,	'2026-09-01 15:02:32'),
(363,	1,	175,	'2026-09-01 15:02:32'),
(364,	1,	177,	'2026-09-01 15:02:32'),
(365,	1,	176,	'2026-09-01 15:02:32'),
(366,	1,	142,	'2026-09-01 15:02:32'),
(367,	1,	144,	'2026-09-01 15:02:32'),
(368,	1,	143,	'2026-09-01 15:02:32'),
(369,	1,	187,	'2026-09-01 15:02:32'),
(370,	1,	189,	'2026-09-01 15:02:32'),
(371,	1,	188,	'2026-09-01 15:02:32'),
(372,	1,	79,	'2026-09-01 15:02:32'),
(373,	1,	81,	'2026-09-01 15:02:32'),
(374,	1,	80,	'2026-09-01 15:02:32'),
(375,	1,	78,	'2026-09-01 15:02:32'),
(376,	1,	136,	'2026-09-01 15:02:32'),
(377,	1,	138,	'2026-09-01 15:02:32'),
(378,	1,	137,	'2026-09-01 15:02:32'),
(379,	1,	151,	'2026-09-01 15:02:32'),
(380,	1,	153,	'2026-09-01 15:02:32'),
(381,	1,	152,	'2026-09-01 15:02:32'),
(382,	1,	100,	'2026-09-01 15:02:32'),
(383,	1,	102,	'2026-09-01 15:02:32'),
(384,	1,	101,	'2026-09-01 15:02:32'),
(385,	1,	1,	'2026-09-01 15:02:32'),
(386,	1,	124,	'2026-09-01 15:02:32'),
(387,	1,	126,	'2026-09-01 15:02:32'),
(388,	1,	125,	'2026-09-01 15:02:32'),
(389,	1,	121,	'2026-09-01 15:02:32'),
(390,	1,	123,	'2026-09-01 15:02:32'),
(391,	1,	122,	'2026-09-01 15:02:32'),
(392,	1,	166,	'2026-09-01 15:02:32'),
(393,	1,	168,	'2026-09-01 15:02:32'),
(394,	1,	167,	'2026-09-01 15:02:32'),
(395,	1,	169,	'2026-09-01 15:02:32'),
(396,	1,	171,	'2026-09-01 15:02:32'),
(397,	1,	170,	'2026-09-01 15:02:32'),
(398,	1,	172,	'2026-09-01 15:02:32'),
(399,	1,	174,	'2026-09-01 15:02:32'),
(400,	1,	173,	'2026-09-01 15:02:32'),
(401,	1,	106,	'2026-09-01 15:02:32'),
(402,	1,	108,	'2026-09-01 15:02:32'),
(403,	1,	107,	'2026-09-01 15:02:32'),
(404,	1,	127,	'2026-09-01 15:02:32'),
(405,	1,	129,	'2026-09-01 15:02:32'),
(406,	1,	128,	'2026-09-01 15:02:32'),
(407,	1,	203,	'2026-09-01 15:02:32'),
(408,	1,	205,	'2026-09-01 15:02:32'),
(409,	1,	204,	'2026-09-01 15:02:32'),
(410,	1,	202,	'2026-09-01 15:02:32'),
(411,	1,	109,	'2026-09-01 15:02:32'),
(412,	1,	111,	'2026-09-01 15:02:32'),
(413,	1,	110,	'2026-09-01 15:02:32'),
(414,	1,	145,	'2026-09-01 15:02:32'),
(415,	1,	147,	'2026-09-01 15:02:32'),
(416,	1,	146,	'2026-09-01 15:02:32'),
(417,	1,	2,	'2026-09-01 15:02:32'),
(418,	1,	75,	'2026-09-01 15:02:32'),
(419,	1,	77,	'2026-09-01 15:02:32'),
(420,	1,	76,	'2026-09-01 15:02:32'),
(421,	1,	74,	'2026-09-01 15:02:32'),
(422,	1,	163,	'2026-09-01 15:02:32'),
(423,	1,	165,	'2026-09-01 15:02:32'),
(424,	1,	164,	'2026-09-01 15:02:32'),
(425,	1,	32,	'2026-09-01 15:02:32'),
(426,	1,	62,	'2026-09-01 15:02:32'),
(427,	1,	68,	'2026-09-01 15:02:32'),
(428,	1,	18,	'2026-09-01 15:02:32'),
(429,	1,	20,	'2026-09-01 15:02:32'),
(430,	1,	60,	'2026-09-01 15:02:32'),
(431,	1,	38,	'2026-09-01 15:02:32'),
(432,	1,	70,	'2026-09-01 15:02:32'),
(433,	1,	34,	'2026-09-01 15:02:32'),
(434,	1,	44,	'2026-09-01 15:02:32'),
(435,	1,	10,	'2026-09-01 15:02:32'),
(436,	1,	26,	'2026-09-01 15:02:32'),
(437,	1,	24,	'2026-09-01 15:02:32'),
(438,	1,	54,	'2026-09-01 15:02:32'),
(439,	1,	56,	'2026-09-01 15:02:32'),
(440,	1,	58,	'2026-09-01 15:02:32'),
(441,	1,	14,	'2026-09-01 15:02:32'),
(442,	1,	28,	'2026-09-01 15:02:32'),
(443,	1,	16,	'2026-09-01 15:02:32'),
(444,	1,	40,	'2026-09-01 15:02:32'),
(445,	1,	52,	'2026-09-01 15:02:32'),
(446,	1,	36,	'2026-09-01 15:02:32'),
(447,	1,	89,	'2026-09-01 15:02:32'),
(448,	1,	64,	'2026-09-01 15:02:32'),
(449,	1,	66,	'2026-09-01 15:02:32'),
(450,	1,	48,	'2026-09-01 15:02:32'),
(451,	1,	30,	'2026-09-01 15:02:32'),
(452,	1,	12,	'2026-09-01 15:02:32'),
(453,	1,	72,	'2026-09-01 15:02:32'),
(454,	1,	99,	'2026-09-01 15:02:32'),
(455,	1,	50,	'2026-09-01 15:02:32'),
(456,	1,	8,	'2026-09-01 15:02:32'),
(457,	1,	46,	'2026-09-01 15:02:32'),
(458,	1,	42,	'2026-09-01 15:02:32'),
(459,	1,	94,	'2026-09-01 15:02:32'),
(460,	1,	22,	'2026-09-01 15:02:32'),
(461,	1,	139,	'2026-09-01 15:02:32'),
(462,	1,	141,	'2026-09-01 15:02:32'),
(463,	1,	140,	'2026-09-01 15:02:32'),
(464,	1,	91,	'2026-09-01 15:02:32'),
(465,	1,	93,	'2026-09-01 15:02:32'),
(466,	1,	92,	'2026-09-01 15:02:32'),
(467,	1,	3,	'2026-09-01 15:02:32'),
(468,	1,	181,	'2026-09-01 15:02:32'),
(469,	1,	183,	'2026-09-01 15:02:32'),
(470,	1,	182,	'2026-09-01 15:02:32'),
(471,	1,	157,	'2026-09-01 15:02:32'),
(472,	1,	159,	'2026-09-01 15:02:32'),
(473,	1,	158,	'2026-09-01 15:02:32'),
(474,	1,	6,	'2026-09-01 15:02:32'),
(475,	1,	130,	'2026-09-01 15:02:32'),
(476,	1,	132,	'2026-09-01 15:02:32'),
(477,	1,	131,	'2026-09-01 15:02:32'),
(478,	1,	103,	'2026-09-01 15:02:32'),
(479,	1,	105,	'2026-09-01 15:02:32'),
(480,	1,	104,	'2026-09-01 15:02:32'),
(481,	1,	191,	'2026-09-01 15:02:32'),
(482,	1,	193,	'2026-09-01 15:02:32'),
(483,	1,	192,	'2026-09-01 15:02:32'),
(484,	1,	190,	'2026-09-01 15:02:32'),
(485,	1,	160,	'2026-09-01 15:02:32'),
(486,	1,	162,	'2026-09-01 15:02:32'),
(487,	1,	161,	'2026-09-01 15:02:32'),
(488,	1,	199,	'2026-09-01 15:02:32'),
(489,	1,	201,	'2026-09-01 15:02:32'),
(490,	1,	200,	'2026-09-01 15:02:32'),
(491,	1,	198,	'2026-09-01 15:02:32'),
(492,	1,	154,	'2026-09-01 15:02:32'),
(493,	1,	156,	'2026-09-01 15:02:32'),
(494,	1,	155,	'2026-09-01 15:02:32'),
(495,	1,	5,	'2026-09-01 15:02:32'),
(496,	1,	148,	'2026-09-01 15:02:32'),
(497,	1,	150,	'2026-09-01 15:02:32'),
(498,	1,	149,	'2026-09-01 15:02:32'),
(499,	1,	195,	'2026-09-01 15:02:32'),
(500,	1,	197,	'2026-09-01 15:02:32'),
(501,	1,	196,	'2026-09-01 15:02:32'),
(502,	1,	194,	'2026-09-01 15:02:32'),
(503,	1,	96,	'2026-09-01 15:02:32'),
(504,	1,	98,	'2026-09-01 15:02:32'),
(505,	1,	97,	'2026-09-01 15:02:32'),
(506,	1,	33,	'2026-09-01 15:02:32'),
(507,	1,	63,	'2026-09-01 15:02:32'),
(508,	1,	69,	'2026-09-01 15:02:32'),
(509,	1,	19,	'2026-09-01 15:02:32'),
(510,	1,	21,	'2026-09-01 15:02:32'),
(511,	1,	61,	'2026-09-01 15:02:32'),
(512,	1,	39,	'2026-09-01 15:02:32'),
(513,	1,	71,	'2026-09-01 15:02:32'),
(514,	1,	35,	'2026-09-01 15:02:32'),
(515,	1,	45,	'2026-09-01 15:02:32'),
(516,	1,	88,	'2026-09-01 15:02:32'),
(517,	1,	11,	'2026-09-01 15:02:32'),
(518,	1,	27,	'2026-09-01 15:02:32'),
(519,	1,	25,	'2026-09-01 15:02:32'),
(520,	1,	55,	'2026-09-01 15:02:32'),
(521,	1,	57,	'2026-09-01 15:02:32'),
(522,	1,	59,	'2026-09-01 15:02:32'),
(523,	1,	15,	'2026-09-01 15:02:32'),
(524,	1,	29,	'2026-09-01 15:02:32'),
(525,	1,	17,	'2026-09-01 15:02:32'),
(526,	1,	41,	'2026-09-01 15:02:32'),
(527,	1,	53,	'2026-09-01 15:02:32'),
(528,	1,	37,	'2026-09-01 15:02:32'),
(529,	1,	90,	'2026-09-01 15:02:32'),
(530,	1,	65,	'2026-09-01 15:02:32'),
(531,	1,	67,	'2026-09-01 15:02:32'),
(532,	1,	49,	'2026-09-01 15:02:32'),
(533,	1,	31,	'2026-09-01 15:02:32'),
(534,	1,	13,	'2026-09-01 15:02:32'),
(535,	1,	73,	'2026-09-01 15:02:32'),
(536,	1,	7,	'2026-09-01 15:02:32'),
(537,	1,	51,	'2026-09-01 15:02:32'),
(538,	1,	9,	'2026-09-01 15:02:32'),
(539,	1,	47,	'2026-09-01 15:02:32'),
(540,	1,	43,	'2026-09-01 15:02:32'),
(541,	1,	95,	'2026-09-01 15:02:32'),
(542,	1,	23,	'2026-09-01 15:02:32'),
(543,	1,	118,	'2026-09-01 15:02:32'),
(544,	1,	120,	'2026-09-01 15:02:32'),
(545,	1,	119,	'2026-09-01 15:02:32'),
(596,	2,	87,	'2026-09-01 15:02:32'),
(597,	2,	83,	'2026-09-01 15:02:32'),
(598,	2,	82,	'2026-09-01 15:02:32'),
(599,	2,	33,	'2026-09-01 15:02:32'),
(600,	2,	63,	'2026-09-01 15:02:32'),
(601,	2,	69,	'2026-09-01 15:02:32'),
(602,	2,	19,	'2026-09-01 15:02:32'),
(603,	2,	21,	'2026-09-01 15:02:32'),
(604,	2,	61,	'2026-09-01 15:02:32'),
(605,	2,	39,	'2026-09-01 15:02:32'),
(606,	2,	71,	'2026-09-01 15:02:32'),
(607,	2,	35,	'2026-09-01 15:02:32'),
(608,	2,	45,	'2026-09-01 15:02:32'),
(609,	2,	88,	'2026-09-01 15:02:32'),
(610,	2,	11,	'2026-09-01 15:02:32'),
(611,	2,	27,	'2026-09-01 15:02:32'),
(612,	2,	25,	'2026-09-01 15:02:32'),
(613,	2,	55,	'2026-09-01 15:02:32'),
(614,	2,	57,	'2026-09-01 15:02:32'),
(615,	2,	59,	'2026-09-01 15:02:32'),
(616,	2,	15,	'2026-09-01 15:02:32'),
(617,	2,	29,	'2026-09-01 15:02:32'),
(618,	2,	17,	'2026-09-01 15:02:32'),
(619,	2,	41,	'2026-09-01 15:02:32'),
(620,	2,	53,	'2026-09-01 15:02:32'),
(621,	2,	37,	'2026-09-01 15:02:32'),
(622,	2,	90,	'2026-09-01 15:02:32'),
(623,	2,	65,	'2026-09-01 15:02:32'),
(624,	2,	67,	'2026-09-01 15:02:32'),
(625,	2,	49,	'2026-09-01 15:02:32'),
(626,	2,	31,	'2026-09-01 15:02:32'),
(627,	2,	13,	'2026-09-01 15:02:32'),
(628,	2,	73,	'2026-09-01 15:02:32'),
(629,	2,	7,	'2026-09-01 15:02:32'),
(630,	2,	51,	'2026-09-01 15:02:32'),
(631,	2,	9,	'2026-09-01 15:02:32'),
(632,	2,	47,	'2026-09-01 15:02:32'),
(633,	2,	43,	'2026-09-01 15:02:32'),
(634,	2,	95,	'2026-09-01 15:02:32'),
(635,	2,	23,	'2026-09-01 15:02:32'),
(636,	1,	207,	'2026-09-02 10:58:57'),
(637,	1,	206,	'2026-09-02 10:58:57'),
(639,	2,	207,	'2026-09-02 10:58:57'),
(640,	2,	206,	'2026-09-02 10:58:57'),
(643,	2,	133,	'2026-09-02 12:45:51'),
(645,	2,	135,	'2026-09-02 12:45:51'),
(647,	2,	134,	'2026-09-02 12:45:51'),
(648,	1,	208,	'2026-09-02 12:45:51'),
(649,	2,	208,	'2026-09-02 12:45:51'),
(653,	2,	178,	'2026-09-02 12:45:51'),
(655,	2,	180,	'2026-09-02 12:45:51'),
(657,	2,	179,	'2026-09-02 12:45:51'),
(659,	2,	4,	'2026-09-02 12:45:51'),
(661,	2,	184,	'2026-09-02 12:45:51'),
(663,	2,	186,	'2026-09-02 12:45:51'),
(665,	2,	185,	'2026-09-02 12:45:51'),
(666,	1,	209,	'2026-09-02 12:45:51'),
(667,	2,	209,	'2026-09-02 12:45:51'),
(669,	2,	112,	'2026-09-02 12:45:51'),
(671,	2,	114,	'2026-09-02 12:45:51'),
(673,	2,	113,	'2026-09-02 12:45:51'),
(674,	1,	210,	'2026-09-02 12:45:51'),
(675,	2,	210,	'2026-09-02 12:45:51'),
(679,	2,	115,	'2026-09-02 12:45:51'),
(681,	2,	117,	'2026-09-02 12:45:51'),
(683,	2,	116,	'2026-09-02 12:45:51'),
(684,	1,	211,	'2026-09-02 12:45:51'),
(685,	2,	211,	'2026-09-02 12:45:51'),
(687,	2,	175,	'2026-09-02 12:45:51'),
(689,	2,	177,	'2026-09-02 12:45:51'),
(691,	2,	176,	'2026-09-02 12:45:51'),
(692,	1,	212,	'2026-09-02 12:45:51'),
(693,	2,	212,	'2026-09-02 12:45:51'),
(695,	2,	187,	'2026-09-02 12:45:51'),
(697,	2,	189,	'2026-09-02 12:45:51'),
(699,	2,	188,	'2026-09-02 12:45:51'),
(700,	1,	213,	'2026-09-02 12:45:51'),
(701,	2,	213,	'2026-09-02 12:45:51'),
(703,	2,	136,	'2026-09-02 12:45:51'),
(705,	2,	138,	'2026-09-02 12:45:51'),
(707,	2,	137,	'2026-09-02 12:45:51'),
(708,	1,	214,	'2026-09-02 12:45:51'),
(709,	2,	214,	'2026-09-02 12:45:51'),
(711,	2,	151,	'2026-09-02 12:45:51'),
(713,	2,	153,	'2026-09-02 12:45:51'),
(715,	2,	152,	'2026-09-02 12:45:51'),
(716,	1,	215,	'2026-09-02 12:45:51'),
(717,	2,	215,	'2026-09-02 12:45:51'),
(719,	2,	100,	'2026-09-02 12:45:51'),
(721,	2,	102,	'2026-09-02 12:45:51'),
(723,	2,	101,	'2026-09-02 12:45:51'),
(725,	2,	1,	'2026-09-02 12:45:51'),
(727,	2,	124,	'2026-09-02 12:45:51'),
(729,	2,	126,	'2026-09-02 12:45:51'),
(731,	2,	125,	'2026-09-02 12:45:51'),
(732,	1,	216,	'2026-09-02 12:45:51'),
(733,	2,	216,	'2026-09-02 12:45:51'),
(735,	2,	121,	'2026-09-02 12:45:51'),
(737,	2,	123,	'2026-09-02 12:45:51'),
(739,	2,	122,	'2026-09-02 12:45:51'),
(740,	1,	217,	'2026-09-02 12:45:51'),
(741,	2,	217,	'2026-09-02 12:45:51'),
(743,	2,	166,	'2026-09-02 12:45:51'),
(745,	2,	168,	'2026-09-02 12:45:51'),
(747,	2,	167,	'2026-09-02 12:45:51'),
(748,	1,	218,	'2026-09-02 12:45:51'),
(749,	2,	218,	'2026-09-02 12:45:51'),
(751,	2,	169,	'2026-09-02 12:45:51'),
(753,	2,	171,	'2026-09-02 12:45:51'),
(755,	2,	170,	'2026-09-02 12:45:51'),
(756,	1,	219,	'2026-09-02 12:45:51'),
(757,	2,	219,	'2026-09-02 12:45:51'),
(759,	2,	172,	'2026-09-02 12:45:51'),
(761,	2,	174,	'2026-09-02 12:45:51'),
(763,	2,	173,	'2026-09-02 12:45:51'),
(764,	1,	220,	'2026-09-02 12:45:51'),
(765,	2,	220,	'2026-09-02 12:45:51'),
(767,	2,	106,	'2026-09-02 12:45:51'),
(769,	2,	108,	'2026-09-02 12:45:51'),
(771,	2,	107,	'2026-09-02 12:45:51'),
(772,	1,	221,	'2026-09-02 12:45:51'),
(773,	2,	221,	'2026-09-02 12:45:51'),
(775,	2,	127,	'2026-09-02 12:45:51'),
(777,	2,	129,	'2026-09-02 12:45:51'),
(779,	2,	128,	'2026-09-02 12:45:51'),
(780,	1,	222,	'2026-09-02 12:45:51'),
(781,	2,	222,	'2026-09-02 12:45:51'),
(783,	2,	203,	'2026-09-02 12:45:51'),
(785,	2,	205,	'2026-09-02 12:45:51'),
(787,	2,	204,	'2026-09-02 12:45:51'),
(789,	2,	202,	'2026-09-02 12:45:51'),
(791,	2,	109,	'2026-09-02 12:45:51'),
(793,	2,	111,	'2026-09-02 12:45:51'),
(795,	2,	110,	'2026-09-02 12:45:51'),
(796,	1,	223,	'2026-09-02 12:45:51'),
(797,	2,	223,	'2026-09-02 12:45:51'),
(798,	1,	224,	'2026-09-02 12:45:51'),
(799,	2,	224,	'2026-09-02 12:45:51'),
(801,	2,	145,	'2026-09-02 12:45:51'),
(803,	2,	147,	'2026-09-02 12:45:51'),
(805,	2,	146,	'2026-09-02 12:45:51'),
(807,	2,	2,	'2026-09-02 12:45:51'),
(809,	2,	75,	'2026-09-02 12:45:51'),
(811,	2,	77,	'2026-09-02 12:45:51'),
(813,	2,	76,	'2026-09-02 12:45:51'),
(815,	2,	74,	'2026-09-02 12:45:51'),
(816,	1,	225,	'2026-09-02 12:45:51'),
(817,	2,	225,	'2026-09-02 12:45:51'),
(819,	2,	163,	'2026-09-02 12:45:51'),
(820,	1,	226,	'2026-09-02 12:45:51'),
(821,	2,	226,	'2026-09-02 12:45:51'),
(822,	1,	227,	'2026-09-02 12:45:51'),
(823,	2,	227,	'2026-09-02 12:45:51'),
(825,	2,	139,	'2026-09-02 12:45:51'),
(827,	2,	141,	'2026-09-02 12:45:51'),
(829,	2,	140,	'2026-09-02 12:45:51'),
(830,	1,	228,	'2026-09-02 12:45:51'),
(831,	2,	228,	'2026-09-02 12:45:51'),
(832,	1,	229,	'2026-09-02 12:45:51'),
(833,	2,	229,	'2026-09-02 12:45:51'),
(835,	2,	91,	'2026-09-02 12:45:51'),
(837,	2,	93,	'2026-09-02 12:45:51'),
(839,	2,	92,	'2026-09-02 12:45:51'),
(840,	1,	230,	'2026-09-02 12:45:51'),
(841,	2,	230,	'2026-09-02 12:45:51'),
(842,	1,	231,	'2026-09-02 12:45:51'),
(843,	2,	231,	'2026-09-02 12:45:51'),
(844,	1,	232,	'2026-09-02 12:45:51'),
(845,	2,	232,	'2026-09-02 12:45:51'),
(846,	1,	233,	'2026-09-02 12:45:51'),
(847,	2,	233,	'2026-09-02 12:45:51'),
(849,	2,	3,	'2026-09-02 12:45:51'),
(850,	1,	234,	'2026-09-02 12:45:51'),
(851,	2,	234,	'2026-09-02 12:45:51'),
(853,	2,	183,	'2026-09-02 12:45:51'),
(855,	2,	182,	'2026-09-02 12:45:51'),
(856,	1,	235,	'2026-09-02 12:45:51'),
(857,	2,	235,	'2026-09-02 12:45:51'),
(858,	1,	236,	'2026-09-02 12:45:51'),
(859,	2,	236,	'2026-09-02 12:45:51'),
(861,	2,	157,	'2026-09-02 12:45:51'),
(863,	2,	159,	'2026-09-02 12:45:51'),
(865,	2,	158,	'2026-09-02 12:45:51'),
(867,	2,	6,	'2026-09-02 12:45:51'),
(869,	2,	103,	'2026-09-02 12:45:51'),
(871,	2,	105,	'2026-09-02 12:45:51'),
(873,	2,	104,	'2026-09-02 12:45:51'),
(874,	1,	237,	'2026-09-02 12:45:51'),
(875,	2,	237,	'2026-09-02 12:45:51'),
(876,	1,	238,	'2026-09-02 12:45:51'),
(877,	2,	238,	'2026-09-02 12:45:51'),
(878,	1,	239,	'2026-09-02 12:45:51'),
(879,	2,	239,	'2026-09-02 12:45:51'),
(881,	2,	191,	'2026-09-02 12:45:51'),
(883,	2,	193,	'2026-09-02 12:45:51'),
(885,	2,	192,	'2026-09-02 12:45:51'),
(887,	2,	190,	'2026-09-02 12:45:51'),
(888,	1,	240,	'2026-09-02 12:45:51'),
(889,	2,	240,	'2026-09-02 12:45:51'),
(890,	1,	241,	'2026-09-02 12:45:51'),
(891,	2,	241,	'2026-09-02 12:45:51'),
(892,	1,	242,	'2026-09-02 12:45:51'),
(893,	2,	242,	'2026-09-02 12:45:51'),
(897,	2,	198,	'2026-09-02 12:45:51'),
(899,	2,	154,	'2026-09-02 12:45:51'),
(901,	2,	156,	'2026-09-02 12:45:51'),
(903,	2,	155,	'2026-09-02 12:45:51'),
(905,	2,	5,	'2026-09-02 12:45:51'),
(907,	2,	148,	'2026-09-02 12:45:51'),
(909,	2,	150,	'2026-09-02 12:45:51'),
(911,	2,	149,	'2026-09-02 12:45:51'),
(912,	1,	243,	'2026-09-02 12:45:51'),
(913,	2,	243,	'2026-09-02 12:45:51'),
(915,	2,	195,	'2026-09-02 12:45:51'),
(917,	2,	197,	'2026-09-02 12:45:51'),
(919,	2,	196,	'2026-09-02 12:45:51'),
(921,	2,	194,	'2026-09-02 12:45:51'),
(923,	2,	118,	'2026-09-02 12:45:51'),
(925,	2,	120,	'2026-09-02 12:45:51'),
(927,	2,	119,	'2026-09-02 12:45:51'),
(928,	1,	244,	'2026-09-02 12:45:51'),
(929,	2,	244,	'2026-09-02 12:45:51'),
(931,	2,	86,	'2026-09-02 12:45:51'),
(932,	2,	85,	'2026-09-02 12:45:51'),
(933,	2,	84,	'2026-09-02 12:45:51'),
(934,	2,	142,	'2026-09-02 12:45:51'),
(935,	2,	144,	'2026-09-02 12:45:51'),
(936,	2,	143,	'2026-09-02 12:45:51'),
(937,	2,	79,	'2026-09-02 12:45:51'),
(938,	2,	81,	'2026-09-02 12:45:51'),
(939,	2,	80,	'2026-09-02 12:45:51'),
(940,	2,	78,	'2026-09-02 12:45:51'),
(941,	2,	165,	'2026-09-02 12:45:51'),
(942,	2,	164,	'2026-09-02 12:45:51'),
(943,	2,	32,	'2026-09-02 12:45:51'),
(944,	2,	62,	'2026-09-02 12:45:51'),
(945,	2,	68,	'2026-09-02 12:45:51'),
(946,	2,	18,	'2026-09-02 12:45:51'),
(947,	2,	20,	'2026-09-02 12:45:51'),
(948,	2,	60,	'2026-09-02 12:45:51'),
(949,	2,	38,	'2026-09-02 12:45:51'),
(950,	2,	70,	'2026-09-02 12:45:51'),
(951,	2,	34,	'2026-09-02 12:45:51'),
(952,	2,	44,	'2026-09-02 12:45:51'),
(953,	2,	10,	'2026-09-02 12:45:51'),
(954,	2,	26,	'2026-09-02 12:45:51'),
(955,	2,	24,	'2026-09-02 12:45:51'),
(956,	2,	54,	'2026-09-02 12:45:51'),
(957,	2,	56,	'2026-09-02 12:45:51'),
(958,	2,	58,	'2026-09-02 12:45:51'),
(959,	2,	14,	'2026-09-02 12:45:51'),
(960,	2,	28,	'2026-09-02 12:45:51'),
(961,	2,	16,	'2026-09-02 12:45:51'),
(962,	2,	40,	'2026-09-02 12:45:51'),
(963,	2,	52,	'2026-09-02 12:45:51'),
(964,	2,	36,	'2026-09-02 12:45:51'),
(965,	2,	89,	'2026-09-02 12:45:51'),
(966,	2,	64,	'2026-09-02 12:45:51'),
(967,	2,	66,	'2026-09-02 12:45:51'),
(968,	2,	48,	'2026-09-02 12:45:51'),
(969,	2,	30,	'2026-09-02 12:45:51'),
(970,	2,	12,	'2026-09-02 12:45:51'),
(971,	2,	72,	'2026-09-02 12:45:51'),
(972,	2,	99,	'2026-09-02 12:45:51'),
(973,	2,	50,	'2026-09-02 12:45:51'),
(974,	2,	8,	'2026-09-02 12:45:51'),
(975,	2,	46,	'2026-09-02 12:45:51'),
(976,	2,	42,	'2026-09-02 12:45:51'),
(977,	2,	94,	'2026-09-02 12:45:51'),
(978,	2,	22,	'2026-09-02 12:45:51'),
(979,	2,	181,	'2026-09-02 12:45:51'),
(980,	2,	130,	'2026-09-02 12:45:51'),
(981,	2,	132,	'2026-09-02 12:45:51'),
(982,	2,	131,	'2026-09-02 12:45:51'),
(983,	2,	160,	'2026-09-02 12:45:51'),
(984,	2,	162,	'2026-09-02 12:45:51'),
(985,	2,	161,	'2026-09-02 12:45:51'),
(986,	2,	199,	'2026-09-02 12:45:51'),
(987,	2,	201,	'2026-09-02 12:45:51'),
(988,	2,	200,	'2026-09-02 12:45:51'),
(989,	2,	96,	'2026-09-02 12:45:51'),
(990,	2,	98,	'2026-09-02 12:45:51'),
(991,	2,	97,	'2026-09-02 12:45:51'),
(992,	3,	1,	'2026-09-10 14:09:26'),
(995,	3,	88,	'2026-09-12 07:24:36'),
(996,	3,	90,	'2026-09-12 07:24:36'),
(997,	3,	95,	'2026-09-12 07:24:36'),
(1002,	4,	88,	'2026-09-12 07:24:36'),
(1003,	4,	90,	'2026-09-12 07:24:36'),
(1004,	4,	95,	'2026-09-12 07:24:36');

DROP TABLE IF EXISTS `savings_accounts`;
CREATE TABLE `savings_accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `account_number` varchar(20) NOT NULL,
  `member_id` int(11) NOT NULL,
  `current_balance` decimal(15,2) DEFAULT 0.00,
  `status` enum('active','dormant','closed') DEFAULT 'active',
  `last_activity_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `account_name` varchar(100) DEFAULT NULL,
  `opening_balance` decimal(15,2) DEFAULT 0.00,
  `opened_date` date DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_account_number` (`account_number`),
  KEY `member_id` (`member_id`),
  KEY `idx_savings_accounts_created_by` (`created_by`),
  CONSTRAINT `savings_accounts_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `savings_accounts` (`id`, `account_number`, `member_id`, `current_balance`, `status`, `last_activity_date`, `created_at`, `updated_at`, `account_name`, `opening_balance`, `opened_date`, `created_by`) VALUES
(1,	'SAV-2026-000012',	12,	0.00,	'active',	NULL,	'2026-09-12 07:36:43',	'2026-09-12 07:36:43',	'Niringiyimaana Emmanuel',	0.00,	'2026-09-12',	1);

DROP TABLE IF EXISTS `savings_groups`;
CREATE TABLE `savings_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `group_name` varchar(100) NOT NULL,
  `group_description` text DEFAULT NULL,
  `group_balance` decimal(15,2) DEFAULT 0.00,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_group_name` (`group_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `savings_group_members`;
CREATE TABLE `savings_group_members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `group_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `contribution_amount` decimal(15,2) DEFAULT 0.00,
  `join_date` date NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_group_member` (`group_id`,`member_id`),
  KEY `member_id` (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `savings_transactions`;
CREATE TABLE `savings_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `account_id` int(11) NOT NULL,
  `transaction_ref` varchar(30) NOT NULL,
  `transaction_type` enum('deposit','withdrawal','interest','penalty','transfer') NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `balance_before` decimal(15,2) DEFAULT 0.00,
  `balance_after` decimal(15,2) DEFAULT 0.00,
  `transaction_date` date NOT NULL,
  `description` text DEFAULT NULL,
  `reference_number` varchar(50) DEFAULT NULL,
  `status` enum('pending','completed','reversed') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_transaction_ref` (`transaction_ref`),
  KEY `account_id` (`account_id`),
  CONSTRAINT `savings_transactions_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `savings_accounts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `service_types`;
CREATE TABLE `service_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `service_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `base_rate` decimal(15,2) DEFAULT 0.00,
  `rate_type` enum('fixed','per_hour','per_day','per_project') DEFAULT 'fixed',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `category` varchar(50) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `default_price` decimal(12,2) DEFAULT 0.00,
  `unit` varchar(20) DEFAULT NULL,
  `base_price` decimal(15,2) DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_service_name` (`service_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `service_types` (`id`, `service_name`, `description`, `base_rate`, `rate_type`, `is_active`, `created_at`, `updated_at`, `category`, `name`, `default_price`, `unit`, `base_price`) VALUES
(1,	'General Labor',	'General labor services',	5000.00,	'fixed',	1,	'2026-09-01 13:51:22',	'2026-09-10 13:34:10',	NULL,	NULL,	0.00,	'day',	5000.00),
(2,	'Skilled Work',	'Skilled craftsmanship',	8000.00,	'fixed',	1,	'2026-09-01 13:51:22',	'2026-09-10 13:34:10',	NULL,	NULL,	0.00,	'day',	8000.00),
(9,	'Consulting',	'Professional consultation',	10000.00,	'fixed',	1,	'2026-09-10 14:09:26',	'2026-09-10 14:09:26',	NULL,	NULL,	0.00,	'hour',	10000.00);

DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_group` varchar(50) DEFAULT 'general',
  `is_public` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `is_public`, `created_at`, `updated_at`) VALUES
(1,	'app_name',	'KMES - Kampala MSME Support',	'general',	1,	'2026-09-10 14:09:26',	'2026-09-10 14:09:26'),
(2,	'app_email',	'info@kyedi.local',	'general',	0,	'2026-09-10 14:09:26',	'2026-09-10 14:09:26'),
(3,	'currency',	'UGX',	'finance',	1,	'2026-09-10 14:09:26',	'2026-09-10 14:09:26');

DROP TABLE IF EXISTS `skills`;
CREATE TABLE `skills` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `skill_name` varchar(100) NOT NULL,
  `skill_category` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `category` varchar(50) DEFAULT NULL,
  `skill_type` varchar(50) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_skill_name` (`skill_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `skills` (`id`, `skill_name`, `skill_category`, `description`, `is_active`, `created_at`, `category`, `skill_type`, `category_id`) VALUES
(1,	'Tailoring',	'technical',	'Sewing and garment making',	1,	'2026-09-01 13:51:22',	NULL,	'technical',	NULL),
(2,	'Farming',	'technical',	'Crop and livestock farming',	1,	'2026-09-01 13:51:22',	NULL,	'technical',	NULL),
(3,	'Carpentry',	'technical',	'Woodworking and construction',	1,	'2026-09-01 13:51:22',	NULL,	'technical',	NULL),
(4,	'Bookkeeping',	'business',	'Financial record keeping',	1,	'2026-09-10 14:09:26',	NULL,	'business',	NULL),
(6,	'Web Design',	'technical',	'Web Design',	1,	'2026-09-17 14:54:37',	NULL,	'technical',	NULL);

DROP TABLE IF EXISTS `skill_categories`;
CREATE TABLE `skill_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_category_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `suppliers`;
CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `supplier_name` varchar(100) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `alternate_phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `district` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `name` varchar(200) GENERATED ALWAYS AS (`supplier_name`) VIRTUAL,
  `supplier_number` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_supplier_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `suppliers` (`id`, `supplier_name`, `contact_person`, `phone`, `alternate_phone`, `email`, `address`, `district`, `notes`, `status`, `created_at`, `updated_at`, `supplier_number`) VALUES
(1,	'Stationery Supplies Ltd',	'James Onyango',	'+256700000001',	NULL,	'info@stationery.co.ug',	'Kampala',	NULL,	NULL,	'active',	'2026-09-10 14:09:26',	'2026-09-10 14:09:26',	NULL);

DROP TABLE IF EXISTS `teams`;
CREATE TABLE `teams` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `team_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `team_type_id` int(11) DEFAULT NULL,
  `leader_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `team_leader_id` int(11) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'active',
  `team_type` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `team_type_id` (`team_type_id`),
  KEY `leader_id` (`leader_id`),
  CONSTRAINT `teams_ibfk_1` FOREIGN KEY (`team_type_id`) REFERENCES `team_types` (`id`) ON DELETE SET NULL,
  CONSTRAINT `teams_ibfk_2` FOREIGN KEY (`leader_id`) REFERENCES `members` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `team_members`;
CREATE TABLE `team_members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `team_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `role` varchar(50) DEFAULT 'member',
  `join_date` date NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_team_member` (`team_id`,`member_id`),
  KEY `member_id` (`member_id`),
  CONSTRAINT `team_members_ibfk_1` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `team_members_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `team_types`;
CREATE TABLE `team_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type_name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `type_key` varchar(50) DEFAULT NULL,
  `icon` varchar(50) DEFAULT 'fa-users',
  `color` varchar(20) DEFAULT 'blue',
  `sort_order` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_type_name` (`type_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `training_courses`;
CREATE TABLE `training_courses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_code` varchar(20) NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `duration_hours` int(11) DEFAULT 0,
  `instructor` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_course_code` (`course_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `training_programs`;
CREATE TABLE `training_programs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `program_code` varchar(20) NOT NULL,
  `program_type` enum('training','apprenticeship','workshop','seminar','course','other') NOT NULL DEFAULT 'training',
  `title` varchar(200) DEFAULT NULL,
  `program_name` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `objectives` text DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `duration_hours` decimal(8,2) DEFAULT 0.00,
  `location` varchar(200) DEFAULT NULL,
  `venue` varchar(200) DEFAULT NULL,
  `district` varchar(50) DEFAULT NULL,
  `status` enum('planning','planned','active','completed','cancelled') NOT NULL DEFAULT 'planning',
  `priority` enum('low','medium','high') DEFAULT 'medium',
  `budget` decimal(12,2) DEFAULT 0.00,
  `actual_cost` decimal(12,2) DEFAULT 0.00,
  `target_participants` int(11) DEFAULT 0,
  `actual_participants` int(11) DEFAULT 0,
  `organizer` varchar(100) DEFAULT NULL,
  `facilitator` varchar(100) DEFAULT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `contact_email` varchar(100) DEFAULT NULL,
  `certification` tinyint(1) DEFAULT 0,
  `certificate_issued` tinyint(1) DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_program_code` (`program_code`),
  KEY `program_type` (`program_type`),
  KEY `start_date` (`start_date`),
  KEY `status` (`status`),
  KEY `created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `training_programs` (`id`, `program_code`, `program_type`, `title`, `program_name`, `description`, `objectives`, `start_date`, `end_date`, `duration_hours`, `location`, `venue`, `district`, `status`, `priority`, `budget`, `actual_cost`, `target_participants`, `actual_participants`, `organizer`, `facilitator`, `contact_person`, `contact_phone`, `contact_email`, `certification`, `certificate_issued`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
(5,	'TRN-2026-00001',	'training',	'How To Use Zoom',	'How To Use Zoom',	'How To Use Zoom',	'How To Use Zoom',	'2026-09-18',	'2026-09-18',	5.00,	'Kitebiika',	'Office Premises',	'Kyankwanzi',	'active',	'medium',	50000.00,	40000.00,	30,	1,	'Loic Emma',	'Niringiyimaana Emmanuel',	'Niringiyimaana Emmanuel',	'0703497337',	'emmanuelniringiyimaana@gmail.com',	1,	1,	'Yes',	1,	'2026-09-17 07:56:05',	'2026-09-17 11:19:43');

DROP TABLE IF EXISTS `training_registrations`;
CREATE TABLE `training_registrations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `registration_ref` varchar(20) NOT NULL,
  `member_id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `program_id` int(11) DEFAULT NULL,
  `registration_date` date NOT NULL,
  `status` enum('registered','attended','completed','dropped','no_show') DEFAULT 'registered',
  `attendance_status` enum('present','absent','late','excused') DEFAULT NULL,
  `score` decimal(5,2) DEFAULT NULL,
  `certificate_issued` tinyint(1) DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `session_id` int(11) DEFAULT NULL,
  `completion_date` date DEFAULT NULL,
  `certificate_number` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_registration_ref` (`registration_ref`),
  KEY `member_id` (`member_id`),
  KEY `course_id` (`course_id`),
  KEY `program_id` (`program_id`),
  CONSTRAINT `training_registrations_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `training_registrations_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `training_courses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `training_registrations_ibfk_3` FOREIGN KEY (`program_id`) REFERENCES `training_programs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `training_sessions`;
CREATE TABLE `training_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_code` varchar(20) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `program_id` int(11) DEFAULT NULL,
  `session_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `status` enum('scheduled','completed','cancelled') DEFAULT 'scheduled',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `title` varchar(200) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_session_code` (`session_code`),
  KEY `course_id` (`course_id`),
  KEY `program_id` (`program_id`),
  CONSTRAINT `training_sessions_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `training_courses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `training_sessions_ibfk_2` FOREIGN KEY (`program_id`) REFERENCES `training_programs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `transactions`;
CREATE TABLE `transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transaction_code` varchar(20) NOT NULL,
  `transaction_type` enum('income','expense','transfer','donation','grant','loan','repayment','savings','other') NOT NULL DEFAULT 'other',
  `category` varchar(100) DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `currency` varchar(3) DEFAULT 'UGX',
  `description` text DEFAULT NULL,
  `transaction_date` date NOT NULL,
  `payment_method` enum('cash','bank_transfer','mobile_money','cheque','card','other') DEFAULT 'cash',
  `reference_number` varchar(100) DEFAULT NULL,
  `contact_id` int(11) DEFAULT NULL,
  `project_id` int(11) DEFAULT NULL,
  `meeting_id` int(11) DEFAULT NULL,
  `receipt_number` varchar(50) DEFAULT NULL,
  `receipt_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','completed','cancelled','refunded') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_transaction_code` (`transaction_code`),
  KEY `transaction_type` (`transaction_type`),
  KEY `transaction_date` (`transaction_date`),
  KEY `contact_id` (`contact_id`),
  KEY `project_id` (`project_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transactions_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `transaction_categories`;
CREATE TABLE `transaction_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_code` varchar(20) NOT NULL,
  `category_name` varchar(50) NOT NULL,
  `category_type` enum('income','expense') NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_category_code` (`category_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `transaction_categories` (`id`, `category_code`, `category_name`, `category_type`, `description`, `is_active`, `created_at`) VALUES
(1,	'donation',	'Donation',	'income',	'Donations and contributions',	1,	'2026-09-01 13:51:22'),
(2,	'grant',	'Grant',	'income',	'Grant funding',	1,	'2026-09-01 13:51:22'),
(3,	'membership',	'Membership Fee',	'income',	'Membership fees',	1,	'2026-09-01 13:51:22'),
(4,	'sales',	'Sales',	'income',	'Product or service sales',	1,	'2026-09-01 13:51:22'),
(5,	'other_income',	'Other Income',	'income',	'Other income sources',	1,	'2026-09-01 13:51:22'),
(6,	'salary',	'Salary',	'expense',	'Staff salaries and wages',	1,	'2026-09-01 13:51:22'),
(7,	'rent',	'Rent',	'expense',	'Rent and utilities',	1,	'2026-09-01 13:51:22'),
(8,	'supplies',	'Supplies',	'expense',	'Office and operational supplies',	1,	'2026-09-01 13:51:22'),
(9,	'transport',	'Transport',	'expense',	'Transport and travel',	1,	'2026-09-01 13:51:22'),
(10,	'other_expense',	'Other Expense',	'expense',	'Other expenses',	1,	'2026-09-01 13:51:22');

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `role` enum('admin','manager','staff','member') DEFAULT 'staff',
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `member_id` int(11) DEFAULT NULL,
  `login_attempts` int(11) DEFAULT 0,
  `is_locked` tinyint(1) DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `last_login_attempt` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_username` (`username`),
  UNIQUE KEY `idx_email` (`email`),
  KEY `member_id` (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `phone`, `avatar`, `role`, `status`, `member_id`, `login_attempts`, `is_locked`, `locked_until`, `last_login_attempt`, `last_login`, `created_at`, `updated_at`) VALUES
(1,	'admin',	'admin@kyedi.org',	'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',	'Super',	'Administrator',	'0706131928',	'uploads/avatars/1787831020_b1058cfe3e86fc9e.png',	'admin',	'active',	1,	0,	0,	NULL,	'2026-09-24 16:34:25',	'2026-10-15 16:05:04',	'2026-08-24 07:51:17',	'2026-10-15 13:05:04'),
(2,	'emma',	'emmaloic@gmail.com',	'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',	'Emma',	'Loic',	'0768495839',	'',	'member',	'active',	2,	0,	0,	NULL,	'2026-08-27 15:56:12',	'2026-08-27 15:56:12',	'2026-08-27 12:51:41',	'2026-08-27 15:56:12'),
(3,	'member1',	'member1@kyedi.local',	'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',	'Sarah',	'Namono',	NULL,	NULL,	'member',	'active',	NULL,	0,	0,	NULL,	NULL,	NULL,	'2026-09-10 14:09:26',	'2026-09-10 14:09:26');

DROP TABLE IF EXISTS `user_roles`;
CREATE TABLE `user_roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `role_id` (`role_id`),
  CONSTRAINT `user_roles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_roles_ibfk_2` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `user_roles` (`id`, `user_id`, `role_id`, `created_at`) VALUES
(2,	2,	16,	'2026-08-27 12:51:41'),
(5,	1,	1,	'2026-09-01 15:02:32'),
(6,	1,	2,	'2026-09-01 15:02:32'),
(7,	1,	1,	'2026-09-12 07:24:36');

DROP TABLE IF EXISTS `user_sessions`;
CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `session_token` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `user_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `volunteers`;
CREATE TABLE `volunteers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `volunteer_number` varchar(20) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `district` varchar(50) DEFAULT NULL,
  `sub_county` varchar(50) DEFAULT NULL,
  `parish` varchar(50) DEFAULT NULL,
  `village` varchar(50) DEFAULT NULL,
  `education_level` enum('none','primary','secondary','tertiary','vocational','other') DEFAULT NULL,
  `occupation` varchar(100) DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `availability` enum('weekdays','weekends','evenings','flexible') DEFAULT 'flexible',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('active','inactive','former') DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_volunteer_number` (`volunteer_number`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `volunteers_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 2026-10-15 14:51:41 UTC
