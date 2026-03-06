-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 31, 2025 at 06:34 AM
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
-- Database: `school_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `check_in_time` time DEFAULT NULL,
  `status` enum('present','late','absent') DEFAULT 'present',
  `location_lat` varchar(50) DEFAULT NULL,
  `location_long` varchar(50) DEFAULT NULL,
  `device_info` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `student_id`, `date`, `check_in_time`, `status`, `location_lat`, `location_long`, `device_info`, `created_at`) VALUES
(1, 1, '2025-12-10', '06:16:32', 'present', '16.824397442504385', '96.15828074786387', NULL, '2025-12-10 05:16:32'),
(2, 2, '2025-12-10', '06:20:18', 'present', '16.824357386279566', '96.15825145418887', NULL, '2025-12-10 05:20:18'),
(3, 3, '2025-12-10', '12:16:19', 'late', '16.824407784134696', '96.15827882725209', NULL, '2025-12-10 11:16:19'),
(4, 4, '2025-12-22', '15:39:38', 'late', '16.888329406779665', '96.11516053604247', NULL, '2025-12-22 14:39:38'),
(5, 7, '2025-12-23', '22:03:05', 'present', NULL, NULL, NULL, '2025-12-23 15:33:05'),
(6, 6, '2025-12-23', '22:03:05', 'present', NULL, NULL, NULL, '2025-12-23 15:33:05'),
(7, 5, '2025-12-23', '22:03:05', 'present', NULL, NULL, NULL, '2025-12-23 15:33:05'),
(8, 1, '2025-12-23', '22:03:05', 'present', NULL, NULL, NULL, '2025-12-23 15:33:05'),
(9, 4, '2025-12-23', '22:03:05', 'present', NULL, NULL, NULL, '2025-12-23 15:33:05'),
(10, 4, '2025-12-26', '19:47:20', 'late', '16.888329406779665', '96.11516053604247', NULL, '2025-12-26 13:17:20'),
(11, 4, '2025-12-27', '12:18:24', 'late', '16.88833911595722', '96.11513828146167', NULL, '2025-12-27 05:48:24'),
(12, 4, '2025-12-28', '12:22:06', 'late', '16.868938', '96.119554', NULL, '2025-12-28 05:52:06');

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE `books` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `author` varchar(255) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `isbn` varchar(50) DEFAULT NULL,
  `shelf_no` varchar(50) DEFAULT NULL,
  `status` enum('available','issued','lost') DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `books`
--

INSERT INTO `books` (`id`, `title`, `author`, `category`, `isbn`, `shelf_no`, `status`, `created_at`) VALUES
(1, '့့ြ့', '၉၇၉၇၈', 'Mathematics', 'ပ၈၆၈', '၆၇၆၇', 'issued', '2025-12-29 15:02:14');

-- --------------------------------------------------------

--
-- Table structure for table `book_issues`
--

CREATE TABLE `book_issues` (
  `id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `issue_date` date NOT NULL,
  `return_due_date` date NOT NULL,
  `return_date_actual` date DEFAULT NULL,
  `fine_amount` decimal(10,2) DEFAULT 0.00,
  `status` enum('issued','returned') DEFAULT 'issued',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `book_issues`
--

INSERT INTO `book_issues` (`id`, `book_id`, `student_id`, `issue_date`, `return_due_date`, `return_date_actual`, `fine_amount`, `status`, `created_at`) VALUES
(1, 1, 4, '2025-12-29', '2026-01-04', NULL, 0.00, 'issued', '2025-12-29 15:02:36');

-- --------------------------------------------------------

--
-- Table structure for table `chat_groups`
--

CREATE TABLE `chat_groups` (
  `id` int(11) NOT NULL,
  `group_name` varchar(100) NOT NULL,
  `created_by` int(11) NOT NULL,
  `is_department` tinyint(4) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_groups`
--

INSERT INTO `chat_groups` (`id`, `group_name`, `created_by`, `is_department`, `created_at`) VALUES
(1, 'Teachers Room', 1, 1, '2025-12-30 10:57:49'),
(2, 'Staff Office', 1, 1, '2025-12-30 10:57:49'),
(3, 'Management', 1, 1, '2025-12-30 10:57:49');

-- --------------------------------------------------------

--
-- Table structure for table `chat_group_members`
--

CREATE TABLE `chat_group_members` (
  `id` int(11) NOT NULL,
  `group_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `id` int(11) NOT NULL,
  `class_name` varchar(50) NOT NULL,
  `type` enum('Main','Course') DEFAULT 'Main',
  `section` varchar(50) NOT NULL,
  `capacity` int(11) DEFAULT 30,
  `class_teacher_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`id`, `class_name`, `type`, `section`, `capacity`, `class_teacher_id`, `created_at`) VALUES
(1, 'Grade 3', 'Main', '1 / 2', 30, NULL, '2025-12-10 04:47:16'),
(2, 'Grade 2', 'Main', '1 / 3', 30, NULL, '2025-12-10 05:41:24'),
(3, 'ccna', 'Main', '1/4', 30, NULL, '2025-12-22 09:54:14'),
(4, 'Grade 12', 'Main', '1 / 12', 30, 6, '2025-12-23 14:59:29'),
(5, 'IELTS', 'Main', '2025/12', 30, 6, '2025-12-24 04:15:52');

-- --------------------------------------------------------

--
-- Table structure for table `class_subjects`
--

CREATE TABLE `class_subjects` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `teacher_id` int(11) DEFAULT NULL COMMENT 'Subject Teacher'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `class_subjects`
--

INSERT INTO `class_subjects` (`id`, `class_id`, `subject_id`, `teacher_id`) VALUES
(1, 4, 1, 6),
(2, 4, 2, 7),
(3, 5, 1, 3),
(4, 5, 3, 2);

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`) VALUES
(1, 'Management'),
(2, 'Academic'),
(3, 'IT'),
(4, 'HR'),
(5, 'Finance'),
(6, 'Marketing'),
(7, 'General Admin (GA)'),
(8, 'Warehouse'),
(9, 'Security'),
(10, 'Cleaner'),
(11, 'Sports'),
(12, 'Operation');

