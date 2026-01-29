-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 04, 2025 at 05:14 PM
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
-- Database: `classic_beauty_halaba`
--

-- --------------------------------------------------------

--
-- Table structure for table `analytics`
--

CREATE TABLE `analytics` (
  `id` int(11) NOT NULL,
  `metric` varchar(100) NOT NULL,
  `value` decimal(10,2) NOT NULL,
  `recorded_date` date DEFAULT curdate(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `analytics`
--

INSERT INTO `analytics` (`id`, `metric`, `value`, `recorded_date`, `created_at`) VALUES
(1, 'enrollment_rate', 0.75, '2025-12-04', '2025-12-04 13:17:19'),
(2, 'attendance_rate', 0.94, '2025-12-04', '2025-12-04 13:17:19'),
(3, 'payment_compliance', 0.85, '2025-12-04', '2025-12-04 13:17:19'),
(4, 'course_completion', 0.82, '2025-12-04', '2025-12-04 13:17:19');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `attendance_date` date DEFAULT curdate(),
  `status` enum('present','absent','late') DEFAULT 'absent',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `student_id`, `course_id`, `attendance_date`, `status`, `created_at`) VALUES
(1, 1, 3, '2025-12-04', 'present', '2025-12-04 13:20:03'),
(2, 1, 3, '2025-12-05', 'present', '2025-12-04 13:20:03'),
(3, 1, 3, '2025-12-06', 'absent', '2025-12-04 13:20:03'),
(4, 1, 3, '2025-12-07', 'absent', '2025-12-04 13:20:03'),
(5, 1, 3, '2025-12-08', 'absent', '2025-12-04 13:20:03'),
(6, 1, 3, '2025-12-09', 'absent', '2025-12-04 13:20:03'),
(7, 1, 3, '2025-12-10', 'absent', '2025-12-04 13:20:03'),
(8, 1, 3, '2025-12-11', 'absent', '2025-12-04 13:20:03'),
(9, 1, 3, '2025-12-12', 'absent', '2025-12-04 13:20:03'),
(10, 1, 3, '2025-12-13', 'absent', '2025-12-04 13:20:03'),
(11, 1, 3, '2025-12-14', 'absent', '2025-12-04 13:20:03'),
(12, 1, 3, '2025-12-15', 'absent', '2025-12-04 13:20:03'),
(13, 1, 3, '2025-12-16', 'absent', '2025-12-04 13:20:03'),
(14, 1, 3, '2025-12-17', 'absent', '2025-12-04 13:20:03'),
(15, 1, 3, '2025-12-18', 'absent', '2025-12-04 13:20:03'),
(16, 1, 3, '2025-12-19', 'absent', '2025-12-04 13:20:03'),
(17, 1, 3, '2025-12-20', 'absent', '2025-12-04 13:20:03'),
(18, 1, 3, '2025-12-21', 'absent', '2025-12-04 13:20:03'),
(19, 1, 3, '2025-12-22', 'absent', '2025-12-04 13:20:03'),
(20, 1, 3, '2025-12-23', 'absent', '2025-12-04 13:20:03'),
(21, 1, 3, '2025-12-24', 'absent', '2025-12-04 13:20:03'),
(22, 1, 3, '2025-12-25', 'absent', '2025-12-04 13:20:03'),
(23, 1, 3, '2025-12-26', 'absent', '2025-12-04 13:20:03'),
(24, 1, 3, '2025-12-27', 'absent', '2025-12-04 13:20:03'),
(25, 1, 3, '2025-12-28', 'absent', '2025-12-04 13:20:03'),
(26, 1, 3, '2025-12-29', 'absent', '2025-12-04 13:20:03'),
(27, 1, 3, '2025-12-30', 'absent', '2025-12-04 13:20:03'),
(28, 1, 3, '2025-12-31', 'absent', '2025-12-04 13:20:03'),
(29, 1, 3, '2026-01-01', 'absent', '2025-12-04 13:20:03'),
(30, 1, 3, '2026-01-02', 'absent', '2025-12-04 13:20:03'),
(31, 1, 3, '2026-01-03', 'absent', '2025-12-04 13:20:03'),
(32, 1, 3, '2026-01-04', 'absent', '2025-12-04 13:20:03'),
(33, 1, 3, '2026-01-05', 'absent', '2025-12-04 13:20:03'),
(34, 1, 3, '2026-01-06', 'absent', '2025-12-04 13:20:03'),
(35, 1, 3, '2026-01-07', 'absent', '2025-12-04 13:20:03'),
(36, 1, 3, '2026-01-08', 'absent', '2025-12-04 13:20:03'),
(37, 1, 3, '2026-01-09', 'absent', '2025-12-04 13:20:03'),
(38, 1, 3, '2026-01-10', 'absent', '2025-12-04 13:20:03'),
(39, 1, 3, '2026-01-11', 'absent', '2025-12-04 13:20:03'),
(40, 1, 3, '2026-01-12', 'absent', '2025-12-04 13:20:03'),
(41, 1, 3, '2026-01-13', 'absent', '2025-12-04 13:20:03'),
(42, 1, 3, '2026-01-14', 'absent', '2025-12-04 13:20:03'),
(43, 1, 3, '2026-01-15', 'absent', '2025-12-04 13:20:03'),
(44, 1, 3, '2026-01-16', 'absent', '2025-12-04 13:20:03'),
(45, 1, 3, '2026-01-17', 'absent', '2025-12-04 13:20:03'),
(46, 1, 1, '2025-12-04', 'absent', '2025-12-04 13:20:03'),
(47, 1, 1, '2025-12-05', 'absent', '2025-12-04 13:20:03'),
(48, 1, 1, '2025-12-06', 'absent', '2025-12-04 13:20:03'),
(49, 1, 1, '2025-12-07', 'absent', '2025-12-04 13:20:03'),
(50, 1, 1, '2025-12-08', 'absent', '2025-12-04 13:20:03'),
(51, 1, 1, '2025-12-09', 'absent', '2025-12-04 13:20:03'),
(52, 1, 1, '2025-12-10', 'absent', '2025-12-04 13:20:03'),
(53, 1, 1, '2025-12-11', 'absent', '2025-12-04 13:20:03'),
(54, 1, 1, '2025-12-12', 'absent', '2025-12-04 13:20:03'),
(55, 1, 1, '2025-12-13', 'absent', '2025-12-04 13:20:03'),
(56, 1, 1, '2025-12-14', 'absent', '2025-12-04 13:20:03'),
(57, 1, 1, '2025-12-15', 'absent', '2025-12-04 13:20:03'),
(58, 1, 1, '2025-12-16', 'absent', '2025-12-04 13:20:03'),
(59, 1, 1, '2025-12-17', 'absent', '2025-12-04 13:20:03'),
(60, 1, 1, '2025-12-18', 'absent', '2025-12-04 13:20:03'),
(61, 1, 1, '2025-12-19', 'absent', '2025-12-04 13:20:03'),
(62, 1, 1, '2025-12-20', 'absent', '2025-12-04 13:20:03'),
(63, 1, 1, '2025-12-21', 'absent', '2025-12-04 13:20:03'),
(64, 1, 1, '2025-12-22', 'absent', '2025-12-04 13:20:03'),
(65, 1, 1, '2025-12-23', 'absent', '2025-12-04 13:20:03'),
(66, 1, 1, '2025-12-24', 'absent', '2025-12-04 13:20:03'),
(67, 1, 1, '2025-12-25', 'absent', '2025-12-04 13:20:03'),
(68, 1, 1, '2025-12-26', 'absent', '2025-12-04 13:20:03'),
(69, 1, 1, '2025-12-27', 'absent', '2025-12-04 13:20:03'),
(70, 1, 1, '2025-12-28', 'absent', '2025-12-04 13:20:03'),
(71, 1, 1, '2025-12-29', 'absent', '2025-12-04 13:20:03'),
(72, 1, 1, '2025-12-30', 'absent', '2025-12-04 13:20:03'),
(73, 1, 1, '2025-12-31', 'absent', '2025-12-04 13:20:03'),
(74, 1, 1, '2026-01-01', 'absent', '2025-12-04 13:20:03'),
(75, 1, 1, '2026-01-02', 'absent', '2025-12-04 13:20:03'),
(76, 1, 1, '2026-01-03', 'absent', '2025-12-04 13:20:03'),
(77, 1, 1, '2026-01-04', 'absent', '2025-12-04 13:20:03'),
(78, 1, 1, '2026-01-05', 'absent', '2025-12-04 13:20:03'),
(79, 1, 1, '2026-01-06', 'absent', '2025-12-04 13:20:03'),
(80, 1, 1, '2026-01-07', 'absent', '2025-12-04 13:20:03'),
(81, 1, 1, '2026-01-08', 'absent', '2025-12-04 13:20:03'),
(82, 1, 1, '2026-01-09', 'absent', '2025-12-04 13:20:03'),
(83, 1, 1, '2026-01-10', 'absent', '2025-12-04 13:20:03'),
(84, 1, 1, '2026-01-11', 'absent', '2025-12-04 13:20:03'),
(85, 1, 1, '2026-01-12', 'absent', '2025-12-04 13:20:03'),
(86, 1, 1, '2026-01-13', 'absent', '2025-12-04 13:20:03'),
(87, 1, 1, '2026-01-14', 'absent', '2025-12-04 13:20:03'),
(88, 1, 1, '2026-01-15', 'absent', '2025-12-04 13:20:03'),
(89, 1, 1, '2026-01-16', 'absent', '2025-12-04 13:20:03'),
(90, 1, 1, '2026-01-17', 'absent', '2025-12-04 13:20:03'),
(91, 2, 3, '2025-12-04', 'present', '2025-12-04 13:28:36'),
(92, 2, 3, '2025-12-05', 'absent', '2025-12-04 13:28:36'),
(93, 2, 3, '2025-12-06', 'absent', '2025-12-04 13:28:36'),
(94, 2, 3, '2025-12-07', 'absent', '2025-12-04 13:28:36'),
(95, 2, 3, '2025-12-08', 'absent', '2025-12-04 13:28:36'),
(96, 2, 3, '2025-12-09', 'absent', '2025-12-04 13:28:36'),
(97, 2, 3, '2025-12-10', 'absent', '2025-12-04 13:28:36'),
(98, 2, 3, '2025-12-11', 'absent', '2025-12-04 13:28:36'),
(99, 2, 3, '2025-12-12', 'absent', '2025-12-04 13:28:36'),
(100, 2, 3, '2025-12-13', 'absent', '2025-12-04 13:28:36'),
(101, 2, 3, '2025-12-14', 'absent', '2025-12-04 13:28:36'),
(102, 2, 3, '2025-12-15', 'absent', '2025-12-04 13:28:36'),
(103, 2, 3, '2025-12-16', 'absent', '2025-12-04 13:28:36'),
(104, 2, 3, '2025-12-17', 'absent', '2025-12-04 13:28:36'),
(105, 2, 3, '2025-12-18', 'absent', '2025-12-04 13:28:36'),
(106, 2, 3, '2025-12-19', 'absent', '2025-12-04 13:28:36'),
(107, 2, 3, '2025-12-20', 'absent', '2025-12-04 13:28:36'),
(108, 2, 3, '2025-12-21', 'absent', '2025-12-04 13:28:36'),
(109, 2, 3, '2025-12-22', 'absent', '2025-12-04 13:28:36'),
(110, 2, 3, '2025-12-23', 'absent', '2025-12-04 13:28:36'),
(111, 2, 3, '2025-12-24', 'absent', '2025-12-04 13:28:36'),
(112, 2, 3, '2025-12-25', 'absent', '2025-12-04 13:28:36'),
(113, 2, 3, '2025-12-26', 'absent', '2025-12-04 13:28:36'),
(114, 2, 3, '2025-12-27', 'absent', '2025-12-04 13:28:36'),
(115, 2, 3, '2025-12-28', 'absent', '2025-12-04 13:28:36'),
(116, 2, 3, '2025-12-29', 'absent', '2025-12-04 13:28:36'),
(117, 2, 3, '2025-12-30', 'absent', '2025-12-04 13:28:36'),
(118, 2, 3, '2025-12-31', 'absent', '2025-12-04 13:28:36'),
(119, 2, 3, '2026-01-01', 'absent', '2025-12-04 13:28:36'),
(120, 2, 3, '2026-01-02', 'absent', '2025-12-04 13:28:36'),
(121, 2, 3, '2026-01-03', 'absent', '2025-12-04 13:28:36'),
(122, 2, 3, '2026-01-04', 'absent', '2025-12-04 13:28:36'),
(123, 2, 3, '2026-01-05', 'absent', '2025-12-04 13:28:36'),
(124, 2, 3, '2026-01-06', 'absent', '2025-12-04 13:28:36'),
(125, 2, 3, '2026-01-07', 'absent', '2025-12-04 13:28:36'),
(126, 2, 3, '2026-01-08', 'absent', '2025-12-04 13:28:36'),
(127, 2, 3, '2026-01-09', 'absent', '2025-12-04 13:28:36'),
(128, 2, 3, '2026-01-10', 'absent', '2025-12-04 13:28:36'),
(129, 2, 3, '2026-01-11', 'absent', '2025-12-04 13:28:36'),
(130, 2, 3, '2026-01-12', 'absent', '2025-12-04 13:28:36'),
(131, 2, 3, '2026-01-13', 'absent', '2025-12-04 13:28:36'),
(132, 2, 3, '2026-01-14', 'absent', '2025-12-04 13:28:36'),
(133, 2, 3, '2026-01-15', 'absent', '2025-12-04 13:28:36'),
(134, 2, 3, '2026-01-16', 'absent', '2025-12-04 13:28:36'),
(135, 2, 3, '2026-01-17', 'absent', '2025-12-04 13:28:36'),
(136, 3, 3, '2025-12-04', 'absent', '2025-12-04 14:15:00'),
(137, 3, 3, '2025-12-05', 'absent', '2025-12-04 14:15:00'),
(138, 3, 3, '2025-12-06', 'absent', '2025-12-04 14:15:00'),
(139, 3, 3, '2025-12-07', 'absent', '2025-12-04 14:15:00'),
(140, 3, 3, '2025-12-08', 'absent', '2025-12-04 14:15:00'),
(141, 3, 3, '2025-12-09', 'absent', '2025-12-04 14:15:00'),
(142, 3, 3, '2025-12-10', 'absent', '2025-12-04 14:15:00'),
(143, 3, 3, '2025-12-11', 'absent', '2025-12-04 14:15:00'),
(144, 3, 3, '2025-12-12', 'absent', '2025-12-04 14:15:00'),
(145, 3, 3, '2025-12-13', 'absent', '2025-12-04 14:15:00'),
(146, 3, 3, '2025-12-14', 'absent', '2025-12-04 14:15:00'),
(147, 3, 3, '2025-12-15', 'absent', '2025-12-04 14:15:00'),
(148, 3, 3, '2025-12-16', 'absent', '2025-12-04 14:15:00'),
(149, 3, 3, '2025-12-17', 'absent', '2025-12-04 14:15:00'),
(150, 3, 3, '2025-12-18', 'absent', '2025-12-04 14:15:00'),
(151, 3, 3, '2025-12-19', 'absent', '2025-12-04 14:15:00'),
(152, 3, 3, '2025-12-20', 'absent', '2025-12-04 14:15:00'),
(153, 3, 3, '2025-12-21', 'absent', '2025-12-04 14:15:00'),
(154, 3, 3, '2025-12-22', 'absent', '2025-12-04 14:15:00'),
(155, 3, 3, '2025-12-23', 'absent', '2025-12-04 14:15:00'),
(156, 3, 3, '2025-12-24', 'absent', '2025-12-04 14:15:00'),
(157, 3, 3, '2025-12-25', 'absent', '2025-12-04 14:15:00'),
(158, 3, 3, '2025-12-26', 'absent', '2025-12-04 14:15:00'),
(159, 3, 3, '2025-12-27', 'absent', '2025-12-04 14:15:00'),
(160, 3, 3, '2025-12-28', 'absent', '2025-12-04 14:15:00'),
(161, 3, 3, '2025-12-29', 'absent', '2025-12-04 14:15:00'),
(162, 3, 3, '2025-12-30', 'absent', '2025-12-04 14:15:00'),
(163, 3, 3, '2025-12-31', 'absent', '2025-12-04 14:15:00'),
(164, 3, 3, '2026-01-01', 'absent', '2025-12-04 14:15:00'),
(165, 3, 3, '2026-01-02', 'absent', '2025-12-04 14:15:00'),
(166, 3, 3, '2026-01-03', 'absent', '2025-12-04 14:15:00'),
(167, 3, 3, '2026-01-04', 'absent', '2025-12-04 14:15:00'),
(168, 3, 3, '2026-01-05', 'absent', '2025-12-04 14:15:00'),
(169, 3, 3, '2026-01-06', 'absent', '2025-12-04 14:15:00'),
(170, 3, 3, '2026-01-07', 'absent', '2025-12-04 14:15:00'),
(171, 3, 3, '2026-01-08', 'absent', '2025-12-04 14:15:00'),
(172, 3, 3, '2026-01-09', 'absent', '2025-12-04 14:15:00'),
(173, 3, 3, '2026-01-10', 'absent', '2025-12-04 14:15:00'),
(174, 3, 3, '2026-01-11', 'absent', '2025-12-04 14:15:00'),
(175, 3, 3, '2026-01-12', 'absent', '2025-12-04 14:15:00'),
(176, 3, 3, '2026-01-13', 'absent', '2025-12-04 14:15:00'),
(177, 3, 3, '2026-01-14', 'absent', '2025-12-04 14:15:00'),
(178, 3, 3, '2026-01-15', 'absent', '2025-12-04 14:15:00'),
(179, 3, 3, '2026-01-16', 'absent', '2025-12-04 14:15:00'),
(180, 3, 3, '2026-01-17', 'absent', '2025-12-04 14:15:00'),
(181, 4, 3, '2025-12-04', 'absent', '2025-12-04 14:24:51'),
(182, 4, 3, '2025-12-05', 'absent', '2025-12-04 14:24:51'),
(183, 4, 3, '2025-12-06', 'absent', '2025-12-04 14:24:51'),
(184, 4, 3, '2025-12-07', 'absent', '2025-12-04 14:24:51'),
(185, 4, 3, '2025-12-08', 'absent', '2025-12-04 14:24:51'),
(186, 4, 3, '2025-12-09', 'absent', '2025-12-04 14:24:51'),
(187, 4, 3, '2025-12-10', 'absent', '2025-12-04 14:24:51'),
(188, 4, 3, '2025-12-11', 'absent', '2025-12-04 14:24:51'),
(189, 4, 3, '2025-12-12', 'absent', '2025-12-04 14:24:51'),
(190, 4, 3, '2025-12-13', 'absent', '2025-12-04 14:24:51'),
(191, 4, 3, '2025-12-14', 'absent', '2025-12-04 14:24:51'),
(192, 4, 3, '2025-12-15', 'absent', '2025-12-04 14:24:51'),
(193, 4, 3, '2025-12-16', 'absent', '2025-12-04 14:24:51'),
(194, 4, 3, '2025-12-17', 'absent', '2025-12-04 14:24:51'),
(195, 4, 3, '2025-12-18', 'absent', '2025-12-04 14:24:51'),
(196, 4, 3, '2025-12-19', 'absent', '2025-12-04 14:24:51'),
(197, 4, 3, '2025-12-20', 'absent', '2025-12-04 14:24:51'),
(198, 4, 3, '2025-12-21', 'absent', '2025-12-04 14:24:51'),
(199, 4, 3, '2025-12-22', 'absent', '2025-12-04 14:24:51'),
(200, 4, 3, '2025-12-23', 'absent', '2025-12-04 14:24:51'),
(201, 4, 3, '2025-12-24', 'absent', '2025-12-04 14:24:51'),
(202, 4, 3, '2025-12-25', 'absent', '2025-12-04 14:24:51'),
(203, 4, 3, '2025-12-26', 'absent', '2025-12-04 14:24:51'),
(204, 4, 3, '2025-12-27', 'absent', '2025-12-04 14:24:51'),
(205, 4, 3, '2025-12-28', 'absent', '2025-12-04 14:24:51'),
(206, 4, 3, '2025-12-29', 'absent', '2025-12-04 14:24:51'),
(207, 4, 3, '2025-12-30', 'absent', '2025-12-04 14:24:51'),
(208, 4, 3, '2025-12-31', 'absent', '2025-12-04 14:24:51'),
(209, 4, 3, '2026-01-01', 'absent', '2025-12-04 14:24:51'),
(210, 4, 3, '2026-01-02', 'absent', '2025-12-04 14:24:51'),
(211, 4, 3, '2026-01-03', 'absent', '2025-12-04 14:24:51'),
(212, 4, 3, '2026-01-04', 'absent', '2025-12-04 14:24:51'),
(213, 4, 3, '2026-01-05', 'absent', '2025-12-04 14:24:51'),
(214, 4, 3, '2026-01-06', 'absent', '2025-12-04 14:24:51'),
(215, 4, 3, '2026-01-07', 'absent', '2025-12-04 14:24:51'),
(216, 4, 3, '2026-01-08', 'absent', '2025-12-04 14:24:51'),
(217, 4, 3, '2026-01-09', 'absent', '2025-12-04 14:24:51'),
(218, 4, 3, '2026-01-10', 'absent', '2025-12-04 14:24:51'),
(219, 4, 3, '2026-01-11', 'absent', '2025-12-04 14:24:51'),
(220, 4, 3, '2026-01-12', 'absent', '2025-12-04 14:24:51'),
(221, 4, 3, '2026-01-13', 'absent', '2025-12-04 14:24:51'),
(222, 4, 3, '2026-01-14', 'absent', '2025-12-04 14:24:51'),
(223, 4, 3, '2026-01-15', 'absent', '2025-12-04 14:24:51'),
(224, 4, 3, '2026-01-16', 'absent', '2025-12-04 14:24:51'),
(225, 4, 3, '2026-01-17', 'absent', '2025-12-04 14:24:51'),
(226, 4, 1, '2025-12-04', 'absent', '2025-12-04 14:24:51'),
(227, 4, 1, '2025-12-05', 'absent', '2025-12-04 14:24:51'),
(228, 4, 1, '2025-12-06', 'absent', '2025-12-04 14:24:51'),
(229, 4, 1, '2025-12-07', 'absent', '2025-12-04 14:24:51'),
(230, 4, 1, '2025-12-08', 'absent', '2025-12-04 14:24:51'),
(231, 4, 1, '2025-12-09', 'absent', '2025-12-04 14:24:51'),
(232, 4, 1, '2025-12-10', 'absent', '2025-12-04 14:24:51'),
(233, 4, 1, '2025-12-11', 'absent', '2025-12-04 14:24:51'),
(234, 4, 1, '2025-12-12', 'absent', '2025-12-04 14:24:51'),
(235, 4, 1, '2025-12-13', 'absent', '2025-12-04 14:24:51'),
(236, 4, 1, '2025-12-14', 'absent', '2025-12-04 14:24:51'),
(237, 4, 1, '2025-12-15', 'absent', '2025-12-04 14:24:51'),
(238, 4, 1, '2025-12-16', 'absent', '2025-12-04 14:24:51'),
(239, 4, 1, '2025-12-17', 'absent', '2025-12-04 14:24:51'),
(240, 4, 1, '2025-12-18', 'absent', '2025-12-04 14:24:51'),
(241, 4, 1, '2025-12-19', 'absent', '2025-12-04 14:24:51'),
(242, 4, 1, '2025-12-20', 'absent', '2025-12-04 14:24:51'),
(243, 4, 1, '2025-12-21', 'absent', '2025-12-04 14:24:51'),
(244, 4, 1, '2025-12-22', 'absent', '2025-12-04 14:24:51'),
(245, 4, 1, '2025-12-23', 'absent', '2025-12-04 14:24:51'),
(246, 4, 1, '2025-12-24', 'absent', '2025-12-04 14:24:51'),
(247, 4, 1, '2025-12-25', 'absent', '2025-12-04 14:24:51'),
(248, 4, 1, '2025-12-26', 'absent', '2025-12-04 14:24:51'),
(249, 4, 1, '2025-12-27', 'absent', '2025-12-04 14:24:51'),
(250, 4, 1, '2025-12-28', 'absent', '2025-12-04 14:24:51'),
(251, 4, 1, '2025-12-29', 'absent', '2025-12-04 14:24:51'),
(252, 4, 1, '2025-12-30', 'absent', '2025-12-04 14:24:51'),
(253, 4, 1, '2025-12-31', 'absent', '2025-12-04 14:24:51'),
(254, 4, 1, '2026-01-01', 'absent', '2025-12-04 14:24:51'),
(255, 4, 1, '2026-01-02', 'absent', '2025-12-04 14:24:51'),
(256, 4, 1, '2026-01-03', 'absent', '2025-12-04 14:24:51'),
(257, 4, 1, '2026-01-04', 'absent', '2025-12-04 14:24:51'),
(258, 4, 1, '2026-01-05', 'absent', '2025-12-04 14:24:51'),
(259, 4, 1, '2026-01-06', 'absent', '2025-12-04 14:24:51'),
(260, 4, 1, '2026-01-07', 'absent', '2025-12-04 14:24:51'),
(261, 4, 1, '2026-01-08', 'absent', '2025-12-04 14:24:51'),
(262, 4, 1, '2026-01-09', 'absent', '2025-12-04 14:24:51'),
(263, 4, 1, '2026-01-10', 'absent', '2025-12-04 14:24:51'),
(264, 4, 1, '2026-01-11', 'absent', '2025-12-04 14:24:51'),
(265, 4, 1, '2026-01-12', 'absent', '2025-12-04 14:24:51'),
(266, 4, 1, '2026-01-13', 'absent', '2025-12-04 14:24:51'),
(267, 4, 1, '2026-01-14', 'absent', '2025-12-04 14:24:51'),
(268, 4, 1, '2026-01-15', 'absent', '2025-12-04 14:24:51'),
(269, 4, 1, '2026-01-16', 'absent', '2025-12-04 14:24:51'),
(270, 4, 1, '2026-01-17', 'absent', '2025-12-04 14:24:51');

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration_days` int(11) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `name`, `price`, `duration_days`, `description`, `created_at`) VALUES
(1, 'Makeup Artistry', 8000.00, 45, 'Comprehensive makeup training covering basics to advanced techniques.', '2025-12-04 13:17:19'),
(2, 'Nail Technology', 7000.00, 45, 'Professional nail care and design techniques.', '2025-12-04 13:17:19'),
(3, 'Eyelash Extensions', 6000.00, 45, 'Specialized training in eyelash extension application.', '2025-12-04 13:17:19'),
(4, 'Hair Styling', 8000.00, 75, 'Advanced hair styling and cutting techniques.', '2025-12-04 13:17:19');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `updated_at`) VALUES
(1, 'school_name', 'Classic Beauty Halaba', '2025-12-04 13:17:19'),
(2, 'school_address', 'Addis Ababa, Ethiopia', '2025-12-04 13:17:19'),
(3, 'school_phone', '+251 11 123 4567', '2025-12-04 13:17:19'),
(4, 'auto_attendance', '1', '2025-12-04 13:17:19'),
(5, 'payment_reminders', '1', '2025-12-04 13:17:19'),
(6, 'ai_suggestions', '1', '2025-12-04 13:17:19'),
(7, 'facial_recognition', '0', '2025-12-04 13:17:19'),
(8, 'two_factor_auth', '0', '2025-12-04 13:17:19'),
(9, 'data_encryption', '1', '2025-12-04 13:17:19'),
(10, 'privacy_mode', '0', '2025-12-04 13:17:19'),
(11, 'gdpr_compliance', '1', '2025-12-04 13:17:19'),
(12, 'email_notifications', '0', '2025-12-04 13:17:19');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text NOT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `payment_status` enum('pending','paid','overdue') DEFAULT 'pending',
  `prepayment` decimal(10,2) DEFAULT 0.00,
  `balance` decimal(10,2) DEFAULT 0.00,
  `total_amount` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `first_name`, `last_name`, `phone`, `address`, `photo`, `payment_status`, `prepayment`, `balance`, `total_amount`, `created_at`) VALUES
(1, 'Nahom', 'Botamo', '0900390808', 'Address street number', 'uploads/student_1_1764854403_20230820_171227.jpg', 'paid', 9800.00, 4200.00, 14000.00, '2025-12-04 13:20:03'),
(2, 'redia', 'tessma', '0900390808', 'Address street number', 'uploads/student_2_1764854916_20230820_171227.jpg', 'pending', 4200.00, 1800.00, 6000.00, '2025-12-04 13:28:36'),
(3, 'Nahom', 'Botamo', '+251 94 815 3372', 'Address street number', 'uploads/student_3_1764857700_3f1ba6445fd0b4b01c38182559a60c85.png', 'pending', 4200.00, 1800.00, 6000.00, '2025-12-04 14:15:00'),
(4, 'Nahom', 'Botamo', '0900390808', 'Address street number', 'uploads/student_4_1764858291_064fe3e35da4155c6577b5ff7d226eb9.png', 'pending', 9800.00, 4200.00, 14000.00, '2025-12-04 14:24:51');

-- --------------------------------------------------------

--
-- Table structure for table `student_courses`
--

CREATE TABLE `student_courses` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `enrollment_date` date DEFAULT curdate(),
  `completion_date` date DEFAULT NULL,
  `days_left` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_courses`
--

INSERT INTO `student_courses` (`id`, `student_id`, `course_id`, `enrollment_date`, `completion_date`, `days_left`) VALUES
(1, 1, 3, '2025-12-04', NULL, 45),
(2, 1, 1, '2025-12-04', NULL, 45),
(3, 2, 3, '2025-12-04', NULL, 45),
(4, 3, 3, '2025-12-04', NULL, 45),
(5, 4, 3, '2025-12-04', NULL, 45),
(6, 4, 1, '2025-12-04', NULL, 45);

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

CREATE TABLE `teachers` (
  `id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `specialization` varchar(100) NOT NULL,
  `salary` decimal(10,2) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `payment_date` date DEFAULT NULL,
  `payment_status` enum('pending','paid','overdue') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`id`, `first_name`, `last_name`, `specialization`, `salary`, `phone`, `address`, `photo`, `payment_date`, `payment_status`, `created_at`) VALUES
(1, 'Nahom', 'Botamo', 'makup', 8000.00, '', '', 'https://ui-avatars.com/api/?name=Nahom%2BBotamo&background=ff6b9d&color=fff', '2025-12-04', 'pending', '2025-12-04 13:22:00');

-- --------------------------------------------------------

--
-- Table structure for table `teacher_courses`
--

CREATE TABLE `teacher_courses` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `assigned_date` date DEFAULT curdate()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teacher_courses`
--

INSERT INTO `teacher_courses` (`id`, `teacher_id`, `course_id`, `assigned_date`) VALUES
(1, 1, 3, '2025-12-04'),
(2, 1, 2, '2025-12-04');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `analytics`
--
ALTER TABLE `analytics`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `student_courses`
--
ALTER TABLE `student_courses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `teacher_courses`
--
ALTER TABLE `teacher_courses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `course_id` (`course_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `analytics`
--
ALTER TABLE `analytics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=271;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `student_courses`
--
ALTER TABLE `student_courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `teacher_courses`
--
ALTER TABLE `teacher_courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_courses`
--
ALTER TABLE `student_courses`
  ADD CONSTRAINT `student_courses_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_courses_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `teacher_courses`
--
ALTER TABLE `teacher_courses`
  ADD CONSTRAINT `teacher_courses_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `teacher_courses_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
