-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: sql212.byetcluster.com
-- Generation Time: Dec 26, 2026 at 06:15 PM
-- Server version: 11.8.10-MariaDB
-- PHP Version: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_43784290_cse_necexampreparation`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `action` varchar(120) NOT NULL,
  `entity_type` varchar(60) DEFAULT NULL,
  `entity_id` int(10) UNSIGNED DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `entity_type`, `entity_id`, `details`, `ip_address`, `created_at`) VALUES
(2, 1, 'student.permanently_deleted', 'user', 4, 'Permanently deleted student username: newtonadhikari25', '103.24.23.82', '2026-12-26 23:18:31');

-- --------------------------------------------------------

--
-- Table structure for table `blueprint_chapter_distribution`
--

CREATE TABLE `blueprint_chapter_distribution` (
  `id` int(10) UNSIGNED NOT NULL,
  `blueprint_id` int(10) UNSIGNED NOT NULL,
  `chapter_id` int(10) UNSIGNED NOT NULL,
  `question_count` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blueprint_difficulty_distribution`
--

CREATE TABLE `blueprint_difficulty_distribution` (
  `id` int(10) UNSIGNED NOT NULL,
  `blueprint_id` int(10) UNSIGNED NOT NULL,
  `difficulty` enum('easy','medium','hard') NOT NULL,
  `percentage` decimal(5,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blueprint_topic_distribution`
--

CREATE TABLE `blueprint_topic_distribution` (
  `id` int(10) UNSIGNED NOT NULL,
  `blueprint_id` int(10) UNSIGNED NOT NULL,
  `topic_id` int(10) UNSIGNED NOT NULL,
  `question_count` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blueprint_unit_distribution`
--

CREATE TABLE `blueprint_unit_distribution` (
  `id` int(10) UNSIGNED NOT NULL,
  `blueprint_id` int(10) UNSIGNED NOT NULL,
  `chapter_id` int(10) UNSIGNED NOT NULL,
  `unit_id` int(10) UNSIGNED NOT NULL,
  `question_count` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blueprint_versions`
--

CREATE TABLE `blueprint_versions` (
  `id` int(10) UNSIGNED NOT NULL,
  `blueprint_id` int(10) UNSIGNED NOT NULL,
  `version_number` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `config_json` mediumtext NOT NULL,
  `published_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `published_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chapters`
--

CREATE TABLE `chapters` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `display_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `status` enum('published','draft','archived') NOT NULL DEFAULT 'draft',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chapters`
--

INSERT INTO `chapters` (`id`, `code`, `title`, `description`, `display_order`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(1, '1', 'General Knowledge', 'Basic', 0, 'archived', 1, '2026-12-26 20:21:02', '2026-12-26 23:10:37');

-- --------------------------------------------------------

--
-- Table structure for table `examinations`
--

CREATE TABLE `examinations` (
  `id` int(10) UNSIGNED NOT NULL,
  `blueprint_id` int(10) UNSIGNED NOT NULL,
  `blueprint_version_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `exam_type` enum('unit','chapter','mock','custom') NOT NULL DEFAULT 'mock',
  `duration_minutes` int(10) UNSIGNED NOT NULL DEFAULT 60,
  `total_questions` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_marks` decimal(8,2) NOT NULL DEFAULT 0.00,
  `passing_marks` decimal(8,2) NOT NULL DEFAULT 0.00,
  `passing_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `positive_marks` decimal(5,2) NOT NULL DEFAULT 1.00,
  `negative_marks` decimal(5,2) NOT NULL DEFAULT 0.00,
  `randomize_questions` tinyint(1) NOT NULL DEFAULT 1,
  `randomize_options` tinyint(1) NOT NULL DEFAULT 0,
  `exclude_previous_attempts` tinyint(1) NOT NULL DEFAULT 0,
  `avoid_recent_questions` tinyint(1) NOT NULL DEFAULT 1,
  `distinct_per_student` tinyint(1) NOT NULL DEFAULT 1,
  `max_attempts` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `answer_review_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `selection_fallback` enum('relax_difficulty','relax_unit','fail') NOT NULL DEFAULT 'relax_difficulty',
  `status` enum('scheduled','published','closed') NOT NULL DEFAULT 'published',
  `available_from` datetime DEFAULT NULL,
  `available_until` datetime DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `examination_attempts`
--

CREATE TABLE `examination_attempts` (
  `id` int(10) UNSIGNED NOT NULL,
  `examination_id` int(10) UNSIGNED NOT NULL,
  `blueprint_id` int(10) UNSIGNED NOT NULL,
  `blueprint_version_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `attempt_number` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `status` enum('in_progress','submitted','auto_finalized','graded') NOT NULL DEFAULT 'in_progress',
  `started_at` datetime NOT NULL,
  `deadline_at` datetime NOT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `time_taken_seconds` int(10) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `selection_seed` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `examination_blueprints`
--

CREATE TABLE `examination_blueprints` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(180) NOT NULL,
  `exam_type` enum('unit','chapter','mock','custom') NOT NULL DEFAULT 'mock',
  `description` text DEFAULT NULL,
  `total_questions` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_marks` decimal(8,2) NOT NULL DEFAULT 0.00,
  `duration_minutes` int(10) UNSIGNED NOT NULL DEFAULT 60,
  `passing_marks` decimal(8,2) NOT NULL DEFAULT 0.00,
  `passing_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `positive_marks` decimal(5,2) NOT NULL DEFAULT 1.00,
  `negative_marks` decimal(5,2) NOT NULL DEFAULT 0.00,
  `randomize_questions` tinyint(1) NOT NULL DEFAULT 1,
  `randomize_options` tinyint(1) NOT NULL DEFAULT 0,
  `exclude_previous_attempts` tinyint(1) NOT NULL DEFAULT 0,
  `avoid_recent_questions` tinyint(1) NOT NULL DEFAULT 1,
  `distinct_per_student` tinyint(1) NOT NULL DEFAULT 1,
  `max_attempts` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `answer_review_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `selection_fallback` enum('relax_difficulty','relax_unit','fail') NOT NULL DEFAULT 'relax_difficulty',
  `available_from` datetime DEFAULT NULL,
  `available_until` datetime DEFAULT NULL,
  `status` enum('draft','published','archived') NOT NULL DEFAULT 'draft',
  `current_version_id` int(10) UNSIGNED DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `examination_questions`
--

CREATE TABLE `examination_questions` (
  `id` int(10) UNSIGNED NOT NULL,
  `attempt_id` int(10) UNSIGNED NOT NULL,
  `question_id` int(10) UNSIGNED NOT NULL,
  `display_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `question_text_snapshot` text NOT NULL,
  `question_image_path` varchar(255) DEFAULT NULL,
  `options_snapshot` mediumtext NOT NULL,
  `correct_answer_key` varchar(4) NOT NULL,
  `marks` decimal(5,2) NOT NULL DEFAULT 1.00,
  `negative_marks` decimal(5,2) NOT NULL DEFAULT 0.00,
  `chapter_id` int(10) UNSIGNED DEFAULT NULL,
  `unit_id` int(10) UNSIGNED DEFAULT NULL,
  `topic_id` int(10) UNSIGNED DEFAULT NULL,
  `difficulty` enum('easy','medium','hard') NOT NULL DEFAULT 'medium'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `examination_results`
--

CREATE TABLE `examination_results` (
  `id` int(10) UNSIGNED NOT NULL,
  `attempt_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `examination_id` int(10) UNSIGNED NOT NULL,
  `total_questions` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `correct_answers` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `incorrect_answers` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `unattempted` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `max_marks` decimal(8,2) NOT NULL DEFAULT 0.00,
  `positive_marks_obtained` decimal(8,2) NOT NULL DEFAULT 0.00,
  `negative_marks_obtained` decimal(8,2) NOT NULL DEFAULT 0.00,
  `final_marks` decimal(8,2) NOT NULL DEFAULT 0.00,
  `percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `passed` tinyint(1) NOT NULL DEFAULT 0,
  `calculated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_violations`
--

CREATE TABLE `exam_violations` (
  `id` int(10) UNSIGNED NOT NULL,
  `attempt_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `violation_type` enum('fullscreen_exit','tab_hidden','window_blur','other') NOT NULL,
  `occurred_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `details` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(60) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `success` tinyint(1) NOT NULL DEFAULT 0,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `username`, `ip_address`, `success`, `attempted_at`) VALUES
(1, 'newtonadhikari', '103.24.23.82', 1, '2026-12-26 20:12:35'),
(6, 'newtonadhikari', '103.24.23.82', 1, '2026-12-26 22:08:29'),
(7, 'babita', '103.24.23.82', 0, '2026-12-26 22:20:22'),
(8, 'newtonadhikari', '103.24.23.82', 1, '2026-12-26 22:55:37'),
(9, 'newtonadhikari', '103.24.23.82', 1, '2026-12-26 22:55:46'),
(10, 'newtonadhikari', '103.24.23.82', 0, '2026-12-26 23:06:22'),
(11, 'newtonadhikari', '103.24.23.82', 0, '2026-12-26 23:06:25'),
(12, 'newtonadhikari', '103.24.23.82', 0, '2026-12-26 23:06:29'),
(13, 'newtonadhikari', '103.24.23.82', 0, '2026-12-26 23:06:35'),
(14, 'newtonadhikari', '103.24.23.82', 1, '2026-12-26 23:06:39');

-- --------------------------------------------------------

--
-- Table structure for table `notes`
--

CREATE TABLE `notes` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `note_type` enum('external','file','written') NOT NULL DEFAULT 'written',
  `written_content` mediumtext DEFAULT NULL,
  `chapter_id` int(10) UNSIGNED DEFAULT NULL,
  `unit_id` int(10) UNSIGNED DEFAULT NULL,
  `topic_id` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('published','draft','archived') NOT NULL DEFAULT 'draft',
  `display_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `note_attachments`
--

CREATE TABLE `note_attachments` (
  `id` int(10) UNSIGNED NOT NULL,
  `note_id` int(10) UNSIGNED NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(200) NOT NULL,
  `mime_type` varchar(120) NOT NULL,
  `file_size` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `note_external_links`
--

CREATE TABLE `note_external_links` (
  `id` int(10) UNSIGNED NOT NULL,
  `note_id` int(10) UNSIGNED NOT NULL,
  `url` varchar(500) NOT NULL,
  `provider` varchar(60) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `title` varchar(180) NOT NULL,
  `message` text DEFAULT NULL,
  `type` enum('info','success','warning','error') NOT NULL DEFAULT 'info',
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `token_hash` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `platform_settings`
--

CREATE TABLE `platform_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `setting_key` varchar(80) NOT NULL,
  `setting_value` varchar(500) DEFAULT NULL,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `platform_settings`
--

INSERT INTO `platform_settings` (`id`, `setting_key`, `setting_value`, `updated_by`, `updated_at`) VALUES
(1, 'site_name', 'NEC PREP', 1, '2026-12-26 22:23:06'),
(2, 'site_fullname', 'Nepal Engineering Council Licence Examination Preparation', 1, '2026-12-26 22:23:06'),
(3, 'site_tagline', 'Prepare with Knowledge. Practice with Confidence. Achieve with Excellence.', 1, '2026-12-26 22:23:06'),
(4, 'contact_email', 'dev@newtonadhikari.cc.cd', 1, '2026-12-26 22:23:06'),
(5, 'contact_phone', '+91-9398350151', 1, '2026-12-26 22:23:06'),
(6, 'max_upload_mb', '10', 1, '2026-12-26 22:23:06'),
(7, 'session_timeout_minutes', '120', 1, '2026-12-26 22:23:06'),
(8, 'max_login_attempts', '5', 1, '2026-12-26 22:23:06'),
(9, 'login_lockout_minutes', '15', 1, '2026-12-26 22:23:06'),
(10, 'recent_question_days', '30', 1, '2026-12-26 22:23:06'),
(11, 'answer_review_default', '1', NULL, '2026-12-26 20:06:12');

-- --------------------------------------------------------

--
-- Table structure for table `questions`
--

CREATE TABLE `questions` (
  `id` int(10) UNSIGNED NOT NULL,
  `chapter_id` int(10) UNSIGNED NOT NULL,
  `unit_id` int(10) UNSIGNED DEFAULT NULL,
  `topic_id` int(10) UNSIGNED DEFAULT NULL,
  `difficulty` enum('easy','medium','hard') NOT NULL DEFAULT 'medium',
  `question_type` enum('mcq_single') NOT NULL DEFAULT 'mcq_single',
  `question_text` text NOT NULL,
  `question_image_path` varchar(255) DEFAULT NULL,
  `marks` decimal(5,2) NOT NULL DEFAULT 1.00,
  `negative_marks` decimal(5,2) NOT NULL DEFAULT 0.00,
  `explanation` text DEFAULT NULL,
  `status` enum('published','draft','archived') NOT NULL DEFAULT 'draft',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `question_import_jobs`
--

CREATE TABLE `question_import_jobs` (
  `id` int(10) UNSIGNED NOT NULL,
  `filename` varchar(200) NOT NULL,
  `total_rows` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `valid_rows` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `invalid_rows` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `error_report` mediumtext DEFAULT NULL,
  `validated_data` mediumtext DEFAULT NULL,
  `status` enum('pending','validated','imported','failed') NOT NULL DEFAULT 'pending',
  `imported_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `question_import_jobs`
--

INSERT INTO `question_import_jobs` (`id`, `filename`, `total_rows`, `valid_rows`, `invalid_rows`, `error_report`, `validated_data`, `status`, `imported_by`, `created_at`, `updated_at`) VALUES
(1, 'nec-prep-question-import-50-questions-no-bom.csv', 50, 0, 50, '[\"Row 2: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 3: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 4: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 5: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 6: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 7: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 8: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 9: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 10: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 11: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 12: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 13: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 14: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 15: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 16: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 17: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 18: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 19: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 20: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 21: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 22: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 23: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 24: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 25: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 26: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 27: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 28: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 29: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 30: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 31: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 32: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 33: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 34: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 35: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 36: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 37: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 38: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 39: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 40: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 41: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 42: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 43: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 44: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 45: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 46: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 47: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 48: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 49: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 50: Topic \'Intro\' not found in unit \'1.1\'.\",\"Row 51: Topic \'Intro\' not found in unit \'1.1\'.\"]', NULL, 'failed', 1, '2026-12-26 20:34:06', '2026-12-26 20:34:06');
INSERT INTO `question_import_jobs` (`id`, `filename`, `total_rows`, `valid_rows`, `invalid_rows`, `error_report`, `validated_data`, `status`, `imported_by`, `created_at`, `updated_at`) VALUES
(2, 'nec-prep-question-import-50-questions-topic-unassigned.csv', 50, 50, 0, '[]', '[{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Who was the first Prime Minister of India?\",\"options\":{\"a\":\"Jawaharlal Nehru\",\"b\":\"Sardar Patel\",\"c\":\"Rajendra Prasad\",\"d\":\"Lal Bahadur Shastri\"},\"correct_answer\":\"a\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Jawaharlal Nehru became India\'s first Prime Minister in 1947.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Who is known as the Father of the Nation in India?\",\"options\":{\"a\":\"Subhas Chandra Bose\",\"b\":\"Mahatma Gandhi\",\"c\":\"Bhagat Singh\",\"d\":\"Bal Gangadhar Tilak\"},\"correct_answer\":\"b\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Mahatma Gandhi is widely known as the Father of the Nation in India.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"In which year did India gain independence?\",\"options\":{\"a\":\"1945\",\"b\":\"1946\",\"c\":\"1947\",\"d\":\"1950\"},\"correct_answer\":\"c\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"India gained independence from British rule on 15 August 1947.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Who founded the Maurya Empire?\",\"options\":{\"a\":\"Ashoka\",\"b\":\"Chandragupta Maurya\",\"c\":\"Bindusara\",\"d\":\"Harsha\"},\"correct_answer\":\"b\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Chandragupta Maurya established the Maurya Empire around 322 BCE.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Who was the first President of India?\",\"options\":{\"a\":\"Dr. Rajendra Prasad\",\"b\":\"Dr. S. Radhakrishnan\",\"c\":\"Zakir Hussain\",\"d\":\"V. V. Giri\"},\"correct_answer\":\"a\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Dr. Rajendra Prasad became India\'s first President in 1950.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Who wrote the Indian national anthem?\",\"options\":{\"a\":\"Bankim Chandra Chatterjee\",\"b\":\"Sarojini Naidu\",\"c\":\"Rabindranath Tagore\",\"d\":\"Premchand\"},\"correct_answer\":\"c\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Rabindranath Tagore wrote Jana Gana Mana.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Who was known as the Iron Man of India?\",\"options\":{\"a\":\"Jawaharlal Nehru\",\"b\":\"Sardar Vallabhbhai Patel\",\"c\":\"Bhagat Singh\",\"d\":\"Rajendra Prasad\"},\"correct_answer\":\"b\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Sardar Vallabhbhai Patel is known as the Iron Man of India.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Who founded the Mughal Empire in India?\",\"options\":{\"a\":\"Akbar\",\"b\":\"Shah Jahan\",\"c\":\"Humayun\",\"d\":\"Babur\"},\"correct_answer\":\"d\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Babur founded the Mughal Empire after the First Battle of Panipat in 1526.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Who was the first woman Prime Minister of India?\",\"options\":{\"a\":\"Indira Gandhi\",\"b\":\"Sarojini Naidu\",\"c\":\"Pratibha Patil\",\"d\":\"Sucheta Kripalani\"},\"correct_answer\":\"a\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Indira Gandhi became India\'s first woman Prime Minister in 1966.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"The Quit India Movement was launched in which year?\",\"options\":{\"a\":\"1930\",\"b\":\"1942\",\"c\":\"1947\",\"d\":\"1920\"},\"correct_answer\":\"b\",\"difficulty\":\"medium\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Mahatma Gandhi launched the Quit India Movement in August 1942.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which is the largest state in India by area?\",\"options\":{\"a\":\"Uttar Pradesh\",\"b\":\"Maharashtra\",\"c\":\"Rajasthan\",\"d\":\"Madhya Pradesh\"},\"correct_answer\":\"c\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Rajasthan is the largest Indian state by geographical area.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which is the longest river in India?\",\"options\":{\"a\":\"Ganga\",\"b\":\"Yamuna\",\"c\":\"Godavari\",\"d\":\"Narmada\"},\"correct_answer\":\"a\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"The Ganga is generally recognized as India\'s longest river.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which is the highest mountain peak in the world?\",\"options\":{\"a\":\"K2\",\"b\":\"Kangchenjunga\",\"c\":\"Makalu\",\"d\":\"Mount Everest\"},\"correct_answer\":\"d\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Mount Everest is the world\'s highest mountain above sea level.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which is the capital of Rajasthan?\",\"options\":{\"a\":\"Jodhpur\",\"b\":\"Jaipur\",\"c\":\"Udaipur\",\"d\":\"Kota\"},\"correct_answer\":\"b\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Jaipur is the capital of Rajasthan.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which Indian state is known as the Land of Five Rivers?\",\"options\":{\"a\":\"Haryana\",\"b\":\"Himachal Pradesh\",\"c\":\"Punjab\",\"d\":\"Gujarat\"},\"correct_answer\":\"c\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Punjab is historically known as the Land of Five Rivers.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which is the smallest Indian state by area?\",\"options\":{\"a\":\"Goa\",\"b\":\"Sikkim\",\"c\":\"Tripura\",\"d\":\"Manipur\"},\"correct_answer\":\"a\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Goa is the smallest Indian state by geographical area.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which ocean lies to the south of India?\",\"options\":{\"a\":\"Pacific Ocean\",\"b\":\"Atlantic Ocean\",\"c\":\"Arctic Ocean\",\"d\":\"Indian Ocean\"},\"correct_answer\":\"d\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"The Indian Ocean lies south of the Indian peninsula.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which is the largest desert in India?\",\"options\":{\"a\":\"Sahara Desert\",\"b\":\"Thar Desert\",\"c\":\"Gobi Desert\",\"d\":\"Kalahari Desert\"},\"correct_answer\":\"b\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"The Thar Desert is India\'s largest desert.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which Indian state has the longest coastline?\",\"options\":{\"a\":\"Tamil Nadu\",\"b\":\"Andhra Pradesh\",\"c\":\"Gujarat\",\"d\":\"Kerala\"},\"correct_answer\":\"c\",\"difficulty\":\"medium\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Gujarat has the longest coastline among Indian states.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which river is known as the Dakshin Ganga?\",\"options\":{\"a\":\"Godavari\",\"b\":\"Krishna\",\"c\":\"Kaveri\",\"d\":\"Mahanadi\"},\"correct_answer\":\"a\",\"difficulty\":\"medium\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"The Godavari is popularly known as the Dakshin Ganga.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"When did the Constitution of India come into effect?\",\"options\":{\"a\":\"15 August 1947\",\"b\":\"26 January 1950\",\"c\":\"2 October 1950\",\"d\":\"26 November 1949\"},\"correct_answer\":\"b\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"The Indian Constitution came into effect on 26 January 1950.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Who is the constitutional head of India?\",\"options\":{\"a\":\"Prime Minister\",\"b\":\"Chief Justice\",\"c\":\"President\",\"d\":\"Governor\"},\"correct_answer\":\"c\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"The President is the constitutional head of the Indian Union.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"What is the minimum voting age in India?\",\"options\":{\"a\":\"18 years\",\"b\":\"21 years\",\"c\":\"25 years\",\"d\":\"16 years\"},\"correct_answer\":\"a\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Indian citizens aged 18 and above can vote, subject to electoral registration.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"How many houses does the Indian Parliament have?\",\"options\":{\"a\":\"One\",\"b\":\"Three\",\"c\":\"Four\",\"d\":\"Two\"},\"correct_answer\":\"d\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Parliament consists of the President, Lok Sabha and Rajya Sabha.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Who appoints the Prime Minister of India?\",\"options\":{\"a\":\"Chief Justice\",\"b\":\"President\",\"c\":\"Vice President\",\"d\":\"Speaker\"},\"correct_answer\":\"b\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"The President appoints the Prime Minister.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which is the upper house of the Indian Parliament?\",\"options\":{\"a\":\"Lok Sabha\",\"b\":\"Legislative Assembly\",\"c\":\"Rajya Sabha\",\"d\":\"Gram Sabha\"},\"correct_answer\":\"c\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Rajya Sabha is the upper house of Parliament.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Who is known as the chief architect of the Indian Constitution?\",\"options\":{\"a\":\"Dr. B. R. Ambedkar\",\"b\":\"Mahatma Gandhi\",\"c\":\"Jawaharlal Nehru\",\"d\":\"Sardar Patel\"},\"correct_answer\":\"a\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Dr. B. R. Ambedkar chaired the Drafting Committee.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"What is the tenure of the Lok Sabha under normal circumstances?\",\"options\":{\"a\":\"4 years\",\"b\":\"6 years\",\"c\":\"3 years\",\"d\":\"5 years\"},\"correct_answer\":\"d\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"The normal term of the Lok Sabha is five years.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which article deals with the Right to Life and Personal Liberty?\",\"options\":{\"a\":\"Article 14\",\"b\":\"Article 21\",\"c\":\"Article 19\",\"d\":\"Article 32\"},\"correct_answer\":\"b\",\"difficulty\":\"medium\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Article 21 protects life and personal liberty.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Who is the head of the Indian judiciary?\",\"options\":{\"a\":\"President\",\"b\":\"Prime Minister\",\"c\":\"Chief Justice of India\",\"d\":\"Attorney General\"},\"correct_answer\":\"c\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"The Chief Justice of India heads the Supreme Court.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which planet is known as the Red Planet?\",\"options\":{\"a\":\"Mars\",\"b\":\"Venus\",\"c\":\"Jupiter\",\"d\":\"Saturn\"},\"correct_answer\":\"a\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Mars appears reddish due to iron oxide on its surface.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"What is the chemical formula of water?\",\"options\":{\"a\":\"CO2\",\"b\":\"H2O\",\"c\":\"O2\",\"d\":\"NaCl\"},\"correct_answer\":\"b\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Water consists of two hydrogen atoms and one oxygen atom.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which gas do plants absorb during photosynthesis?\",\"options\":{\"a\":\"Oxygen\",\"b\":\"Nitrogen\",\"c\":\"Carbon dioxide\",\"d\":\"Hydrogen\"},\"correct_answer\":\"c\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Plants absorb carbon dioxide to produce glucose during photosynthesis.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"What is the SI unit of force?\",\"options\":{\"a\":\"Joule\",\"b\":\"Watt\",\"c\":\"Pascal\",\"d\":\"Newton\"},\"correct_answer\":\"d\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Newton is the SI unit of force.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which organ pumps blood throughout the human body?\",\"options\":{\"a\":\"Heart\",\"b\":\"Liver\",\"c\":\"Kidney\",\"d\":\"Lungs\"},\"correct_answer\":\"a\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"The heart circulates blood throughout the body.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"What is the normal boiling point of water at sea level?\",\"options\":{\"a\":\"50°C\",\"b\":\"100°C\",\"c\":\"150°C\",\"d\":\"200°C\"},\"correct_answer\":\"b\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Pure water boils at 100°C at standard atmospheric pressure.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which vitamin is produced in the skin through sunlight exposure?\",\"options\":{\"a\":\"Vitamin A\",\"b\":\"Vitamin B12\",\"c\":\"Vitamin D\",\"d\":\"Vitamin C\"},\"correct_answer\":\"c\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Sunlight enables the skin to synthesize vitamin D.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"What is the hardest naturally occurring substance?\",\"options\":{\"a\":\"Gold\",\"b\":\"Iron\",\"c\":\"Quartz\",\"d\":\"Diamond\"},\"correct_answer\":\"d\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Diamond is the hardest naturally occurring mineral on the Mohs scale.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which is the largest organ in the human body?\",\"options\":{\"a\":\"Skin\",\"b\":\"Liver\",\"c\":\"Heart\",\"d\":\"Brain\"},\"correct_answer\":\"a\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Skin is the largest organ of the human body.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which blood cells help in fighting infections?\",\"options\":{\"a\":\"Red blood cells\",\"b\":\"White blood cells\",\"c\":\"Platelets\",\"d\":\"Plasma\"},\"correct_answer\":\"b\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"White blood cells help the immune system fight infections.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"How many players are there in a cricket team on the field?\",\"options\":{\"a\":\"9\",\"b\":\"10\",\"c\":\"11\",\"d\":\"12\"},\"correct_answer\":\"c\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"A cricket team has eleven players on the field.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which country hosted the 2024 Summer Olympics?\",\"options\":{\"a\":\"Japan\",\"b\":\"China\",\"c\":\"USA\",\"d\":\"France\"},\"correct_answer\":\"d\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Paris, France, hosted the 2024 Summer Olympics.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"What is the national animal of India?\",\"options\":{\"a\":\"Bengal Tiger\",\"b\":\"Lion\",\"c\":\"Elephant\",\"d\":\"Leopard\"},\"correct_answer\":\"a\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"The Bengal Tiger is India\'s national animal.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which sport is associated with Wimbledon?\",\"options\":{\"a\":\"Cricket\",\"b\":\"Tennis\",\"c\":\"Football\",\"d\":\"Hockey\"},\"correct_answer\":\"b\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Wimbledon is one of the most prestigious tennis championships.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"How many rings are there in the Olympic symbol?\",\"options\":{\"a\":\"Four\",\"b\":\"Six\",\"c\":\"Five\",\"d\":\"Seven\"},\"correct_answer\":\"c\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"The Olympic symbol contains five interlocking rings.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Who was the first Indian to win an individual Olympic gold medal?\",\"options\":{\"a\":\"Neeraj Chopra\",\"b\":\"P. V. Sindhu\",\"c\":\"Abhinav Bindra\",\"d\":\"Milkha Singh\"},\"correct_answer\":\"c\",\"difficulty\":\"medium\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Abhinav Bindra won India\'s first individual Olympic gold medal in 2008.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which country is the origin of the sport Judo?\",\"options\":{\"a\":\"China\",\"b\":\"Japan\",\"c\":\"South Korea\",\"d\":\"Thailand\"},\"correct_answer\":\"b\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"Judo originated in Japan.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"What is the currency of Japan?\",\"options\":{\"a\":\"Won\",\"b\":\"Yuan\",\"c\":\"Dollar\",\"d\":\"Yen\"},\"correct_answer\":\"d\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"The Japanese yen is the official currency of Japan.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Which organization is responsible for international public health?\",\"options\":{\"a\":\"WHO\",\"b\":\"UNESCO\",\"c\":\"WTO\",\"d\":\"UNICEF\"},\"correct_answer\":\"a\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"WHO coordinates international public health activities.\"},{\"chapter_id\":1,\"unit_id\":1,\"topic_id\":null,\"question_text\":\"Where is the headquarters of the United Nations located?\",\"options\":{\"a\":\"London\",\"b\":\"New York\",\"c\":\"Geneva\",\"d\":\"Paris\"},\"correct_answer\":\"b\",\"difficulty\":\"easy\",\"marks\":1,\"negative_marks\":0.25,\"explanation\":\"The United Nations headquarters is located in New York City.\"}]', 'imported', 1, '2026-12-26 20:34:54', '2026-12-26 20:35:00');

-- --------------------------------------------------------

--
-- Table structure for table `question_options`
--

CREATE TABLE `question_options` (
  `id` int(10) UNSIGNED NOT NULL,
  `question_id` int(10) UNSIGNED NOT NULL,
  `option_key` varchar(4) NOT NULL,
  `option_text` text NOT NULL,
  `display_order` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `is_correct` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `php_session_id` varchar(128) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_answers`
--

CREATE TABLE `student_answers` (
  `id` int(10) UNSIGNED NOT NULL,
  `attempt_id` int(10) UNSIGNED NOT NULL,
  `examination_question_id` int(10) UNSIGNED NOT NULL,
  `answer_key` varchar(4) DEFAULT NULL,
  `is_marked_for_review` tinyint(1) NOT NULL DEFAULT 0,
  `answered_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_profiles`
--

CREATE TABLE `student_profiles` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(160) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `institution` varchar(200) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `syllabus_subtopics`
--

CREATE TABLE `syllabus_subtopics` (
  `id` int(10) UNSIGNED NOT NULL,
  `topic_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(220) NOT NULL,
  `display_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `status` enum('published','draft','archived') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `syllabus_topics`
--

CREATE TABLE `syllabus_topics` (
  `id` int(10) UNSIGNED NOT NULL,
  `unit_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(220) NOT NULL,
  `description` text DEFAULT NULL,
  `display_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `status` enum('published','draft','archived') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `units`
--

CREATE TABLE `units` (
  `id` int(10) UNSIGNED NOT NULL,
  `chapter_id` int(10) UNSIGNED NOT NULL,
  `unit_number` varchar(10) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `display_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `status` enum('published','draft','archived') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `units`
--

INSERT INTO `units` (`id`, `chapter_id`, `unit_number`, `title`, `description`, `display_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, '1.1', 'Intro', NULL, 0, 'archived', '2026-12-26 20:21:22', '2026-12-26 23:10:44');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(60) NOT NULL,
  `email` varchar(160) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','student') NOT NULL DEFAULT 'student',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `role`, `status`, `must_change_password`, `last_login_at`, `created_at`, `updated_at`) VALUES
(1, 'newtonadhikari', 'newtonadhikari30@gmail.com', '$2y$12$q21uZV1N9EtNpkrplorcHummjd6McMGtGrnwGov0QGx/b1Qzy9pK6', 'admin', 'active', 0, '2026-12-27 04:45:57', '2026-12-26 20:12:31', '2026-12-26 23:06:39');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_user` (`user_id`),
  ADD KEY `idx_audit_action` (`action`,`created_at`);

--
-- Indexes for table `blueprint_chapter_distribution`
--
ALTER TABLE `blueprint_chapter_distribution`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_bcd` (`blueprint_id`,`chapter_id`),
  ADD KEY `fk_bcd_ch` (`chapter_id`);

--
-- Indexes for table `blueprint_difficulty_distribution`
--
ALTER TABLE `blueprint_difficulty_distribution`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_bdd` (`blueprint_id`,`difficulty`);

--
-- Indexes for table `blueprint_topic_distribution`
--
ALTER TABLE `blueprint_topic_distribution`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_btd` (`blueprint_id`,`topic_id`),
  ADD KEY `fk_btd_tp` (`topic_id`);

--
-- Indexes for table `blueprint_unit_distribution`
--
ALTER TABLE `blueprint_unit_distribution`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_bud` (`blueprint_id`,`unit_id`),
  ADD KEY `fk_bud_ch` (`chapter_id`),
  ADD KEY `fk_bud_un` (`unit_id`);

--
-- Indexes for table `blueprint_versions`
--
ALTER TABLE `blueprint_versions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_bpv` (`blueprint_id`,`version_number`);

--
-- Indexes for table `chapters`
--
ALTER TABLE `chapters`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_chapters_order` (`status`,`display_order`);

--
-- Indexes for table `examinations`
--
ALTER TABLE `examinations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_exam_status` (`status`,`available_from`,`available_until`),
  ADD KEY `idx_exam_bp` (`blueprint_id`,`blueprint_version_id`),
  ADD KEY `fk_exam_bpv` (`blueprint_version_id`);

--
-- Indexes for table `examination_attempts`
--
ALTER TABLE `examination_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_att_student` (`student_id`,`status`),
  ADD KEY `idx_att_exam` (`examination_id`,`student_id`,`attempt_number`),
  ADD KEY `idx_att_deadline` (`status`,`deadline_at`);

--
-- Indexes for table `examination_blueprints`
--
ALTER TABLE `examination_blueprints`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bp_type_status` (`exam_type`,`status`),
  ADD KEY `idx_bp_current_version` (`current_version_id`);

--
-- Indexes for table `examination_questions`
--
ALTER TABLE `examination_questions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_eq_attempt_question` (`attempt_id`,`question_id`),
  ADD KEY `idx_eq_attempt` (`attempt_id`,`display_order`),
  ADD KEY `idx_eq_chapter` (`chapter_id`);

--
-- Indexes for table `examination_results`
--
ALTER TABLE `examination_results`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_res_attempt` (`attempt_id`),
  ADD KEY `idx_res_student` (`student_id`),
  ADD KEY `idx_res_exam` (`examination_id`);

--
-- Indexes for table `exam_violations`
--
ALTER TABLE `exam_violations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ev_attempt` (`attempt_id`,`occurred_at`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_la_username_time` (`username`,`attempted_at`),
  ADD KEY `idx_la_ip_time` (`ip_address`,`attempted_at`);

--
-- Indexes for table `notes`
--
ALTER TABLE `notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notes_scope` (`chapter_id`,`unit_id`,`topic_id`,`status`),
  ADD KEY `idx_notes_status` (`status`,`display_order`),
  ADD KEY `fk_notes_unit` (`unit_id`),
  ADD KEY `fk_notes_topic` (`topic_id`);

--
-- Indexes for table `note_attachments`
--
ALTER TABLE `note_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_na_note` (`note_id`);

--
-- Indexes for table `note_external_links`
--
ALTER TABLE `note_external_links`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_nel_note` (`note_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notif_user` (`user_id`,`read_at`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_prt_token` (`token_hash`),
  ADD KEY `idx_prt_user` (`user_id`);

--
-- Indexes for table `platform_settings`
--
ALTER TABLE `platform_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_setting_key` (`setting_key`);

--
-- Indexes for table `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_q_scope` (`chapter_id`,`unit_id`,`difficulty`,`status`),
  ADD KEY `idx_q_topic` (`topic_id`,`status`),
  ADD KEY `idx_q_status` (`status`),
  ADD KEY `fk_q_unit` (`unit_id`);

--
-- Indexes for table `question_import_jobs`
--
ALTER TABLE `question_import_jobs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `question_options`
--
ALTER TABLE `question_options`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_qo_question` (`question_id`,`display_order`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sessions_user` (`user_id`),
  ADD KEY `idx_sessions_php` (`php_session_id`);

--
-- Indexes for table `student_answers`
--
ALTER TABLE `student_answers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sa` (`attempt_id`,`examination_question_id`),
  ADD KEY `fk_sa_eq` (`examination_question_id`);

--
-- Indexes for table `student_profiles`
--
ALTER TABLE `student_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_student_profiles_user` (`user_id`);

--
-- Indexes for table `syllabus_subtopics`
--
ALTER TABLE `syllabus_subtopics`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_subtopics_topic` (`topic_id`,`status`,`display_order`);

--
-- Indexes for table `syllabus_topics`
--
ALTER TABLE `syllabus_topics`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_topics_unit` (`unit_id`,`status`,`display_order`);

--
-- Indexes for table `units`
--
ALTER TABLE `units`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_units_chapter` (`chapter_id`,`status`,`display_order`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD KEY `idx_users_role_status` (`role`,`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `blueprint_chapter_distribution`
--
ALTER TABLE `blueprint_chapter_distribution`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `blueprint_difficulty_distribution`
--
ALTER TABLE `blueprint_difficulty_distribution`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `blueprint_topic_distribution`
--
ALTER TABLE `blueprint_topic_distribution`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `blueprint_unit_distribution`
--
ALTER TABLE `blueprint_unit_distribution`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `blueprint_versions`
--
ALTER TABLE `blueprint_versions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `chapters`
--
ALTER TABLE `chapters`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `examinations`
--
ALTER TABLE `examinations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `examination_attempts`
--
ALTER TABLE `examination_attempts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `examination_blueprints`
--
ALTER TABLE `examination_blueprints`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `examination_questions`
--
ALTER TABLE `examination_questions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `examination_results`
--
ALTER TABLE `examination_results`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `exam_violations`
--
ALTER TABLE `exam_violations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `notes`
--
ALTER TABLE `notes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `note_attachments`
--
ALTER TABLE `note_attachments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `note_external_links`
--
ALTER TABLE `note_external_links`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `platform_settings`
--
ALTER TABLE `platform_settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `questions`
--
ALTER TABLE `questions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `question_import_jobs`
--
ALTER TABLE `question_import_jobs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `question_options`
--
ALTER TABLE `question_options`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=201;

--
-- AUTO_INCREMENT for table `sessions`
--
ALTER TABLE `sessions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_answers`
--
ALTER TABLE `student_answers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `student_profiles`
--
ALTER TABLE `student_profiles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `syllabus_subtopics`
--
ALTER TABLE `syllabus_subtopics`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `syllabus_topics`
--
ALTER TABLE `syllabus_topics`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `units`
--
ALTER TABLE `units`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `blueprint_chapter_distribution`
--
ALTER TABLE `blueprint_chapter_distribution`
  ADD CONSTRAINT `fk_bcd_bp` FOREIGN KEY (`blueprint_id`) REFERENCES `examination_blueprints` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_bcd_ch` FOREIGN KEY (`chapter_id`) REFERENCES `chapters` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `blueprint_difficulty_distribution`
--
ALTER TABLE `blueprint_difficulty_distribution`
  ADD CONSTRAINT `fk_bdd_bp` FOREIGN KEY (`blueprint_id`) REFERENCES `examination_blueprints` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `blueprint_topic_distribution`
--
ALTER TABLE `blueprint_topic_distribution`
  ADD CONSTRAINT `fk_btd_bp` FOREIGN KEY (`blueprint_id`) REFERENCES `examination_blueprints` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_btd_tp` FOREIGN KEY (`topic_id`) REFERENCES `syllabus_topics` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `blueprint_unit_distribution`
--
ALTER TABLE `blueprint_unit_distribution`
  ADD CONSTRAINT `fk_bud_bp` FOREIGN KEY (`blueprint_id`) REFERENCES `examination_blueprints` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_bud_ch` FOREIGN KEY (`chapter_id`) REFERENCES `chapters` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_bud_un` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `blueprint_versions`
--
ALTER TABLE `blueprint_versions`
  ADD CONSTRAINT `fk_bpv_bp` FOREIGN KEY (`blueprint_id`) REFERENCES `examination_blueprints` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `examinations`
--
ALTER TABLE `examinations`
  ADD CONSTRAINT `fk_exam_bp` FOREIGN KEY (`blueprint_id`) REFERENCES `examination_blueprints` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_exam_bpv` FOREIGN KEY (`blueprint_version_id`) REFERENCES `blueprint_versions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `examination_attempts`
--
ALTER TABLE `examination_attempts`
  ADD CONSTRAINT `fk_att_exam` FOREIGN KEY (`examination_id`) REFERENCES `examinations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_att_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `examination_blueprints`
--
ALTER TABLE `examination_blueprints`
  ADD CONSTRAINT `fk_bp_version` FOREIGN KEY (`current_version_id`) REFERENCES `blueprint_versions` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `examination_questions`
--
ALTER TABLE `examination_questions`
  ADD CONSTRAINT `fk_eq_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `examination_attempts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `examination_results`
--
ALTER TABLE `examination_results`
  ADD CONSTRAINT `fk_res_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `examination_attempts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_violations`
--
ALTER TABLE `exam_violations`
  ADD CONSTRAINT `fk_ev_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `examination_attempts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notes`
--
ALTER TABLE `notes`
  ADD CONSTRAINT `fk_notes_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `chapters` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_notes_topic` FOREIGN KEY (`topic_id`) REFERENCES `syllabus_topics` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_notes_unit` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `note_attachments`
--
ALTER TABLE `note_attachments`
  ADD CONSTRAINT `fk_na_note` FOREIGN KEY (`note_id`) REFERENCES `notes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `note_external_links`
--
ALTER TABLE `note_external_links`
  ADD CONSTRAINT `fk_nel_note` FOREIGN KEY (`note_id`) REFERENCES `notes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD CONSTRAINT `fk_prt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `questions`
--
ALTER TABLE `questions`
  ADD CONSTRAINT `fk_q_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `chapters` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_q_topic` FOREIGN KEY (`topic_id`) REFERENCES `syllabus_topics` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_q_unit` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `question_options`
--
ALTER TABLE `question_options`
  ADD CONSTRAINT `fk_qo_question` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sessions`
--
ALTER TABLE `sessions`
  ADD CONSTRAINT `fk_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_answers`
--
ALTER TABLE `student_answers`
  ADD CONSTRAINT `fk_sa_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `examination_attempts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sa_eq` FOREIGN KEY (`examination_question_id`) REFERENCES `examination_questions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_profiles`
--
ALTER TABLE `student_profiles`
  ADD CONSTRAINT `fk_sp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `syllabus_subtopics`
--
ALTER TABLE `syllabus_subtopics`
  ADD CONSTRAINT `fk_subtopics_topic` FOREIGN KEY (`topic_id`) REFERENCES `syllabus_topics` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `syllabus_topics`
--
ALTER TABLE `syllabus_topics`
  ADD CONSTRAINT `fk_topics_unit` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `units`
--
ALTER TABLE `units`
  ADD CONSTRAINT `fk_units_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `chapters` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
