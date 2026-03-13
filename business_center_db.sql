-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 13, 2026 at 09:42 AM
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
-- Database: `business_center_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `details`, `created_at`) VALUES
(3, 1, 'Stock In', 'Added 80 to BSCS-SH-L - SHINE - Large (selling_area)', '2026-03-13 06:34:37'),
(4, 1, 'Release Uniform', 'Released 1 SHINE - Large (Male) for Elmer Sulitas (College / BSCS) OR#: 123456', '2026-03-13 06:51:10'),
(5, 1, 'Release Uniform', 'Released 1 TYPE A UNIFORM - 2XL (Male) for Elmer Sulitas (College / BSCS) OR#: 123455', '2026-03-13 07:01:43'),
(6, 1, 'Release Uniform', 'Released 1 TYPE A UNIFORM - 2XL (Male) for Elmer Sulitas (College / BSBA) OR#: 1234', '2026-03-13 07:02:17');

-- --------------------------------------------------------

--
-- Table structure for table `claims`
--

CREATE TABLE `claims` (
  `id` int(11) NOT NULL,
  `claim_date` date NOT NULL,
  `student_name` varchar(150) NOT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `year_level` varchar(50) DEFAULT NULL,
  `course` varchar(100) DEFAULT NULL,
  `uniform_item_id` int(11) NOT NULL,
  `description` varchar(150) NOT NULL,
  `size` varchar(20) NOT NULL,
  `or_number` varchar(50) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `status` varchar(20) NOT NULL DEFAULT 'released',
  `released_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `levels_courses`
--

