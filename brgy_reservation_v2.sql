-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 24, 2026 at 11:09 AM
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
-- Database: `brgy_reservation_v2`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) DEFAULT 'super_admin'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`admin_id`, `email`, `username`, `password`, `role`) VALUES
(1, 'admin@example.com', 'super_admin', '$2y$10$29R70NzUptXRDlZ.AE6Kd.izh.p0oauBxvSuGgI9uPRPIq1mRuw2e', 'super_admin');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `log_id` int(11) NOT NULL,
  `actor_role` enum('super_admin','barangay','user') NOT NULL,
  `actor_id` int(11) NOT NULL,
  `action_type` varchar(50) NOT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`log_id`, `actor_role`, `actor_id`, `action_type`, `details`, `created_at`) VALUES
(1, 'super_admin', 1, 'Login', 'User logged in successfully', '2025-12-09 11:36:31'),
(2, 'barangay', 1, 'Login', 'User logged in successfully', '2025-12-09 11:37:03'),
(3, 'barangay', 1, 'Court Added', 'Added new court: barangay143', '2025-12-09 11:37:46'),
(4, 'barangay', 1, 'Court Updated', 'Updated details for court ID: 1', '2025-12-09 11:37:53'),
(5, 'super_admin', 1, 'Login', 'User logged in successfully', '2025-12-09 11:38:01'),
(6, 'user', 1, 'Login', 'User logged in successfully', '2025-12-09 11:38:19'),
(7, 'user', 1, 'Login', 'User logged in successfully', '2025-12-09 11:39:03'),
(8, 'user', 1, 'Login', 'User logged in successfully', '2025-12-09 11:39:44'),
(9, 'user', 1, 'Reservation Created', 'Requested Court ID: 1 for 2025-12-16', '2025-12-09 11:39:55'),
(10, 'user', 1, 'Login', 'User logged in successfully', '2025-12-09 11:40:41'),
(11, 'user', 1, 'Reservation Created', 'Requested Court ID: 1 for 2026-01-09', '2025-12-09 11:40:53'),
(12, 'user', 1, 'Reservation Created', 'Requested Court ID: 1 for 2025-12-10', '2025-12-09 11:41:14'),
(13, 'user', 1, 'Reservation Created', 'Requested Court ID: 1 for 2025-12-17', '2025-12-09 11:41:37'),
(14, 'user', 1, 'Reservation Created', 'Requested Court ID: 1 for 2025-12-30', '2025-12-09 11:42:06'),
(15, 'user', 1, 'Reservation Created', 'Requested Court ID: 1 for 2025-12-18', '2025-12-09 11:42:40'),
(16, 'user', 1, 'Reservation Created', 'Requested Court ID: 1 for 2026-01-01', '2025-12-09 11:42:54'),
(17, 'user', 1, 'Reservation Created', 'Requested Court ID: 1 for 2025-12-27', '2025-12-09 11:43:12'),
(18, 'user', 1, 'Reservation Created', 'Requested Court ID: 1 for 2025-12-31', '2025-12-09 11:43:24'),
(19, 'user', 1, 'Reservation Created', 'Requested Court ID: 1 for 2026-01-06', '2025-12-09 11:43:35'),
(20, 'barangay', 1, 'Login', 'User logged in successfully', '2025-12-09 11:44:25'),
(21, 'user', 2, 'Login', 'User logged in successfully', '2025-12-09 11:45:27'),
(22, 'user', 2, 'Reservation Created', 'Requested Court ID: 1 for 2025-12-10', '2025-12-09 11:45:59'),
(23, 'barangay', 1, 'Reservation Approved', 'Approved Reservation #11 for Court: barangay123', '2025-12-09 11:46:11'),
(24, 'user', 2, 'Payment Made', 'Paid P500.00 for Reservation #11', '2025-12-09 11:46:40'),
(25, 'super_admin', 1, 'Login', 'User logged in successfully', '2025-12-09 11:47:12'),
(26, 'user', 1, 'Login', 'User logged in successfully', '2025-12-09 11:47:43'),
(27, 'barangay', 1, 'Login', 'User logged in successfully', '2025-12-09 11:49:56'),
(28, 'barangay', 1, 'Court Updated', 'Updated details for court ID: 1', '2025-12-09 11:50:12'),
(29, 'barangay', 1, 'Court Deleted', 'Deleted court ID: 1', '2025-12-09 11:50:18'),
(30, 'super_admin', 1, 'Login', 'User logged in successfully', '2025-12-09 11:55:06'),
(31, 'super_admin', 1, 'Password Reset', 'Forced password reset for barangay ID: 1', '2025-12-09 11:55:36'),
(32, 'user', 2, 'Login', 'User logged in successfully', '2025-12-21 11:58:11'),
(33, 'super_admin', 1, 'Login', 'User logged in successfully', '2025-12-21 11:58:21'),
(34, 'super_admin', 1, 'Status Change', 'Set barangays #1 status to archived', '2025-12-21 12:06:01'),
(35, 'super_admin', 1, 'Status Change', 'Set barangays #1 status to active', '2025-12-21 12:06:04'),
(36, 'user', 1, 'Login', 'User logged in successfully', '2025-12-21 12:07:17'),
(37, 'super_admin', 1, 'Login', 'User logged in successfully', '2025-12-21 12:09:20'),
(38, 'barangay', 2, 'Login', 'User logged in successfully', '2025-12-21 12:10:00'),
(39, 'barangay', 2, 'Court Added', 'Added new court: sampaloc court', '2025-12-21 12:13:20'),
(40, 'barangay', 2, 'Court Added', 'Added new court: body', '2025-12-21 12:15:03'),
(41, 'barangay', 2, 'Court Updated', 'Updated details for court ID: 3', '2025-12-21 12:41:52'),
(42, 'user', 1, 'Login', 'User logged in successfully', '2025-12-21 12:42:14'),
(43, 'user', 1, 'Reservation Created', 'Requested Court ID: 3 for 2026-01-01', '2025-12-21 12:42:27'),
(44, 'barangay', 2, 'Login', 'User logged in successfully', '2025-12-21 12:42:37'),
(45, 'barangay', 2, 'Reservation Approved', 'Approved #12 for 143 court', '2025-12-21 12:51:33'),
(46, 'user', 1, 'Login', 'User logged in successfully', '2025-12-21 12:51:46'),
(47, 'user', 1, 'Payment Made', 'Paid P500.00 for Reservation #12', '2025-12-21 12:51:50'),
(48, 'barangay', 2, 'Login', 'User logged in successfully', '2025-12-21 12:52:01'),
(49, 'super_admin', 1, 'Login', 'User logged in successfully', '2025-12-21 12:54:31'),
(50, 'user', 1, 'Login', 'User logged in successfully', '2025-12-21 13:09:48'),
(51, 'user', 1, 'Reservation Cancelled', 'Cancelled #12', '2025-12-21 13:09:58'),
(52, 'user', 1, 'Refund Requested', 'Requested refund #12', '2025-12-21 13:16:02'),
(53, 'barangay', 2, 'Login', 'User logged in successfully', '2025-12-21 13:16:12'),
(54, 'barangay', 2, 'Refund Processed', 'Refunded #12', '2025-12-21 13:16:44'),
(55, 'user', 1, 'Login', 'User logged in successfully', '2025-12-21 13:18:09'),
(56, 'user', 1, 'Reservation Created', 'Court ID: 3 for 2025-12-30', '2025-12-21 13:18:17'),
(57, 'barangay', 2, 'Login', 'User logged in successfully', '2025-12-21 13:18:28'),
(58, 'barangay', 2, 'Approved', 'Approved #13', '2025-12-21 13:18:32'),
(59, 'user', 1, 'Login', 'User logged in successfully', '2025-12-21 13:18:41'),
(60, 'user', 1, 'Payment Made', 'Paid #13', '2025-12-21 13:18:45'),
(61, 'barangay', 2, 'Login', 'User logged in successfully', '2025-12-21 13:18:57'),
(62, 'barangay', 2, 'Force Refund', 'Cancelled & Refunded #13', '2025-12-21 13:19:04'),
(63, 'super_admin', 1, 'Login', 'User logged in successfully', '2025-12-21 13:20:55'),
(64, 'barangay', 2, 'Login', 'User logged in successfully', '2025-12-21 13:37:24'),
(65, 'super_admin', 1, 'Login', 'User logged in successfully', '2025-12-21 13:38:04'),
(66, 'user', 1, 'Login', 'User logged in successfully', '2025-12-21 14:14:05'),
(67, 'user', 1, 'Reservation Created', 'Court ID: 2 for 2025-12-23', '2025-12-21 14:14:17'),
(68, 'barangay', 2, 'Login', 'User logged in successfully', '2025-12-21 14:14:29'),
(69, 'barangay', 2, 'Approved', 'Approved #14', '2025-12-21 14:14:42'),
(70, 'user', 1, 'Login', 'User logged in successfully', '2025-12-21 14:14:48'),
(71, 'user', 1, 'Payment Made', 'Paid #14', '2025-12-21 14:14:59'),
(72, 'super_admin', 1, 'Login', 'User logged in successfully', '2025-12-21 14:15:11'),
(73, 'barangay', 2, 'Login', 'User logged in successfully', '2026-01-13 09:20:46'),
(74, 'super_admin', 1, 'Login', 'User logged in successfully', '2026-01-13 09:21:03'),
(75, 'super_admin', 1, 'Login', 'User logged in successfully', '2026-01-13 10:18:43'),
(76, 'super_admin', 1, 'Password Reset', 'Forced password reset for barangay ID: 2', '2026-01-13 11:14:15'),
(77, 'super_admin', 1, 'Login', 'User logged in successfully', '2026-01-13 11:20:14'),
(78, 'super_admin', 1, 'Update Barangay Info', 'Updated info for Barangay #9', '2026-01-13 11:24:00'),
(79, 'super_admin', 1, 'Status Change', 'Set users #1 status to archived', '2026-01-13 11:27:53'),
(80, 'super_admin', 1, 'Status Change', 'Set users #1 status to active', '2026-01-13 11:27:59'),
(81, 'super_admin', 1, 'Status Change', 'Set users #2 status to banned', '2026-01-13 11:35:20'),
(82, 'super_admin', 1, 'Status Change', 'Set users #2 status to active', '2026-01-13 11:35:26'),
(83, 'super_admin', 1, 'Login', 'User logged in successfully', '2026-01-13 11:36:34'),
(84, 'super_admin', 1, 'Status Change', 'Set users #2 status to banned', '2026-01-13 11:38:53'),
(85, 'super_admin', 1, 'Status Change', 'Set users #2 status to active', '2026-01-13 11:39:13'),
(86, 'user', 1, 'Login', 'User logged in successfully', '2026-01-20 10:06:01'),
(87, 'user', 1, 'Reservation Created', 'Court ID: 2 for 2026-12-27', '2026-01-20 10:06:48');

