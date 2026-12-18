-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 18, 2026 at 10:09 AM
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
-- Database: `lostfound_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`) VALUES
(1, 'Electronics'),
(2, 'Bags'),
(3, 'IDs & Cards'),
(4, 'Clothing'),
(5, 'Keys'),
(6, 'Accessories'),
(7, 'Electronics'),
(8, 'Wallets & Cards'),
(9, 'Keys'),
(10, 'Clothing'),
(11, 'Books & Stationery'),
(12, 'Water Bottles & Umbrellas'),
(13, 'Jewelry & Accessories'),
(14, 'IDs & Documents'),
(18, 'dsawd'),
(27, 'Toy'),
(28, 'Tool');

-- --------------------------------------------------------

--
-- Table structure for table `claims`
--

CREATE TABLE `claims` (
  `claim_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `claimant_id` int(11) NOT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `proof_description` text NOT NULL,
  `claim_status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_remarks` text DEFAULT NULL,
  `submitted_at` datetime NOT NULL DEFAULT current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  `proof_photo` varchar(255) DEFAULT NULL,
  `proof_photo_description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `claims`
--

INSERT INTO `claims` (`claim_id`, `item_id`, `claimant_id`, `reviewed_by`, `proof_description`, `claim_status`, `admin_remarks`, `submitted_at`, `resolved_at`, `proof_photo`, `proof_photo_description`) VALUES
(1, 5, 3, 5, 'That usb is mine 👍👍👍', 'rejected', 'Another claim for this item was verified.', '2026-12-17 17:30:50', '2026-12-17 17:33:53', NULL, ''),
(2, 5, 2, 5, '16gb flashdrive .........................', 'approved', NULL, '2026-12-17 17:33:19', '2026-12-17 17:33:53', NULL, 'flashdrive'),
(3, 13, 8, NULL, 'kulang sa hangin yung bola', 'pending', NULL, '2026-12-02 13:41:46', NULL, 'sample_9e6f8492e0d6bb2d_proof_ball_jfif.jpg', ''),
(4, 15, 4, NULL, '.... --- .-- / - --- / -- .- -.- . / .--. .. --.. --.. .-', 'pending', NULL, '2026-12-09 13:41:46', NULL, 'sample_c1d7ff80b5e41f85_proof_cap_prof_jfif.jpg', '-.-- . ...'),
(5, 17, 4, NULL, '-.-- . ...', 'pending', NULL, '2026-12-06 13:41:46', NULL, 'sample_3636964f55b210e4_proof_cube_proof_jpg.jpg', NULL),
(6, 19, 5, NULL, 'black sciccors. naiwan ko 👍', 'pending', NULL, '2026-12-10 13:41:46', NULL, 'sample_b4cf05417e65fff9_proof_gunting_jfif.jpg', NULL),
(7, 20, 4, NULL, 'my id eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee', 'pending', NULL, '2026-12-08 13:41:46', NULL, 'sample_a977e37c01ff49bb_proof_id_prof_jfif.jpg', NULL),
(8, 21, 5, NULL, 'my... precious... jacket...', 'pending', NULL, '2026-12-05 13:41:46', NULL, 'sample_0dc5e01294e64dde_proof_jacket_proof_png.png', 'MY JACKET'),
(9, 22, 6, 1, 'susi para sa Yamashita gold treasure', 'approved', '😧😧😧', '2026-12-03 13:41:46', '2026-12-04 13:41:46', 'sample_ce8240bbf2fe36a8_proof_key_prof_jfif.jpg', ''),
(10, 23, 7, 1, 'nawalan ako ng 50. pang scatter ko pa yan', 'approved', 'Wag', '2026-12-04 13:41:46', '2026-12-05 13:41:46', 'sample_1e7bab61d20a7e05_proof_money_prof_jfif.jpg', 'pic ng wallet ko na may 50'),
(11, 29, 6, 1, 'mine mine mine', 'rejected', 'fake photo proof', '2026-12-12 13:41:46', '2026-12-13 13:41:46', 'sample_914bee1573292564_proof_umbrella_prof_jfif.jpg', ''),
(12, 31, 6, 1, 'mine mine mine 🙃🙃🙃', 'rejected', 'Not enough proof', '2026-12-12 13:41:46', '2026-12-13 13:41:46', NULL, '');

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `item_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `report_type` enum('lost','found') NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `item_color` varchar(50) DEFAULT NULL,
  `description` text NOT NULL,
  `identifying_marks` text DEFAULT NULL,
  `date_time` datetime NOT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `status` enum('open','claim_pending','claimed','unclaimed') NOT NULL DEFAULT 'open',
  `storage_status` varchar(100) DEFAULT NULL,
  `contact_preference` varchar(100) DEFAULT NULL,
  `claim_verification` enum('admin','finder') NOT NULL DEFAULT 'admin',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `items`
--

INSERT INTO `items` (`item_id`, `user_id`, `category_id`, `location_id`, `report_type`, `item_name`, `item_color`, `description`, `identifying_marks`, `date_time`, `photo_path`, `status`, `storage_status`, `contact_preference`, `claim_verification`, `created_at`) VALUES
(1, 1, 18, 6, 'found', 'Test Item 1', NULL, 'test 1 description', NULL, '2026-12-02 01:50:00', NULL, 'open', 'With finder', NULL, 'admin', '2026-12-16 01:50:11'),
(2, 1, 13, 13, 'lost', 'id', 'Blue', 'Test Item 2', 'test 2 description', '2026-12-12 09:14:00', NULL, 'open', NULL, '', 'admin', '2026-12-16 09:14:24'),
(3, 6, 1, 12, 'found', 'Airpods', 'Black', 'Black airpods', '', '2026-11-19 15:00:00', '633fae0268f32713_1797497251.jpg', 'open', 'With finder', NULL, 'finder', '2026-12-17 16:47:31'),
(4, 2, 1, 10, 'lost', 'Flashdrive', 'Green', '16GB Flash Drive', '', '2026-12-10 07:09:00', 'b12578cb82f4dd9c_1797498703.jpg', 'claimed', NULL, 'Contact me at Messenger: (messenger account)', 'admin', '2026-12-17 17:09:14'),
(5, 5, 1, 10, 'found', 'flashdrive', 'Green', '16gb flash drive', NULL, '2026-12-10 20:00:00', 'b12578cb82f4dd9c_1797498703.jpg', 'claimed', 'Gate 1 Office', NULL, 'finder', '2026-12-17 17:11:43'),
(12, 3, 2, 9, 'found', 'Shoulder bag', 'White', 'A white shoulder bag.', 'Small', '2026-11-13 13:00:00', 'sample_63c294adcb780be9_found_bag.jpg', 'open', 'With finder', NULL, 'finder', '2026-12-17 20:41:46'),
(13, 6, 15, 4, 'found', 'bola', 'Multiple colors', 'kulang sa hangin na bola', 'flat', '2026-11-18 18:28:40', 'sample_4ee41e94703e2019_found_ball.jpg', 'claim_pending', 'With finder', NULL, 'finder', '2026-12-17 20:41:46'),
(14, 6, 15, 6, 'found', 'Bicycle', 'Blue', 'bike with automated teller machine', 'madaling matanggal ang kadena. may bente sa ilalim ng upuan', '2026-12-13 17:50:46', 'sample_67018fb744a17983_found_bike.jpg', 'open', 'With finder', 'Contact through messenger: myMessengerAcc123', 'finder', '2026-12-17 20:41:46'),
(15, 8, 4, 2, 'found', 'Brookly Cap', 'Black', 'Cap from Brooklyn, New York', '🧢🧢🧢', '2026-11-21 21:05:45', 'sample_ea2e1cedb7bb7006_found_cap.jpg', 'open', 'With finder', 'Contact through messenger: myMessengerAcc123', 'admin', '2026-12-17 20:41:46'),
(16, 4, 1, 5, 'found', 'Type-Ccharger', 'White', 'type c charger', '', '2026-11-05 20:52:54', 'sample_156de25e19505a23_found_charger.jpg', 'open', 'Submitted to office', 'Contact through in-app notification', 'admin', '2026-12-17 20:41:46'),
(17, 3, 27, 10, 'found', '3 x 3 Rubik\'s Cube', 'Multicolor', 'A GAN 3 x 3 Rubik\'s cube', 'Many scratches', '2026-11-02 17:38:00', 'sample_ab56f2746dc03ac2_found_cube.jpg', 'open', 'Submitted to office', NULL, 'admin', '2026-12-17 20:41:46'),
(18, 5, 1, 2, 'found', 'Earphones', 'Clear', 'earphones na clear', 'No sound on left earphone', '2026-11-06 16:01:19', 'sample_8f8d898e9dc73086_found_earphones.jpg', 'open', 'With finder', NULL, 'admin', '2026-12-17 20:41:46'),
(19, 3, 28, 21, 'found', 'Scissors', 'Black', 'Scissors were found in a classroom area.', NULL, '2026-12-13 13:33:00', 'sample_a5c1966f9073aabd_found_gunting.jpg', 'open', 'Left at the room', NULL, 'finder', '2026-12-17 20:41:46'),
(20, 3, 14, 11, 'found', 'ID', '', 'ID with CvSU ID lace', NULL, '2026-12-03 16:17:00', 'sample_6e2820ee9b12cc04_found_id.jpg', 'open', 'Gate 3 Guard', NULL, 'finder', '2026-12-17 20:41:46'),
(21, 3, 4, 5, 'found', 'Jacket', 'Blue', 'Abibas blue jacket', NULL, '2026-11-12 06:39:00', 'sample_c914181ecede312a_found_jacket.jpg', 'open', 'With finder', NULL, 'admin', '2026-12-17 20:41:46'),
(22, 3, 5, 6, 'found', 'Susi sa puso mo', 'Silver', 'Susi sa ....', 'May smurf na naka-kabit', '2026-11-06 12:44:49', 'sample_e291ba0b7549e43b_found_key.jpg', 'claimed', 'Hawak ko ang susi', NULL, 'finder', '2026-12-17 20:41:46'),
(23, 4, 8, 10, 'found', 'P 50', NULL, 'pipti petot', NULL, '2026-11-18 12:27:48', 'sample_42e7afb72d86dfca_found_money.jpg', 'claimed', 'With finder', NULL, 'admin', '2026-12-17 20:41:46'),
(24, 4, 1, 9, 'found', 'Computer mouse', 'White', 'A computer mouse was found in a study area.', NULL, '2026-11-02 21:24:23', 'sample_c234da1c94a341b5_found_mouse.jpg', 'open', 'Submitted to office', NULL, 'admin', '2026-12-17 20:41:46'),
(25, 4, 5, 4, 'found', 'Padlock', 'Brass', 'A padlock ???', '', '2026-11-28 16:31:02', 'sample_cccbef6b578b58e0_found_padlock.jpg', 'open', 'Submitted to office', NULL, 'admin', '2026-12-17 20:41:46'),
(26, 7, 1, 11, 'found', 'Tulfone', 'Black', 'Super Ultra Rare Tulfone 4000', 'P100000000000000, with case', '2026-11-14 17:25:43', 'sample_bd5aa15b97bff5c0_found_phone.jpg', 'open', 'With finder', NULL, 'admin', '2026-12-17 20:41:46'),
(27, 4, 1, 2, 'found', 'Power bank', 'Brown', 'China power bank', 'brown, nangangamoy sunog pag ginagamit', '2026-12-03 22:16:43', 'sample_b63f9241759f3c09_found_powerbank.jpg', 'open', 'With finder', NULL, 'admin', '2026-12-17 20:41:46'),
(28, 5, 6, 12, 'found', 'Suklay', 'Pink', 'Suklay ni Rapunzel', NULL, '2026-12-14 07:30:49', 'sample_f5d9896afd5828e0_found_suklay.jpg', 'open', 'With finder', NULL, 'admin', '2026-12-17 20:41:46'),
(29, 3, 12, 8, 'found', 'Payong', 'Yellow and Blue', 'Payong na butas', 'butas', '2026-10-28 03:14:09', 'sample_046ad83f5d57850e_found_umbrella.jpg', 'open', 'With finder', 'Contact through messenger: myMessengerAcc123', 'admin', '2026-12-17 20:41:46'),
(30, 8, 13, 10, 'found', 'Gold na relo', 'Gold', 'rolex gold', NULL, '2026-11-15 03:14:36', 'sample_d8b27b8e9566f621_found_watch2.jpg', 'open', 'With finder', 'Contact through messenger: myMessengerAcc123', 'admin', '2026-12-17 20:41:46'),
(31, 4, 13, 10, 'found', 'Patek Philippe Grandmaster Chime ', 'Gold and Silver', 'An 18k yellow gold pocket watch that fetched roughly $24 million. ', NULL, '2026-12-06 17:45:08', 'sample_e1e50510789f30a3_found_watch.jpg', 'open', 'With finder', NULL, 'admin', '2026-12-17 20:41:46'),
(32, 5, 6, 1, 'lost', 'Sunglasses', NULL, 'sunglasses 😎😎😎', 'full of scratches on the glass', '2026-11-08 20:44:18', 'sample_c362eec024f08ef9_lost_sunglass.jpg', 'open', NULL, 'If you find it, please surrender it to Gate 3 guard', 'finder', '2026-12-17 20:41:46'),
(33, 8, 15, 12, 'lost', 'Toy', 'Multicolor', 'JJK Megumi mini figure', NULL, '2026-10-28 12:41:06', 'sample_147520fb46de9321_lost_toy.jpg', 'open', NULL, 'Contact me through messenger: myMessengerAcc123', 'admin', '2026-12-17 20:41:46'),
(34, 3, 12, 5, 'lost', 'Tumbler', 'Black', 'black tumbler', '', '2026-10-28 12:43:46', 'sample_ef4267c15b26e8fd_lost_tumbler.jpg', 'open', NULL, 'Contact through messenger: myMessengerAcc123', 'admin', '2026-12-17 20:41:46'),
(35, 8, 12, 5, 'lost', 'Umbrella', 'Yellow and Blue', 'Umbrella with a hole', 'has a hole', '2026-12-06 10:02:22', 'sample_26edd61708a5ef14_lost_umbrella.jpg', 'open', NULL, 'Contact me through messenger: myMessengerAcc123', 'finder', '2026-12-17 20:41:46'),
(36, 7, 8, 12, 'lost', 'Wallet', 'Gray', 'Wallet na walang pera.', NULL, '2026-10-28 09:15:11', 'sample_224157b771840798_lost_wallet.jpg', 'open', NULL, 'Contact me through messenger: myMessengerAcc123', 'finder', '2026-12-17 20:41:46'),
(37, 8, 13, 3, 'lost', 'Rolex watch', 'Gold', 'Rolex Watch', NULL, '2026-11-09 18:27:18', 'sample_2ecf78ca645ac0a6_lost_watch2.jpg', 'open', NULL, 'Contact me through messenger: myMessengerAcc123', 'admin', '2026-12-17 20:41:46'),
(38, 8, 13, 12, 'lost', 'Watch', 'Gold and Silver', 'A cheap watch', NULL, '2026-11-11 01:16:29', 'sample_e2a1adac3f0fc823_lost_watch.jpg', 'open', NULL, NULL, 'finder', '2026-12-17 20:41:46');

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

CREATE TABLE `locations` (
  `location_id` int(11) NOT NULL,
  `location_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`location_id`, `location_name`) VALUES
