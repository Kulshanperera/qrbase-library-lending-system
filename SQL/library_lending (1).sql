-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 02, 2027 at 12:36 PM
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
-- Database: `library_lending`
--

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE `books` (
  `book_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `author` varchar(150) DEFAULT NULL,
  `isbn` varchar(30) DEFAULT NULL,
  `category` varchar(80) DEFAULT NULL,
  `publisher` varchar(120) DEFAULT NULL,
  `added_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `books`
--

INSERT INTO `books` (`book_id`, `title`, `author`, `isbn`, `category`, `publisher`, `added_by`, `created_at`) VALUES
(16, 'The Great Gatsby', 'F. Scott Fitzgerald', '978-0743273565', 'Classic Fiction', 'Scribner', NULL, '2026-11-18 17:06:25'),
(20, 'Harry Potter and the Philosopher\'s Stone', 'J. K. Rowling', '564etret', 'Science Fiction', 'Ace Books', 19, '2026-11-21 03:15:49'),
(21, 'Introduction to Software Testing 2', 'Paul Ammann', '978-0190094283', 'Software Engineering', 'Oxford University Press', 19, '2026-12-09 15:37:01'),
(22, 'Introduction to Software Testing 1', 'Paul Ammann', '978-0190094283', 'Software Engineering', 'Oxford University Press', 19, '2026-12-09 16:49:22');

-- --------------------------------------------------------

--
-- Table structure for table `book_copies`
--

CREATE TABLE `book_copies` (
  `copy_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `qr_code` varchar(64) NOT NULL,
  `status` enum('available','on_loan','lost','damaged') NOT NULL DEFAULT 'available',
  `qr_downloaded` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `book_copies`
--

INSERT INTO `book_copies` (`copy_id`, `book_id`, `qr_code`, `status`, `qr_downloaded`) VALUES
(23, 20, 'BK-822A020C35', 'on_loan', 0),
(24, 20, 'BK-0B7995F023', '', 0),
(26, 21, 'BK-DBB1331252', 'available', 0),
(27, 21, 'BK-619DE55D6E', 'available', 0),
(28, 21, 'BK-7E9AA4A2FB', 'on_loan', 0),
(30, 21, 'BK-CB7B2623D2', 'available', 0),
(31, 21, 'BK-735FB549EE', 'available', 1),
(32, 21, 'BK-C7515AAD4F', '', 1),
(33, 21, 'BK-2A1ACEB47E', '', 0),
(36, 21, 'BK-4E1DC1988A', '', 0),
(39, 21, 'BK-7D990E397C', '', 0),
(40, 21, 'BK-1F5FB88ADE', '', 0),
(41, 20, 'BK-BDCB796D30', '', 0),
(42, 20, 'BK-54A0D14101', 'available', 0),
(43, 22, 'BK-6DF2F810E4', '', 0),
(44, 21, 'BK-2C18FA18CF', 'available', 0),
(45, 16, 'BK-55C28B1A71', 'on_loan', 1);

-- --------------------------------------------------------

--
-- Table structure for table `loans`
--

CREATE TABLE `loans` (
  `loan_id` int(11) NOT NULL,
  `copy_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `issued_by` int(11) NOT NULL,
  `checkout_date` date NOT NULL,
  `due_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `renewal_count` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','returned','overdue') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `loans`
--

INSERT INTO `loans` (`loan_id`, `copy_id`, `member_id`, `issued_by`, `checkout_date`, `due_date`, `return_date`, `renewal_count`, `status`) VALUES
(1, 28, 21, 23, '2026-11-21', '2026-12-08', NULL, 0, 'active'),
(2, 26, 24, 23, '2026-12-13', '2027-01-24', '2026-12-13', 2, 'active'),
(3, 23, 24, 23, '2026-12-08', '2026-12-22', NULL, 1, 'active'),
(4, 24, 24, 23, '2026-12-13', '2026-12-27', '2026-12-13', 0, 'active'),
(6, 42, 24, 23, '2027-01-02', '2027-01-16', '2027-01-02', 0, 'active'),
(7, 42, 24, 23, '2027-01-02', '2027-02-13', '2027-01-02', 2, 'active'),
(8, 45, 24, 23, '2027-01-02', '2027-01-16', NULL, 0, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `loan_id` int(11) NOT NULL,
  `sent_date` date NOT NULL,
  `type` enum('due_soon','overdue') NOT NULL,
  `status` enum('sent','failed') NOT NULL DEFAULT 'sent'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `loan_id`, `sent_date`, `type`, `status`) VALUES
(22, 3, '2026-12-30', 'overdue', 'sent'),
(23, 1, '2026-12-30', 'overdue', 'sent'),
(24, 3, '2027-01-01', 'overdue', 'sent'),
(25, 1, '2027-01-01', 'overdue', 'sent'),
(26, 3, '2027-01-02', 'overdue', 'sent'),
(27, 1, '2027-01-02', 'overdue', 'sent');

-- --------------------------------------------------------

--
-- Table structure for table `renewals`
--

CREATE TABLE `renewals` (
  `renewal_id` int(11) NOT NULL,
  `loan_id` int(11) NOT NULL,
  `old_due_date` date NOT NULL,
  `new_due_date` date NOT NULL,
  `renewed_by` int(11) NOT NULL,
  `renewed_on` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `renewals`
--

INSERT INTO `renewals` (`renewal_id`, `loan_id`, `old_due_date`, `new_due_date`, `renewed_by`, `renewed_on`) VALUES
(1, 2, '2026-12-27', '2027-01-10', 23, '2026-12-13 10:20:24'),
(2, 2, '2027-01-10', '2027-01-24', 23, '2026-12-13 10:20:32'),
(3, 3, '2026-12-08', '2026-12-22', 23, '2026-12-13 10:56:57'),
(4, 7, '2027-01-16', '2027-01-30', 23, '2027-01-02 07:19:18'),
(5, 7, '2027-01-30', '2027-02-13', 23, '2027-01-02 07:23:04');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('student','teacher','staff','admin') NOT NULL DEFAULT 'student',
  `qr_code` varchar(64) DEFAULT NULL,
  `account_status` enum('active','suspended') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reset_token_hash` varchar(64) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `phone_number`, `password_hash`, `role`, `qr_code`, `account_status`, `created_at`, `reset_token_hash`, `reset_expires`) VALUES
(19, 'test admin', 'admin@test.com', NULL, '$2y$10$.RL1tJajDLPzxOUmK2Z5r.TZihB8icd8CdOvh2rkW4OyYXAMP.6Xu', 'admin', NULL, 'active', '2026-11-21 03:11:31', NULL, NULL),
(21, 'Chanuka Fernando', 'testlibrarylend@gmail.com', '0711254852', '$2y$10$FLh2JS0b7uinNJ.n//DNiOyk7kHPDNx0NNunYDQGc3ShTiIPFPeFK', 'student', 'MEM-C18D0E9DE0', 'active', '2026-11-21 03:22:36', NULL, NULL),
(23, 'Thilith Kulshan', 'testStaff@gmail.com', NULL, '$2y$10$/OVMyce8m/aipFh7s6If7emOnDdjm9DCZXhnXqYIKAfwXHd28BcDG', 'staff', NULL, 'active', '2026-12-06 14:21:56', NULL, NULL),
(24, 'Thilith Perera', 't.kulshan@gmail.com', '0711254852', '$2y$10$sTpH7IaCNqIWVYXXCv4d4.GZXY7zeweuqWHoGz4BQzQKXTR4vmcCe', 'student', 'MEM-157CB59C08', 'active', '2026-12-08 16:15:57', NULL, NULL),
(29, 'John Doe', 'johndoetest@l2.com', '0771562586', '$2y$10$lrfrglhCsRfjgJYUH1PnZOIO0jCy1y8RYnXLXklkT5EJasy4Uh2Ee', 'student', 'MEM-0E98013148', 'active', '2026-12-18 17:43:59', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`book_id`),
  ADD KEY `added_by` (`added_by`);

--
-- Indexes for table `book_copies`
--
ALTER TABLE `book_copies`
  ADD PRIMARY KEY (`copy_id`),
  ADD UNIQUE KEY `qr_code` (`qr_code`),
  ADD KEY `book_id` (`book_id`);

--
-- Indexes for table `loans`
--
ALTER TABLE `loans`
  ADD PRIMARY KEY (`loan_id`),
  ADD KEY `copy_id` (`copy_id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `issued_by` (`issued_by`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `loan_id` (`loan_id`);

--
-- Indexes for table `renewals`
--
ALTER TABLE `renewals`
  ADD PRIMARY KEY (`renewal_id`),
  ADD KEY `loan_id` (`loan_id`),
  ADD KEY `renewed_by` (`renewed_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `qr_code` (`qr_code`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `book_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `book_copies`
--
ALTER TABLE `book_copies`
  MODIFY `copy_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `loans`
--
ALTER TABLE `loans`
  MODIFY `loan_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `renewals`
--
ALTER TABLE `renewals`
  MODIFY `renewal_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `books`
--
ALTER TABLE `books`
  ADD CONSTRAINT `books_ibfk_1` FOREIGN KEY (`added_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `book_copies`
--
ALTER TABLE `book_copies`
  ADD CONSTRAINT `book_copies_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE CASCADE;

--
-- Constraints for table `loans`
--
ALTER TABLE `loans`
  ADD CONSTRAINT `loans_ibfk_1` FOREIGN KEY (`copy_id`) REFERENCES `book_copies` (`copy_id`),
  ADD CONSTRAINT `loans_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `loans_ibfk_3` FOREIGN KEY (`issued_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`);

--
-- Constraints for table `renewals`
--
ALTER TABLE `renewals`
  ADD CONSTRAINT `renewals_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`),
  ADD CONSTRAINT `renewals_ibfk_2` FOREIGN KEY (`renewed_by`) REFERENCES `users` (`user_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
