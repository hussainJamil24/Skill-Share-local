-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 22, 2025 at 02:50 PM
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
-- Database: `skillshare_local`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_actions`
--

CREATE TABLE `admin_actions` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `action_type` enum('suspend','activate','delete') NOT NULL,
  `target_user_id` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_actions`
--

INSERT INTO `admin_actions` (`id`, `admin_id`, `action_type`, `target_user_id`, `reason`, `created_at`) VALUES
(1, 1, 'suspend', 5, 'Testing suspension feature', '2025-11-13 18:10:28'),
(2, 1, 'activate', 5, 'Test completed - reactivating account', '2025-11-13 18:10:28'),
(3, 1, 'suspend', 5, '', '2025-11-22 11:39:18'),
(4, 1, 'activate', 5, '', '2025-11-22 11:41:16'),
(5, 1, 'suspend', 5, '', '2025-12-11 17:50:26'),
(6, 1, 'activate', 5, '', '2025-12-11 17:51:09'),
(7, 1, 'activate', 5, '', '2025-12-11 17:51:15');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `learner_id` int(11) NOT NULL,
  `status` enum('pending','confirmed','declined') NOT NULL DEFAULT 'pending',
  `attendance` tinyint(1) DEFAULT NULL COMMENT 'NULL=not yet, TRUE=attended, FALSE=no-show',
  `booking_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `session_id`, `learner_id`, `status`, `attendance`, `booking_date`) VALUES
(6, 3, 6, 'confirmed', NULL, '2025-11-13 18:10:28'),
(7, 3, 7, 'confirmed', NULL, '2025-11-13 18:10:28'),
(8, 3, 8, 'declined', NULL, '2025-11-13 18:10:28'),
(12, 6, 5, 'confirmed', 1, '2025-11-13 18:10:28'),
(13, 6, 6, 'confirmed', 1, '2025-11-13 18:10:28'),
(14, 7, 7, 'confirmed', 1, '2025-11-13 18:10:28'),
(15, 7, 8, 'confirmed', 1, '2025-11-13 18:10:28'),
(26, 1, 5, 'confirmed', 1, '2025-11-18 21:21:36'),
(27, 1, 6, 'declined', NULL, '2025-11-18 21:21:36'),
(28, 2, 5, 'declined', NULL, '2025-11-18 21:21:36'),
(29, 2, 7, 'confirmed', NULL, '2025-11-18 21:21:36'),
(30, 1, 7, 'confirmed', 0, '2025-11-16 21:21:36'),
(31, 2, 6, 'confirmed', NULL, '2025-11-17 21:21:36'),
(32, 1, 8, 'declined', NULL, '2025-11-15 21:21:36'),
(37, 4, 6, 'confirmed', NULL, '2025-11-21 21:01:08'),
(38, 14, 7, 'confirmed', NULL, '2025-12-13 13:01:43'),
(39, 18, 7, 'confirmed', NULL, '2025-12-13 13:02:29'),
(40, 15, 6, 'declined', NULL, '2025-12-13 13:05:28'),
(41, 19, 8, 'confirmed', NULL, '2025-12-13 13:07:00'),
(42, 19, 7, 'confirmed', NULL, '2025-12-13 13:07:38'),
(43, 19, 5, 'confirmed', NULL, '2025-12-13 13:08:20'),
(44, 21, 5, 'confirmed', 1, '2025-12-13 13:13:25'),
(45, 21, 6, 'confirmed', 1, '2025-12-13 13:13:52'),
(46, 22, 6, 'confirmed', 0, '2025-12-13 13:38:39'),
(47, 18, 5, 'confirmed', NULL, '2025-12-14 21:24:24'),
(48, 23, 6, 'confirmed', 1, '2025-12-14 21:47:26'),
(49, 24, 5, 'confirmed', 1, '2025-12-14 21:55:44'),
(50, 25, 5, 'confirmed', 1, '2025-12-15 13:33:31'),
(51, 25, 6, 'confirmed', NULL, '2025-12-15 13:33:56'),
(52, 26, 5, 'confirmed', 1, '2025-12-15 14:08:54'),
(53, 27, 6, 'confirmed', 1, '2025-12-15 15:37:34'),
(54, 27, 8, 'confirmed', 1, '2025-12-15 15:37:55'),
(55, 18, 6, 'confirmed', NULL, '2025-12-15 16:25:26'),
(56, 28, 6, 'confirmed', NULL, '2025-12-15 17:33:17'),
(57, 29, 5, 'confirmed', NULL, '2025-12-16 11:58:01'),
(58, 29, 6, 'confirmed', NULL, '2025-12-16 11:58:23'),
(59, 30, 5, 'confirmed', 1, '2025-12-16 12:17:18'),
(60, 30, 8, 'confirmed', 1, '2025-12-16 12:17:40'),
(61, 31, 8, 'confirmed', 1, '2025-12-16 12:33:36'),
(62, 32, 5, 'confirmed', 0, '2025-12-16 12:38:04'),
(63, 8, 5, 'confirmed', NULL, '2025-12-16 16:17:29'),
(64, 33, 5, 'declined', NULL, '2025-12-16 17:11:06'),
(65, 33, 6, 'confirmed', 1, '2025-12-16 17:11:27'),
(66, 33, 8, 'confirmed', 1, '2025-12-16 17:11:51'),
(67, 12, 8, 'confirmed', NULL, '2025-12-16 17:51:49'),
(68, 17, 5, 'confirmed', NULL, '2025-12-16 17:59:12'),
(69, 34, 5, 'confirmed', 1, '2025-12-16 18:07:00'),
(70, 34, 8, 'confirmed', 1, '2025-12-16 18:07:27'),
(71, 13, 8, 'confirmed', NULL, '2025-12-16 18:14:01'),
(72, 35, 5, 'declined', NULL, '2025-12-16 18:27:48'),
(76, 37, 5, 'declined', NULL, '2025-12-16 20:33:53'),
(77, 37, 6, 'confirmed', 1, '2025-12-16 20:34:09'),
(78, 37, 8, 'confirmed', 1, '2025-12-16 20:34:25'),
(79, 38, 5, 'confirmed', NULL, '2025-12-16 21:01:17'),
(80, 38, 6, 'confirmed', NULL, '2025-12-16 21:01:36'),
(81, 39, 13, 'confirmed', 1, '2025-12-17 13:19:40'),
(82, 18, 13, 'confirmed', NULL, '2025-12-17 13:19:56'),
(83, 40, 13, 'confirmed', 1, '2025-12-17 13:23:12'),
(84, 40, 6, 'confirmed', 1, '2025-12-17 13:23:28'),
(85, 39, 6, 'confirmed', 1, '2025-12-17 13:35:18'),
(86, 41, 5, 'confirmed', 1, '2025-12-22 13:43:22'),
(87, 41, 8, 'confirmed', 1, '2025-12-22 13:43:43'),
(88, 41, 6, 'confirmed', 1, '2025-12-22 13:44:13');

-- --------------------------------------------------------

--
-- Table structure for table `impact_factors`
--

CREATE TABLE `impact_factors` (
  `skill_category` varchar(50) NOT NULL,
  `co2_saved_per_participant_kg` int(11) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `impact_factors`
--

INSERT INTO `impact_factors` (`skill_category`, `co2_saved_per_participant_kg`, `description`) VALUES
('Composting', 26, 'Home and community composting techniques'),
('DIY', 18, 'Upcycling and repair workshops'),
('Gardening', 15, 'Sustainable gardening and urban farming'),
('Solar Basics', 100, 'Introduction to solar energy systems'),
('Water Conservation', 12, 'Water-saving techniques for homes');

-- --------------------------------------------------------

--
-- Table structure for table `ratings`
--

CREATE TABLE `ratings` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `feedback` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ratings`
--

