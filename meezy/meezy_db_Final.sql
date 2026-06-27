-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: 29 نوفمبر 2025 الساعة 08:08
-- إصدار الخادم: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `meezy_db`
--

-- --------------------------------------------------------

--
-- بنية الجدول `bookings`
--

CREATE TABLE `bookings` (
  `booking_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `expert_id` int(11) NOT NULL,
  `expert_service_id` int(11) NOT NULL,
  `booking_date` date NOT NULL,
  `booking_time` time NOT NULL,
  `duration_minutes` int(11) DEFAULT 60,
  `total_price` decimal(10,2) NOT NULL,
  `status` enum('pending','confirmed','completed','cancelled','refunded') DEFAULT 'pending',
  `payment_status` enum('pending','paid','refunded') DEFAULT 'pending',
  `payment_method` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `cancellation_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `bookings`
--

INSERT INTO `bookings` (`booking_id`, `client_id`, `expert_id`, `expert_service_id`, `booking_date`, `booking_time`, `duration_minutes`, `total_price`, `status`, `payment_status`, `payment_method`, `notes`, `cancellation_reason`, `created_at`, `updated_at`) VALUES
(4, 4, 2, 3, '2026-10-20', '10:30:00', 20, 1500.00, 'completed', 'paid', 'credit_card', '', NULL, '2025-11-28 21:16:06', '2025-11-28 21:19:09');

-- --------------------------------------------------------

--
-- بنية الجدول `coupons`
--

CREATE TABLE `coupons` (
  `coupon_id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `discount_type` enum('percentage','fixed') NOT NULL,
  `discount_value` decimal(10,2) NOT NULL,
  `max_uses` int(11) DEFAULT 0,
  `used_count` int(11) DEFAULT 0,
  `valid_from` date DEFAULT NULL,
  `valid_until` date DEFAULT NULL,
  `min_booking_amount` decimal(10,2) DEFAULT 0.00,
  `status` enum('active','inactive','expired') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `coupon_usage`
--

CREATE TABLE `coupon_usage` (
  `usage_id` int(11) NOT NULL,
  `coupon_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `discount_amount` decimal(10,2) NOT NULL,
  `used_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `experts`
--

CREATE TABLE `experts` (
  `expert_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `expert_level` enum('student','practitioner','expert') DEFAULT 'practitioner',
  `bio_ar` text DEFAULT NULL,
  `bio_en` text DEFAULT NULL,
  `specialization` varchar(100) DEFAULT NULL,
  `years_of_experience` int(11) DEFAULT 0,
  `hourly_rate` decimal(10,2) DEFAULT 0.00,
  `availability_status` enum('available','busy','offline') DEFAULT 'available',
  `total_sessions` int(11) DEFAULT 0,
  `average_rating` decimal(3,2) DEFAULT 0.00,
  `total_earnings` decimal(10,2) DEFAULT 0.00,
  `verified` tinyint(1) DEFAULT 0,
  `linkedin_url` varchar(255) DEFAULT NULL,
  `portfolio_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `experts`
--

INSERT INTO `experts` (`expert_id`, `user_id`, `expert_level`, `bio_ar`, `bio_en`, `specialization`, `years_of_experience`, `hourly_rate`, `availability_status`, `total_sessions`, `average_rating`, `total_earnings`, `verified`, `linkedin_url`, `portfolio_url`, `created_at`) VALUES
(2, 3, 'practitioner', 'انا  مهند العامري خريج كلية الهندسة قسم الميكا عندي خبرة في مجال تصميم الروبوتات', 'انا  مهند العامري خريج كلية الهندسة قسم الميكا عندي خبرة في مجال تصميم الروبوتات', 'marketing', 2, 0.00, 'available', 1, 0.00, 1500.00, 0, NULL, NULL, '2025-11-28 21:10:07');

-- --------------------------------------------------------

--
-- بنية الجدول `expert_availability`
--

CREATE TABLE `expert_availability` (
  `availability_id` int(11) NOT NULL,
  `expert_id` int(11) NOT NULL,
  `day_of_week` enum('sunday','monday','tuesday','wednesday','thursday','friday','saturday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `expert_certifications`
--

CREATE TABLE `expert_certifications` (
  `certification_id` int(11) NOT NULL,
  `expert_id` int(11) NOT NULL,
  `title_ar` varchar(200) NOT NULL,
  `title_en` varchar(200) NOT NULL,
  `issuer` varchar(150) DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `certificate_file` varchar(255) DEFAULT NULL,
  `verified` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `expert_experience`
--

CREATE TABLE `expert_experience` (
  `experience_id` int(11) NOT NULL,
  `expert_id` int(11) NOT NULL,
  `company_name` varchar(150) NOT NULL,
  `position_ar` varchar(150) NOT NULL,
  `position_en` varchar(150) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `is_current` tinyint(1) DEFAULT 0,
  `description_ar` text DEFAULT NULL,
  `description_en` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `expert_portfolio`
--

CREATE TABLE `expert_portfolio` (
  `portfolio_id` int(11) NOT NULL,
  `expert_id` int(11) NOT NULL,
  `title_ar` varchar(200) NOT NULL,
  `title_en` varchar(200) NOT NULL,
  `description_ar` text DEFAULT NULL,
  `description_en` text DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `project_url` varchar(255) DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_featured` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `expert_services`
--

CREATE TABLE `expert_services` (
  `expert_service_id` int(11) NOT NULL,
  `expert_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `sub_service_id` int(11) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration_minutes` int(11) DEFAULT 60,
  `description_ar` text DEFAULT NULL,
  `description_en` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `expert_services`
--

INSERT INTO `expert_services` (`expert_service_id`, `expert_id`, `service_id`, `sub_service_id`, `price`, `duration_minutes`, `description_ar`, `description_en`, `status`, `created_at`) VALUES
(3, 2, 3, NULL, 1500.00, 20, 'اقدم خدمات احترافية', 'اقدم خدمات احترافية بالانجليزي', 'active', '2025-11-28 21:11:27'),
(4, 2, 5, NULL, 500.00, 50, 'اقدم خدمات في مجال تصميم البرمجيات', 'اقدم الخدمات في مجال تصميم البرمجيات', 'active', '2025-11-28 21:13:07');

-- --------------------------------------------------------

--
-- بنية الجدول `favorites`
--

CREATE TABLE `favorites` (
  `favorite_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `expert_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `favorites`
--

INSERT INTO `favorites` (`favorite_id`, `client_id`, `expert_id`, `created_at`) VALUES
(2, 4, 2, '2025-11-28 21:15:27');

-- --------------------------------------------------------

--
-- بنية الجدول `messages`
--

CREATE TABLE `messages` (
  `message_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `message_text` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `messages`
--

INSERT INTO `messages` (`message_id`, `sender_id`, `receiver_id`, `booking_id`, `message_text`, `is_read`, `created_at`) VALUES
(26, 4, 3, NULL, 'هلا', 1, '2025-11-28 21:17:04'),
(27, 4, 3, NULL, 'انا سويت لك رسالة اريد تشوفها ضروري', 1, '2025-11-28 21:17:15'),
(28, 3, 4, NULL, 'هلا', 0, '2025-11-28 21:19:23'),
(29, 3, 4, NULL, 'خلاص تم ابشر', 0, '2025-11-28 21:19:29');

-- --------------------------------------------------------

--
-- بنية الجدول `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title_ar` varchar(200) NOT NULL,
  `title_en` varchar(200) NOT NULL,
  `message_ar` text NOT NULL,
  `message_en` text NOT NULL,
  `type` varchar(50) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `link` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `title_ar`, `title_en`, `message_ar`, `message_en`, `type`, `is_read`, `link`, `created_at`) VALUES
(2, 2, 'تم تأكيد الحجز', 'Booking Confirmed', 'تم تأكيد حجزك وسيتم التواصل معك قريباً', 'Your booking has been confirmed and you will be contacted soon', 'payment', 0, 'http://localhost/meezy/client/bookings.php', '2025-11-27 06:52:47'),
(5, 2, 'تم إكمال حجزك', 'Booking Completed', 'تم إكمال حجزك بنجاح. يمكنك الآن تقييم الخبير', 'Your booking has been completed successfully. You can now rate the expert', 'booking', 0, '/client/booking-details.php?id=1', '2025-11-27 07:00:35'),
(10, 2, 'رسالة جديدة', 'New Message', 'لديك رسالة جديدة', 'You have a new message', 'message', 0, 'http://localhost/meezy/client/conversation.php?user_id=1', '2025-11-27 07:16:39'),
(11, 2, 'رسالة جديدة', 'New Message', 'لديك رسالة جديدة', 'You have a new message', 'message', 0, 'http://localhost/meezy/client/conversation.php?user_id=1', '2025-11-27 07:16:50'),
(17, 2, 'رسالة جديدة', 'New Message', 'لديك رسالة جديدة', 'You have a new message', 'message', 0, 'http://localhost/meezy/client/conversation.php?user_id=1', '2025-11-27 07:42:09'),
(18, 2, 'رسالة جديدة', 'New Message', 'لديك رسالة جديدة', 'You have a new message', 'message', 0, 'http://localhost/meezy/client/conversation.php?user_id=1', '2025-11-27 07:42:14'),
(19, 2, 'رسالة جديدة', 'New Message', 'لديك رسالة جديدة', 'You have a new message', 'message', 0, 'http://localhost/meezy/client/conversation.php?user_id=1', '2025-11-27 07:42:21'),
(20, 2, 'رسالة جديدة', 'New Message', 'لديك رسالة جديدة', 'You have a new message', 'message', 0, 'http://localhost/meezy/client/conversation.php?user_id=1', '2025-11-27 07:42:50'),
(22, 2, 'تم تأكيد الحجز', 'Booking Confirmed', 'تم تأكيد حجزك وسيتم التواصل معك قريباً', 'Your booking has been confirmed and you will be contacted soon', 'payment', 0, 'http://localhost/meezy/client/bookings.php', '2025-11-27 07:46:59'),
(23, 2, 'رسالة جديدة', 'New Message', 'لديك رسالة جديدة', 'You have a new message', 'message', 0, 'http://localhost/meezy/client/conversation.php?user_id=1', '2025-11-27 07:49:13'),
(24, 2, 'رسالة جديدة', 'New Message', 'لديك رسالة جديدة', 'You have a new message', 'message', 0, 'http://localhost/meezy/client/conversation.php?user_id=1', '2025-11-27 07:49:37'),
(26, 2, 'تم إكمال حجزك', 'Booking Completed', 'تم إكمال حجزك بنجاح. يمكنك الآن تقييم الخبير', 'Your booking has been completed successfully. You can now rate the expert', 'booking', 0, '/client/booking-details.php?id=2', '2025-11-27 07:53:34'),
(29, 2, 'رسالة جديدة', 'New Message', 'لديك رسالة جديدة', 'You have a new message', 'message', 0, 'http://localhost/meezy/client/conversation.php?user_id=1', '2025-11-27 11:10:47'),
(30, 2, 'رسالة جديدة', 'New Message', 'لديك رسالة جديدة', 'You have a new message', 'message', 0, 'http://localhost/meezy/client/conversation.php?user_id=1', '2025-11-27 11:11:13'),
(31, 2, 'رسالة جديدة', 'New Message', 'لديك رسالة جديدة', 'You have a new message', 'message', 0, 'http://localhost/meezy/client/conversation.php?user_id=1', '2025-11-27 11:18:04'),
(34, 2, 'تم تأكيد الحجز', 'Booking Confirmed', 'تم تأكيد حجزك وسيتم التواصل معك قريباً', 'Your booking has been confirmed and you will be contacted soon', 'payment', 0, 'http://localhost/meezy/client/bookings.php', '2025-11-27 11:29:21'),
(37, 3, 'حجز جديد', 'New Booking', 'لديك حجز جديد من عميل', 'You have a new booking from a client', 'booking', 0, 'http://localhost/meezy/expert/bookings.php?id=4', '2025-11-28 21:16:06'),
(38, 4, 'تم تأكيد الحجز', 'Booking Confirmed', 'تم تأكيد حجزك وسيتم التواصل معك قريباً', 'Your booking has been confirmed and you will be contacted soon', 'payment', 0, 'http://localhost/meezy/client/bookings.php', '2025-11-28 21:16:11'),
(39, 3, 'رسالة جديدة', 'New Message', 'لديك رسالة جديدة', 'You have a new message', 'message', 0, 'http://localhost/meezy/client/conversation.php?user_id=4', '2025-11-28 21:17:04'),
(40, 3, 'رسالة جديدة', 'New Message', 'لديك رسالة جديدة', 'You have a new message', 'message', 0, 'http://localhost/meezy/client/conversation.php?user_id=4', '2025-11-28 21:17:16'),
(41, 4, 'تم إكمال حجزك', 'Booking Completed', 'تم إكمال حجزك بنجاح. يمكنك الآن تقييم الخبير', 'Your booking has been completed successfully. You can now rate the expert', 'booking', 0, '/client/booking-details.php?id=4', '2025-11-28 21:19:09'),
(42, 4, 'رسالة جديدة', 'New Message', 'لديك رسالة جديدة', 'You have a new message', 'message', 0, 'http://localhost/meezy/client/conversation.php?user_id=3', '2025-11-28 21:19:23'),
(43, 4, 'رسالة جديدة', 'New Message', 'لديك رسالة جديدة', 'You have a new message', 'message', 0, 'http://localhost/meezy/client/conversation.php?user_id=3', '2025-11-28 21:19:29');

-- --------------------------------------------------------

--
-- بنية الجدول `reports`
--

CREATE TABLE `reports` (
  `report_id` int(11) NOT NULL,
  `reporter_id` int(11) NOT NULL,
  `reported_user_id` int(11) NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `report_type` enum('inappropriate_behavior','scam','poor_service','other') NOT NULL,
  `description` text NOT NULL,
  `status` enum('pending','under_review','resolved','dismissed') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `reviews`
--

CREATE TABLE `reviews` (
  `review_id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `expert_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text DEFAULT NULL,
  `response` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `services`
--

CREATE TABLE `services` (
  `service_id` int(11) NOT NULL,
  `name_ar` varchar(100) NOT NULL,
  `name_en` varchar(100) NOT NULL,
  `description_ar` text DEFAULT NULL,
  `description_en` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `services`
--

INSERT INTO `services` (`service_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `icon`, `status`, `created_at`) VALUES
(1, 'الاستشارات القانونية', 'Legal Consulting', 'خدمات قانونية متخصصة للأفراد والشركات', 'Specialized legal services for individuals and companies', 'fas fa-gavel', 'active', '2025-11-19 13:07:07'),
(3, 'التسويق', 'Marketing', 'خدمات التسويق الرقمي والتقليدي', 'Digital and traditional marketing services', 'fas fa-bullhorn', 'active', '2025-11-19 13:07:07'),
(5, 'تطوير البرمجيات', 'Software Development', 'تطوير التطبيقات والمواقع الإلكترونية', 'Application and website development', 'graduation-cap', 'active', '2025-11-19 13:07:07');

-- --------------------------------------------------------

--
-- بنية الجدول `settings`
--

CREATE TABLE `settings` (
  `setting_id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` varchar(50) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `settings`
--

INSERT INTO `settings` (`setting_id`, `setting_key`, `setting_value`, `setting_type`, `updated_at`) VALUES
(1, 'site_name_ar', 'ميزي', 'text', '2025-11-19 13:07:08'),
(2, 'site_name_en', 'Meezy', 'text', '2025-11-19 13:07:08'),
(3, 'site_email', 'info@meezy.sa', 'email', '2025-11-19 13:07:08'),
(4, 'site_phone', '+966500000000', 'text', '2025-11-19 13:07:08'),
(5, 'commission_rate', '10', 'number', '2025-11-19 13:07:08'),
(6, 'currency', 'SAR', 'text', '2025-11-19 13:07:08'),
(7, 'default_language', 'ar', 'text', '2025-11-19 13:07:08'),
(8, 'maintenance_mode', '0', 'boolean', '2025-11-19 13:07:08');

-- --------------------------------------------------------

--
-- بنية الجدول `sub_services`
--

CREATE TABLE `sub_services` (
  `sub_service_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `name_ar` varchar(150) NOT NULL,
  `name_en` varchar(150) NOT NULL,
  `description_ar` text DEFAULT NULL,
  `description_en` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `sub_services`
--

INSERT INTO `sub_services` (`sub_service_id`, `service_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `created_at`) VALUES
(1, 1, 'تأسيس الشركات والعقود التجارية', 'Company Formation & Commercial Contracts', 'مساعدة في تأسيس الشركات وصياغة العقود', 'Assistance in company formation and contract drafting', '2025-11-19 13:07:07'),
(2, 1, 'الملكية الفكرية وحماية العلامات التجارية', 'Intellectual Property & Trademark Protection', 'حماية الملكية الفكرية والعلامات التجارية', 'Protection of intellectual property and trademarks', '2025-11-19 13:07:07'),
(3, 1, 'قانون العمل والنزاعات العمالية', 'Labor Law & Employment Disputes', 'استشارات قانون العمل وحل النزاعات', 'Labor law consulting and dispute resolution', '2025-11-19 13:07:07'),
(4, 1, 'حل المنازعات والوساطة', 'Dispute Resolution & Mediation', 'خدمات الوساطة وحل المنازعات', 'Mediation and dispute resolution services', '2025-11-19 13:07:07'),
(9, 3, 'التسويق الرقمي وإدارة الحملات الإعلانية', 'Digital Marketing & Campaign Management', 'إدارة الحملات التسويقية الرقمية', 'Digital marketing campaign management', '2025-11-19 13:07:07'),
(10, 3, 'إدارة وسائل التواصل الاجتماعي', 'Social Media Management', 'إدارة حسابات وسائل التواصل الاجتماعي', 'Social media account management', '2025-11-19 13:07:07'),
(11, 3, 'بناء العلامة التجارية والهوية', 'Branding & Identity', 'بناء وتطوير العلامات التجارية', 'Brand building and development', '2025-11-19 13:07:07'),
(12, 3, 'كتابة المحتوى التسويقي', 'Marketing Content Writing', 'كتابة المحتوى التسويقي الإبداعي', 'Creative marketing content writing', '2025-11-19 13:07:07'),
(17, 5, 'تطوير تطبيقات الويب', 'Full-Stack Web Development', 'تطوير تطبيقات الويب المتكاملة', 'Full-stack web application development', '2025-11-19 13:07:08'),
(18, 5, 'تطوير تطبيقات الجوال الأصلية', 'Native Mobile Apps Development', 'تطوير تطبيقات الجوال الأصلية', 'Native mobile application development', '2025-11-19 13:07:08'),
(19, 5, 'خدمات البنية التحتية السحابية', 'Cloud Infrastructure Services', 'خدمات الحوسبة السحابية والبنية التحتية', 'Cloud computing and infrastructure services', '2025-11-19 13:07:08'),
(20, 5, 'تطوير واجهات برمجة التطبيقات', 'API Development', 'تطوير واجهات برمجة التطبيقات', 'API development and integration', '2025-11-19 13:07:08');

-- --------------------------------------------------------

--
-- بنية الجدول `transactions`
--

CREATE TABLE `transactions` (
  `transaction_id` int(11) NOT NULL,
  `wallet_id` int(11) NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `transaction_type` enum('deposit','withdraw','booking_payment','refund','commission') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('pending','completed','failed','cancelled') DEFAULT 'pending',
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_reference` varchar(100) DEFAULT NULL,
  `description_ar` text DEFAULT NULL,
  `description_en` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `national_id` varchar(20) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `user_type` enum('client','expert','admin') NOT NULL,
  `profile_image` varchar(255) DEFAULT 'default-avatar.png',
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `email_verified` tinyint(1) DEFAULT 0,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `password`, `phone`, `national_id`, `date_of_birth`, `city`, `bio`, `user_type`, `profile_image`, `status`, `email_verified`, `last_login`, `created_at`, `updated_at`) VALUES
(2, 'منور العامري', 'essamalameri@gmail.com', '$2y$10$gpTPOHVD6Jai.p.6OlKn9eQbjrOfPfFIuxCa6tUUyJ0w9t/3m0uyO', '0532358210', NULL, NULL, NULL, NULL, 'client', 'profile_2_1764242801.png', 'active', 0, '2025-11-29 06:53:06', '2025-11-27 06:51:38', '2025-11-29 06:53:06'),
(3, 'مهند العامري', 'mohand@gmail.com', '$2y$10$6GbHfCYr7Z1YgogsyHDO1.oFSg/PUDFh.1HwIUzQAWZlfwXViUl6S', '0532358210', NULL, NULL, NULL, NULL, 'expert', 'default-avatar.png', 'active', 0, '2025-11-28 21:18:36', '2025-11-28 21:10:07', '2025-11-29 06:53:56'),
(4, 'محمد طه', 'mohammed@gmail.com', '$2y$10$xBNVtBCA9ujLe3uATY8yK.d9PJp0TIVoT5IYNpRa4aY5sSzR912U2', '0532358210', NULL, NULL, NULL, NULL, 'client', 'profile_4_1764364674.jpg', 'active', 0, '2025-11-28 21:14:43', '2025-11-28 21:14:14', '2025-11-29 06:53:44'),
(6, 'admin', 'admin@gmail.com', '$2y$10$9TetU/y0h0eDE92UkgsoP.NJTzbPsCklpkHlzTS5FYhHP3nZ3l3r.', '0532358210', NULL, NULL, NULL, NULL, 'admin', 'default-avatar.png', 'active', 0, '2025-11-29 06:53:36', '2025-11-28 21:26:54', '2025-11-29 06:53:36');

-- --------------------------------------------------------

--
-- بنية الجدول `wallets`
--

CREATE TABLE `wallets` (
  `wallet_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `balance` decimal(10,2) DEFAULT 0.00,
  `pending_balance` decimal(10,2) DEFAULT 0.00,
  `total_withdrawn` decimal(10,2) DEFAULT 0.00,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `wallets`
--

INSERT INTO `wallets` (`wallet_id`, `user_id`, `balance`, `pending_balance`, `total_withdrawn`, `updated_at`) VALUES
(2, 2, 0.00, 0.00, 0.00, '2025-11-27 06:51:38'),
(3, 3, 0.00, 0.00, 0.00, '2025-11-28 21:10:07'),
(4, 4, 0.00, 0.00, 0.00, '2025-11-28 21:14:14'),
(5, 6, 0.00, 0.00, 0.00, '2025-11-28 21:26:54');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`booking_id`),
  ADD KEY `expert_service_id` (`expert_service_id`),
  ADD KEY `idx_client` (`client_id`),
  ADD KEY `idx_expert` (`expert_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_date` (`booking_date`);

--
-- Indexes for table `coupons`
--
ALTER TABLE `coupons`
  ADD PRIMARY KEY (`coupon_id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `idx_code` (`code`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `coupon_usage`
--
ALTER TABLE `coupon_usage`
  ADD PRIMARY KEY (`usage_id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `idx_coupon` (`coupon_id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indexes for table `experts`
--
ALTER TABLE `experts`
  ADD PRIMARY KEY (`expert_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_specialization` (`specialization`),
  ADD KEY `idx_expert_level` (`expert_level`),
  ADD KEY `idx_rating` (`average_rating`);

--
-- Indexes for table `expert_availability`
--
ALTER TABLE `expert_availability`
  ADD PRIMARY KEY (`availability_id`),
  ADD KEY `idx_expert` (`expert_id`),
  ADD KEY `idx_day` (`day_of_week`);

--
-- Indexes for table `expert_certifications`
--
ALTER TABLE `expert_certifications`
  ADD PRIMARY KEY (`certification_id`),
  ADD KEY `idx_expert` (`expert_id`);

--
-- Indexes for table `expert_experience`
--
ALTER TABLE `expert_experience`
  ADD PRIMARY KEY (`experience_id`),
  ADD KEY `idx_expert` (`expert_id`);

--
-- Indexes for table `expert_portfolio`
--
ALTER TABLE `expert_portfolio`
  ADD PRIMARY KEY (`portfolio_id`),
  ADD KEY `idx_expert` (`expert_id`),
  ADD KEY `idx_featured` (`is_featured`);

--
-- Indexes for table `expert_services`
--
ALTER TABLE `expert_services`
  ADD PRIMARY KEY (`expert_service_id`),
  ADD KEY `sub_service_id` (`sub_service_id`),
  ADD KEY `idx_expert` (`expert_id`),
  ADD KEY `idx_service` (`service_id`);

--
-- Indexes for table `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`favorite_id`),
  ADD UNIQUE KEY `unique_favorite` (`client_id`,`expert_id`),
  ADD KEY `expert_id` (`expert_id`),
  ADD KEY `idx_client` (`client_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`message_id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `idx_sender` (`sender_id`),
  ADD KEY `idx_receiver` (`receiver_id`),
  ADD KEY `idx_read` (`is_read`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_read` (`is_read`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`report_id`),
  ADD KEY `reporter_id` (`reporter_id`),
  ADD KEY `reported_user_id` (`reported_user_id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`review_id`),
  ADD UNIQUE KEY `unique_booking_review` (`booking_id`,`client_id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `idx_expert` (`expert_id`),
  ADD KEY `idx_rating` (`rating`),
  ADD KEY `idx_booking` (`booking_id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`service_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`setting_id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `sub_services`
--
ALTER TABLE `sub_services`
  ADD PRIMARY KEY (`sub_service_id`),
  ADD KEY `idx_service` (`service_id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`transaction_id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `idx_wallet` (`wallet_id`),
  ADD KEY `idx_type` (`transaction_type`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_user_type` (`user_type`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_city` (`city`);

--
-- Indexes for table `wallets`
--
ALTER TABLE `wallets`
  ADD PRIMARY KEY (`wallet_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `booking_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `coupons`
--
ALTER TABLE `coupons`
  MODIFY `coupon_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `coupon_usage`
--
ALTER TABLE `coupon_usage`
  MODIFY `usage_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `experts`
--
ALTER TABLE `experts`
  MODIFY `expert_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `expert_availability`
--
ALTER TABLE `expert_availability`
  MODIFY `availability_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expert_certifications`
--
ALTER TABLE `expert_certifications`
  MODIFY `certification_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expert_experience`
--
ALTER TABLE `expert_experience`
  MODIFY `experience_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expert_portfolio`
--
ALTER TABLE `expert_portfolio`
  MODIFY `portfolio_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expert_services`
--
ALTER TABLE `expert_services`
  MODIFY `expert_service_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `favorites`
--
ALTER TABLE `favorites`
  MODIFY `favorite_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `message_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `report_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `review_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `service_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `setting_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `sub_services`
--
ALTER TABLE `sub_services`
  MODIFY `sub_service_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `transaction_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `wallets`
--
ALTER TABLE `wallets`
  MODIFY `wallet_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- قيود الجداول المُلقاة.
--

--
-- قيود الجداول `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`expert_id`) REFERENCES `experts` (`expert_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`expert_service_id`) REFERENCES `expert_services` (`expert_service_id`) ON DELETE CASCADE;

--
-- قيود الجداول `coupon_usage`
--
ALTER TABLE `coupon_usage`
  ADD CONSTRAINT `coupon_usage_ibfk_1` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`coupon_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `coupon_usage_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `coupon_usage_ibfk_3` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE;

--
-- قيود الجداول `experts`
--
ALTER TABLE `experts`
  ADD CONSTRAINT `experts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- قيود الجداول `expert_availability`
--
ALTER TABLE `expert_availability`
  ADD CONSTRAINT `expert_availability_ibfk_1` FOREIGN KEY (`expert_id`) REFERENCES `experts` (`expert_id`) ON DELETE CASCADE;

--
-- قيود الجداول `expert_certifications`
--
ALTER TABLE `expert_certifications`
  ADD CONSTRAINT `expert_certifications_ibfk_1` FOREIGN KEY (`expert_id`) REFERENCES `experts` (`expert_id`) ON DELETE CASCADE;

--
-- قيود الجداول `expert_experience`
--
ALTER TABLE `expert_experience`
  ADD CONSTRAINT `expert_experience_ibfk_1` FOREIGN KEY (`expert_id`) REFERENCES `experts` (`expert_id`) ON DELETE CASCADE;

--
-- قيود الجداول `expert_portfolio`
--
ALTER TABLE `expert_portfolio`
  ADD CONSTRAINT `expert_portfolio_ibfk_1` FOREIGN KEY (`expert_id`) REFERENCES `experts` (`expert_id`) ON DELETE CASCADE;

--
-- قيود الجداول `expert_services`
--
ALTER TABLE `expert_services`
  ADD CONSTRAINT `expert_services_ibfk_1` FOREIGN KEY (`expert_id`) REFERENCES `experts` (`expert_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `expert_services_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `expert_services_ibfk_3` FOREIGN KEY (`sub_service_id`) REFERENCES `sub_services` (`sub_service_id`) ON DELETE SET NULL;

--
-- قيود الجداول `favorites`
--
ALTER TABLE `favorites`
  ADD CONSTRAINT `favorites_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favorites_ibfk_2` FOREIGN KEY (`expert_id`) REFERENCES `experts` (`expert_id`) ON DELETE CASCADE;

--
-- قيود الجداول `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_3` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE SET NULL;

--
-- قيود الجداول `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- قيود الجداول `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reports_ibfk_2` FOREIGN KEY (`reported_user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reports_ibfk_3` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE SET NULL;

--
-- قيود الجداول `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`client_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`expert_id`) REFERENCES `experts` (`expert_id`) ON DELETE CASCADE;

--
-- قيود الجداول `sub_services`
--
ALTER TABLE `sub_services`
  ADD CONSTRAINT `sub_services_ibfk_1` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`) ON DELETE CASCADE;

--
-- قيود الجداول `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`wallet_id`) REFERENCES `wallets` (`wallet_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE SET NULL;

--
-- قيود الجداول `wallets`
--
ALTER TABLE `wallets`
  ADD CONSTRAINT `wallets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
