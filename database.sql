-- ===============================================
-- Domains
-- ===============================================
DROP TABLE IF EXISTS `bps_domains`;

CREATE TABLE
	`bps_domains` (
		`id` INT (11) NOT NULL AUTO_INCREMENT,
		`domain_id` VARCHAR(4) NOT NULL,
		`domain_name` VARCHAR(50),
		`domain_url` VARCHAR(150),
		`created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		`updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY (`id`),
		INDEX `idx_domain_id` (`domain_id`)
	) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

-- ===============================================
-- Subject Categories
-- ===============================================
DROP TABLE IF EXISTS `bps_subject_categories`;

CREATE TABLE
	`bps_subject_categories` (
		`id` INT (11) NOT NULL AUTO_INCREMENT,
		`domain_id` VARCHAR(4) NOT NULL,
		`subcat_id` INT NOT NULL,
		`title` TEXT,
		`created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		`updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY (`id`),
		INDEX `idx_domain_id` (`domain_id`),
		INDEX `idx_subcat_id` (`subcat_id`),
		INDEX `idx_title` (`title` (255))
	) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

-- ===============================================
-- Subjects
-- ===============================================
DROP TABLE IF EXISTS `bps_subjects`;

CREATE TABLE
	`bps_subjects` (
		`id` INT (11) NOT NULL AUTO_INCREMENT,
		`domain_id` VARCHAR(4) NOT NULL,
		`subcat_id` INT,
		`sub_id` INT NOT NULL,
		`title` TEXT,
		`ntable` INT,
		`created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		`updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY (`id`),
		INDEX `idx_domain_id` (`domain_id`),
		INDEX `idx_sub_id` (`sub_id`),
		INDEX `idx_subcat_id` (`subcat_id`),
		INDEX `idx_title` (`title` (255))
	) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

-- ===============================================
-- Periods (th)
-- ===============================================
DROP TABLE IF EXISTS `bps_periods`;

CREATE TABLE
	`bps_periods` (
		`id` INT (11) NOT NULL AUTO_INCREMENT,
		`domain_id` VARCHAR(4) NOT NULL,
		`var_id` INT,
		`th_id` INT NOT NULL,
		`th` VARCHAR(50),
		`created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		`updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY (`id`),
		INDEX `idx_domain_id` (`domain_id`),
		INDEX `idx_th_id` (`th_id`),
		INDEX `idx_var_id` (`var_id`),
		INDEX `idx_th` (`th`)
	) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

-- ===============================================
-- Units
-- ===============================================
DROP TABLE IF EXISTS `bps_units`;

CREATE TABLE
	`bps_units` (
		`id` INT (11) NOT NULL AUTO_INCREMENT,
		`domain_id` VARCHAR(4) NOT NULL,
		`unit_id` INT NOT NULL,
		`unit` VARCHAR(255),
		`created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		`updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY (`id`),
		INDEX `idx_domain_id` (`domain_id`),
		INDEX `idx_unit_id` (`unit_id`),
		INDEX `idx_unit` (`unit`)
	) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

-- ===============================================
-- Variables
-- ===============================================
DROP TABLE IF EXISTS `bps_variables`;

CREATE TABLE
	`bps_variables` (
		`id` INT (11) NOT NULL AUTO_INCREMENT,
		`domain_id` VARCHAR(4) NOT NULL,
		`var_id` INT NOT NULL,
		`title` TEXT,
		`sub_id` INT,
		`def` LONGTEXT,
		`notes` LONGTEXT,
		`vertical` INT,
		`unit` VARCHAR(255),
		`graph_id` INT,
		`graph_name` VARCHAR(255),
		`created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		`updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY (`id`),
		INDEX `idx_domain_id` (`domain_id`),
		INDEX `idx_var_id` (`var_id`),
		INDEX `idx_sub_id` (`sub_id`),
		INDEX `idx_vertical` (`vertical`),
		INDEX `idx_title` (`title` (255))
	) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

-- ===============================================
-- Vertical Variables (vervar)
-- ===============================================
DROP TABLE IF EXISTS `bps_vertical_variables`;

CREATE TABLE
	`bps_vertical_variables` (
		`id` INT (11) NOT NULL AUTO_INCREMENT,
		`domain_id` VARCHAR(4) NOT NULL,
		`var_id` BIGINT NOT NULL,
		`vervar_id` BIGINT NOT NULL,
		`vervar` TEXT,
		`item_ver_id` INT,
		`group_ver_id` INT,
		`name_group_ver_id` VARCHAR(255),
		`created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		`updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY (`id`),
		INDEX `idx_domain_id` (`domain_id`),
		INDEX `idx_var_id` (`var_id`),
		INDEX `idx_vervar_id` (`vervar_id`),
		INDEX `idx_item_ver_id` (`item_ver_id`),
		INDEX `idx_group_ver_id` (`group_ver_id`),
		INDEX `idx_vervar` (`vervar` (255))
	) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

-- ===============================================
-- Derived Periods (turth)
-- ===============================================
DROP TABLE IF EXISTS `bps_derived_periods`;

CREATE TABLE
	`bps_derived_periods` (
		`id` INT (11) NOT NULL AUTO_INCREMENT,
		`domain_id` VARCHAR(4) NOT NULL,
		`var_id` INT NOT NULL,
		`turth_id` INT NOT NULL,
		`turth` TEXT,
		`group_turth_id` INT,
		`name_group_turth` TEXT,
		`created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		`updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY (`id`),
		INDEX `idx_domain_id` (`domain_id`),
		INDEX `idx_var_id` (`var_id`),
		INDEX `idx_turth_id` (`turth_id`),
		INDEX `idx_group_turth_id` (`group_turth_id`),
		INDEX `idx_turth` (`turth` (255))
	) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

-- ===============================================
-- Derived Variables (turvar)
-- ===============================================
DROP TABLE IF EXISTS `bps_derived_variables`;

CREATE TABLE
	`bps_derived_variables` (
		`id` INT (11) NOT NULL AUTO_INCREMENT,
		`domain_id` VARCHAR(4) NOT NULL,
		`var_id` BIGINT NOT NULL,
		`turvar_id` BIGINT,
		`turvar` TEXT,
		`group_turvar_id` INT,
		`name_group_turvar` TEXT,
		`created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		`updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY (`id`),
		INDEX `idx_domain_id` (`domain_id`),
		INDEX `idx_var_id` (`var_id`),
		INDEX `idx_turvar_id` (`turvar_id`),
		INDEX `idx_group_turvar_id` (`group_turvar_id`),
		INDEX `idx_turvar` (`turvar` (255))
	) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

ALTER TABLE bps_variables ADD INDEX idx_domain_order (domain_id, var_id);
ALTER TABLE bps_subjects ADD INDEX idx_subid_domain (sub_id, domain_id);
ALTER TABLE bps_variables ADD INDEX idx_coverage (domain_id, var_id, sub_id, vertical, unit);