INSERT INTO `ratings` (`id`, `booking_id`, `rating`, `feedback`, `created_at`) VALUES
(3, 12, 4, 'Great depth of knowledge. Would recommend for experienced composters.', '2025-11-13 18:10:28'),
(4, 13, 5, 'John is a fantastic instructor. Learned so much about advanced techniques.', '2025-11-13 18:10:28'),
(5, 14, 4, 'Good introduction to urban gardening. Practical tips for small spaces.', '2025-11-13 18:10:28'),
(6, 15, 5, 'Sofia made the session engaging and fun. Already started my balcony garden!', '2025-11-13 18:10:28'),
(8, 46, 5, '', '2025-12-14 21:42:16'),
(9, 48, 4, '', '2025-12-14 23:00:13'),
(10, 26, 1, '', '2025-12-15 13:36:53'),
(11, 49, 4, '', '2025-12-15 13:53:11'),
(12, 45, 3, '', '2025-12-15 17:19:26'),
(13, 81, 5, '', '2025-12-17 16:30:18'),
(14, 84, 5, '', '2025-12-17 16:31:59');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `category` varchar(50) NOT NULL,
  `description` text NOT NULL,
  `duration` int(11) NOT NULL COMMENT 'Duration in minutes',
  `fee` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Fee in EUR, 0 for free',
  `location` varchar(100) NOT NULL COMMENT 'City name or "Online"',
  `photo` varchar(255) DEFAULT 'my_placeholder.jpg',
  `capacity` int(11) NOT NULL DEFAULT 20,
  `remaining_capacity` int(11) NOT NULL DEFAULT 20,
  `status` enum('active','completed','cancelled') NOT NULL DEFAULT 'active',
  `event_date` datetime NOT NULL,
  `sustainability_impact` text DEFAULT NULL COMMENT 'Description of environmental impact',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `instructor_id`, `title`, `category`, `description`, `duration`, `fee`, `location`, `photo`, `capacity`, `remaining_capacity`, `status`, `event_date`, `sustainability_impact`, `created_at`) VALUES