(1, 'Library'),
(2, 'Gymnasium'),
(3, 'Gate 1'),
(4, 'DIT Building'),
(5, 'CED Building'),
(6, 'Gate 3'),
(7, 'U-Mall'),
(8, 'Library'),
(9, 'CEIT Building'),
(10, 'Bleachers'),
(11, 'OSAS'),
(12, 'DIT - ITC 404'),
(21, 'DIT - ITC 204');

-- --------------------------------------------------------

--
-- Table structure for table `logs`
--

CREATE TABLE `logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `logs`
--

INSERT INTO `logs` (`log_id`, `user_id`, `action`, `details`, `created_at`) VALUES
(1, 1, 'login', 'Admin logged in.', '2026-11-04 13:00:00'),
(2, NULL, 'logout', '', '2026-12-17 13:16:04'),
(3, 1, 'logout', '', '2026-12-17 16:22:27'),
(4, 4, 'register', 'feliciano@aol.com', '2026-12-17 16:23:04'),
(5, 1, 'login', 'selpo@yahoo.com', '2026-12-17 16:23:14'),
(6, 1, 'logout', '', '2026-12-17 16:30:09'),
(7, 1, 'login', 'selpo@yahoo.com', '2026-12-17 16:33:07'),
(8, 1, 'role_changed', 'User #2 (Erastus Arnon Brethren Catapang): user -> admin', '2026-12-17 16:33:47'),
(9, 2, 'login', 'catapang@outlook.com', '2026-12-17 16:34:03'),
(10, 2, 'role_changed', 'User #1 (John Raymond Selpo): admin -> user', '2026-12-17 16:34:25'),
(11, 1, 'logout', '', '2026-12-17 16:34:38'),
(12, 1, 'login', 'selpo@yahoo.com', '2026-12-17 16:34:45'),
(13, 2, 'role_changed', 'User #1 (John Raymond Selpo): user -> admin', '2026-12-17 16:34:54'),
(14, 1, 'logout', '', '2026-12-17 16:35:00'),
(15, 1, 'login', 'selpo@yahoo.com', '2026-12-17 16:35:11'),
(16, 1, 'logout', '', '2026-12-17 16:36:31'),
(17, 3, 'login', 'gamayon@cvsu.edu', '2026-12-17 16:36:46'),
(18, 4, 'login', 'feliciano@aol.com', '2026-12-17 16:38:18'),
(19, 5, 'register', 'fajutagana@gmail.com', '2026-12-17 16:40:40'),
(20, 5, 'login', 'fajutagana@gmail.com', '2026-12-17 16:40:50'),
(21, 6, 'register', 'valenzuela@cvsu.edu.ph', '2026-12-17 16:43:30'),
(22, 6, 'login', 'valenzuela@cvsu.edu.ph', '2026-12-17 16:43:36'),
(23, 6, 'report_found', 'Reported found item #3 (Airpods).', '2026-12-17 16:47:31'),
(24, 6, 'logout', '', '2026-12-17 16:55:28'),
(25, 7, 'register', 'roncal@aol.com', '2026-12-17 16:56:02'),
(26, 8, 'register', 'pagdanganan@gmail.com', '2026-12-17 16:56:39'),
(27, 2, 'report_lost', 'Reported lost item #4 (Flashdrive).', '2026-12-17 17:09:14'),
(28, 5, 'report_found', 'Reported found item #5 (flashdrive).', '2026-12-17 17:11:43'),
(29, 5, 'item_edited', 'Item #5 edited', '2026-12-17 17:28:43'),
(30, 3, 'claim_submitted', 'Submitted claim #1 for item #5 (flashdrive).', '2026-12-17 17:30:50'),
(31, 2, 'claim_submitted', 'Submitted claim #2 for item #5 (flashdrive).', '2026-12-17 17:33:19'),
(32, 5, 'finder_claim_approve', 'Claim #2 on item #5', '2026-12-17 17:33:53'),
(33, 2, 'claim_received', 'Confirmed receipt for claim #2.', '2026-12-17 17:34:11'),
(34, 2, 'lost_item_received', 'Confirmed receipt of found report #5 through claim #2; lost report #4 was claimed.', '2026-12-17 19:07:28'),
(36, 6, 'claim_received', 'Confirmed receipt for claim #9.', '2026-12-17 20:45:54'),
(37, 7, 'claim_received', 'Confirmed receipt for claim #10.', '2026-12-17 20:45:54'),
(38, 3, 'item_edited', 'Item #12 edited', '2026-12-17 21:34:23'),
(39, 3, 'item_edited', 'Item #17 edited', '2026-12-17 21:38:03'),
(40, 3, 'item_edited', 'Item #19 edited', '2026-12-17 21:41:35'),
(41, 3, 'item_edited', 'Item #20 edited', '2026-12-17 21:43:43'),
(42, 3, 'item_edited', 'Item #21 edited', '2026-12-17 21:45:17'),
(43, 4, 'logout', '', '2026-12-17 22:31:50'),
(44, 6, 'login', 'valenzuela@cvsu.edu.ph', '2026-12-17 22:32:07'),
(45, 5, 'logout', '', '2026-12-17 22:46:10'),
(46, 4, 'login', 'feliciano@aol.com', '2026-12-17 22:46:23'),
(47, 1, 'login', 'selpo@yahoo.com', '2026-12-18 15:08:33'),
(48, 5, 'login', 'fajutagana@gmail.com', '2026-12-18 15:35:41'),
(49, 5, 'logout', '', '2026-12-18 15:35:45'),
(50, 4, 'login', 'feliciano@aol.com', '2026-12-18 15:35:51'),
(51, 1, 'logout', '', '2026-12-18 16:24:41'),
(52, 1, 'login', 'selpo@yahoo.com', '2026-12-18 16:41:27'),
(53, 1, 'logout', '', '2026-12-18 17:06:14'),
(54, 9, 'register', 'user@cvsu.edu.ph', '2026-12-18 17:07:31'),
(55, 10, 'register', 'admin@cvsu.edu.ph', '2026-12-18 17:07:54'),
(56, 9, 'login', 'user@cvsu.edu.ph', '2026-12-18 17:08:02'),
(57, 9, 'logout', '', '2026-12-18 17:08:17'),
(58, 10, 'login', 'admin@cvsu.edu.ph', '2026-12-18 17:08:25'),
(59, 10, 'logout', '', '2026-12-18 17:08:29'),
(60, 1, 'login', 'selpo@yahoo.com', '2026-12-18 17:08:37'),
(61, 1, 'role_changed', 'User #10 (Admin Account): user -> admin', '2026-12-18 17:08:43');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `claim_id` int(11) DEFAULT NULL,
  `item_id` int(11) DEFAULT NULL,
  `message` varchar(255) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `claim_id`, `item_id`, `message`, `is_read`, `created_at`) VALUES
(1, 1, NULL, NULL, 'New claim awaiting review for \"Smartphone (blue case)\".', 1, '2026-11-19 08:15:00'),
(5, 2, NULL, 5, 'A finder confirmed found report #5 for your lost report #4.', 1, '2026-12-17 17:28:55'),
(6, 5, 1, NULL, 'A new claim needs your review for \"flashdrive\".', 1, '2026-12-17 17:30:50'),
(7, 5, 2, NULL, 'A new claim needs your review for \"flashdrive\".', 1, '2026-12-17 17:33:19'),
(8, 3, 1, NULL, 'Your claim for \'flashdrive\' was rejected. Another claim for this item was verified.', 0, '2026-12-17 17:33:53'),
(9, 2, 2, NULL, 'The finder verified your claim for \'flashdrive\'. Confirm receipt in My Claims.', 1, '2026-12-17 17:33:53'),
(10, 5, 2, NULL, 'The claimant confirmed receiving \"flashdrive\".', 1, '2026-12-17 17:34:11'),
(14, 3, 9, 22, 'The claimant confirmed receiving \"Key\".', 0, '2026-12-17 20:45:54'),
(15, 4, 10, 23, 'The claimant confirmed receiving \"Cash\".', 0, '2026-12-17 20:45:54');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'John Raymond Selpo', 'selpo@yahoo.com', '$2b$10$9bH.xsNjxAcdEFKfqovPD.hGY1EzJTFgu9kFkurkUtlUl4S179cW.', 'admin', '2026-09-01 08:00:00'),
(2, 'Erastus Arnon Brethren Catapang', 'catapang@outlook.com', '$2y$10$Pi449EhH0k4wmMoJawdGBuue4Njz0Ij/ZkNlSHJNLV5lvw3cB8B4i', 'admin', '2026-12-16 08:19:34'),
(3, 'Kenth Gladwin Gamayon', 'gamayon@cvsu.edu', '$2y$10$wtBntDkSqzXsm6VWgZLbTuAAS/ckcdmIoU0rqK22srTg2ZYtAP9c2', 'user', '2026-12-17 08:05:06'),
(4, 'Aeithan Artim Feliciano', 'feliciano@aol.com', '$2y$10$Zm0PY.KGLtru1QAmjsHXvurze49hBfATuGBDA4glBizL6p5y5n9zG', 'user', '2026-12-17 16:23:04'),
(5, 'Quirksten Fajutagana', 'fajutagana@gmail.com', '$2y$10$1AlNCX5H0xxSaQvD83zZ.eaTreZ/EPwHcVmIbafyupcPBiV7YsF9.', 'user', '2026-12-17 16:40:40'),
(6, 'Ralph Laurence Valenzuela', 'valenzuela@cvsu.edu.ph', '$2y$10$GTFV6bhlPm5XVLP1Vqerk.qMzqkqMvbfCNZj469l7Y0hCeNmdS4P6', 'user', '2026-12-17 16:43:30'),
(7, 'Adriel Luis Roncal', 'roncal@aol.com', '$2y$10$fM/Ud1l3eL0ppjmqDOfiuu13IZxBcdZ5XzBsgUQspp98KE00VDCUi', 'user', '2026-12-17 16:56:02'),
(8, 'Paul Gabriel Pagdanganan', 'pagdanganan@gmail.com', '$2y$10$cE8d8U.cNCHKjttp6qGIfe7nrdctYFjZtda8hPFlEuJmbmXhAbnRC', 'user', '2026-12-17 16:56:39'),
(9, 'User Account', 'user@cvsu.edu.ph', '$2y$10$kSoAgJxyKSeCdi6aeZKEaO9CXeCToWzhLWEf1OM8lni7aJmkV4xNK', 'user', '2026-12-18 17:07:31'),
(10, 'Admin Account', 'admin@cvsu.edu.ph', '$2y$10$xINPi/9EoY5yk5vgIDLAuuSKoQpZzyO10.s3aI4VS2UHqRyOI3Avu', 'admin', '2026-12-18 17:07:54');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`);

