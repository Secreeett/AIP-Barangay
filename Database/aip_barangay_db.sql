-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 06, 2025 at 08:41 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `aip_barangay_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `all_barangay`
--

CREATE TABLE `all_barangay` (
  `id` int(11) NOT NULL,
  `barangay_name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `all_barangay`
--

INSERT INTO `all_barangay` (`id`, `barangay_name`, `created_at`, `updated_at`) VALUES
(1, 'BAGONG POOK', '2025-11-04 15:39:02', '2025-11-04 15:39:02'),
(2, 'BALIBAGO', '2025-11-04 15:39:02', '2025-11-04 15:39:02'),
(3, 'BINUBUSAN', '2025-11-04 15:39:02', '2025-11-04 15:39:02'),
(4, 'BUNGAHAN', '2025-11-04 15:39:02', '2025-11-04 15:39:02'),
(5, 'CUMBA', '2025-11-04 15:39:02', '2025-11-04 15:39:02'),
(6, 'HUMAYINGAN', '2025-11-04 15:39:02', '2025-11-04 15:39:02'),
(7, 'KAPITO', '2025-11-04 15:39:02', '2025-11-04 15:39:02'),
(8, 'LUMANIAG', '2025-11-04 15:39:02', '2025-11-04 15:39:02'),
(9, 'LUYAHAN', '2025-11-04 15:39:02', '2025-11-04 15:39:02'),
(10, 'MALARUHATAN', '2025-11-04 15:39:02', '2025-11-04 15:39:02'),
(11, 'MATABUNGKAY', '2025-11-04 15:39:02', '2025-11-04 15:39:02'),
(12, 'POBLACION 1', '2025-11-04 15:39:02', '2025-11-04 15:39:02'),
(13, 'POBLACION 2', '2025-11-04 15:39:02', '2025-11-04 15:39:02'),
(14, 'POBLACION 3', '2025-11-04 15:39:02', '2025-11-04 15:39:02'),
(15, 'POBLACION 4', '2025-11-04 15:39:02', '2025-11-04 15:39:02'),
(16, 'POBLACION 5', '2025-11-04 15:39:02', '2025-11-04 15:39:02'),
(17, 'PRENZA', '2025-11-04 15:39:02', '2025-11-04 15:39:02'),
(18, 'PUTINGKAHOY', '2025-11-04 15:39:02', '2025-11-04 15:39:02'),
(19, 'SAN DIEGO', '2025-11-04 15:39:02', '2025-11-04 15:39:02');

-- --------------------------------------------------------

--
-- Table structure for table `all_projects`
--