(1, 2, 'Home Composting 101', 'Composting', 'Learn the basics of home composting to reduce kitchen waste and create nutrient-rich soil for your garden.', 90, 0.00, 'Nicosia', '693b2dd077660_1765486032.jpg', 20, 18, 'active', '2025-12-15 10:00:00', 'Teaches food waste-reduction technique, helping divert organic waste from landfills', '2025-11-13 18:10:28'),
(2, 2, 'Vermicomposting Workshop', 'Composting', 'Discover how to use worms to turn organic waste into high-quality compost in small spaces.', 120, 15.00, 'Online', '693b4a0ea7710_1765493262.jpg', 30, 28, 'active', '2025-12-20 14:00:00', 'Ideal for apartment dwellers, reduces methane emissions from waste', '2025-11-13 18:10:28'),
(3, 3, 'Community Composting Setup', 'Composting', 'Join us to learn how to establish and maintain a community composting system in your neighborhood.', 150, 20.00, 'Limassol', 'community-compost.jpg', 15, 10, 'active', '2026-01-05 09:00:00', 'Empowers communities to manage organic waste collectively', '2025-11-13 18:10:28'),
(4, 4, 'Bokashi Composting Method', 'Composting', 'Explore the Japanese fermentation technique for composting all food waste, including meat and dairy.', 90, 12.00, 'Online', 'bokashi.jpg', 25, 24, 'active', '2026-01-10 16:00:00', 'Handles food waste that traditional composting cannot process', '2025-11-13 18:10:28'),
(6, 3, 'Advanced Composting Techniques', 'Composting', 'Deep dive into hot composting, troubleshooting, and optimizing your compost quality.', 180, 25.00, 'Larnaca', 'advanced-compost.jpg', 12, 12, 'completed', '2025-10-28 09:00:00', 'Advanced waste management for serious composters', '2025-11-13 18:10:28'),
(7, 4, 'Urban Gardening Basics', 'Gardening', 'Learn to grow vegetables in small urban spaces using sustainable practices.', 120, 10.00, 'Online', 'urban-garden.jpg', 30, 18, 'completed', '2025-11-01 15:00:00', 'Promotes local food production and reduces food miles', '2025-11-13 18:10:28'),
(8, 2, 'Backyard Composting for Beginners', 'Composting', 'Learn the fundamentals of backyard composting! This hands-on workshop covers selecting the right compost bin, what materials to compost, maintaining proper moisture and temperature, troubleshooting common problems, and harvesting finished compost for your garden.', 120, 0.00, 'Nicosia', '693af48025e21_1765471360.jpg', 15, 14, 'active', '2025-12-20 10:00:00', 'Teaches participants to divert organic kitchen and garden waste from landfills, reducing methane emissions and creating nutrient-rich soil amendment for sustainable gardening.', '2025-11-14 23:20:55'),
(11, 2, 'asudvayvdya', 'DIY', 'hasvdyavdyuuyyuwvqydwq', 90, 0.00, 'Nicosia', '693b486f8afb4_1765492847.jpg', 20, 20, 'active', '2025-12-12 14:45:00', 'hasvyvaydwvytqdqwyt', '2025-12-11 22:40:47'),
(12, 2, 'aihdugwydywqwfd', 'Solar Basics', 'jewhfugeroyfgeryfgffrgrgrth', 90, 0.00, 'Nicosia', '693b4ae8621f3_1765493480.jpg', 20, 19, 'active', '2025-12-30 13:00:00', 'asgdyuwgydwqydgqwresgre', '2025-12-11 22:51:20'),
(13, 2, 'asbduyvydvwyvw', 'Solar Basics', 'jbsubcyuvdyvcsdvsvewvewfew', 90, 0.00, 'Online', '693c1fbd07b20_1765547965.jpg', 20, 19, 'active', '2025-12-25 00:00:00', 'asniiudbubcwyvuywve', '2025-12-12 13:59:25'),
(14, 2, 'Beginners Composting Workshop', 'Composting', 'Description: Learn the basics of home composting to reduce kitchen waste and create nutrient-rich soil for your garden. Perfect for beginners with no prior experience.', 90, 0.00, 'Nicosia', '693d5f3d817ea_1765629757.jpg', 20, 19, 'active', '2025-12-22 10:00:00', 'Sustainability Impact: Teaches participants to divert 2kg of organic waste per week from landfills, saving approximately 26kg CO2 per person annually', '2025-12-13 12:42:37'),
(15, 2, 'Advanced vermicomposting techniques', 'Composting', 'Deep dive into worm composting methods for apartment dwellers. Learn to maintain healthy worm bins and troubleshoot common problems.', 120, 15.00, 'Online', '693d609501db9_1765630101.jpg', 30, 30, 'active', '2025-12-30 14:00:00', 'Enables apartment dwellers to compost, reducing methane emissions from organic waste in landfills.', '2025-12-13 12:48:21'),
(16, 2, 'Zero-Waste Kitchen Skills', 'DIY', 'Practical workshop on reducing kitchen waste through meal planning, proper food storage, and creative use of leftovers.', 150, 20.00, 'Limassol', '693d613252ea0_1765630258.jpg', 15, 15, 'active', '2026-01-02 18:00:00', 'Participants learn to reduce food waste by 50%, preventing 100kg of waste per household annually.', '2025-12-13 12:50:58'),
(17, 3, 'Solar Panel Installation Basics', 'Solar Basics', 'Hands-on introduction to residential solar panel systems. Learn about sizing, placement, and basic installation techniques.', 180, 50.00, 'Larnaca', '693d61e4a86db_1765630436.jpg', 12, 11, 'active', '2025-12-23 09:52:00', 'Each participant can potentially install 2kW of solar capacity, offsetting 100kg CO2 annually per installation.', '2025-12-13 12:53:56'),
(18, 3, 'Urban Gardening in Small Spaces', 'Gardening', 'Transform your balcony or small patio into a productive garden. Learn about container gardening, vertical growing, and space optimization.', 90, 10.00, 'Nicosia', '693d62518fd29_1765630545.jpg', 25, 21, 'active', '2025-12-18 16:00:00', 'Promotes local food production, reducing food miles and plastic packaging from store-bought produce.', '2025-12-13 12:55:45'),
(19, 4, 'DIY Natural Cleaning Products', 'DIY', 'Make your own eco-friendly cleaning products using simple household ingredients. Say goodbye to toxic chemicals and plastic bottles.', 60, 5.00, 'Online', '693d62e9706ed_1765630697.jpg', 50, 47, 'active', '2025-12-17 07:00:00', 'Eliminates 12 plastic bottles per household per year and reduces chemical pollutants in water systems.', '2025-12-13 12:58:17'),
(20, 4, 'Rainwater Harvesting System Setup', 'Water Conservation', 'Design and install a simple rainwater collection system for your home. Perfect for garden irrigation and reducing water bills.', 120, 25.00, 'Paphos', '693d63577915e_1765630807.jpg', 15, 15, 'active', '2025-12-25 10:00:00', 'Each system can save 5000 liters of municipal water annually, reducing energy used in water treatment.', '2025-12-13 13:00:07'),
(21, 4, 'Rainwater', 'Water Conservation', 'absgduywyudwyvduyvwuyuasvyuv', 90, 0.00, 'Nicosia', '693d665b7220d_1765631579.jpg', 2, 2, 'active', '2025-12-14 08:15:00', 'sbduwegdyvwydvxybahbhxbaasaadwdwqdw', '2025-12-13 13:12:59'),
(22, 2, 'Rainwater Collection for Beginners', 'Water Conservation', 'Learn how to set up a simple rainwater harvesting system for your home garden. We&#039;ll cover barrel selection, filtration basics, and irrigation techniques. Perfect for Cyprus&#039;s dry climate!', 90, 120.00, 'Nicosia', '693d6c3b9e49e_1765633083.jpg', 18, 17, 'active', '2025-12-13 15:39:00', 'Each rainwater system can save 3000 liters of municipal water annually, reducing energy consumption in water treatment facilities.', '2025-12-13 13:38:03'),
(23, 3, 'Advanced Composting1', 'Composting', 'sahbubuywvyuvvsvcsvacvsabcabsc', 90, 0.00, 'online', 'my_placeholder.jpg', 20, 19, 'active', '2025-12-14 23:48:00', 'ahsbcuywveyvcyewvytvwytvwytvvc', '2025-12-14 21:47:03'),
(24, 3, 'bhsbfwevbevwfvewew', 'Gardening', 'weervrfsdawedcsddcsdcd', 90, 0.00, 'Nicosia', '693f323b4553e_1765749307.jpg', 5, 4, 'completed', '2025-12-14 23:58:00', 'hbduywvywevytfewvytvewyvdubasbjd', '2025-12-14 21:55:07'),
(25, 2, 'home composting 110', 'Composting', 'bcbbcyuweyuewybcybdcybdcyuvyvcyuwegcyubc', 90, 5.00, 'Online', '69400e140e4b6_1765805588.jpg', 4, 2, 'active', '2025-12-15 15:35:00', 'bysytdewtdvwtvtwbxbxtwyvtxvwtvrxtyvrw', '2025-12-15 13:33:08'),
(26, 4, 'composting composting', 'Composting', 'bwuqudywvdqwdqdwqdwqqqqdwyvqwydvqyvdyq', 90, 5.00, 'Nicosia', '69401664480ae_1765807716.jpg', 3, 2, 'active', '2025-12-15 16:11:00', 'asbduwqydvywqvdytwqtydwqtydqqwdqd', '2025-12-15 14:08:36'),
(27, 2, 'Introduction to composting', 'Composting', 'This session covers Composting, and basic composting for beginners. No prior experience required.', 90, 0.00, 'Nicosia', '69402b26db837_1765813030.jpg', 2, 2, 'completed', '2025-12-15 17:39:00', 'busbdyuwvyedvewytfvdtywevdhbwhvytwvytcvybwe', '2025-12-15 15:37:10'),
(28, 2, 'water conservation 2', 'Water Conservation', 'dnbubewyfewyfyewfbwbfbwfjnjsdbbsdubub', 90, 0.00, 'Limassol', '69404648dff4d_1765819976.jpg', 2, 1, 'active', '2025-12-15 19:34:00', 'saushduwhdwhed8ghwefgewgfgwfghewhuihjsnucb', '2025-12-15 17:32:56'),
(29, 2, 'diy diy diy', 'DIY', 'dububeubwuycbuyewbucyebuybuewbunuuwebuwe', 90, 0.00, 'Nicosia', '6941493325a5e_1765886259.jpg', 20, 18, 'active', '2025-12-16 14:00:00', 'sndubcuwbyvweyvyevweeyveywvyevwevew', '2025-12-16 11:57:39'),
(30, 2, 'home composting 123', 'Composting', 'bbucyywevyvwyvywvbubxubauxuiahuxibaubxuy', 90, 0.00, 'Limassol', '69414db5eea5e_1765887413.jpg', 20, 18, 'active', '2025-12-16 14:19:00', 'nasindiuwbduwqbudbuqwbdwuqndwnqidubxububxubw', '2025-12-16 12:16:53'),
(31, 4, 'home gardening222', 'Gardening', 'nsinubuibwubqdnnkknjnajbsbas', 90, 0.00, 'Online', '694151882baa3_1765888392.jpg', 20, 19, 'active', '2025-12-16 14:34:00', 'dsvdvfbgfbgfbtnthhnytjudcsad', '2025-12-16 12:33:12'),
(32, 3, 'Solar basics12', 'Solar Basics', 'bscuvcvwyvdeywvdyewvydwedyvwyvdycsc', 90, 0.00, 'Nicosia', '69415299d0737_1765888665.jpg', 20, 19, 'active', '2025-12-16 14:39:00', 'dwebwuefbguywegefygwuebfuwbjsbcjsbcubsubc', '2025-12-16 12:37:45'),
(33, 2, 'Composting Basics Workshop1', 'Composting', 'hsvavdywqvydwyqbydqbydgyuwvdyvwqdq', 90, 0.00, 'Online', '694192969f912_1765905046.jpg', 2, 2, 'active', '2025-12-16 19:15:00', 'dverregrtwtrbrtbtrrbbsadfrergvrevevwefe', '2025-12-16 17:10:46'),
(34, 3, 'composting 55', 'Composting', 'ewbuubeuwcbweyvcywevbasbxjaskssnxjkanjxba', 90, 0.00, 'Nicosia', '69419fa0f1fdd_1765908384.jpg', 2, 2, 'active', '2025-12-16 20:08:00', 'sacsdcdsvvrverdsavdvevre', '2025-12-16 18:06:24'),
(35, 4, 'DIYajsbbubqwdb12', 'DIY', 'dbbiubuewbuiehufiheurihfuiehuerhfuheruifhuihuihff', 90, 0.00, 'Nicosia', '6941a348d2d6e_1765909320.jpg', 2, 2, 'active', '2025-12-16 20:24:00', 'sdnciwuefiuewbuifeuiwuiwbufbsbcbsdc', '2025-12-16 18:22:00'),
(37, 3, 'DIYing234', 'DIY', 'hbcuyweywyebewubuwebvfyuwevbfuyvbewuv', 90, 0.00, 'Online', '6941c33190c8b_1765917489.jpg', 2, 0, 'active', '2025-12-16 22:36:00', 'dvvjsdcbwuyevweyvftywevftywvftdywefvtyfv', '2025-12-16 20:33:28'),
(38, 4, 'composting 1122', 'Composting', 'asbdubdywveytvdytwevdywevd', 90, 0.00, 'Nicosia', '6941c824f3364_1765918756.jpg', 2, 0, 'active', '2025-12-17 11:00:00', 'dsvevervefregrgregregrgrdcwe', '2025-12-16 20:59:16'),
(39, 2, 'DIY basic2', 'DIY', 'snewiunfuebfuebruyfbreubfguregurengurnugbbguebbr', 90, 0.00, 'Nicosia', 'my_placeholder.jpg', 20, 18, 'active', '2025-12-17 16:00:00', 'sfwefuiwhfiuheueuyfbyuerbfguyrbfgyubf', '2025-12-17 13:05:39'),
(40, 12, 'Home Composting 222', 'Composting', 'sbyudwebyuvweyvfwyevfywevffvyvewyvwe', 90, 0.00, 'Online', 'default-session.jpg', 2, 0, 'active', '2025-12-17 15:25:00', 'asdubwuydbwyvedywetvfyvwefw', '2025-12-17 13:22:14'),
(41, 12, 'Composting 1301', 'Composting', 'shbdveywvyfewvfvefvywbdhbwvcwegvfevfvefybefbbfevfvevfvsdf', 90, 0.00, 'Nicosia', '69494ad953a0f_1766410969.jpg', 3, 0, 'active', '2025-12-22 15:46:00', 'ferfnjsusydwybdyuwvetydvsabdysvtyvycvydvctywvcybsvcysdvctyd', '2025-12-22 13:42:49');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('instructor','learner','admin') NOT NULL DEFAULT 'learner',
  `status` enum('active','suspended') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `status`, `created_at`) VALUES