-- --------------------------------------------------------

--
-- Table structure for table `barangays`
--

CREATE TABLE `barangays` (
  `barangay_id` int(11) NOT NULL,
  `barangay_name` varchar(100) NOT NULL,
  `captain_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `proof_document` varchar(255) DEFAULT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `account_status` enum('active','suspended','archived') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `failed_login_attempts` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `barangays`
--

INSERT INTO `barangays` (`barangay_id`, `barangay_name`, `captain_name`, `email`, `password`, `contact_number`, `proof_document`, `is_verified`, `account_status`, `created_at`) VALUES
(2, 'Barangay143', 'Belen', 'belen@gmail.com', '$2y$10$P2nS/AqmOX5uljxi5ybGW.9KC7qmJwRQeHI76GM7McOD1KPeW8nGO', NULL, 'proof_1766318941.jpg', 1, 'active', '2025-12-21 12:09:01'),
(3, 'Barangay143', 'Belen', 'belen1@gmail.com', '$2y$10$NnFO2ee9XWn9pXlGSJhMueOx7cyoDUSW0o712.q0.CZUv6VW9944S', NULL, 'proof_1768302809.jpg', 1, 'active', '2026-01-13 11:13:29'),
(5, 'Barangay123', '124124', 'elykkyle142@gmail.com', '$2y$10$FsIPa4GzuuSuU1Bn9Zgza.rvcHkKTi3dp.O0bcisaZBsP1zZ1Kfye', NULL, 'proof_1768302842.jpg', 1, 'active', '2026-01-13 11:14:02'),
(7, '1125', 'asdasd', 'asdasdas@mail.com', '$2y$10$bYWz3uQdhz68/w5h9RyUb.OPlZvmmW.NkIhP/ByC7SmyXBvnNsyV6', NULL, 'proof_1768302887.jpg', 1, 'active', '2026-01-13 11:14:47'),
(9, 'kyle12', 'kyle123', 'kyle@gmail.com', '$2y$10$pmenRpYvYsoGqvEkxj1KzeTQ5tA1cl/lu1Tf8SKF0AFl6x0OHkXQu', NULL, 'proof_1768303339.png', 1, 'active', '2026-01-13 11:22:19'),
(12, 'test1', 'testtest', '123@gmail.com', '$2y$10$WexOE3BDvaCtj2CP4/vxcu8COM3jHHI2sQTna8pOujDlkslSdqmGC', NULL, 'proof_1768304155.png', 1, 'active', '2026-01-13 11:35:55'),
(13, 'test2', 'test2', 'test2@gmail.com', '$2y$10$UIbVttYn4C7SZcWEAEBZsecoogvJkC.jdt9o387SZ1LDXrrIdBdfy', NULL, 'proof_1768304188.png', 1, 'active', '2026-01-13 11:36:28'),
(14, 'test3', 'test3', 'test3@gmail.com', '$2y$10$RKQkj.EYNEgaXdwXi0FDBu5u2gvBDKNVglaQgUhPy7L3cfWWMd9FS', NULL, 'proof_1768304253.png', 0, 'active', '2026-01-13 11:37:33');

-- --------------------------------------------------------

--
-- Table structure for table `courts`
--

CREATE TABLE `courts` (
  `court_id` int(11) NOT NULL,
  `barangay_id` int(11) NOT NULL,
  `court_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `court_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courts`
--

INSERT INTO `courts` (`court_id`, `barangay_id`, `court_name`, `description`, `court_image`, `created_at`) VALUES
(2, 2, 'sampaloc court', 'asdasda', '1766319200_d63d09b351.jpg', '2025-12-21 12:13:20'),
(3, 2, '143 court', 'sabak', '1766320912_0c07a565c6.jpg', '2025-12-21 12:15:03');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `barangay_id` int(11) DEFAULT NULL,
  `title` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `barangay_id`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 2, NULL, 'Reservation Approved', 'Your reservation #11 has been approved! Fee: P500.00. Please pay in your history page.', 0, '2025-12-09 11:46:11'),