--
-- Indexes for table `claims`
--
ALTER TABLE `claims`
  ADD PRIMARY KEY (`claim_id`),
  ADD KEY `claims_item_fk` (`item_id`),
  ADD KEY `claims_claimant_fk` (`claimant_id`),
  ADD KEY `claims_reviewer_fk` (`reviewed_by`);

--
-- Indexes for table `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `items_user_fk` (`user_id`),
  ADD KEY `items_category_fk` (`category_id`),
  ADD KEY `items_location_fk` (`location_id`);

--
-- Indexes for table `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`location_id`);

--
-- Indexes for table `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `audit_user_fk` (`user_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `notifications_user_fk` (`user_id`),
  ADD KEY `notifications_claim_fk` (`claim_id`),
  ADD KEY `notifications_item_fk` (`item_id`);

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
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `claims`
--
ALTER TABLE `claims`
  MODIFY `claim_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `items`
--
ALTER TABLE `items`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `location_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `logs`
--
ALTER TABLE `logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=62;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `claims`
--
ALTER TABLE `claims`
  ADD CONSTRAINT `claims_claimant_fk` FOREIGN KEY (`claimant_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `claims_item_fk` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `claims_reviewer_fk` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_claims_claimant` FOREIGN KEY (`claimant_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_claims_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_claims_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `logs`
--
ALTER TABLE `logs`
  ADD CONSTRAINT `audit_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