CREATE TABLE `all_projects` (
  `id` int(11) NOT NULL,
  `aip_reference_code` varchar(100) DEFAULT NULL,
  `subsector` varchar(3) NOT NULL DEFAULT '000',
  `sector_category` varchar(100) DEFAULT NULL,
  `ppa_description` text DEFAULT NULL,
  `implementing_office` varchar(255) DEFAULT NULL,
  `barangay_id` int(11) NOT NULL,
  `start_date` date DEFAULT NULL,
  `completion_date` date DEFAULT NULL,
  `expected_output` text DEFAULT NULL,
  `funding_source` varchar(255) DEFAULT NULL,
  `personal_services` decimal(15,2) DEFAULT 0.00,
  `mooe` decimal(15,2) DEFAULT 0.00,
  `capital_outlay` decimal(15,2) DEFAULT 0.00,
  `financial_expences` decimal(15,2) DEFAULT 0.00,
  `total` decimal(15,2) DEFAULT 0.00,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `all_projects`
--

INSERT INTO `all_projects` (`id`, `aip_reference_code`, `sector_category`, `ppa_description`, `implementing_office`, `barangay_id`, `start_date`, `completion_date`, `expected_output`, `funding_source`, `personal_services`, `mooe`, `capital_outlay`, `financial_expences`, `total`, `created_by`, `created_at`, `updated_at`) VALUES
(1, '1000', '1000 - General Public Services Sector', 'GENERAL PUBLIC SERVICES SECTOR', '', 10, NULL, NULL, '', '', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(2, '1000-001', '1000 - General Public Services Sector', 'GENERAL ADMINISTRATION PROGRAM', '', 10, NULL, NULL, '', '', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(3, '1000-001-001', '1000 - General Public Services Sector', 'Executive Services:', '', 10, NULL, NULL, '', '', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(4, '1000-001-001-001', '1000 - General Public Services Sector', 'GENERAL MANAGEMENT SERVICES AND OPERATION', 'Office of the Barangay Chairman', 10, NULL, NULL, 'General management services and operation provided. Includes Provision for personal services expenses, maintainance and operation expenses such as travelling , training, general services, utility expenses, purchase of office supplies, ICT equipment, furnitures and fixtures Fuel and Gasoline expenses and other operational expenses that may be incurred in the administation of public services.', 'GENERAL FUND / 5% GAD FUND / 5%BDRRMF / 1% BCPC', 0.00, 0.00, 5000000.00, 0.00, 5000000.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(5, '1000-001-001-002', '1000 - General Public Services Sector', 'BARANGAY REGISTRY OF INHABITANTS', 'Office of the Barangay Chairman', 10, NULL, NULL, 'All barangay inhabitants registered.', 'GF', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(6, '1000-001-001-003', '1000 - General Public Services Sector', 'BARANGAY SECTORAL DEVELOPMENT PROGRAM', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Barangay sectoral development program implemented', 'GF', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(7, '1000-001-001-004', '1000 - General Public Services Sector', 'BARANGGAY DEVELOPMENT PLANNING', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Barangay development planning implemented', 'GF', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(8, '1000-001-001-005', '1000 - General Public Services Sector', 'Improvement and Rehabilitation of Barangay Facilities', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Barangay Facilities improved & rehabilitated', 'GF', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(9, '1000-001-002', '1000 - General Public Services Sector', 'Auditing Services:', '', 10, NULL, NULL, '', '', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(10, '1000-001-002-001', '1000 - General Public Services Sector', 'ACCOUNTING SERVICES', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Accounting services provided', 'GF', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(11, '1000-001-003', '1000 - General Public Services Sector', 'Sanguniang Kabataan and Youth Service:', '', 10, NULL, NULL, '', '', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(12, '1000-001-003-001', '1000 - General Public Services Sector', 'Sanguniang Kabataan Program', 'Office of Sangg Kabataan', 10, NULL, NULL, 'SK Program implemented', '10% OF Barangay Fund', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(13, '1000-001-003-002', '1000 - General Public Services Sector', 'Youth Development Program', 'Office of Sangg Kabataan', 10, NULL, NULL, 'Youth Development Program implemented', '10% OF Barangay Fund', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(14, '1000-001-004', '1000 - General Public Services Sector', 'Legislative Services:', '', 10, NULL, NULL, '', '', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(15, '1000-001-004-001', '1000 - General Public Services Sector', 'Legislative Operations and Management', 'Sangguniang Barangay', 10, NULL, NULL, 'Legislative Operations & Management Program implemented', 'GF', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(16, '1000-001-004-002', '1000 - General Public Services Sector', 'Continuing Legislative Education Program', 'Sangguniang Barangay', 10, NULL, NULL, 'Continuing Legislative Program implemented', 'GENERAL FUND / 5% GAD FUND / 5%BDRRMF / 1% BCPC / BADAC FUND', 0.00, 0.00, 100000.00, 0.00, 100000.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(17, '1000-001-005', '1000 - General Public Services Sector', 'Peace and Order Services:', '', 10, NULL, NULL, '', '', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(18, '1000-001-005-001', '1000 - General Public Services Sector', 'Peace and Order Management and Operation', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Peace and order Management and operation Implemented', 'GENERAL FUND / 5% GAD FUND / 5%BDRRMF / 1% BCPC / BADAC FUND', 0.00, 0.00, 100000.00, 0.00, 100000.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(19, '1000-001-005-002', '1000 - General Public Services Sector', 'Baranggay Information Network Program', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Barangay Information Network Program Implemented', 'GF', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(20, '1000-001-005-003', '1000 - General Public Services Sector', 'Anti Drug Abuse Program', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Anti Drug Abuse Program Implemented', 'GENERAL FUND  / 1% BCPC / BADAC FUND', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(21, '1000-001-005-004', '1000 - General Public Services Sector', 'Fire Safety Program', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Fire Safety Program Implemented', 'GENERAL FUND / 5%BDRRMF', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(22, '1000-001-005-005', '1000 - General Public Services Sector', 'Rescue and Relief Program', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Rescue and Relief Program Implemented', 'GF', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(23, '1000-001-005-006', '1000 - General Public Services Sector', 'Paralegal and Lupon Tagapamayapa Management and Operation Services', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Paralegal and Lupon Tagapamayapa Management and Operation Services Implemented', 'GF', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(24, '1000-001-005-007', '1000 - General Public Services Sector', 'Disaster Quick Response Program', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Disaster Quick Response Program implemented', 'General Fund/5%DF/BDRRM Fund', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(25, '3000', '3000 - Social Services Sector', 'SOCIAL SERVICES SECTOR:', '', 10, NULL, NULL, '', '', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(26, '3000-002', '3000 - Social Services Sector', 'BASIC SERVICES AND FACILITIES PROGRAM', '', 10, NULL, NULL, '', '', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(27, '3000-002-001', '3000 - Social Services Sector', 'Education Services:', '', 10, NULL, NULL, '', '', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(28, '3000-002-001-001', '3000 - Social Services Sector', 'Education Operation, Management and Services', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Education Operation, Management and Services Implemeted', 'GENERAL FUND  / 1% BCPC / BADAC FUND / 5% GAD', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(29, '3000-002-001-002', '3000 - Social Services Sector', 'Computer Literacy Program', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Computer Literacy Program implemented', 'GENERAL FUND  / 1% BCPC / BADAC FUND / 5% GAD', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(30, '3000-002-001-003', '3000 - Social Services Sector', 'Alternative Learning System Program', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Alternative Learning System Program provided', 'GENERAL FUND  / 1% BCPC / BADAC FUND / 5% GAD', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(31, '3000-002-001-004', '3000 - Social Services Sector', 'Early Childhood and Development Program', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Early Childhood & Development Program implemented', 'GENERAL FUND  / 1% BCPC / BADAC FUND / 5% GAD', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(32, '3000-002-002', '3000 - Social Services Sector', 'Employment Services:', '', 10, NULL, NULL, '', '', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(33, '3000-002-002-001', '3000 - Social Services Sector', 'Public Employment Operation Program', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Public Employment Operation Program implemented', 'GF', 0.00, 0.00, 1000000.00, 0.00, 1000000.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(34, '3000-002-002-002', '3000 - Social Services Sector', 'Linkages With National Agency for Employment', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Linkages With National Agency for Employment implemented', 'GENERAL FUND/ NGA/LGSF/LGU', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(35, '3000-002-002-003', '3000 - Social Services Sector', 'Tupad Identification and Referral Program', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Tupad Identification and Referral Program provided', 'GENERAL FUND/ NGA/LGSF/LGU', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(36, '3000-002-002-004', '3000 - Social Services Sector', 'Community Development for Employment Oppurtunities', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Community Development for Employment Oppurtunities provided', 'GENERAL FUND/ NGA/LGSF/LGU', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(37, '3000-002-003', '3000 - Social Services Sector', 'Health Services:', '', 10, NULL, NULL, '', '', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(38, '3000-002-003-001', '3000 - Social Services Sector', 'Operation and Management of Barangay Health Center', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Operation and Management of Barangay Health Center provided', 'GENERAL FUND/ NGA/LGSF/LGU', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(39, '3000-002-003-002', '3000 - Social Services Sector', 'Barangay Sanitation Program', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Baranggay Sanitation Program implemented', 'GENERAL FUND', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(40, '3000-002-003-003', '3000 - Social Services Sector', 'Blood Donation Program', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Blood Donation Program implemented', 'GENERAL FUND', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(41, '3000-002-003-004', '3000 - Social Services Sector', 'Supplementary Feeding Program', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Supplementary Feeding Program implemented', 'GENERAL FUND / 5% GAD FUND', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(42, '3000-002-003-005', '3000 - Social Services Sector', 'Other Health Services Program', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Other Health Services Program implemented', 'GENERAL FUND / 5% GAD FUND', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(43, '3000-002-003-006', '3000 - Social Services Sector', 'Health Emergency Operation and Services', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Health Emergency Operation and Services provided', 'GENERAL FUND / 5%BDRRMF / 5% GAD FUND', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(44, '3000-002-004', '3000 - Social Services Sector', 'Social Welfare Services:', '', 10, NULL, NULL, '', '', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(45, '3000-002-004-001', '3000 - Social Services Sector', 'Social Welfare Operation and Services', 'Office of the Barangay Chairman', 10, NULL, NULL, '=B62&\" provided\"', 'GENERAL FUND/ NGA/LGSF/LGU', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(46, '3000-002-004-002', '3000 - Social Services Sector', 'Womens Program', 'Office of the Barangay Chairman', 10, NULL, NULL, '=B63&\" implemented\"', 'GENERAL FUND / 5% GAD FUND', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(47, '3000-002-004-003', '3000 - Social Services Sector', 'Senior Citizens Program', 'Office of the Barangay Chairman', 10, NULL, NULL, '=B64&\" implemented\"', 'GENERAL FUND / 5% GAD FUND / 1% SENIOR CITIZEN FUND', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(48, '3000-002-004-004', '3000 - Social Services Sector', 'Child Protection Program', 'Office of the Barangay Chairman', 10, NULL, NULL, '=B65&\" implemented\"', 'GENERAL FUND  / 1% BCPC / BADAC FUND / 5% GAD', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(49, '3000-002-004-005', '3000 - Social Services Sector', 'Operation of Day Care Centers', 'Office of the Barangay Chairman', 10, NULL, NULL, '=B66&\" operated\"', 'GENERAL FUND  / 1% BCPC / 5% GAD', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(50, '3000-002-004-006', '3000 - Social Services Sector', 'Socio Cultural Activities Program', 'Office of the Barangay Chairman', 10, NULL, NULL, '=B67&\" implemented\"', 'GENERAL FUND/ NGA/LGSF/LGU', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(51, '3000-002-004-007', '3000 - Social Services Sector', 'Sustainable Livelihood Program', 'Office of the Barangay Chairman', 10, NULL, NULL, '=B68&\" provided\"', 'GENERAL FUND / BADAC FUND / 5% GAD', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(52, '3000-002-004-008', '3000 - Social Services Sector', 'PWUD\'s Program', 'Office of the Barangay Chairman', 10, NULL, NULL, '=B69&\" provided\"', 'GENERAL FUND / BADAC FUND / 5% GAD', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(53, '8000', '8000 - Economic Services Sector', 'ECONOMIC SERVICES SECTOR', '', 10, NULL, NULL, '', '', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(54, '8000-002', '8000 - Economic Services Sector', 'BASIC SERVICES AND FACILITIES PROGRAM', '', 10, NULL, NULL, '', '', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(55, '8000-002-001', '8000 - Economic Services Sector', 'Infrastructure Services:', '', 10, NULL, NULL, '', '', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(56, '8000-002-001-001', '8000 - Economic Services Sector', 'Construction of Farm to Market Road', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Farm to Market Road Constructed', '20% DV FUND/NGA/LGSF/LGU', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(57, '8000-002-001-002', '8000 - Economic Services Sector', 'Installation of Solar/Street Lights', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Installed Solar/Street Lights', '20% DV FUND/NGA/LGSF/LGU', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(58, '8000-002-001-003', '8000 - Economic Services Sector', 'Renovation of Multi-purpose hall', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Renovated Multi-Purpose Hall', '20% DV FUND/NGA/LGSF/LGU', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(59, '8000-002-001-004', '8000 - Economic Services Sector', 'Construction Rehabilitation of Daycare Center', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Constructed/Rehabilitated  Multi Purpose Hall', '20% DV FUND/NGA/LGSF/LGU', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(60, '8000-002-001-005', '8000 - Economic Services Sector', 'Improvement of Covered Court and Evacuation Center', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Improved  Covered Court and Evacuation Center', '20% DV FUND/NGA/LGSF/LGU', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(61, '8000-002-001-006', '8000 - Economic Services Sector', 'Renovation of Health Center', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Renovated Health Center', '20% DV FUND/NGA/LGSF/LGU', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(62, '8000-002-001-007', '8000 - Economic Services Sector', 'Installation of CCTV', 'Office of the Barangay Chairman', 10, NULL, NULL, 'CCTV Installed', '20% DV FUND/NGA/LGSF/LGU', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(63, '8000-002-002', '8000 - Economic Services Sector', 'Agricultural Services:', '', 10, NULL, NULL, '', '', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(64, '8000-002-002-001', '8000 - Economic Services Sector', 'Barangay Agriculture Support Program', 'Office of the Barangay Chairman', 10, NULL, NULL, '=B83&\" implemented\"', 'GENERAL FUND/ NGA/LGU/DA', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(65, '8000-002-002-002', '8000 - Economic Services Sector', 'Livelihood and Livestock Support Program', 'Office of the Barangay Chairman', 10, NULL, NULL, '=B84&\" implemented\"', 'GENERAL FUND/ NGA/LGU/DA', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(66, '8000-002-002-003', '8000 - Economic Services Sector', 'Seed and Seedling Distributions Program', 'Office of the Barangay Chairman', 10, NULL, NULL, '=B85&\" implemented\"', 'GENERAL FUND/ NGA/LGU/DA', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(67, '8000-002-003', '8000 - Economic Services Sector', 'Environmental Services:', '', 10, NULL, NULL, '', '', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(68, '8000-002-003-001', '8000 - Economic Services Sector', 'Solid Waste Management and Services', 'Office of the Barangay Chairman', 10, NULL, NULL, '=B88&\" implemented\"', 'GENERAL FUND/ NGA/LGU', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(69, '8000-002-003-002', '8000 - Economic Services Sector', 'Climate Change Adaptation Program', 'Office of the Barangay Chairman', 10, NULL, NULL, '=B89&\" implemented\"', 'GENERAL FUND/ NGA/LGU', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(70, '8000-002-003-003', '8000 - Economic Services Sector', 'Construction/Improvement Of Material Recovery Facility', 'Office of the Barangay Chairman', 10, NULL, NULL, 'Material Recovery Facility conctructed/improved', 'GENERAL FUND/ NGA/LGU', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08'),
(71, '8000-002-003-004', '8000 - Economic Services Sector', 'Recycling and Upcycling Campaigns', 'Office of the Barangay Chairman', 10, NULL, NULL, '=B91&\" implemented\"', 'GENERAL FUND/ NGA/LGU', 0.00, 0.00, 0.00, 0.00, 0.00, NULL, '2025-11-05 02:04:13', '2025-11-05 02:12:08');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `username` varchar(100) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `action_type` enum('authentication','create','read','update','delete','export','import','session') DEFAULT 'session',
  `table_name` varchar(50) DEFAULT NULL,
  `record_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `username`, `action`, `action_type`, `table_name`, `record_id`, `description`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 2, 'MPDClian', 'System Initialization', 'session', NULL, NULL, 'Initial audit log entry created', NULL, NULL, '127.0.0.1', 'System', '2025-11-05 18:05:21'),
(2, 2, 'MPDClian', 'Sample Activity', 'create', NULL, NULL, 'Sample create activity for testing', NULL, NULL, '127.0.0.1', 'System', '2025-11-05 18:05:21'),
(3, 3, 'spinus', 'Sample Activity', 'update', NULL, NULL, 'Sample update activity for testing', NULL, NULL, '127.0.0.1', 'System', '2025-11-05 18:05:21'),
(4, 2, 'MPDClian', 'User Logout', 'authentication', NULL, NULL, 'User logged out successfully', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-05 18:07:49'),
(5, 2, 'MPDClian', 'User Login', 'authentication', NULL, NULL, 'User logged in successfully', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-05 18:07:50'),
(6, 2, 'MPDClian', 'Export Data', 'export', 'Barangay_AIP', NULL, 'Exported barangay AIP to Excel: MALARUHATAN (Year: all years)', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-05 18:18:11'),
(7, 2, 'MPDClian', 'Export Data', 'export', 'Barangay_AIP', NULL, 'Exported barangay AIP to Excel: MALARUHATAN (Year: all years)', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-05 18:23:00'),
(8, 2, 'MPDClian', 'Export Data', 'export', 'Barangay_AIP', NULL, 'Exported barangay AIP to Excel: MALARUHATAN (Year: 2026)', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-05 18:26:58'),
(9, 2, 'MPDClian', 'Delete Record', 'delete', 'Users', 1, 'Deleted user: admin', '{\"username\":\"admin\",\"email\":\"admin@aipbarangay.local\",\"role\":\"admin\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-05 18:27:59'),
(10, 2, 'MPDClian', 'Export Data', 'export', 'All_Projects', NULL, 'Exported all projects to Excel (Year: 2026)', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-05 18:30:20'),
(11, 2, 'MPDClian', 'Export Data', 'export', 'Barangay_AIP', NULL, 'Exported barangay AIP to Excel: MALARUHATAN (Year: 2026)', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-05 18:30:31'),
(12, 2, 'MPDClian', 'User Login', 'authentication', NULL, NULL, 'User logged in successfully', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-06 01:42:38'),
(13, 2, 'MPDClian', 'User Login', 'authentication', NULL, NULL, 'User logged in successfully', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-06 02:03:38'),
(14, 2, 'MPDClian', 'Export Data', 'export', 'Barangay_AIP', NULL, 'Exported barangay AIP to Excel: MALARUHATAN (Year: 2026)', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-06 02:06:07'),
(15, 2, 'MPDClian', 'Export Data', 'export', 'Barangay_AIP', NULL, 'Exported barangay AIP to Excel: MALARUHATAN (Year: 2026)', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-06 02:08:46'),
(16, 2, 'MPDClian', 'Export Data', 'export', 'Barangay_AIP', NULL, 'Exported barangay AIP to Excel: MALARUHATAN (Year: 2026)', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-06 02:09:15'),
(17, 2, 'MPDClian', 'Export Data', 'export', 'Barangay_AIP', NULL, 'Exported barangay AIP to Excel: MALARUHATAN (Year: 2026)', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-06 02:15:21'),
(18, 2, 'MPDClian', 'Export Data', 'export', 'Barangay_AIP', NULL, 'Exported barangay AIP to Excel: MALARUHATAN (Year: 2026)', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-06 02:20:04'),
(19, 3, 'spinus', 'User Login', 'authentication', NULL, NULL, 'User logged in successfully', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-06 04:25:30');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `barangay_id` int(11) DEFAULT NULL,
  `role` enum('admin','user','viewer') DEFAULT 'user',
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `first_name`, `last_name`, `barangay_id`, `role`, `status`, `created_at`, `updated_at`, `last_login`) VALUES
(2, 'MPDClian', 'mpdclian@aipbarangay.local', '$2y$10$mvPzL3sdF772rZBTkfEV9efrSovN7UkdgN5.oys4KCN2QoDc/p8Aq', 'MPDC', 'Lian', NULL, 'admin', 'active', '2025-11-04 16:35:15', '2025-11-06 01:42:38', '2025-11-06 01:42:38'),
(3, 'spinus', 'spinusoliva37@gmail.com', '$2y$10$iAySjZG23Op9/GNGGNmtrO4qvByjceAaOGsgci4ZyqC7VjJv7Inoe', 'Markspinus', 'Jonson', 10, 'user', 'active', '2025-11-04 17:42:44', '2025-11-04 17:42:44', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `session_id` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `login_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `logout_time` timestamp NULL DEFAULT NULL,
  `last_activity` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` enum('active','expired','logged_out') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_sessions`
--

INSERT INTO `user_sessions` (`id`, `user_id`, `session_id`, `ip_address`, `user_agent`, `login_time`, `logout_time`, `last_activity`, `status`) VALUES
(1, 2, 'sample_session_123', '127.0.0.1', 'Mozilla/5.0', '2025-11-05 18:05:53', '2025-11-05 18:07:49', '2025-11-05 18:07:49', 'logged_out'),
(2, 2, 'k7j7123sl17gcjfjq96ck5ogkd', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-05 18:07:50', NULL, '2025-11-05 18:07:50', 'active'),
(3, 2, 'opa0odvaliplk9tpd2it6ua877', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-06 01:42:38', NULL, '2025-11-06 01:42:38', 'active'),
(4, 2, 'opa0odvaliplk9tpd2it6ua877', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-06 02:03:38', NULL, '2025-11-06 02:03:38', 'active'),
(5, 3, 'opa0odvaliplk9tpd2it6ua877', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-06 04:25:30', NULL, '2025-11-06 04:25:30', 'active');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `all_barangay`
--
ALTER TABLE `all_barangay`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `barangay_name` (`barangay_name`);

--
-- Indexes for table `all_projects`
--
ALTER TABLE `all_projects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `barangay_id` (`barangay_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `aip_reference_code` (`aip_reference_code`),
  ADD KEY `subsector` (`subsector`),
  ADD KEY `sector_category` (`sector_category`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `action` (`action`),
  ADD KEY `action_type` (`action_type`),
  ADD KEY `table_name` (`table_name`),
  ADD KEY `created_at` (`created_at`),
  ADD KEY `idx_audit_user_date` (`user_id`,`created_at`),
  ADD KEY `idx_audit_action_date` (`action_type`,`created_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `barangay_id` (`barangay_id`),
  ADD KEY `role` (`role`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `session_id` (`session_id`),
  ADD KEY `status` (`status`),
  ADD KEY `login_time` (`login_time`),
  ADD KEY `idx_session_user_status` (`user_id`,`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `all_barangay`
--
ALTER TABLE `all_barangay`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=77;

--
-- AUTO_INCREMENT for table `all_projects`
--
ALTER TABLE `all_projects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `all_projects`
--
ALTER TABLE `all_projects`
  ADD CONSTRAINT `fk_projects_barangay` FOREIGN KEY (`barangay_id`) REFERENCES `all_barangay` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_projects_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_barangay` FOREIGN KEY (`barangay_id`) REFERENCES `all_barangay` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD CONSTRAINT `fk_user_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