-- --------------------------------------------------------

--
-- Table structure for table `designations`
--

CREATE TABLE `designations` (
  `id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `base_salary` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `designations`
--

INSERT INTO `designations` (`id`, `title`, `base_salary`) VALUES
(1, 'Managing Director', 5000000.00),
(2, 'General Manager', 3000000.00),
(3, 'Manager', 1500000.00),
(4, 'Assistant Manager', 1000000.00),
(5, 'Supervisor', 800000.00),
(6, 'Senior Staff', 600000.00),
(7, 'Junior Staff', 400000.00);

-- --------------------------------------------------------

--
-- Table structure for table `exams`
--

CREATE TABLE `exams` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `exam_name` varchar(100) NOT NULL,
  `exam_date` date DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('upcoming','completed') DEFAULT 'upcoming',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_marks`
--

CREATE TABLE `exam_marks` (
  `id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `subject` varchar(100) NOT NULL,
  `marks_obtained` int(11) NOT NULL,
  `grade` varchar(5) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_marks`
--

INSERT INTO `exam_marks` (`id`, `exam_id`, `student_id`, `subject`, `marks_obtained`, `grade`, `created_at`) VALUES
(7, 5, 5, 'English', 100, 'A', '2025-12-25 15:09:02'),
(8, 5, 4, 'English', 35, 'D', '2025-12-25 15:09:02');

-- --------------------------------------------------------

--
-- Table structure for table `exam_schedules`
--

CREATE TABLE `exam_schedules` (
  `id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `exam_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `room_number` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `expense_date` date NOT NULL,
  `added_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `expenses`
--

INSERT INTO `expenses` (`id`, `category_id`, `amount`, `description`, `expense_date`, `added_by`, `created_at`) VALUES
(1, 7, 1000000.00, 'Salary Payment: Pyae Phyo Han (December 2025)', '2025-12-30', 1, '2025-12-30 16:12:56'),
(2, 1, 1305000.00, 'Salary Payment for adfjakdf (December 2025)', '2025-12-30', 1, '2025-12-30 16:25:06'),
(3, 1, 0.00, 'Salary Payment: Ko Maung (Driver) (December 2025)', '2025-12-30', 1, '2025-12-30 16:31:41'),
(4, 1, 0.00, 'Salary Payment: U Ba (Teacher) (December 2025)', '2025-12-30', 1, '2025-12-30 16:36:26');

-- --------------------------------------------------------

--
-- Table structure for table `expense_categories`
--

CREATE TABLE `expense_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `expense_categories`
--

INSERT INTO `expense_categories` (`id`, `name`, `created_at`) VALUES
(1, 'Salary', '2025-12-22 15:24:32'),
(2, 'Electricity Bill', '2025-12-22 15:24:32'),
(3, 'Internet Bill', '2025-12-22 15:24:32'),
(4, 'Maintenance', '2025-12-22 15:24:32'),
(5, 'Stationery', '2025-12-22 15:24:32'),
(6, 'Events', '2025-12-22 15:24:32'),
(7, 'Staff Salary', '2025-12-30 16:12:56');

-- --------------------------------------------------------

--
-- Table structure for table `fee_types`
--

CREATE TABLE `fee_types` (
  `id` int(11) NOT NULL,
  `fee_name` varchar(100) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `fee_types`
--

INSERT INTO `fee_types` (`id`, `fee_name`, `amount`, `created_at`) VALUES
(1, 'monthly ', 100000.00, '2025-12-22 15:05:33'),
(2, 'exam fee', 200000.00, '2025-12-27 06:02:10');

-- --------------------------------------------------------

--
-- Table structure for table `holidays`
--

CREATE TABLE `holidays` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `type` enum('Public Holiday','School Holiday','Emergency') DEFAULT 'Public Holiday',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inquiries`
--

CREATE TABLE `inquiries` (
  `id` int(11) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `dob` date DEFAULT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `parent_name` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `deposit_amount` decimal(10,2) DEFAULT 0.00,
  `payment_status` enum('paid','unpaid') DEFAULT 'unpaid',
  `status` enum('pending','admitted','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `fee_type_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `paid_amount` decimal(10,2) DEFAULT 0.00,
  `status` enum('unpaid','partial','paid') DEFAULT 'unpaid',
  `due_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `description` varchar(255) DEFAULT 'School Fees'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoices`
--

INSERT INTO `invoices` (`id`, `student_id`, `fee_type_id`, `amount`, `paid_amount`, `status`, `due_date`, `created_at`, `description`) VALUES
(3, 1, 1, 100000.00, 100000.00, 'paid', '2025-12-23', '2025-12-22 15:12:13', 'School Fees'),
(4, 4, 1, 100000.00, 100000.00, 'paid', '2025-12-23', '2025-12-22 15:12:13', 'School Fees'),
(5, 5, 1, 100000.00, 0.00, 'unpaid', '2025-12-23', '2025-12-22 15:12:13', 'School Fees'),
(6, 4, 2, 200000.00, 200000.00, 'paid', '2025-12-30', '2025-12-27 06:02:31', 'School Fees');

-- --------------------------------------------------------

--
-- Table structure for table `leave_requests`
--

CREATE TABLE `leave_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `leave_type` varchar(50) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `reason` text DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `manager_status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `hr_status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `teacher_status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `rejection_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `group_id` int(11) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `msg_type` enum('text','image','file','audio') DEFAULT 'text',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `receiver_id`, `group_id`, `message`, `file_path`, `msg_type`, `is_read`, `created_at`) VALUES
(1, 1, 4, NULL, '[Voice Message]', 'assets/uploads/chat/694d75a2e8f14.mp3', 'audio', 0, '2025-12-25 17:34:26'),
(2, 1, 4, NULL, '[Voice Message]', 'assets/uploads/chat/694d75b438f69.mp3', 'audio', 0, '2025-12-25 17:34:44'),
(3, 1, 4, NULL, '📞 I started a video call. Join here: https://meet.jit.si/SchoolERP_1_4', NULL, 'text', 0, '2025-12-25 17:34:54'),
(4, 1, 6, NULL, 'Hello Bro', NULL, 'text', 1, '2025-12-25 17:39:30'),
(5, 1, 6, NULL, 'hello', NULL, 'text', 1, '2025-12-26 15:45:00'),
(6, 6, 1, NULL, 'hello', NULL, 'text', 1, '2025-12-26 15:45:21'),
(7, 1, 6, NULL, 'hello', NULL, 'text', 1, '2025-12-26 16:00:39'),
(8, 6, 1, NULL, 'Hello', NULL, 'text', 1, '2025-12-26 16:03:03'),
(9, 1, 6, NULL, 'နေကောင်းလား ', NULL, 'text', 1, '2025-12-26 16:07:14'),
(10, 1, 6, NULL, 'အေးဆေးပဲလား ', NULL, 'text', 1, '2025-12-26 16:07:48'),
(11, 1, 6, NULL, 'hi', NULL, 'text', 1, '2025-12-26 16:13:28');

-- --------------------------------------------------------

--
-- Table structure for table `newsfeed`
--

CREATE TABLE `newsfeed` (
  `id` int(11) NOT NULL,
  `content` text DEFAULT NULL,
  `media_file` varchar(255) DEFAULT NULL,
  `media_type` enum('image','video','none') DEFAULT 'none',
  `posted_by` varchar(100) DEFAULT 'School Admin',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `target_audience` varchar(50) DEFAULT 'all',
  `allow_comments` tinyint(4) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `newsfeed`
--

INSERT INTO `newsfeed` (`id`, `content`, `media_file`, `media_type`, `posted_by`, `created_at`, `target_audience`, `allow_comments`) VALUES
(3, 'jkjk', '', 'none', 'Marketing Team', '2025-12-10 17:13:06', 'all', 1),
(4, 'Thaddar Myat Noe nint ko ngr tagl ayam chit par tl har \r\n', '', 'none', 'Marketing Team', '2025-12-10 17:22:41', 'all', 1),
(5, 'ajdkfjadf', 'assets/uploads/feed/POST_1765387686.mov', 'video', 'Marketing Team', '2025-12-10 17:28:06', 'all', 1),
(6, 'အရမ်း ချစ်တယ်', '', 'none', 'Marketing Team', '2025-12-11 03:37:36', 'all', 1),
(7, 'sdfsdf', '', 'none', 'Marketing Team', '2025-12-22 14:14:54', 'staff', 1),
(8, '‌ေိ်ုြု‌ေ်ိ', '', 'none', 'Marketing Team', '2025-12-22 14:36:24', 'all', 1),
(9, 'အေး ပါကွာ', '', 'none', 'School Admin', '2025-12-25 15:59:43', 'all', 1),
(10, 'ါါ', 'assets/uploads/feed/POST_1766684294.jpg', 'image', 'School Admin', '2025-12-25 17:38:14', 'all', 0);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT 'Cash',
  `transaction_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `invoice_id`, `amount_paid`, `payment_method`, `transaction_date`) VALUES
(2, 3, 100000.00, 'Cash', '2025-12-22 15:15:30'),
(3, 4, 100000.00, 'Cash', '2025-12-27 05:59:16'),
(4, 6, 200000.00, 'Cash', '2025-12-27 06:02:57');

-- --------------------------------------------------------

--
-- Table structure for table `payroll`
--

CREATE TABLE `payroll` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `month_year` varchar(20) NOT NULL,
  `basic_salary` decimal(10,2) NOT NULL,
  `bonus` decimal(10,2) DEFAULT 0.00,
  `deductions` decimal(10,2) DEFAULT 0.00,
  `net_salary` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT 'Cash',
  `payment_date` date NOT NULL,
  `status` enum('paid') DEFAULT 'paid',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payroll`
--

INSERT INTO `payroll` (`id`, `user_id`, `month_year`, `basic_salary`, `bonus`, `deductions`, `net_salary`, `payment_method`, `payment_date`, `status`, `created_at`) VALUES
(1, 12, 'December 2025', 1000000.00, 0.00, 0.00, 1000000.00, 'Cash', '2025-12-30', 'paid', '2025-12-30 16:12:56'),
(2, 2, 'December 2025', 1350000.00, 0.00, 45000.00, 1305000.00, 'Cash', '2025-12-30', 'paid', '2025-12-30 16:25:06'),
(3, 11, 'December 2025', 0.00, 0.00, 0.00, 0.00, 'Cash', '2025-12-30', 'paid', '2025-12-30 16:31:41'),
(4, 8, 'December 2025', 0.00, 0.00, 0.00, 0.00, 'Cash', '2025-12-30', 'paid', '2025-12-30 16:36:26');

-- --------------------------------------------------------

--
-- Table structure for table `post_comments`
--

CREATE TABLE `post_comments` (
  `id` int(11) NOT NULL,
  `post_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `comment_text` text DEFAULT NULL,
  `sticker_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `post_comments`
--

INSERT INTO `post_comments` (`id`, `post_id`, `user_id`, `comment_text`, `sticker_url`, `created_at`) VALUES
(1, 6, 4, '့်ြ‌ေိူ်', '', '2025-12-22 14:40:12'),
(2, 7, 1, '', 'https://cdn-icons-png.flaticon.com/128/166/166549.png', '2025-12-23 05:10:42'),
(3, 9, 4, 'jhjhj', '', '2025-12-25 16:08:51'),
(4, 6, 4, 'Heee', '', '2025-12-25 16:17:57');

-- --------------------------------------------------------

--
-- Table structure for table `post_likes`
--

CREATE TABLE `post_likes` (
  `id` int(11) NOT NULL,
  `post_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `post_likes`
--

INSERT INTO `post_likes` (`id`, `post_id`, `user_id`, `created_at`) VALUES
(1, 8, 4, '2025-12-22 14:37:01'),
(3, 6, 4, '2025-12-22 14:39:51'),
(4, 5, 4, '2025-12-22 14:39:54'),
(5, 4, 4, '2025-12-22 14:39:58');

-- --------------------------------------------------------

--
-- Table structure for table `resources`
--

CREATE TABLE `resources` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `class_id` int(11) DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `uploaded_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resources`
--

INSERT INTO `resources` (`id`, `title`, `class_id`, `subject_id`, `file_path`, `file_type`, `uploaded_by`, `created_at`) VALUES
(1, 'jkjj', 0, 0, 'assets/uploads/resources/RES_1767113496_740.sql', 'sql', 1, '2025-12-30 16:51:36');

-- --------------------------------------------------------

--
-- Table structure for table `route_history`
--

CREATE TABLE `route_history` (
  `id` int(11) NOT NULL,
  `bus_id` int(11) NOT NULL,
  `lat` varchar(50) NOT NULL,
  `lng` varchar(50) NOT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `route_history`
--

INSERT INTO `route_history` (`id`, `bus_id`, `lat`, `lng`, `recorded_at`) VALUES
(1, 1, '16.88829920838598', '96.11509225995603', '2025-12-25 17:10:13'),
(2, 1, '16.888283', '96.11512', '2025-12-25 17:22:09'),
(3, 1, '16.88833911595722', '96.11513828146167', '2025-12-26 11:00:20'),
(4, 1, '16.888329406779665', '96.11516053604247', '2025-12-26 16:09:44'),
(5, 1, '16.88833911595722', '96.11513828146167', '2025-12-26 16:14:23'),
(6, 1, '16.888283', '96.11512', '2025-12-26 17:33:29'),
(7, 1, '16.88829920838598', '96.11509225995603', '2025-12-26 17:35:04'),
(8, 1, '16.88833911595722', '96.11513828146167', '2025-12-27 05:17:56'),
(9, 1, '16.888355535588893', '96.11518335939994', '2025-12-27 05:38:12'),
(10, 1, '16.88833911595722', '96.11513828146167', '2025-12-27 05:44:42'),
(11, 1, '16.888329406779665', '96.11516053604247', '2025-12-27 05:57:51');

-- --------------------------------------------------------

--
-- Table structure for table `school_buses`
--

CREATE TABLE `school_buses` (
  `id` int(11) NOT NULL,
  `driver_id` int(11) NOT NULL,
  `bus_number` varchar(50) NOT NULL,
  `route_name` varchar(100) NOT NULL,
  `current_lat` varchar(50) DEFAULT NULL,
  `current_lng` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 0,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `vehicle_type` enum('School Ferry','Office Car','Manager Car','Truck') DEFAULT 'School Ferry',
  `ownership` enum('Owned','Rental') DEFAULT 'Owned',
  `rental_name` varchar(100) DEFAULT NULL,
  `vehicle_model` varchar(100) DEFAULT NULL,
  `license_plate` varchar(50) NOT NULL,
  `seat_capacity` int(11) DEFAULT 0,
  `vehicle_photo` varchar(255) DEFAULT 'assets/img/default_bus.png',
  `status` enum('Active','Maintenance','Inactive') DEFAULT 'Active',
  `current_speed` float DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `school_buses`
--

INSERT INTO `school_buses` (`id`, `driver_id`, `bus_number`, `route_name`, `current_lat`, `current_lng`, `is_active`, `last_updated`, `vehicle_type`, `ownership`, `rental_name`, `vehicle_model`, `license_plate`, `seat_capacity`, `vehicle_photo`, `status`, `current_speed`) VALUES
(1, 11, 'V-585', 'Route AB', '16.888329406779665', '96.11516053604247', 0, '2025-12-27 05:57:55', 'School Ferry', 'Owned', '', '2008', '6G-2195', 12, 'assets/img/default_bus.png', 'Active', 0);

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `school_name` varchar(255) DEFAULT 'International School ERP',
  `school_phone` varchar(50) DEFAULT '+959 123 456 789',
  `school_email` varchar(100) DEFAULT 'info@school.com',
  `school_address` text DEFAULT NULL,
  `current_session` varchar(50) DEFAULT '2025-2026',
  `school_logo` varchar(255) DEFAULT 'assets/img/logo.png',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `school_lat` varchar(50) DEFAULT NULL,
  `school_lng` varchar(50) DEFAULT NULL,
  `allowed_radius` int(11) DEFAULT 100,
  `start_time` time DEFAULT '09:00:00',
  `late_buffer_min` int(11) DEFAULT 15,
  `check_in_deadline` time DEFAULT '10:00:00',
  `check_out_open` time DEFAULT '17:00:00',
  `late_fine` decimal(10,0) DEFAULT 2000
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `school_name`, `school_phone`, `school_email`, `school_address`, `current_session`, `school_logo`, `updated_at`, `school_lat`, `school_lng`, `allowed_radius`, `start_time`, `late_buffer_min`, `check_in_deadline`, `check_out_open`, `late_fine`) VALUES
(1, 'GC Edu ERP', '+959 123 456 789', 'info@school.com', 'No.123, Pyay Road, Yangon, Myanmar', '2025-2026', 'assets/img/logo_1766506643_742.png', '2025-12-30 16:29:52', '16.88833911595722', '96.11513828146167', 100, '09:00:00', 15, '10:00:00', '17:00:00', 2000);

-- --------------------------------------------------------

--
-- Table structure for table `staff_attendance`
--

CREATE TABLE `staff_attendance` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `status` enum('Present','Absent','Leave','Late') DEFAULT 'Absent',
  `location_lat` varchar(50) DEFAULT NULL,
  `location_lng` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff_attendance`
--

INSERT INTO `staff_attendance` (`id`, `user_id`, `date`, `check_in`, `check_out`, `status`, `location_lat`, `location_lng`, `created_at`) VALUES
(1, 1, '2025-12-22', '17:31:23', '17:32:20', 'Late', NULL, NULL, '2025-12-22 16:31:23'),
(2, 4, '2025-12-22', NULL, NULL, 'Absent', NULL, NULL, '2025-12-22 16:58:18'),
(3, 2, '2025-12-22', NULL, NULL, 'Absent', NULL, NULL, '2025-12-22 16:58:18'),
(4, 6, '2025-12-22', NULL, '18:24:36', 'Absent', NULL, NULL, '2025-12-22 16:58:18'),
(5, 3, '2025-12-22', NULL, NULL, 'Absent', NULL, NULL, '2025-12-22 16:58:18'),
(6, 5, '2025-12-22', NULL, NULL, 'Absent', NULL, NULL, '2025-12-22 16:58:18'),
(7, 7, '2025-12-22', NULL, NULL, 'Absent', NULL, NULL, '2025-12-22 16:58:18'),
(8, 6, '2025-12-23', '16:35:11', '17:48:54', 'Late', NULL, NULL, '2025-12-23 15:35:11'),
(9, 3, '2025-12-24', '05:23:15', '05:23:30', 'Present', NULL, NULL, '2025-12-24 04:23:15'),
(10, 6, '2025-12-25', '16:19:56', '16:25:10', 'Late', NULL, NULL, '2025-12-25 15:19:56'),
(11, 6, '2025-12-26', '22:02:03', '22:02:06', 'Late', NULL, NULL, '2025-12-26 15:32:03'),
(12, 1, '2025-12-30', '21:42:27', '22:41:24', 'Late', '16.888329406779665', '96.11516053604247', '2025-12-30 15:12:27');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `admission_no` varchar(20) NOT NULL,
  `class_id` int(11) DEFAULT NULL,
  `bus_id` int(11) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `gender` enum('Male','Female') DEFAULT 'Male',
  `parent_name` varchar(100) DEFAULT NULL,
  `parent_phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `photo` varchar(255) DEFAULT 'assets/img/default_student.png',
  `status` enum('active','inactive','graduated','blacklist') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `password` varchar(255) DEFAULT NULL,
  `parent_password` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `admission_no`, `class_id`, `bus_id`, `full_name`, `email`, `dob`, `gender`, `parent_name`, `parent_phone`, `address`, `photo`, `status`, `created_at`, `password`, `parent_password`) VALUES
(1, '00009', 5, NULL, 'Myo Myint Thu', NULL, '2014-07-10', 'Male', 'aa', '09456571559', 'No.57(B), A1 Street (Shwe Hnin Si, Lane 6, Yangon)', 'assets/uploads/STD_1765341623.jpg', 'active', '2025-12-10 04:40:23', '$2y$10$.B/M6gmFut33IEzJVmAqZ.V3bdQ90/PDVAGyKZ4hj.O/tnxAQZUkO', '$2y$10$I0j1/p8.rX9/Xq0.Xq0.Xq0.Xq0.Xq0.Xq0.Xq0.Xq0.Xq0'),
(4, '2025-0003', 4, 1, 'Pyae Phyo Han 2', NULL, '2025-12-10', 'Male', 'aaggg', '09456571559', 'adfadf', 'assets/img/default_student.png', 'active', '2025-12-10 16:58:21', '$2y$10$Hf0B9NzvSEqSOqHjOMSfuONOanv5lrdKfRygRMFnHmY1vmEmJRQxu', '$2y$10$93.L3SGMU9Zzi1ry.J/xgurcZ1eWvC6DiQGe8pXqu8O3vQX1WMxGO'),
(5, '2025-0004', 4, NULL, 'mg mg 2', NULL, '0000-00-00', 'Male', 'aa', '09795595033', 'kjakldsjf@gmail.com', 'assets/img/default_student.png', 'active', '2025-12-22 10:40:06', '$2y$10$g6VsOZC58Jr6eyMci4Iyku3KLWwGHpI6fYBhsgUd1IZyEYT381Pfq', '$2y$10$g6VsOZC58Jr6eyMci4Iyku3KLWwGHpI6fYBhsgUd1IZyEYT381Pfq'),
(6, '2025-001', 5, NULL, 'Mg Mg', NULL, '0000-00-00', 'Male', 'U Hla (Father)', '09123456789', '', 'assets/img/default_student.png', 'active', '2025-12-22 18:03:40', '$2y$10$KqcospAIYFcZ.GMDPlvHFO3G3.AYVxuV.DFxsIxU620UB/VeyRdOO', '$2y$10$CXEUArG9Nzt8ZpIiQFldVuV/flrcpS0i0uj4KxAoBH/f6/tyg6pLO'),
(7, '2025-0002', 5, NULL, 'bbc', NULL, '2020-01-23', 'Male', 'aaggg', '098887777', 'adfadf', 'assets/img/default_student.png', 'active', '2025-12-23 13:44:12', '$2y$10$JyaAE.a51b4gHD7mc30JMOk0dOy7AvzQAJIHriflRN5uMDMOtHsoK', '$2y$10$JyaAE.a51b4gHD7mc30JMOk0dOy7AvzQAJIHriflRN5uMDMOtHsoK'),
(8, '2025-0005', NULL, NULL, 'yen', NULL, '2020-07-31', 'Male', 'aaggg', '09456571559', '', 'assets/img/default_student.png', 'active', '2025-12-31 02:43:02', '$2y$10$yT/dApm1O2wKB/x9Qnsgpuh0RJ/HrHwWWZLJhqjmwnTIIQxe7AqQe', '$2y$10$yT/dApm1O2wKB/x9Qnsgpuh0RJ/HrHwWWZLJhqjmwnTIIQxe7AqQe');

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `id` int(11) NOT NULL,
  `subject_name` varchar(100) NOT NULL,
  `subject_code` varchar(50) DEFAULT NULL,
  `type` enum('Theory','Practical') DEFAULT 'Theory',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `subject_name`, `subject_code`, `type`, `created_at`) VALUES
(1, 'English', '', 'Theory', '2025-12-23 15:01:24'),
(2, 'Mathematics', '', 'Theory', '2025-12-24 04:14:27'),
(3, 'Myanmar', '', 'Theory', '2025-12-24 04:20:42');

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

CREATE TABLE `teachers` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `subject` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`id`, `name`, `email`, `phone`, `subject`, `status`, `created_at`) VALUES
(1, 'Pyae Phyo Han', 'pyaephyohansep18@gmail.com', '09456571559', 'dfadf', 'inactive', '2025-12-03 15:45:27');

-- --------------------------------------------------------

--
-- Table structure for table `timetables`
--

CREATE TABLE `timetables` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `room_number` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `timetables`
--

INSERT INTO `timetables` (`id`, `class_id`, `subject_id`, `day_of_week`, `start_time`, `end_time`, `room_number`) VALUES
(1, 4, 1, 'Monday', '21:31:00', '22:31:00', ''),
(2, 5, 1, 'Monday', '09:00:00', '10:00:00', ''),
(3, 5, 3, 'Monday', '11:00:00', '12:00:00', '');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','teacher','student','parent','staff','driver') DEFAULT 'staff',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `avatar` varchar(255) DEFAULT 'assets/img/default_user.png',
  `status` enum('active','inactive') DEFAULT 'active',
  `designation` varchar(100) DEFAULT 'Staff',
  `basic_salary` decimal(10,2) DEFAULT 0.00,
  `join_date` date DEFAULT curdate(),
  `department_id` int(11) DEFAULT NULL,
  `designation_id` int(11) DEFAULT NULL,
  `employment_type` enum('Full Time','Part Time') DEFAULT 'Full Time',
  `pay_basis` enum('Monthly','Daily','Hourly') DEFAULT 'Monthly',
  `pay_rate` decimal(10,2) DEFAULT 0.00,
  `leave_balance` int(11) DEFAULT 14,
  `dob` date DEFAULT NULL,
  `address` text DEFAULT NULL,
  `nrc_no` varchar(50) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `full_name`, `phone`, `email`, `password`, `role`, `created_at`, `avatar`, `status`, `designation`, `basic_salary`, `join_date`, `department_id`, `designation_id`, `employment_type`, `pay_basis`, `pay_rate`, `leave_balance`, `dob`, `address`, `nrc_no`, `photo`) VALUES