(1, 'Admin User', 'admin@skillshare.local', '$2y$10$YujPtPDe3Wfg/gq3qkdmW.0VNFj11X9X/fai37V79PCO3F.U9550q', 'admin', 'active', '2025-11-13 18:10:28'),
(2, 'Maria Green', 'maria.green@email.com', '$2y$10$YujPtPDe3Wfg/gq3qkdmW.0VNFj11X9X/fai37V79PCO3F.U9550q', 'instructor', 'active', '2025-11-13 18:10:28'),
(3, 'John Eco', 'john.eco@email.com', '$2y$10$YujPtPDe3Wfg/gq3qkdmW.0VNFj11X9X/fai37V79PCO3F.U9550q', 'instructor', 'active', '2025-11-13 18:10:28'),
(4, 'Sofia Earth', 'sofia.earth@email.com', '$2y$10$YujPtPDe3Wfg/gq3qkdmW.0VNFj11X9X/fai37V79PCO3F.U9550q', 'instructor', 'active', '2025-11-13 18:10:28'),
(5, 'Alex Student', 'alex.stud@email.com', '$2y$10$YujPtPDe3Wfg/gq3qkdmW.0VNFj11X9X/fai37V79PCO3F.U9550q', 'learner', 'active', '2025-11-13 18:10:28'),
(6, 'Emma Learn', 'emma.stud@email.com', '$2y$10$YujPtPDe3Wfg/gq3qkdmW.0VNFj11X9X/fai37V79PCO3F.U9550q', 'learner', 'active', '2025-11-13 18:10:28'),
(7, 'Chris Nature', 'chris.stud@email.com', '$2y$10$YujPtPDe3Wfg/gq3qkdmW.0VNFj11X9X/fai37V79PCO3F.U9550q', 'learner', 'active', '2025-11-13 18:10:28'),
(8, 'Lisa Bloom', 'lisa.stud@email.com', '$2y$10$YujPtPDe3Wfg/gq3qkdmW.0VNFj11X9X/fai37V79PCO3F.U9550q', 'learner', 'active', '2025-11-13 18:10:28'),
(12, 'Hussain Jamil', 'hussain.jamil@email.com', '$2y$10$uA5fKKlgZ5hADw9tgEZJIOnq9CkgCj4dnzqlk5NCpxmd3E4ae12su', 'instructor', 'active', '2025-12-17 13:16:47'),
(13, 'Ahmad Jamil', 'ahmad.stud@email.com', '$2y$10$KANZTyyayeMw7YrFaYmWfewILRjkPUzbQZEMiTF.5.lIaw3qriSCO', 'learner', 'active', '2025-12-17 13:19:18');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_actions`
--
ALTER TABLE `admin_actions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_id` (`admin_id`),
  ADD KEY `target_user_id` (`target_user_id`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_booking` (`session_id`,`learner_id`),
  ADD KEY `learner_id` (`learner_id`);

--
-- Indexes for table `impact_factors`
--
ALTER TABLE `impact_factors`
  ADD PRIMARY KEY (`skill_category`);

--
-- Indexes for table `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_id` (`booking_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `instructor_id` (`instructor_id`),
  ADD KEY `category` (`category`);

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
-- AUTO_INCREMENT for table `admin_actions`
--
ALTER TABLE `admin_actions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=89;

--
-- AUTO_INCREMENT for table `ratings`
--
ALTER TABLE `ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `sessions`
--
ALTER TABLE `sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_actions`
--
ALTER TABLE `admin_actions`
  ADD CONSTRAINT `admin_actions_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `admin_actions_ibfk_2` FOREIGN KEY (`target_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`learner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ratings`
--
ALTER TABLE `ratings`
  ADD CONSTRAINT `ratings_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sessions`
--
ALTER TABLE `sessions`
  ADD CONSTRAINT `sessions_ibfk_1` FOREIGN KEY (`instructor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sessions_ibfk_2` FOREIGN KEY (`category`) REFERENCES `impact_factors` (`skill_category`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