(2, 1, NULL, 'Reservation Approved', 'Your reservation #12 is approved! Please pay P500.00.', 0, '2025-12-21 12:51:33');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(100) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_reset_tokens`
--

INSERT INTO `password_reset_tokens` (`email`, `token`, `created_at`) VALUES
('belen@gmail.com', '32b11f9fc6a867ff53eb338c267c274914b085f226ebf4a39e6cbe331660f2a0', '2025-12-21 12:07:38'),
('elykkyle14@gmail.com', 'a731ec7ee8315637fe53b7df64d249a21529d1ec5360eff2c0744f9865146739', '2026-01-20 10:17:53');

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `reservation_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `court_id` int(11) NOT NULL,
  `reservation_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `status` enum('pending','approved','rejected','cancelled') DEFAULT 'pending',
  `rejection_reason` varchar(255) DEFAULT NULL,
  `purpose` varchar(255) DEFAULT NULL,
  `payment_status` enum('pending','unpaid','paid','refund_requested','refunded') DEFAULT 'pending',
  `refund_proof` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` (`reservation_id`, `user_id`, `court_id`, `reservation_date`, `start_time`, `end_time`, `status`, `rejection_reason`, `purpose`, `payment_status`, `refund_proof`, `created_at`) VALUES
(12, 1, 3, '2025-12-22', '08:00:00', '10:00:00', 'cancelled', NULL, 'asdasda', 'refunded', 'uploads/refunds/1766323004_el nido palawan.jpg', '2025-12-21 12:42:27'),
(13, 1, 3, '2025-12-30', '08:00:00', '10:00:00', 'cancelled', NULL, 'asdasdasd', 'refunded', 'uploads/refunds/1766323144_FORCE_london.jpg', '2025-12-21 13:18:17'),
(14, 1, 2, '2025-12-23', '10:00:00', '12:00:00', 'approved', NULL, 'asdasd', 'paid', NULL, '2025-12-21 14:14:17'),
(15, 1, 2, '2026-12-27', '08:00:00', '10:00:00', 'pending', NULL, 'baskektball', 'pending', NULL, '2026-01-20 10:06:48');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `account_status` enum('active','banned','archived') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `failed_login_attempts` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `first_name`, `last_name`, `email`, `password`, `contact_number`, `account_status`, `created_at`) VALUES
(1, 'Jhon Kyle', 'Canlapan', 'elykkyle14@gmail.com', '$2y$10$DL51X5g/yFG90wZYL0Y2luh21D4qwFAUTuHnkriaHB6uFR4z6zB3u', NULL, 'active', '2025-12-09 11:35:53'),
(2, 'Jhon Kyle', 'Canlapan', 'elykkyle66@gmail.com', '$2y$10$LCd3TUGyvQLMRbtB/8nI7ekdOU/d1uM3IOsxaBgVBthaCTNO6uu.u', NULL, 'active', '2025-12-09 11:45:15');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`log_id`);

--
-- Indexes for table `barangays`
--
ALTER TABLE `barangays`
  ADD PRIMARY KEY (`barangay_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `courts`
--
ALTER TABLE `courts`
  ADD PRIMARY KEY (`court_id`),
  ADD KEY `barangay_id` (`barangay_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `barangay_id` (`barangay_id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`reservation_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `court_id` (`court_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=88;

--
-- AUTO_INCREMENT for table `barangays`
--
ALTER TABLE `barangays`
  MODIFY `barangay_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `courts`
--
ALTER TABLE `courts`
  MODIFY `court_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `reservation_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `courts`
--
ALTER TABLE `courts`
  ADD CONSTRAINT `courts_ibfk_1` FOREIGN KEY (`barangay_id`) REFERENCES `barangays` (`barangay_id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`barangay_id`) REFERENCES `barangays` (`barangay_id`) ON DELETE CASCADE;

--
-- Constraints for table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reservations_ibfk_2` FOREIGN KEY (`court_id`) REFERENCES `courts` (`court_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