(1, 'admin', NULL, NULL, 'admin@school.com', '$2y$10$MJj2dQMhQTTLf/TAvdLOAe7YOXAIOj08QtQnvQUkD6S9M.et0Cw9.', 'admin', '2025-12-03 14:45:40', 'assets/img/default_user.png', 'active', 'Staff', 0.00, '2025-12-22', NULL, NULL, 'Full Time', 'Monthly', 0.00, 14, NULL, NULL, NULL, NULL),
(2, 'pph', 'adfjakdf', '09456571559', 'pyaephyohansep18@gmail.com', '$2y$10$WcwX2NSTzLFFuqb7X0G7Cuveika6R8xoOj1zxvi/b7vtumjtQrwK.', 'teacher', '2025-12-10 03:37:26', 'assets/img/default_user.png', 'active', 'Staff', 1350000.00, '2025-12-22', NULL, NULL, 'Full Time', 'Monthly', 0.00, 14, NULL, NULL, NULL, NULL),
(3, 'gc', 'gc', '09782122084', 'gc@gmail.com', '$2y$10$jyxymsPVEb9SKrk.g43FLOOZuazCEQWqt/awwhfZxuo1h18iusBfq', 'teacher', '2025-12-10 17:16:54', 'assets/img/default_user.png', 'active', 'Staff', 0.00, '2025-12-22', NULL, NULL, 'Full Time', 'Monthly', 0.00, 14, NULL, NULL, NULL, NULL),
(4, 'marketing_team', NULL, NULL, 'marketing@school.com', '$2y$10$I0j1/p8.rX9/Xq0.Xq0.Xq0.Xq0.Xq0.Xq0.Xq0.Xq0.Xq0', '', '2025-12-10 17:23:21', 'assets/img/default_user.png', 'active', 'Staff', 0.00, '2025-12-22', NULL, NULL, 'Full Time', 'Monthly', 0.00, 14, NULL, NULL, NULL, NULL),
(5, 'mgmg', 'mg mg', '', 'kjakldsjf@gmail.com', '$2y$10$a81biX5euOPkwsGcws1l3ebrtcQN/gq6a6ABI1oA97LG0Jmz4UmKq', '', '2025-12-22 09:50:55', 'assets/img/default_user.png', 'active', 'Staff', 0.00, '2025-12-22', NULL, NULL, 'Full Time', 'Monthly', 0.00, 14, NULL, NULL, NULL, NULL),
(6, 'arthuz', 'arthuz', '09782122084', 'aeeeen@gmail.com', '$2y$10$7VOAbCg7FbgZmzoNnuSBb.nPEb6vTD6PgFWJekNMUwaPxvP8aQfbm', 'teacher', '2025-12-22 10:42:31', 'assets/uploads/users/STAFF_6_1766424250.jpg', 'active', 'Staff', 0.00, '2025-12-22', NULL, NULL, 'Full Time', 'Monthly', 0.00, 14, NULL, NULL, NULL, NULL),
(7, 'Tr_Kyaw', 'sayargyi', '09782122084', 'teacher@school.com', '$2y$10$I0j1/p8.rX9/Xq0.Xq0.Xq0.Xq0.Xq0.Xq0.Xq0.Xq0.Xq0', 'teacher', '2025-12-22 14:42:36', 'assets/img/default_user.png', 'active', 'Staff', 0.00, '2025-12-22', 3, 1, 'Full Time', 'Monthly', 0.00, 14, NULL, NULL, NULL, NULL),
(8, 'teacher1', 'U Ba (Teacher)', NULL, 'teacher1@school.com', '$2y$10$KqcospAIYFcZ.GMDPlvHFO3G3.AYVxuV.DFxsIxU620UB/VeyRdOO', 'teacher', '2025-12-22 18:03:39', 'assets/img/default_user.png', 'active', 'Staff', 0.00, '2025-12-23', NULL, NULL, 'Full Time', 'Monthly', 0.00, 14, NULL, NULL, NULL, NULL),
(11, 'driver1', 'Ko Maung (Driver)', '', 'driver@school.com', '$2y$10$wcWCwDHnLKw9fATnjXVj3uEnywmHiClzRbOfpKw61hYcs5CvxQd8K', 'driver', '2025-12-23 04:43:02', 'assets/img/default_user.png', 'active', 'Driver', 0.00, '2025-12-23', 7, 7, 'Full Time', 'Monthly', 0.00, 14, NULL, NULL, NULL, NULL),
(12, 'pph', 'Pyae Phyo Han', '09456571559', 'pyaephyohansep18@gmail.com', '$2y$10$tVVsTjDxCVAvc1vWe3Nwyuo8R54jHmcNquOx3737rgemwUiU1Fax6', 'staff', '2025-12-27 05:29:30', 'assets/img/default_user.png', 'active', 'Staff', 0.00, '2025-12-27', 12, 4, 'Full Time', 'Monthly', 1000000.00, 16, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `vehicle_fuel_logs`
--

CREATE TABLE `vehicle_fuel_logs` (
  `id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `fuel_type` varchar(50) DEFAULT 'Octane 92',
  `filled_by` int(11) NOT NULL COMMENT 'User ID of who filled data',
  `fill_date` datetime DEFAULT current_timestamp(),
  `liters` decimal(10,2) NOT NULL,
  `price_per_liter` decimal(10,2) DEFAULT 0.00,
  `cost` decimal(12,2) NOT NULL,
  `odometer_reading` int(11) DEFAULT NULL COMMENT 'Current Mileage',
  `receipt_photo` varchar(255) DEFAULT NULL,
  `station_name` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vehicle_fuel_logs`
--

INSERT INTO `vehicle_fuel_logs` (`id`, `vehicle_id`, `fuel_type`, `filled_by`, `fill_date`, `liters`, `price_per_liter`, `cost`, `odometer_reading`, `receipt_photo`, `station_name`, `notes`, `created_at`) VALUES
(3, 1, 'Octane 92', 1, '2025-12-31 09:53:41', 20.00, 2900.00, 58000.00, 100, '', 'Max', NULL, '2025-12-31 03:23:41');

-- --------------------------------------------------------

--
-- Table structure for table `vehicle_maintenance`
--

CREATE TABLE `vehicle_maintenance` (
  `id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `service_date` date NOT NULL,
  `service_type` varchar(100) NOT NULL COMMENT 'Oil Change, Tire, Repair, etc.',
  `workshop_name` varchar(100) DEFAULT NULL,
  `cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `description` text DEFAULT NULL,
  `receipt_photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `virtual_classes`
--

CREATE TABLE `virtual_classes` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `topic` varchar(255) NOT NULL,
  `meeting_code` varchar(100) NOT NULL,
  `start_time` datetime NOT NULL,
  `status` enum('scheduled','live','ended') DEFAULT 'scheduled',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `join_url` text DEFAULT NULL,
  `platform` varchar(50) DEFAULT 'Other'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `virtual_classes`
--

INSERT INTO `virtual_classes` (`id`, `class_id`, `teacher_id`, `topic`, `meeting_code`, `start_time`, `status`, `created_at`, `join_url`, `platform`) VALUES
(9, 5, 1, 'HOD Meeting ', 'SchoolERP_Live_20251225165258_694d5dda68dae', '2025-12-25 22:22:00', 'scheduled', '2025-12-25 15:52:58', '', 'Jitsi');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `book_issues`
--
ALTER TABLE `book_issues`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `chat_groups`
--
ALTER TABLE `chat_groups`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `chat_group_members`
--
ALTER TABLE `chat_group_members`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `class_subjects`
--
ALTER TABLE `class_subjects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `subject_id` (`subject_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `designations`
--
ALTER TABLE `designations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `exams`
--
ALTER TABLE `exams`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `exam_marks`
--
ALTER TABLE `exam_marks`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `exam_schedules`
--
ALTER TABLE `exam_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `exam_id` (`exam_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `subject_id` (`subject_id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `expense_categories`
--
ALTER TABLE `expense_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `fee_types`
--
ALTER TABLE `fee_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `holidays`
--
ALTER TABLE `holidays`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `inquiries`
--
ALTER TABLE `inquiries`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `newsfeed`
--
ALTER TABLE `newsfeed`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payroll`
--
ALTER TABLE `payroll`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `post_comments`
--
ALTER TABLE `post_comments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `post_likes`
--
ALTER TABLE `post_likes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `resources`
--
ALTER TABLE `resources`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `route_history`
--
ALTER TABLE `route_history`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `school_buses`
--
ALTER TABLE `school_buses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `staff_attendance`
--
ALTER TABLE `staff_attendance`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `admission_no` (`admission_no`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `timetables`
--
ALTER TABLE `timetables`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_id` (`class_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `vehicle_fuel_logs`
--
ALTER TABLE `vehicle_fuel_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `vehicle_maintenance`
--
ALTER TABLE `vehicle_maintenance`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `virtual_classes`
--
ALTER TABLE `virtual_classes`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `book_issues`
--
ALTER TABLE `book_issues`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `chat_groups`
--
ALTER TABLE `chat_groups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `chat_group_members`
--
ALTER TABLE `chat_group_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `class_subjects`
--
ALTER TABLE `class_subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `designations`
--
ALTER TABLE `designations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `exams`
--
ALTER TABLE `exams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `exam_marks`
--
ALTER TABLE `exam_marks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `exam_schedules`
--
ALTER TABLE `exam_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `expense_categories`
--
ALTER TABLE `expense_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `fee_types`
--
ALTER TABLE `fee_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `holidays`
--
ALTER TABLE `holidays`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inquiries`
--
ALTER TABLE `inquiries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `leave_requests`
--
ALTER TABLE `leave_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `newsfeed`
--
ALTER TABLE `newsfeed`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `payroll`
--
ALTER TABLE `payroll`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `post_comments`
--
ALTER TABLE `post_comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `post_likes`
--
ALTER TABLE `post_likes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `resources`
--
ALTER TABLE `resources`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `route_history`
--
ALTER TABLE `route_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `school_buses`
--
ALTER TABLE `school_buses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `staff_attendance`
--
ALTER TABLE `staff_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `timetables`
--
ALTER TABLE `timetables`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `vehicle_fuel_logs`
--
ALTER TABLE `vehicle_fuel_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `vehicle_maintenance`
--
ALTER TABLE `vehicle_maintenance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `virtual_classes`
--
ALTER TABLE `virtual_classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `class_subjects`
--
ALTER TABLE `class_subjects`
  ADD CONSTRAINT `class_subjects_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_subjects_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_schedules`
--
ALTER TABLE `exam_schedules`
  ADD CONSTRAINT `exam_schedules_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_schedules_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_schedules_ibfk_3` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `timetables`
--
ALTER TABLE `timetables`
  ADD CONSTRAINT `timetables_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
