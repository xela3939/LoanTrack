-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 04, 2026 at 04:39 PM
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
-- Database: `loantrack`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `equipment_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `duration_days` int(11) NOT NULL,
  `approval_status` enum('Pending','Approved','Collected','Returned','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
  `request_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `collected_at` timestamp NULL DEFAULT NULL,
  `actual_return_date` date DEFAULT NULL,
  `admin_notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `equipment_id`, `start_date`, `end_date`, `duration_days`, `approval_status`, `request_date`, `collected_at`, `actual_return_date`, `admin_notes`) VALUES
(1, 2, 1, '2026-05-13', '2026-05-17', 4, 'Pending', '2026-05-11 13:14:11', NULL, NULL, NULL),
(2, 3, 7, '2026-05-12', '2026-05-16', 4, 'Pending', '2026-05-11 12:14:11', NULL, NULL, NULL),
(3, 4, 13, '2026-05-14', '2026-05-16', 2, 'Pending', '2026-05-11 14:14:11', NULL, NULL, NULL),
(4, 2, 3, '2026-05-11', '2026-05-16', 5, 'Approved', '2026-05-10 15:14:11', NULL, NULL, 'Approved for classroom presentation.'),
(5, 3, 9, '2026-05-12', '2026-05-18', 6, 'Approved', '2026-05-11 12:14:11', NULL, NULL, 'Approved for department event.'),
(6, 3, 4, '2026-05-07', '2026-05-14', 7, 'Collected', '2026-05-05 15:14:11', '2026-05-07 15:14:11', NULL, NULL),
(7, 2, 16, '2026-05-08', '2026-05-15', 7, 'Collected', '2026-05-06 15:14:11', '2026-05-08 15:14:11', NULL, NULL),
(8, 4, 6, '2026-05-03', '2026-05-06', 3, 'Collected', '2026-05-01 15:14:11', '2026-05-03 15:14:11', NULL, NULL),
(9, 2, 3, '2026-05-01', '2026-05-08', 7, 'Collected', '2026-04-29 15:14:11', '2026-05-01 15:14:11', NULL, NULL),
(10, 3, 15, '2026-05-01', '2026-05-04', 3, 'Collected', '2026-04-29 15:14:11', '2026-05-01 15:14:11', NULL, NULL),
(11, 2, 12, '2026-05-03', '2026-05-07', 4, 'Collected', '2026-05-01 15:14:11', '2026-05-03 15:14:11', NULL, NULL),
(12, 3, 11, '2026-04-27', '2026-05-04', 7, 'Returned', '2026-04-25 15:14:11', '2026-04-27 15:14:11', '2026-05-04', NULL),
(13, 4, 14, '2026-05-01', '2026-05-08', 7, 'Returned', '2026-04-29 15:14:11', '2026-05-01 15:14:11', '2026-05-08', NULL),
(14, 2, 13, '2026-04-29', '2026-05-06', 7, 'Returned', '2026-04-27 15:14:11', '2026-04-29 15:14:11', '2026-05-04', NULL),
(15, 3, 2, '2026-04-21', '2026-04-28', 7, 'Returned', '2026-04-19 15:14:11', '2026-04-21 15:14:11', '2026-05-01', 'Returned 3 days late.'),
(16, 4, 8, '2026-04-23', '2026-04-30', 7, 'Returned', '2026-04-21 15:14:11', '2026-04-23 15:14:11', '2026-05-02', 'Returned 2 days late.'),
(17, 3, 10, '2026-05-16', '2026-05-21', 5, 'Rejected', '2026-05-09 15:14:11', NULL, NULL, 'Item is under maintenance and marked Unavailable.'),
(18, 4, 1, '2026-05-12', '2026-05-15', 3, 'Rejected', '2026-05-08 15:14:11', NULL, NULL, 'Equipment already reserved for a scheduled class on those dates.'),
(19, 2, 14, '2026-05-18', '2026-05-20', 2, 'Cancelled', '2026-05-10 15:14:11', NULL, NULL, 'Cancelled by staff member.');

-- --------------------------------------------------------

--
-- Table structure for table `equipment`
--

CREATE TABLE `equipment` (
  `id` int(11) NOT NULL,
  `equipment_name` varchar(150) NOT NULL,
  `category` enum('PC','Laptop','Projector','Controller','Games Console','Other') NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('Available','Pending Approval','Booked','In Disinfection','Unavailable') NOT NULL DEFAULT 'Available',
  `next_available_date` date DEFAULT NULL,
  `asset_code` varchar(50) DEFAULT NULL,
  `barcode` varchar(50) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `equipment`
--

INSERT INTO `equipment` (`id`, `equipment_name`, `category`, `description`, `status`, `next_available_date`, `asset_code`, `barcode`, `created_at`) VALUES
(1, 'Dell Latitude 5520', 'Laptop', '15.6\" FHD laptop, Intel i5 11th Gen, 16GB RAM, 512GB SSD.', 'Available', NULL, 'NCG-LAP-001', '1', '2026-05-11 15:14:11'),
(2, 'Dell Latitude 5520 B', 'Laptop', '15.6\" FHD laptop, Intel i5 11th Gen, 16GB RAM, 256GB SSD.', 'Available', NULL, 'NCG-LAP-002', '1', '2026-05-11 15:14:11'),
(3, 'HP EliteBook 840', 'Laptop', '14\" FHD, Intel i7 10th Gen, 16GB RAM, 512GB SSD.', 'Booked', '2026-05-16', 'NCG-LAP-003', '1', '2026-05-11 15:14:11'),
(4, 'Lenovo ThinkPad X1', 'Laptop', '14\" 4K, Intel i7 12th Gen, 32GB RAM, 1TB SSD.', 'Booked', '2026-05-14', 'NCG-LAP-004', '1', '2026-05-11 15:14:11'),
(5, 'Desktop PC Station 1', 'PC', 'Intel i7, 32GB RAM, NVIDIA GTX 1080, dual monitor.', 'Available', NULL, 'NCG-PC-001', '1', '2026-05-11 15:14:11'),
(6, 'Desktop PC Station 2', 'PC', 'Intel i5, 16GB RAM, suitable for office tasks.', 'Booked', '2026-05-06', 'NCG-PC-002', '1', '2026-05-11 15:14:11'),
(7, 'Desktop PC Station 3', 'PC', 'Intel i7, 32GB RAM, 4K display, graphic work.', 'Available', NULL, 'NCG-PC-003', '1', '2026-05-11 15:14:11'),
(8, 'Epson EB-X41 Projector', 'Projector', '3600 lumens XGA projector. HDMI and VGA.', 'Available', NULL, 'NCG-PRJ-001', '1', '2026-05-11 15:14:11'),
(9, 'BenQ MX550 Projector', 'Projector', '3600 lumens XGA projector. Compact and portable.', 'Booked', '2026-05-18', 'NCG-PRJ-002', '1', '2026-05-11 15:14:11'),
(10, 'Sony 4K Projector', 'Projector', '4K HDR laser projector, 5000 lumens.', 'Unavailable', NULL, 'NCG-PRJ-003', '1', '2026-05-11 15:14:11'),
(11, 'Xbox Series X Controller', 'Controller', 'Official Microsoft Xbox Series X wireless controller.', 'Available', NULL, 'NCG-CTL-001', '1', '2026-05-11 15:14:11'),
(12, 'PlayStation 5 Controller', 'Controller', 'Official Sony DualSense PS5 wireless controller.', 'Booked', '2026-05-07', 'NCG-CTL-002', '1', '2026-05-11 15:14:11'),
(13, 'Nintendo Switch Pro Ctrl', 'Controller', 'Official Nintendo Switch Pro Controller.', 'Available', NULL, 'NCG-CTL-003', '1', '2026-05-11 15:14:11'),
(14, 'PlayStation 5 Console', 'Games Console', 'Sony PS5 Disc Edition with 2 controllers and HDMI.', 'Available', NULL, 'NCG-CON-001', '1', '2026-05-11 15:14:11'),
(15, 'Xbox Series X Console', 'Games Console', 'Microsoft Xbox Series X with 2 controllers and HDMI.', 'Booked', '2026-05-04', 'NCG-CON-002', '1', '2026-05-11 15:14:11'),
(16, 'Nintendo Switch OLED', 'Games Console', 'Nintendo Switch OLED with dock, Joy-Cons, carry case.', 'Booked', '2026-05-15', 'NCG-CON-003', '1', '2026-05-11 15:14:11');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','danger') NOT NULL DEFAULT 'info',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `message`, `type`, `is_read`, `created_at`) VALUES
(1, 1, 'New booking request: Alice Johnson requested \"Dell Latitude 5520\". Awaiting your approval.', 'info', 0, '2026-05-11 15:14:51'),
(2, 1, 'New booking request: Bob Williams requested \"Desktop PC Station 3\". Awaiting your approval.', 'info', 0, '2026-05-11 15:14:51'),
(3, 1, 'New booking request: David Smith requested \"Nintendo Switch Pro Ctrl\". Awaiting your approval.', 'info', 0, '2026-05-11 15:14:51'),
(4, 1, 'Overdue: Alice Johnson has not returned \"HP EliteBook 840\" (due: 2026-05-08, 3 day(s) overdue).', 'danger', 0, '2026-05-11 15:14:51'),
(5, 1, 'Overdue: Alice Johnson has not returned \"PlayStation 5 Controller\" (due: 2026-05-07, 4 day(s) overdue).', 'danger', 0, '2026-05-11 15:14:51'),
(6, 1, 'Overdue: Bob Williams has not returned \"Xbox Series X Console\" (due: 2026-05-04, 7 day(s) overdue).', 'danger', 0, '2026-05-11 15:14:51'),
(7, 1, 'Overdue: David Smith has not returned \"Desktop PC Station 2\" (due: 2026-05-06, 5 day(s) overdue).', 'danger', 0, '2026-05-11 15:14:51'),
(11, 2, 'OVERDUE: Your loan of \"HP EliteBook 840\" was due back on 2026-05-08 (3 day(s) ago). Please return it immediately.', 'danger', 0, '2026-05-11 15:15:59'),
(12, 2, 'OVERDUE: Your loan of \"PlayStation 5 Controller\" was due back on 2026-05-07 (4 day(s) ago). Please return it immediately.', 'danger', 0, '2026-05-11 15:15:59'),
(13, 2, 'Your booking for \"HP EliteBook 840\" (from 2026-05-11) has been approved. Please collect it from the equipment office.', 'success', 0, '2026-05-11 15:15:59'),
(14, 1, 'Overdue: Alice Johnson has not returned \"Nintendo Switch OLED\" (due: 2026-05-15, 20 day(s) overdue).', 'danger', 0, '2026-06-04 14:31:14'),
(15, 1, 'Overdue: Alice Johnson has not returned \"HP EliteBook 840\" (due: 2026-05-08, 27 day(s) overdue).', 'danger', 0, '2026-06-04 14:31:14'),
(16, 1, 'Overdue: Alice Johnson has not returned \"PlayStation 5 Controller\" (due: 2026-05-07, 28 day(s) overdue).', 'danger', 0, '2026-06-04 14:31:14'),
(17, 1, 'Overdue: Bob Williams has not returned \"Lenovo ThinkPad X1\" (due: 2026-05-14, 21 day(s) overdue).', 'danger', 0, '2026-06-04 14:31:14'),
(18, 1, 'Overdue: Bob Williams has not returned \"Xbox Series X Console\" (due: 2026-05-04, 31 day(s) overdue).', 'danger', 0, '2026-06-04 14:31:14'),
(19, 1, 'Overdue: David Smith has not returned \"Desktop PC Station 2\" (due: 2026-05-06, 29 day(s) overdue).', 'danger', 0, '2026-06-04 14:31:14'),
(20, 2, 'OVERDUE: Your loan of \"Nintendo Switch OLED\" was due back on 2026-05-15 (20 day(s) ago). Please return it immediately.', 'danger', 0, '2026-06-04 14:32:13'),
(21, 2, 'OVERDUE: Your loan of \"HP EliteBook 840\" was due back on 2026-05-08 (27 day(s) ago). Please return it immediately.', 'danger', 0, '2026-06-04 14:32:13'),
(22, 2, 'OVERDUE: Your loan of \"PlayStation 5 Controller\" was due back on 2026-05-07 (28 day(s) ago). Please return it immediately.', 'danger', 0, '2026-06-04 14:32:13'),
(23, 3, 'OVERDUE: Your loan of \"Lenovo ThinkPad X1\" was due back on 2026-05-14 (21 day(s) ago). Please return it immediately.', 'danger', 0, '2026-06-04 14:34:23'),
(24, 3, 'OVERDUE: Your loan of \"Xbox Series X Console\" was due back on 2026-05-04 (31 day(s) ago). Please return it immediately.', 'danger', 0, '2026-06-04 14:34:23'),
(25, 4, 'OVERDUE: Your loan of \"Desktop PC Station 2\" was due back on 2026-05-06 (29 day(s) ago). Please return it immediately.', 'danger', 0, '2026-06-04 14:38:37');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('staff','admin') NOT NULL DEFAULT 'staff',
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `role`, `must_change_password`, `created_at`) VALUES
(1, 'Admin User', 'admin@ncg.ac.uk', '$2y$10$DZ7KEeEfrF6E8/R.U098u.PYTLWzV/e6FADC5XVB1akd5XEY2c2N.', 'admin', 0, '2026-05-11 15:14:11'),
(2, 'Alice Johnson', 'alice@ncg.ac.uk', '$2y$10$.lHGoMwj3bqilayoOrIxKuYPVM2gOrk6KDWPlBZWlebhBFF6g.ZSm', 'staff', 0, '2026-05-11 15:14:11'),
(3, 'Bob Williams', 'bob@ncg.ac.uk', '$2y$10$N0eNsyC29nSTTWkXJ31Yg.IEKjCZBnQUfT0XgGF8CAZ92kIo3gpGi', 'staff', 0, '2026-05-11 15:14:11'),
(4, 'David Smith', 'david@ncg.ac.uk', '$2y$10$el/yDw4MajUp6MI8ikMuRucU22l4IknF2w7Q4jw8jq4l2c.G5Yh5G', 'staff', 0, '2026-05-11 15:14:11');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `equipment_id` (`equipment_id`);

--
-- Indexes for table `equipment`
--
ALTER TABLE `equipment`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `asset_code` (`asset_code`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `equipment`
--
ALTER TABLE `equipment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