CREATE TABLE `levels_courses` (
  `id` int(11) NOT NULL,
  `level_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_in`
--

CREATE TABLE `stock_in` (
  `id` int(11) NOT NULL,
  `uniform_item_id` int(11) NOT NULL,
  `quantity_added` int(11) NOT NULL,
  `date_received` date NOT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_in_logs`
--

CREATE TABLE `stock_in_logs` (
  `id` int(11) NOT NULL,
  `uniform_item_id` int(11) NOT NULL,
  `stock_date` date NOT NULL,
  `quantity_added` int(11) NOT NULL DEFAULT 0,
  `destination` enum('selling_area','stockroom') NOT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_in_logs`
--

INSERT INTO `stock_in_logs` (`id`, `uniform_item_id`, `stock_date`, `quantity_added`, `destination`, `notes`, `created_by`, `created_at`) VALUES
(1, 159, '2026-03-13', 80, 'selling_area', 'new stocks', 1, '2026-03-13 06:34:37');

-- --------------------------------------------------------

--
-- Table structure for table `uniform_items`
--

CREATE TABLE `uniform_items` (
  `id` int(11) NOT NULL,
  `item_code` varchar(50) NOT NULL,
  `report_group` varchar(150) NOT NULL DEFAULT '',
  `pricing_group` varchar(150) NOT NULL DEFAULT '',
  `level_course` varchar(150) DEFAULT NULL,
  `description` varchar(150) NOT NULL,
  `size` varchar(20) NOT NULL,
  `gender` varchar(20) DEFAULT 'Unisex',
  `selling_area_qty` int(11) NOT NULL DEFAULT 0,
  `stockroom_qty` int(11) NOT NULL DEFAULT 0,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `reorder_level` int(11) NOT NULL DEFAULT 5,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `cost_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` varchar(20) DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `report_category` varchar(150) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `uniform_items`
--

INSERT INTO `uniform_items` (`id`, `item_code`, `report_group`, `pricing_group`, `level_course`, `description`, `size`, `gender`, `selling_area_qty`, `stockroom_qty`, `quantity`, `reorder_level`, `price`, `cost_price`, `status`, `created_at`, `updated_at`, `report_category`) VALUES
(1, 'NK-PE-S', '', '', 'Nursery and Kinder', 'PE UNIFORM', 'Small', 'Unisex', 5, 5, 10, 5, 500.00, 300.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(2, 'NK-PE-M', '', '', 'Nursery and Kinder', 'PE UNIFORM', 'Medium', 'Unisex', 5, 5, 10, 5, 500.00, 300.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(3, 'NK-PE-L', '', '', 'Nursery and Kinder', 'PE UNIFORM', 'Large', 'Unisex', 5, 5, 10, 5, 500.00, 300.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(4, 'NK-PE-XL', '', '', 'Nursery and Kinder', 'PE UNIFORM', 'XL', 'Unisex', 5, 5, 10, 5, 500.00, 300.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(5, 'NK-PE-2XL', '', '', 'Nursery and Kinder', 'PE UNIFORM', '2XL', 'Unisex', 5, 5, 10, 5, 500.00, 300.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(6, 'NK-PE-3XL', '', '', 'Nursery and Kinder', 'PE UNIFORM', '3XL', 'Unisex', 5, 5, 10, 5, 500.00, 300.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(7, 'NK-SH-S', '', '', 'Nursery and Kinder', 'SHINE', 'Small', 'Unisex', 5, 5, 10, 5, 300.00, 180.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(8, 'NK-SH-M', '', '', 'Nursery and Kinder', 'SHINE', 'Medium', 'Unisex', 5, 5, 10, 5, 300.00, 180.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(9, 'NK-SH-L', '', '', 'Nursery and Kinder', 'SHINE', 'Large', 'Unisex', 5, 5, 10, 5, 300.00, 180.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(10, 'NK-SH-XL', '', '', 'Nursery and Kinder', 'SHINE', 'XL', 'Unisex', 5, 5, 10, 5, 300.00, 180.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(11, 'NK-SH-2XL', '', '', 'Nursery and Kinder', 'SHINE', '2XL', 'Unisex', 5, 5, 10, 5, 300.00, 180.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(12, 'NK-SH-3XL', '', '', 'Nursery and Kinder', 'SHINE', '3XL', 'Unisex', 5, 5, 10, 5, 300.00, 180.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(13, 'NK-FO-S', '', '', 'Nursery and Kinder', 'FOUNDATION', 'Small', 'Unisex', 5, 5, 10, 5, 350.00, 200.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(14, 'NK-FO-M', '', '', 'Nursery and Kinder', 'FOUNDATION', 'Medium', 'Unisex', 5, 5, 10, 5, 350.00, 200.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(15, 'NK-FO-L', '', '', 'Nursery and Kinder', 'FOUNDATION', 'Large', 'Unisex', 5, 5, 10, 5, 350.00, 200.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(16, 'NK-FO-XL', '', '', 'Nursery and Kinder', 'FOUNDATION', 'XL', 'Unisex', 5, 5, 10, 5, 350.00, 200.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(17, 'NK-FO-2XL', '', '', 'Nursery and Kinder', 'FOUNDATION', '2XL', 'Unisex', 5, 5, 10, 5, 350.00, 200.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(18, 'NK-FO-3XL', '', '', 'Nursery and Kinder', 'FOUNDATION', '3XL', 'Unisex', 5, 5, 10, 5, 350.00, 200.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(19, 'NK-TA-F-S', '', '', 'Nursery and Kinder', 'TYPE A UNIFORM', 'Small', 'Female', 5, 5, 10, 5, 900.00, 600.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(20, 'NK-TA-F-M', '', '', 'Nursery and Kinder', 'TYPE A UNIFORM', 'Medium', 'Female', 5, 5, 10, 5, 900.00, 600.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(21, 'NK-TA-F-L', '', '', 'Nursery and Kinder', 'TYPE A UNIFORM', 'Large', 'Female', 5, 5, 10, 5, 900.00, 600.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(22, 'NK-TA-F-XL', '', '', 'Nursery and Kinder', 'TYPE A UNIFORM', 'XL', 'Female', 5, 5, 10, 5, 900.00, 600.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(23, 'NK-TA-F-2XL', '', '', 'Nursery and Kinder', 'TYPE A UNIFORM', '2XL', 'Female', 5, 5, 10, 5, 900.00, 600.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(24, 'NK-TA-F-3XL', '', '', 'Nursery and Kinder', 'TYPE A UNIFORM', '3XL', 'Female', 5, 5, 10, 5, 900.00, 600.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(25, 'NK-TA-M-S', '', '', 'Nursery and Kinder', 'TYPE A UNIFORM', 'Small', 'Male', 5, 5, 10, 5, 900.00, 600.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(26, 'NK-TA-M-M', '', '', 'Nursery and Kinder', 'TYPE A UNIFORM', 'Medium', 'Male', 5, 5, 10, 5, 900.00, 600.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(27, 'NK-TA-M-L', '', '', 'Nursery and Kinder', 'TYPE A UNIFORM', 'Large', 'Male', 5, 5, 10, 5, 900.00, 600.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(28, 'NK-TA-M-XL', '', '', 'Nursery and Kinder', 'TYPE A UNIFORM', 'XL', 'Male', 5, 5, 10, 5, 900.00, 600.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(29, 'NK-TA-M-2XL', '', '', 'Nursery and Kinder', 'TYPE A UNIFORM', '2XL', 'Male', 5, 5, 10, 5, 900.00, 600.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(30, 'NK-TA-M-3XL', '', '', 'Nursery and Kinder', 'TYPE A UNIFORM', '3XL', 'Male', 5, 5, 10, 5, 900.00, 600.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(31, 'EL-PE-S', '', '', 'Elementary', 'PE UNIFORM', 'Small', 'Unisex', 5, 5, 10, 5, 550.00, 320.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(32, 'EL-PE-M', '', '', 'Elementary', 'PE UNIFORM', 'Medium', 'Unisex', 5, 5, 10, 5, 550.00, 320.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(33, 'EL-PE-L', '', '', 'Elementary', 'PE UNIFORM', 'Large', 'Unisex', 5, 5, 10, 5, 550.00, 320.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(34, 'EL-PE-XL', '', '', 'Elementary', 'PE UNIFORM', 'XL', 'Unisex', 5, 5, 10, 5, 550.00, 320.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(35, 'EL-PE-2XL', '', '', 'Elementary', 'PE UNIFORM', '2XL', 'Unisex', 5, 5, 10, 5, 550.00, 320.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(36, 'EL-PE-3XL', '', '', 'Elementary', 'PE UNIFORM', '3XL', 'Unisex', 5, 5, 10, 5, 550.00, 320.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(37, 'EL-SH-S', '', '', 'Elementary', 'SHINE', 'Small', 'Unisex', 5, 5, 10, 5, 320.00, 190.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(38, 'EL-SH-M', '', '', 'Elementary', 'SHINE', 'Medium', 'Unisex', 5, 5, 10, 5, 320.00, 190.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(39, 'EL-SH-L', '', '', 'Elementary', 'SHINE', 'Large', 'Unisex', 5, 5, 10, 5, 320.00, 190.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(40, 'EL-SH-XL', '', '', 'Elementary', 'SHINE', 'XL', 'Unisex', 5, 5, 10, 5, 320.00, 190.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(41, 'EL-SH-2XL', '', '', 'Elementary', 'SHINE', '2XL', 'Unisex', 5, 5, 10, 5, 320.00, 190.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(42, 'EL-SH-3XL', '', '', 'Elementary', 'SHINE', '3XL', 'Unisex', 5, 5, 10, 5, 320.00, 190.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(43, 'EL-FO-S', '', '', 'Elementary', 'FOUNDATION', 'Small', 'Unisex', 5, 5, 10, 5, 360.00, 210.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(44, 'EL-FO-M', '', '', 'Elementary', 'FOUNDATION', 'Medium', 'Unisex', 5, 5, 10, 5, 360.00, 210.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(45, 'EL-FO-L', '', '', 'Elementary', 'FOUNDATION', 'Large', 'Unisex', 5, 5, 10, 5, 360.00, 210.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(46, 'EL-FO-XL', '', '', 'Elementary', 'FOUNDATION', 'XL', 'Unisex', 5, 5, 10, 5, 360.00, 210.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(47, 'EL-FO-2XL', '', '', 'Elementary', 'FOUNDATION', '2XL', 'Unisex', 5, 5, 10, 5, 360.00, 210.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(48, 'EL-FO-3XL', '', '', 'Elementary', 'FOUNDATION', '3XL', 'Unisex', 5, 5, 10, 5, 360.00, 210.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(49, 'EL-TA-F-S', '', '', 'Elementary', 'TYPE A UNIFORM', 'Small', 'Female', 5, 5, 10, 5, 950.00, 650.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(50, 'EL-TA-F-M', '', '', 'Elementary', 'TYPE A UNIFORM', 'Medium', 'Female', 5, 5, 10, 5, 950.00, 650.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(51, 'EL-TA-F-L', '', '', 'Elementary', 'TYPE A UNIFORM', 'Large', 'Female', 5, 5, 10, 5, 950.00, 650.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(52, 'EL-TA-F-XL', '', '', 'Elementary', 'TYPE A UNIFORM', 'XL', 'Female', 5, 5, 10, 5, 950.00, 650.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(53, 'EL-TA-F-2XL', '', '', 'Elementary', 'TYPE A UNIFORM', '2XL', 'Female', 5, 5, 10, 5, 950.00, 650.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(54, 'EL-TA-F-3XL', '', '', 'Elementary', 'TYPE A UNIFORM', '3XL', 'Female', 5, 5, 10, 5, 950.00, 650.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(55, 'EL-TA-M-S', '', '', 'Elementary', 'TYPE A UNIFORM', 'Small', 'Male', 5, 5, 10, 5, 950.00, 650.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(56, 'EL-TA-M-M', '', '', 'Elementary', 'TYPE A UNIFORM', 'Medium', 'Male', 5, 5, 10, 5, 950.00, 650.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(57, 'EL-TA-M-L', '', '', 'Elementary', 'TYPE A UNIFORM', 'Large', 'Male', 5, 5, 10, 5, 950.00, 650.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(58, 'EL-TA-M-XL', '', '', 'Elementary', 'TYPE A UNIFORM', 'XL', 'Male', 5, 5, 10, 5, 950.00, 650.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(59, 'EL-TA-M-2XL', '', '', 'Elementary', 'TYPE A UNIFORM', '2XL', 'Male', 5, 5, 10, 5, 950.00, 650.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(60, 'EL-TA-M-3XL', '', '', 'Elementary', 'TYPE A UNIFORM', '3XL', 'Male', 5, 5, 10, 5, 950.00, 650.00, 'available', '2026-03-13 06:08:16', '2026-03-13 06:08:16', ''),
(61, 'JHS-PE-S', '', '', 'Junior High School', 'PE UNIFORM', 'Small', 'Unisex', 5, 5, 10, 5, 600.00, 350.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(62, 'JHS-PE-M', '', '', 'Junior High School', 'PE UNIFORM', 'Medium', 'Unisex', 5, 5, 10, 5, 600.00, 350.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(63, 'JHS-PE-L', '', '', 'Junior High School', 'PE UNIFORM', 'Large', 'Unisex', 5, 5, 10, 5, 600.00, 350.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(64, 'JHS-PE-XL', '', '', 'Junior High School', 'PE UNIFORM', 'XL', 'Unisex', 5, 5, 10, 5, 600.00, 350.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(65, 'JHS-PE-2XL', '', '', 'Junior High School', 'PE UNIFORM', '2XL', 'Unisex', 5, 5, 10, 5, 600.00, 350.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(66, 'JHS-PE-3XL', '', '', 'Junior High School', 'PE UNIFORM', '3XL', 'Unisex', 5, 5, 10, 5, 600.00, 350.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(67, 'JHS-SH-S', '', '', 'Junior High School', 'SHINE', 'Small', 'Unisex', 5, 5, 10, 5, 340.00, 200.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(68, 'JHS-SH-M', '', '', 'Junior High School', 'SHINE', 'Medium', 'Unisex', 5, 5, 10, 5, 340.00, 200.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(69, 'JHS-SH-L', '', '', 'Junior High School', 'SHINE', 'Large', 'Unisex', 5, 5, 10, 5, 340.00, 200.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(70, 'JHS-SH-XL', '', '', 'Junior High School', 'SHINE', 'XL', 'Unisex', 5, 5, 10, 5, 340.00, 200.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(71, 'JHS-SH-2XL', '', '', 'Junior High School', 'SHINE', '2XL', 'Unisex', 5, 5, 10, 5, 340.00, 200.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(72, 'JHS-SH-3XL', '', '', 'Junior High School', 'SHINE', '3XL', 'Unisex', 5, 5, 10, 5, 340.00, 200.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(73, 'JHS-FO-S', '', '', 'Junior High School', 'FOUNDATION', 'Small', 'Unisex', 5, 5, 10, 5, 380.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(74, 'JHS-FO-M', '', '', 'Junior High School', 'FOUNDATION', 'Medium', 'Unisex', 5, 5, 10, 5, 380.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(75, 'JHS-FO-L', '', '', 'Junior High School', 'FOUNDATION', 'Large', 'Unisex', 5, 5, 10, 5, 380.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(76, 'JHS-FO-XL', '', '', 'Junior High School', 'FOUNDATION', 'XL', 'Unisex', 5, 5, 10, 5, 380.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(77, 'JHS-FO-2XL', '', '', 'Junior High School', 'FOUNDATION', '2XL', 'Unisex', 5, 5, 10, 5, 380.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(78, 'JHS-FO-3XL', '', '', 'Junior High School', 'FOUNDATION', '3XL', 'Unisex', 5, 5, 10, 5, 380.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(79, 'JHS-TA-F-S', '', '', 'Junior High School', 'TYPE A UNIFORM', 'Small', 'Female', 5, 5, 10, 5, 1000.00, 700.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(80, 'JHS-TA-F-M', '', '', 'Junior High School', 'TYPE A UNIFORM', 'Medium', 'Female', 5, 5, 10, 5, 1000.00, 700.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(81, 'JHS-TA-F-L', '', '', 'Junior High School', 'TYPE A UNIFORM', 'Large', 'Female', 5, 5, 10, 5, 1000.00, 700.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(82, 'JHS-TA-F-XL', '', '', 'Junior High School', 'TYPE A UNIFORM', 'XL', 'Female', 5, 5, 10, 5, 1000.00, 700.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(83, 'JHS-TA-F-2XL', '', '', 'Junior High School', 'TYPE A UNIFORM', '2XL', 'Female', 5, 5, 10, 5, 1000.00, 700.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(84, 'JHS-TA-F-3XL', '', '', 'Junior High School', 'TYPE A UNIFORM', '3XL', 'Female', 5, 5, 10, 5, 1000.00, 700.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(85, 'JHS-TA-M-S', '', '', 'Junior High School', 'TYPE A UNIFORM', 'Small', 'Male', 5, 5, 10, 5, 1000.00, 700.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(86, 'JHS-TA-M-M', '', '', 'Junior High School', 'TYPE A UNIFORM', 'Medium', 'Male', 5, 5, 10, 5, 1000.00, 700.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(87, 'JHS-TA-M-L', '', '', 'Junior High School', 'TYPE A UNIFORM', 'Large', 'Male', 5, 5, 10, 5, 1000.00, 700.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(88, 'JHS-TA-M-XL', '', '', 'Junior High School', 'TYPE A UNIFORM', 'XL', 'Male', 5, 5, 10, 5, 1000.00, 700.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(89, 'JHS-TA-M-2XL', '', '', 'Junior High School', 'TYPE A UNIFORM', '2XL', 'Male', 5, 5, 10, 5, 1000.00, 700.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(90, 'JHS-TA-M-3XL', '', '', 'Junior High School', 'TYPE A UNIFORM', '3XL', 'Male', 5, 5, 10, 5, 1000.00, 700.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(91, 'SHS-PE-S', '', '', 'Senior High School', 'PE UNIFORM', 'Small', 'Unisex', 5, 5, 10, 5, 650.00, 380.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(92, 'SHS-PE-M', '', '', 'Senior High School', 'PE UNIFORM', 'Medium', 'Unisex', 5, 5, 10, 5, 650.00, 380.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(93, 'SHS-PE-L', '', '', 'Senior High School', 'PE UNIFORM', 'Large', 'Unisex', 5, 5, 10, 5, 650.00, 380.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(94, 'SHS-PE-XL', '', '', 'Senior High School', 'PE UNIFORM', 'XL', 'Unisex', 5, 5, 10, 5, 650.00, 380.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(95, 'SHS-PE-2XL', '', '', 'Senior High School', 'PE UNIFORM', '2XL', 'Unisex', 5, 5, 10, 5, 650.00, 380.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(96, 'SHS-PE-3XL', '', '', 'Senior High School', 'PE UNIFORM', '3XL', 'Unisex', 5, 5, 10, 5, 650.00, 380.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(97, 'SHS-SH-S', '', '', 'Senior High School', 'SHINE', 'Small', 'Unisex', 5, 5, 10, 5, 350.00, 210.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(98, 'SHS-SH-M', '', '', 'Senior High School', 'SHINE', 'Medium', 'Unisex', 5, 5, 10, 5, 350.00, 210.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(99, 'SHS-SH-L', '', '', 'Senior High School', 'SHINE', 'Large', 'Unisex', 5, 5, 10, 5, 350.00, 210.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(100, 'SHS-SH-XL', '', '', 'Senior High School', 'SHINE', 'XL', 'Unisex', 5, 5, 10, 5, 350.00, 210.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(101, 'SHS-SH-2XL', '', '', 'Senior High School', 'SHINE', '2XL', 'Unisex', 5, 5, 10, 5, 350.00, 210.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(102, 'SHS-SH-3XL', '', '', 'Senior High School', 'SHINE', '3XL', 'Unisex', 5, 5, 10, 5, 350.00, 210.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(103, 'SHS-FO-S', '', '', 'Senior High School', 'FOUNDATION', 'Small', 'Unisex', 5, 5, 10, 5, 390.00, 230.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(104, 'SHS-FO-M', '', '', 'Senior High School', 'FOUNDATION', 'Medium', 'Unisex', 5, 5, 10, 5, 390.00, 230.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(105, 'SHS-FO-L', '', '', 'Senior High School', 'FOUNDATION', 'Large', 'Unisex', 5, 5, 10, 5, 390.00, 230.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(106, 'SHS-FO-XL', '', '', 'Senior High School', 'FOUNDATION', 'XL', 'Unisex', 5, 5, 10, 5, 390.00, 230.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(107, 'SHS-FO-2XL', '', '', 'Senior High School', 'FOUNDATION', '2XL', 'Unisex', 5, 5, 10, 5, 390.00, 230.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(108, 'SHS-FO-3XL', '', '', 'Senior High School', 'FOUNDATION', '3XL', 'Unisex', 5, 5, 10, 5, 390.00, 230.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(109, 'SHS-TA-F-S', '', '', 'Senior High School', 'TYPE A UNIFORM', 'Small', 'Female', 5, 5, 10, 5, 1050.00, 720.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(110, 'SHS-TA-F-M', '', '', 'Senior High School', 'TYPE A UNIFORM', 'Medium', 'Female', 5, 5, 10, 5, 1050.00, 720.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(111, 'SHS-TA-F-L', '', '', 'Senior High School', 'TYPE A UNIFORM', 'Large', 'Female', 5, 5, 10, 5, 1050.00, 720.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(112, 'SHS-TA-F-XL', '', '', 'Senior High School', 'TYPE A UNIFORM', 'XL', 'Female', 5, 5, 10, 5, 1050.00, 720.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(113, 'SHS-TA-F-2XL', '', '', 'Senior High School', 'TYPE A UNIFORM', '2XL', 'Female', 5, 5, 10, 5, 1050.00, 720.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(114, 'SHS-TA-F-3XL', '', '', 'Senior High School', 'TYPE A UNIFORM', '3XL', 'Female', 5, 5, 10, 5, 1050.00, 720.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(115, 'SHS-TA-M-S', '', '', 'Senior High School', 'TYPE A UNIFORM', 'Small', 'Male', 5, 5, 10, 5, 1050.00, 720.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(116, 'SHS-TA-M-M', '', '', 'Senior High School', 'TYPE A UNIFORM', 'Medium', 'Male', 5, 5, 10, 5, 1050.00, 720.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(117, 'SHS-TA-M-L', '', '', 'Senior High School', 'TYPE A UNIFORM', 'Large', 'Male', 5, 5, 10, 5, 1050.00, 720.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(118, 'SHS-TA-M-XL', '', '', 'Senior High School', 'TYPE A UNIFORM', 'XL', 'Male', 5, 5, 10, 5, 1050.00, 720.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(119, 'SHS-TA-M-2XL', '', '', 'Senior High School', 'TYPE A UNIFORM', '2XL', 'Male', 5, 5, 10, 5, 1050.00, 720.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(120, 'SHS-TA-M-3XL', '', '', 'Senior High School', 'TYPE A UNIFORM', '3XL', 'Male', 5, 5, 10, 5, 1050.00, 720.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(121, 'BSBA-PE-S', '', '', 'College / BSBA', 'PE UNIFORM', 'Small', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(122, 'BSBA-PE-M', '', '', 'College / BSBA', 'PE UNIFORM', 'Medium', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(123, 'BSBA-PE-L', '', '', 'College / BSBA', 'PE UNIFORM', 'Large', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(124, 'BSBA-PE-XL', '', '', 'College / BSBA', 'PE UNIFORM', 'XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(125, 'BSBA-PE-2XL', '', '', 'College / BSBA', 'PE UNIFORM', '2XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(126, 'BSBA-PE-3XL', '', '', 'College / BSBA', 'PE UNIFORM', '3XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(127, 'BSBA-SH-S', '', '', 'College / BSBA', 'SHINE', 'Small', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(128, 'BSBA-SH-M', '', '', 'College / BSBA', 'SHINE', 'Medium', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(129, 'BSBA-SH-L', '', '', 'College / BSBA', 'SHINE', 'Large', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(130, 'BSBA-SH-XL', '', '', 'College / BSBA', 'SHINE', 'XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(131, 'BSBA-SH-2XL', '', '', 'College / BSBA', 'SHINE', '2XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(132, 'BSBA-SH-3XL', '', '', 'College / BSBA', 'SHINE', '3XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(133, 'BSBA-FO-S', '', '', 'College / BSBA', 'FOUNDATION', 'Small', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(134, 'BSBA-FO-M', '', '', 'College / BSBA', 'FOUNDATION', 'Medium', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(135, 'BSBA-FO-L', '', '', 'College / BSBA', 'FOUNDATION', 'Large', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(136, 'BSBA-FO-XL', '', '', 'College / BSBA', 'FOUNDATION', 'XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(137, 'BSBA-FO-2XL', '', '', 'College / BSBA', 'FOUNDATION', '2XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(138, 'BSBA-FO-3XL', '', '', 'College / BSBA', 'FOUNDATION', '3XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(139, 'BSBA-TA-F-S', '', '', 'College / BSBA', 'TYPE A UNIFORM', 'Small', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(140, 'BSBA-TA-F-M', '', '', 'College / BSBA', 'TYPE A UNIFORM', 'Medium', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(141, 'BSBA-TA-F-L', '', '', 'College / BSBA', 'TYPE A UNIFORM', 'Large', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(142, 'BSBA-TA-F-XL', '', '', 'College / BSBA', 'TYPE A UNIFORM', 'XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(143, 'BSBA-TA-F-2XL', '', '', 'College / BSBA', 'TYPE A UNIFORM', '2XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(144, 'BSBA-TA-F-3XL', '', '', 'College / BSBA', 'TYPE A UNIFORM', '3XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(145, 'BSBA-TA-M-S', '', '', 'College / BSBA', 'TYPE A UNIFORM', 'Small', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(146, 'BSBA-TA-M-M', '', '', 'College / BSBA', 'TYPE A UNIFORM', 'Medium', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(147, 'BSBA-TA-M-L', '', '', 'College / BSBA', 'TYPE A UNIFORM', 'Large', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(148, 'BSBA-TA-M-XL', '', '', 'College / BSBA', 'TYPE A UNIFORM', 'XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(149, 'BSBA-TA-M-2XL', '', '', 'College / BSBA', 'TYPE A UNIFORM', '2XL', 'Male', 4, 5, 9, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 07:02:17', ''),
(150, 'BSBA-TA-M-3XL', '', '', 'College / BSBA', 'TYPE A UNIFORM', '3XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(151, 'BSCS-PE-S', '', '', 'College / BSCS', 'PE UNIFORM', 'Small', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(152, 'BSCS-PE-M', '', '', 'College / BSCS', 'PE UNIFORM', 'Medium', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(153, 'BSCS-PE-L', '', '', 'College / BSCS', 'PE UNIFORM', 'Large', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(154, 'BSCS-PE-XL', '', '', 'College / BSCS', 'PE UNIFORM', 'XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(155, 'BSCS-PE-2XL', '', '', 'College / BSCS', 'PE UNIFORM', '2XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(156, 'BSCS-PE-3XL', '', '', 'College / BSCS', 'PE UNIFORM', '3XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(157, 'BSCS-SH-S', '', '', 'College / BSCS', 'SHINE', 'Small', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(158, 'BSCS-SH-M', '', '', 'College / BSCS', 'SHINE', 'Medium', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(159, 'BSCS-SH-L', '', '', 'College / BSCS', 'SHINE', 'Large', 'Unisex', 84, 5, 89, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:51:10', ''),
(160, 'BSCS-SH-XL', '', '', 'College / BSCS', 'SHINE', 'XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(161, 'BSCS-SH-2XL', '', '', 'College / BSCS', 'SHINE', '2XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(162, 'BSCS-SH-3XL', '', '', 'College / BSCS', 'SHINE', '3XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(163, 'BSCS-FO-S', '', '', 'College / BSCS', 'FOUNDATION', 'Small', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(164, 'BSCS-FO-M', '', '', 'College / BSCS', 'FOUNDATION', 'Medium', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(165, 'BSCS-FO-L', '', '', 'College / BSCS', 'FOUNDATION', 'Large', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(166, 'BSCS-FO-XL', '', '', 'College / BSCS', 'FOUNDATION', 'XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(167, 'BSCS-FO-2XL', '', '', 'College / BSCS', 'FOUNDATION', '2XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(168, 'BSCS-FO-3XL', '', '', 'College / BSCS', 'FOUNDATION', '3XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(169, 'BSCS-TA-F-S', '', '', 'College / BSCS', 'TYPE A UNIFORM', 'Small', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(170, 'BSCS-TA-F-M', '', '', 'College / BSCS', 'TYPE A UNIFORM', 'Medium', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(171, 'BSCS-TA-F-L', '', '', 'College / BSCS', 'TYPE A UNIFORM', 'Large', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(172, 'BSCS-TA-F-XL', '', '', 'College / BSCS', 'TYPE A UNIFORM', 'XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(173, 'BSCS-TA-F-2XL', '', '', 'College / BSCS', 'TYPE A UNIFORM', '2XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(174, 'BSCS-TA-F-3XL', '', '', 'College / BSCS', 'TYPE A UNIFORM', '3XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(175, 'BSCS-TA-M-S', '', '', 'College / BSCS', 'TYPE A UNIFORM', 'Small', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(176, 'BSCS-TA-M-M', '', '', 'College / BSCS', 'TYPE A UNIFORM', 'Medium', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(177, 'BSCS-TA-M-L', '', '', 'College / BSCS', 'TYPE A UNIFORM', 'Large', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(178, 'BSCS-TA-M-XL', '', '', 'College / BSCS', 'TYPE A UNIFORM', 'XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(179, 'BSCS-TA-M-2XL', '', '', 'College / BSCS', 'TYPE A UNIFORM', '2XL', 'Male', 4, 5, 9, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 07:01:43', ''),
(180, 'BSCS-TA-M-3XL', '', '', 'College / BSCS', 'TYPE A UNIFORM', '3XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(181, 'BEED-PE-S', '', '', 'College / BEED', 'PE UNIFORM', 'Small', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(182, 'BEED-PE-M', '', '', 'College / BEED', 'PE UNIFORM', 'Medium', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(183, 'BEED-PE-L', '', '', 'College / BEED', 'PE UNIFORM', 'Large', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(184, 'BEED-PE-XL', '', '', 'College / BEED', 'PE UNIFORM', 'XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(185, 'BEED-PE-2XL', '', '', 'College / BEED', 'PE UNIFORM', '2XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(186, 'BEED-PE-3XL', '', '', 'College / BEED', 'PE UNIFORM', '3XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(187, 'BEED-SH-S', '', '', 'College / BEED', 'SHINE', 'Small', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(188, 'BEED-SH-M', '', '', 'College / BEED', 'SHINE', 'Medium', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(189, 'BEED-SH-L', '', '', 'College / BEED', 'SHINE', 'Large', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(190, 'BEED-SH-XL', '', '', 'College / BEED', 'SHINE', 'XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(191, 'BEED-SH-2XL', '', '', 'College / BEED', 'SHINE', '2XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(192, 'BEED-SH-3XL', '', '', 'College / BEED', 'SHINE', '3XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(193, 'BEED-FO-S', '', '', 'College / BEED', 'FOUNDATION', 'Small', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(194, 'BEED-FO-M', '', '', 'College / BEED', 'FOUNDATION', 'Medium', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(195, 'BEED-FO-L', '', '', 'College / BEED', 'FOUNDATION', 'Large', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(196, 'BEED-FO-XL', '', '', 'College / BEED', 'FOUNDATION', 'XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(197, 'BEED-FO-2XL', '', '', 'College / BEED', 'FOUNDATION', '2XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(198, 'BEED-FO-3XL', '', '', 'College / BEED', 'FOUNDATION', '3XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(199, 'BEED-TA-F-S', '', '', 'College / BEED', 'TYPE A UNIFORM', 'Small', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(200, 'BEED-TA-F-M', '', '', 'College / BEED', 'TYPE A UNIFORM', 'Medium', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(201, 'BEED-TA-F-L', '', '', 'College / BEED', 'TYPE A UNIFORM', 'Large', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(202, 'BEED-TA-F-XL', '', '', 'College / BEED', 'TYPE A UNIFORM', 'XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(203, 'BEED-TA-F-2XL', '', '', 'College / BEED', 'TYPE A UNIFORM', '2XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(204, 'BEED-TA-F-3XL', '', '', 'College / BEED', 'TYPE A UNIFORM', '3XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(205, 'BEED-TA-M-S', '', '', 'College / BEED', 'TYPE A UNIFORM', 'Small', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(206, 'BEED-TA-M-M', '', '', 'College / BEED', 'TYPE A UNIFORM', 'Medium', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(207, 'BEED-TA-M-L', '', '', 'College / BEED', 'TYPE A UNIFORM', 'Large', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(208, 'BEED-TA-M-XL', '', '', 'College / BEED', 'TYPE A UNIFORM', 'XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(209, 'BEED-TA-M-2XL', '', '', 'College / BEED', 'TYPE A UNIFORM', '2XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(210, 'BEED-TA-M-3XL', '', '', 'College / BEED', 'TYPE A UNIFORM', '3XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(211, 'BSED-PE-S', '', '', 'College / BSED', 'PE UNIFORM', 'Small', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(212, 'BSED-PE-M', '', '', 'College / BSED', 'PE UNIFORM', 'Medium', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(213, 'BSED-PE-L', '', '', 'College / BSED', 'PE UNIFORM', 'Large', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(214, 'BSED-PE-XL', '', '', 'College / BSED', 'PE UNIFORM', 'XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(215, 'BSED-PE-2XL', '', '', 'College / BSED', 'PE UNIFORM', '2XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(216, 'BSED-PE-3XL', '', '', 'College / BSED', 'PE UNIFORM', '3XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(217, 'BSED-SH-S', '', '', 'College / BSED', 'SHINE', 'Small', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(218, 'BSED-SH-M', '', '', 'College / BSED', 'SHINE', 'Medium', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(219, 'BSED-SH-L', '', '', 'College / BSED', 'SHINE', 'Large', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(220, 'BSED-SH-XL', '', '', 'College / BSED', 'SHINE', 'XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(221, 'BSED-SH-2XL', '', '', 'College / BSED', 'SHINE', '2XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(222, 'BSED-SH-3XL', '', '', 'College / BSED', 'SHINE', '3XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(223, 'BSED-FO-S', '', '', 'College / BSED', 'FOUNDATION', 'Small', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(224, 'BSED-FO-M', '', '', 'College / BSED', 'FOUNDATION', 'Medium', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(225, 'BSED-FO-L', '', '', 'College / BSED', 'FOUNDATION', 'Large', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(226, 'BSED-FO-XL', '', '', 'College / BSED', 'FOUNDATION', 'XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(227, 'BSED-FO-2XL', '', '', 'College / BSED', 'FOUNDATION', '2XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(228, 'BSED-FO-3XL', '', '', 'College / BSED', 'FOUNDATION', '3XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(229, 'BSED-TA-F-S', '', '', 'College / BSED', 'TYPE A UNIFORM', 'Small', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(230, 'BSED-TA-F-M', '', '', 'College / BSED', 'TYPE A UNIFORM', 'Medium', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(231, 'BSED-TA-F-L', '', '', 'College / BSED', 'TYPE A UNIFORM', 'Large', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(232, 'BSED-TA-F-XL', '', '', 'College / BSED', 'TYPE A UNIFORM', 'XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(233, 'BSED-TA-F-2XL', '', '', 'College / BSED', 'TYPE A UNIFORM', '2XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(234, 'BSED-TA-F-3XL', '', '', 'College / BSED', 'TYPE A UNIFORM', '3XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(235, 'BSED-TA-M-S', '', '', 'College / BSED', 'TYPE A UNIFORM', 'Small', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(236, 'BSED-TA-M-M', '', '', 'College / BSED', 'TYPE A UNIFORM', 'Medium', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(237, 'BSED-TA-M-L', '', '', 'College / BSED', 'TYPE A UNIFORM', 'Large', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(238, 'BSED-TA-M-XL', '', '', 'College / BSED', 'TYPE A UNIFORM', 'XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(239, 'BSED-TA-M-2XL', '', '', 'College / BSED', 'TYPE A UNIFORM', '2XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(240, 'BSED-TA-M-3XL', '', '', 'College / BSED', 'TYPE A UNIFORM', '3XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(241, 'BSIT-PE-S', '', '', 'College / BSIT', 'PE UNIFORM', 'Small', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(242, 'BSIT-PE-M', '', '', 'College / BSIT', 'PE UNIFORM', 'Medium', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(243, 'BSIT-PE-L', '', '', 'College / BSIT', 'PE UNIFORM', 'Large', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(244, 'BSIT-PE-XL', '', '', 'College / BSIT', 'PE UNIFORM', 'XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(245, 'BSIT-PE-2XL', '', '', 'College / BSIT', 'PE UNIFORM', '2XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(246, 'BSIT-PE-3XL', '', '', 'College / BSIT', 'PE UNIFORM', '3XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(247, 'BSIT-SH-S', '', '', 'College / BSIT', 'SHINE', 'Small', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(248, 'BSIT-SH-M', '', '', 'College / BSIT', 'SHINE', 'Medium', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(249, 'BSIT-SH-L', '', '', 'College / BSIT', 'SHINE', 'Large', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(250, 'BSIT-SH-XL', '', '', 'College / BSIT', 'SHINE', 'XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(251, 'BSIT-SH-2XL', '', '', 'College / BSIT', 'SHINE', '2XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(252, 'BSIT-SH-3XL', '', '', 'College / BSIT', 'SHINE', '3XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(253, 'BSIT-FO-S', '', '', 'College / BSIT', 'FOUNDATION', 'Small', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(254, 'BSIT-FO-M', '', '', 'College / BSIT', 'FOUNDATION', 'Medium', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(255, 'BSIT-FO-L', '', '', 'College / BSIT', 'FOUNDATION', 'Large', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(256, 'BSIT-FO-XL', '', '', 'College / BSIT', 'FOUNDATION', 'XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(257, 'BSIT-FO-2XL', '', '', 'College / BSIT', 'FOUNDATION', '2XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(258, 'BSIT-FO-3XL', '', '', 'College / BSIT', 'FOUNDATION', '3XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(259, 'BSIT-TA-F-S', '', '', 'College / BSIT', 'TYPE A UNIFORM', 'Small', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(260, 'BSIT-TA-F-M', '', '', 'College / BSIT', 'TYPE A UNIFORM', 'Medium', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(261, 'BSIT-TA-F-L', '', '', 'College / BSIT', 'TYPE A UNIFORM', 'Large', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(262, 'BSIT-TA-F-XL', '', '', 'College / BSIT', 'TYPE A UNIFORM', 'XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(263, 'BSIT-TA-F-2XL', '', '', 'College / BSIT', 'TYPE A UNIFORM', '2XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(264, 'BSIT-TA-F-3XL', '', '', 'College / BSIT', 'TYPE A UNIFORM', '3XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(265, 'BSIT-TA-M-S', '', '', 'College / BSIT', 'TYPE A UNIFORM', 'Small', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(266, 'BSIT-TA-M-M', '', '', 'College / BSIT', 'TYPE A UNIFORM', 'Medium', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(267, 'BSIT-TA-M-L', '', '', 'College / BSIT', 'TYPE A UNIFORM', 'Large', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(268, 'BSIT-TA-M-XL', '', '', 'College / BSIT', 'TYPE A UNIFORM', 'XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(269, 'BSIT-TA-M-2XL', '', '', 'College / BSIT', 'TYPE A UNIFORM', '2XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(270, 'BSIT-TA-M-3XL', '', '', 'College / BSIT', 'TYPE A UNIFORM', '3XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(271, 'BSHM-PE-S', '', '', 'College / BSHM', 'PE UNIFORM', 'Small', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(272, 'BSHM-PE-M', '', '', 'College / BSHM', 'PE UNIFORM', 'Medium', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(273, 'BSHM-PE-L', '', '', 'College / BSHM', 'PE UNIFORM', 'Large', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(274, 'BSHM-PE-XL', '', '', 'College / BSHM', 'PE UNIFORM', 'XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(275, 'BSHM-PE-2XL', '', '', 'College / BSHM', 'PE UNIFORM', '2XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(276, 'BSHM-PE-3XL', '', '', 'College / BSHM', 'PE UNIFORM', '3XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(277, 'BSHM-SH-S', '', '', 'College / BSHM', 'SHINE', 'Small', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(278, 'BSHM-SH-M', '', '', 'College / BSHM', 'SHINE', 'Medium', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(279, 'BSHM-SH-L', '', '', 'College / BSHM', 'SHINE', 'Large', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(280, 'BSHM-SH-XL', '', '', 'College / BSHM', 'SHINE', 'XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(281, 'BSHM-SH-2XL', '', '', 'College / BSHM', 'SHINE', '2XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(282, 'BSHM-SH-3XL', '', '', 'College / BSHM', 'SHINE', '3XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(283, 'BSHM-FO-S', '', '', 'College / BSHM', 'FOUNDATION', 'Small', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(284, 'BSHM-FO-M', '', '', 'College / BSHM', 'FOUNDATION', 'Medium', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(285, 'BSHM-FO-L', '', '', 'College / BSHM', 'FOUNDATION', 'Large', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(286, 'BSHM-FO-XL', '', '', 'College / BSHM', 'FOUNDATION', 'XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(287, 'BSHM-FO-2XL', '', '', 'College / BSHM', 'FOUNDATION', '2XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(288, 'BSHM-FO-3XL', '', '', 'College / BSHM', 'FOUNDATION', '3XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(289, 'BSHM-TA-F-S', '', '', 'College / BSHM', 'TYPE A UNIFORM', 'Small', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(290, 'BSHM-TA-F-M', '', '', 'College / BSHM', 'TYPE A UNIFORM', 'Medium', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(291, 'BSHM-TA-F-L', '', '', 'College / BSHM', 'TYPE A UNIFORM', 'Large', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(292, 'BSHM-TA-F-XL', '', '', 'College / BSHM', 'TYPE A UNIFORM', 'XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', '');
INSERT INTO `uniform_items` (`id`, `item_code`, `report_group`, `pricing_group`, `level_course`, `description`, `size`, `gender`, `selling_area_qty`, `stockroom_qty`, `quantity`, `reorder_level`, `price`, `cost_price`, `status`, `created_at`, `updated_at`, `report_category`) VALUES
(293, 'BSHM-TA-F-2XL', '', '', 'College / BSHM', 'TYPE A UNIFORM', '2XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(294, 'BSHM-TA-F-3XL', '', '', 'College / BSHM', 'TYPE A UNIFORM', '3XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(295, 'BSHM-TA-M-S', '', '', 'College / BSHM', 'TYPE A UNIFORM', 'Small', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(296, 'BSHM-TA-M-M', '', '', 'College / BSHM', 'TYPE A UNIFORM', 'Medium', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(297, 'BSHM-TA-M-L', '', '', 'College / BSHM', 'TYPE A UNIFORM', 'Large', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(298, 'BSHM-TA-M-XL', '', '', 'College / BSHM', 'TYPE A UNIFORM', 'XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(299, 'BSHM-TA-M-2XL', '', '', 'College / BSHM', 'TYPE A UNIFORM', '2XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(300, 'BSHM-TA-M-3XL', '', '', 'College / BSHM', 'TYPE A UNIFORM', '3XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(301, 'BSTM-PE-S', '', '', 'College / BSTM', 'PE UNIFORM', 'Small', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(302, 'BSTM-PE-M', '', '', 'College / BSTM', 'PE UNIFORM', 'Medium', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(303, 'BSTM-PE-L', '', '', 'College / BSTM', 'PE UNIFORM', 'Large', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(304, 'BSTM-PE-XL', '', '', 'College / BSTM', 'PE UNIFORM', 'XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(305, 'BSTM-PE-2XL', '', '', 'College / BSTM', 'PE UNIFORM', '2XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(306, 'BSTM-PE-3XL', '', '', 'College / BSTM', 'PE UNIFORM', '3XL', 'Unisex', 5, 5, 10, 5, 700.00, 400.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(307, 'BSTM-SH-S', '', '', 'College / BSTM', 'SHINE', 'Small', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(308, 'BSTM-SH-M', '', '', 'College / BSTM', 'SHINE', 'Medium', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(309, 'BSTM-SH-L', '', '', 'College / BSTM', 'SHINE', 'Large', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(310, 'BSTM-SH-XL', '', '', 'College / BSTM', 'SHINE', 'XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(311, 'BSTM-SH-2XL', '', '', 'College / BSTM', 'SHINE', '2XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(312, 'BSTM-SH-3XL', '', '', 'College / BSTM', 'SHINE', '3XL', 'Unisex', 5, 5, 10, 5, 360.00, 220.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(313, 'BSTM-FO-S', '', '', 'College / BSTM', 'FOUNDATION', 'Small', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(314, 'BSTM-FO-M', '', '', 'College / BSTM', 'FOUNDATION', 'Medium', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(315, 'BSTM-FO-L', '', '', 'College / BSTM', 'FOUNDATION', 'Large', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(316, 'BSTM-FO-XL', '', '', 'College / BSTM', 'FOUNDATION', 'XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(317, 'BSTM-FO-2XL', '', '', 'College / BSTM', 'FOUNDATION', '2XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(318, 'BSTM-FO-3XL', '', '', 'College / BSTM', 'FOUNDATION', '3XL', 'Unisex', 5, 5, 10, 5, 400.00, 240.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(319, 'BSTM-TA-F-S', '', '', 'College / BSTM', 'TYPE A UNIFORM', 'Small', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(320, 'BSTM-TA-F-M', '', '', 'College / BSTM', 'TYPE A UNIFORM', 'Medium', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(321, 'BSTM-TA-F-L', '', '', 'College / BSTM', 'TYPE A UNIFORM', 'Large', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(322, 'BSTM-TA-F-XL', '', '', 'College / BSTM', 'TYPE A UNIFORM', 'XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(323, 'BSTM-TA-F-2XL', '', '', 'College / BSTM', 'TYPE A UNIFORM', '2XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(324, 'BSTM-TA-F-3XL', '', '', 'College / BSTM', 'TYPE A UNIFORM', '3XL', 'Female', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(325, 'BSTM-TA-M-S', '', '', 'College / BSTM', 'TYPE A UNIFORM', 'Small', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(326, 'BSTM-TA-M-M', '', '', 'College / BSTM', 'TYPE A UNIFORM', 'Medium', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(327, 'BSTM-TA-M-L', '', '', 'College / BSTM', 'TYPE A UNIFORM', 'Large', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(328, 'BSTM-TA-M-XL', '', '', 'College / BSTM', 'TYPE A UNIFORM', 'XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(329, 'BSTM-TA-M-2XL', '', '', 'College / BSTM', 'TYPE A UNIFORM', '2XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', ''),
(330, 'BSTM-TA-M-3XL', '', '', 'College / BSTM', 'TYPE A UNIFORM', '3XL', 'Male', 5, 5, 10, 5, 1100.00, 750.00, 'available', '2026-03-13 06:16:26', '2026-03-13 06:16:26', '');

-- --------------------------------------------------------

--
-- Table structure for table `uniform_transactions`
--

CREATE TABLE `uniform_transactions` (
  `id` int(11) NOT NULL,
  `trans_date` date NOT NULL,
  `student_name` varchar(150) NOT NULL,
  `gender` varchar(20) NOT NULL,
  `level_course` varchar(150) NOT NULL,
  `report_group` varchar(150) NOT NULL DEFAULT '',
  `description` varchar(150) NOT NULL,
  `size` varchar(50) NOT NULL,
  `or_number` varchar(50) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `selling_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `cost_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `profit` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `uniform_transactions`
--

INSERT INTO `uniform_transactions` (`id`, `trans_date`, `student_name`, `gender`, `level_course`, `report_group`, `description`, `size`, `or_number`, `quantity`, `selling_price`, `cost_price`, `profit`, `total_amount`, `created_at`) VALUES
(1, '2026-03-13', 'Elmer Sulitas', 'Unisex', 'College / BSCS', '', 'SHINE', 'Large', '123456', 1, 360.00, 220.00, 140.00, 0.00, '2026-03-13 06:51:10'),
(2, '2026-03-13', 'Elmer Sulitas', 'Male', 'College / BSCS', '', 'TYPE A UNIFORM', '2XL', '123455', 1, 1100.00, 750.00, 350.00, 0.00, '2026-03-13 07:01:43'),
(3, '2026-03-13', 'Elmer Sulitas', 'Male', 'College / BSBA', '', 'TYPE A UNIFORM', '2XL', '1234', 1, 1100.00, 750.00, 350.00, 0.00, '2026-03-13 07:02:17');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) NOT NULL DEFAULT 'staff',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'Business Center Admin', 'admin', '$2y$10$/X9UyHV3UoCJjrT5XaHViOhls..J353q91jzpnJ8rUWquXt2VhCJq', 'admin', '2026-03-11 04:46:44'),
(2, 'Business Center Admin', 'head', '$2y$10$/X9UyHV3UoCJjrT5XaHViOhls..J353q91jzpnJ8rUWquXt2VhCJq', 'head', '2026-03-11 04:46:44');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `claims`
--
ALTER TABLE `claims`
  ADD PRIMARY KEY (`id`),
  ADD KEY `uniform_item_id` (`uniform_item_id`),
  ADD KEY `released_by` (`released_by`),
  ADD KEY `idx_claim_date` (`claim_date`),
  ADD KEY `idx_student_name` (`student_name`),
  ADD KEY `idx_gender` (`gender`),
  ADD KEY `idx_year_level` (`year_level`),
  ADD KEY `idx_course` (`course`),
  ADD KEY `idx_description` (`description`),
  ADD KEY `idx_size` (`size`),
  ADD KEY `idx_or_number` (`or_number`);

--
-- Indexes for table `levels_courses`
--
ALTER TABLE `levels_courses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `stock_in`
--
ALTER TABLE `stock_in`
  ADD PRIMARY KEY (`id`),
  ADD KEY `uniform_item_id` (`uniform_item_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `stock_in_logs`
--
ALTER TABLE `stock_in_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `uniform_item_id` (`uniform_item_id`),
  ADD KEY `stock_date` (`stock_date`);

--
-- Indexes for table `uniform_items`
--
ALTER TABLE `uniform_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `item_code` (`item_code`),
  ADD KEY `idx_gender` (`gender`),
  ADD KEY `idx_size` (`size`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `uniform_transactions`
--
ALTER TABLE `uniform_transactions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `claims`
--
ALTER TABLE `claims`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `levels_courses`
--
ALTER TABLE `levels_courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_in`
--
ALTER TABLE `stock_in`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_in_logs`
--
ALTER TABLE `stock_in_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `uniform_items`
--
ALTER TABLE `uniform_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=331;

--
-- AUTO_INCREMENT for table `uniform_transactions`
--
ALTER TABLE `uniform_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `claims`
--
ALTER TABLE `claims`
  ADD CONSTRAINT `claims_ibfk_1` FOREIGN KEY (`uniform_item_id`) REFERENCES `uniform_items` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `claims_ibfk_2` FOREIGN KEY (`released_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `stock_in`
--
ALTER TABLE `stock_in`
  ADD CONSTRAINT `stock_in_ibfk_1` FOREIGN KEY (`uniform_item_id`) REFERENCES `uniform_items` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `stock_in_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
