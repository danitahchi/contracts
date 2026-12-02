-- =============================================
-- Contract Management System - Database Schema
-- Database: contracts_db
-- Generated from Access DB: contract_web_2027.accdb
-- =============================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;

-- =============================================
-- Lookup / Code Tables
-- =============================================

-- code_auxiliere: Auxiliary codes
CREATE TABLE IF NOT EXISTS `code_auxiliere` (
  `code` INT NOT NULL AUTO_INCREMENT,
  `abrev` VARCHAR(255) DEFAULT NULL,
  `descr` VARCHAR(50) DEFAULT NULL,
  `sys_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `sys_user` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- code_contracttype: Contract types
CREATE TABLE IF NOT EXISTS `code_contracttype` (
  `code` INT NOT NULL AUTO_INCREMENT,
  `abrev` VARCHAR(255) DEFAULT NULL,
  `descr` VARCHAR(50) DEFAULT NULL,
  `psgens` VARCHAR(255) DEFAULT NULL,
  `sys_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `sys_user` VARCHAR(255) DEFAULT NULL,
  `code_auxiliaire` INT DEFAULT NULL,
  PRIMARY KEY (`code`),
  KEY `idx_code_auxiliaire` (`code_auxiliaire`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- code_details: Detail type codes
CREATE TABLE IF NOT EXISTS `code_details` (
  `code` INT NOT NULL AUTO_INCREMENT,
  `abrev` VARCHAR(255) DEFAULT NULL,
  `descr` VARCHAR(50) DEFAULT NULL,
  `sys_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `sys_user` VARCHAR(255) DEFAULT NULL,
  `cde_datatype` VARCHAR(255) DEFAULT NULL,
  `cde_defaultvalue` VARCHAR(255) DEFAULT NULL,
  `cde_valueslist` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- code_fonction: Function/role codes
CREATE TABLE IF NOT EXISTS `code_fonction` (
  `code` INT NOT NULL AUTO_INCREMENT,
  `abrev` VARCHAR(255) DEFAULT NULL,
  `descr` VARCHAR(50) DEFAULT NULL,
  `sys_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `sys_user` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- code_institution: Institution codes
CREATE TABLE IF NOT EXISTS `code_institution` (
  `code` INT NOT NULL AUTO_INCREMENT,
  `abrev` VARCHAR(10) DEFAULT NULL,
  `descr` VARCHAR(90) DEFAULT NULL,
  `sys_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- Main Data Tables
-- =============================================

-- tb_person: Persons
CREATE TABLE IF NOT EXISTS `tb_person` (
  `per_id` INT NOT NULL AUTO_INCREMENT,
  `sys_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `sys_user` VARCHAR(255) DEFAULT NULL,
  `per_codemp` SMALLINT DEFAULT NULL,
  `per_ldap` INT DEFAULT NULL,
  `per_firstname` VARCHAR(40) DEFAULT NULL,
  `per_pathername` VARCHAR(50) DEFAULT NULL,
  `per_lastname` VARCHAR(40) DEFAULT NULL,
  `per_dob` DATE DEFAULT NULL,
  `per_code_nation` INT DEFAULT NULL,
  `sys_modif` DATETIME DEFAULT NULL,
  PRIMARY KEY (`per_id`),
  KEY `idx_per_lastname` (`per_lastname`),
  KEY `idx_per_firstname` (`per_firstname`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tb_contract_person: Contracts (linked to persons)
CREATE TABLE IF NOT EXISTS `tb_contract_person` (
  `pco_id` INT NOT NULL AUTO_INCREMENT,
  `sys_user` VARCHAR(255) DEFAULT NULL,
  `sys_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `pco_per_id` INT DEFAULT NULL,
  `pco_psgens` VARCHAR(255) DEFAULT NULL,
  `pco_pco_id` INT DEFAULT NULL,
  `pco_code_institution` INT DEFAULT NULL,
  `pco_code_contracttype` INT DEFAULT NULL,
  `pco_from` DATE DEFAULT NULL,
  `pco_to` DATE DEFAULT NULL,
  `pco_termination_date` DATE DEFAULT NULL,
  `pco_code_fonction` INT DEFAULT NULL,
  `pco_horaire` DOUBLE DEFAULT NULL,
  `pco_observations` TEXT DEFAULT NULL,
  `pco_printed` TINYINT(1) DEFAULT 0,
  `pco_printed_date` DATETIME DEFAULT NULL,
  `pco_canceled` TINYINT(1) DEFAULT 0,
  `pco_canceled_date` DATETIME DEFAULT NULL,
  `sys_modif` DATETIME DEFAULT NULL,
  PRIMARY KEY (`pco_id`),
  KEY `idx_pco_per_id` (`pco_per_id`),
  KEY `idx_pco_pco_id` (`pco_pco_id`),
  KEY `idx_pco_code_institution` (`pco_code_institution`),
  KEY `idx_pco_code_contracttype` (`pco_code_contracttype`),
  KEY `idx_pco_code_fonction` (`pco_code_fonction`),
  KEY `idx_pco_from` (`pco_from`),
  KEY `idx_pco_to` (`pco_to`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tb_contract_details: Contract additional details
CREATE TABLE IF NOT EXISTS `tb_contract_details` (
  `cde_id` INT NOT NULL AUTO_INCREMENT,
  `sys_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `sys_user` VARCHAR(255) DEFAULT NULL,
  `cde_pco_id` INT DEFAULT NULL,
  `cde_code_details` INT DEFAULT NULL,
  `cde_value` VARCHAR(255) DEFAULT NULL,
  `sys_modif` DATETIME DEFAULT NULL,
  PRIMARY KEY (`cde_id`),
  KEY `idx_cde_pco_id` (`cde_pco_id`),
  KEY `idx_cde_code_details` (`cde_code_details`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tb_contrat_workflow: Contract workflow records
CREATE TABLE IF NOT EXISTS `tb_contrat_workflow` (
  `cwo_id` INT NOT NULL AUTO_INCREMENT,
  `cwo_pco_id` INT DEFAULT NULL,
  `cwo_code_institution` INT DEFAULT NULL,
  `cwo_sent_date` DATE DEFAULT NULL,
  `cwo_due_date` DATE DEFAULT NULL,
  `cwo_returned_date` DATE DEFAULT NULL,
  `cwo_note` VARCHAR(50) DEFAULT NULL,
  `sys_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `sys_user` VARCHAR(255) DEFAULT NULL,
  `sys_modif` DATETIME DEFAULT NULL,
  PRIMARY KEY (`cwo_id`),
  KEY `idx_cwo_pco_id` (`cwo_pco_id`),
  KEY `idx_cwo_code_institution` (`cwo_code_institution`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tb_attachments: Universal file attachments (polymorphic)
CREATE TABLE IF NOT EXISTS `tb_attachments` (
  `att_id` INT NOT NULL AUTO_INCREMENT,
  `sys_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `sys_user` VARCHAR(255) DEFAULT NULL,
  `att_tablename` VARCHAR(255) DEFAULT NULL,
  `att_tablekey` INT DEFAULT NULL,
  `att_filepath` VARCHAR(255) DEFAULT NULL,
  `att_filetype` VARCHAR(255) DEFAULT NULL,
  `att_descr` VARCHAR(255) DEFAULT NULL,
  `att_date` VARCHAR(255) DEFAULT NULL,
  `att_note` VARCHAR(255) DEFAULT NULL,
  `sys_modif` DATETIME DEFAULT NULL,
  PRIMARY KEY (`att_id`),
  KEY `idx_att_tablename_key` (`att_tablename`, `att_tablekey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tb_tmp_print: Temporary print batch table
CREATE TABLE IF NOT EXISTS `tb_tmp_print` (
  `tpr_id` INT NOT NULL AUTO_INCREMENT,
  `tpr_code` INT DEFAULT NULL,
  `tpr_pco_id` INT DEFAULT NULL,
  `tpr_art` VARCHAR(50) DEFAULT NULL,
  `tpr_rattachement` INT DEFAULT NULL,
  `tpr_word_template` VARCHAR(255) DEFAULT NULL,
  `sys_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`tpr_id`),
  KEY `idx_tpr_pco_id` (`tpr_pco_id`),
  KEY `idx_tpr_code` (`tpr_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- Additional table for batch management
-- (not in original Access DB, needed per requirements)
-- =============================================

CREATE TABLE IF NOT EXISTS `tb_batches` (
  `bat_id` INT NOT NULL AUTO_INCREMENT,
  `bat_name` VARCHAR(255) NOT NULL,
  `bat_descr` TEXT DEFAULT NULL,
  `bat_date` DATE DEFAULT NULL,
  `sys_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `sys_user` VARCHAR(255) DEFAULT NULL,
  `sys_modif` DATETIME DEFAULT NULL,
  PRIMARY KEY (`bat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tb_batch_contracts` (
  `bco_id` INT NOT NULL AUTO_INCREMENT,
  `bco_bat_id` INT NOT NULL,
  `bco_pco_id` INT NOT NULL,
  `sys_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`bco_id`),
  UNIQUE KEY `idx_batch_contract` (`bco_bat_id`, `bco_pco_id`),
  KEY `idx_bco_pco_id` (`bco_pco_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;
