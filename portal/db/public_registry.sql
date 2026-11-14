-- KYEDI Public Accountability & Governance Registry
-- Table for public/program-dashboard.php (documents tab)
-- and admin/website.php (registry manager).

CREATE TABLE IF NOT EXISTS `public_registry_documents` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `registry_code` varchar(60) NOT NULL,
  `category` enum('constitution','audit','resolutions','forms','handbooks') NOT NULL DEFAULT 'constitution',
  `title` varchar(255) NOT NULL,
  `summary` text NOT NULL,
  `provisions` text NOT NULL,
  `file_format` varchar(10) NOT NULL DEFAULT 'PDF',
  `file_size_label` varchar(20) NOT NULL DEFAULT '',
  `page_count` int unsigned NOT NULL DEFAULT 0,
  `page_label` varchar(40) NOT NULL DEFAULT '',
  `publish_label` varchar(60) NOT NULL DEFAULT '',
  `signatory` varchar(160) NOT NULL DEFAULT '',
  `file_url` varchar(500) NOT NULL DEFAULT '',
  `extract_text` mediumtext NOT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_registry_code` (`registry_code`),
  KEY `idx_registry_pub` (`is_published`, `category`, `sort_order`, `id`),
  FULLTEXT KEY `ft_registry_search` (`title`, `registry_code`, `signatory`, `summary`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
