SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;


-- Table structure for table `logs`

CREATE TABLE `logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Adding data for table `logs`

INSERT INTO `logs` (`log_id`, `user_id`, `action`, `details`, `created_at`) VALUES
(1, 1, 'login', 'Admin logged in.', '2026-11-04 13:00:00'),
(2, NULL, 'logout', '', '2026-12-17 13:16:04');


-- Table structure for table `categories`

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Adding data for table `categories`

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
(15, 'Others'),
(18, 'dsawd');


-- Table structure for table `claims`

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

-- Table structure for table `items`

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
  `status` enum('open','claim_pending','claimed','returned','unclaimed') NOT NULL DEFAULT 'open',
  `storage_status` varchar(100) DEFAULT NULL,
  `contact_preference` varchar(100) DEFAULT NULL,
  `claim_verification` enum('admin','finder') NOT NULL DEFAULT 'admin',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Adding data for table `items`

INSERT INTO `items` (`item_id`, `user_id`, `category_id`, `location_id`, `report_type`, `item_name`, `item_color`, `description`, `identifying_marks`, `date_time`, `photo_path`, `status`, `storage_status`, `contact_preference`, `claim_verification`, `created_at`) VALUES
(13, 1, 18, 6, 'found', 'Test Item 1', '', 'test 1 description', '', '2026-12-02 01:50:00', NULL, 'open', 'With finder', NULL, 'admin', '2026-12-16 01:50:11'),
(14, 1, 13, 13, 'lost', 'id', 'Blue', 'Test Item 2', 'test 2 description', '2026-12-12 09:14:00', NULL, 'open', NULL, '', 'admin', '2026-12-16 09:14:24');


-- Table structure for table `locations`

CREATE TABLE `locations` (
  `location_id` int(11) NOT NULL,
  `location_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Adding data for table `locations`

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
(13, 'Bleachers');


-- Table structure for table `notifications`

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `claim_id` int(11) DEFAULT NULL,
  `message` varchar(255) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Adding data for table `notifications`

INSERT INTO `notifications` (`notification_id`, `user_id`, `claim_id`, `message`, `is_read`, `created_at`) VALUES
(1, 1, NULL, 'New claim awaiting review for \"Smartphone (blue case)\".', 1, '2026-11-19 08:15:00');


-- Table structure for table `users`

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `users`

INSERT INTO `users` (`user_id`, `full_name`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'John Raymond Selpo', 'selpo@yahoo.com', '$2b$10$9bH.xsNjxAcdEFKfqovPD.hGY1EzJTFgu9kFkurkUtlUl4S179cW.', 'admin', '2026-09-01 08:00:00'),
(2, 'Erastus Arnon Brethren Catapang', 'catapang@outlook.com', '$2y$10$Pi449EhH0k4wmMoJawdGBuue4Njz0Ij/ZkNlSHJNLV5lvw3cB8B4i', 'user', '2026-12-16 08:19:34'),
(3, 'Kenth Gladwin Gamayon', 'gamayon@cvsu.edu', '$2y$10$wtBntDkSqzXsm6VWgZLbTuAAS/ckcdmIoU0rqK22srTg2ZYtAP9c2', 'user', '2026-12-17 08:05:06');



-- Indexes for table `logs`

ALTER TABLE `logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `audit_user_fk` (`user_id`);


-- Indexes for table `categories`

ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`);


-- Indexes for table `claims`

ALTER TABLE `claims`
  ADD PRIMARY KEY (`claim_id`),
  ADD KEY `claims_item_fk` (`item_id`),
  ADD KEY `claims_claimant_fk` (`claimant_id`),
  ADD KEY `claims_reviewer_fk` (`reviewed_by`);


-- Indexes for table `items`

ALTER TABLE `items`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `items_user_fk` (`user_id`),
  ADD KEY `items_category_fk` (`category_id`),
  ADD KEY `items_location_fk` (`location_id`);


-- Indexes for table `locations`

ALTER TABLE `locations`
  ADD PRIMARY KEY (`location_id`);


-- Indexes for table `notifications`

ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `notifications_user_fk` (`user_id`),
  ADD KEY `notifications_claim_fk` (`claim_id`);


-- Indexes for table `users`

ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);


-- AUTO_INCREMENT for dumped tables



-- AUTO_INCREMENT for table `logs`

ALTER TABLE `logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;


-- AUTO_INCREMENT for table `categories`

ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;


-- AUTO_INCREMENT for table `claims`

ALTER TABLE `claims`
  MODIFY `claim_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;


-- AUTO_INCREMENT for table `items`

ALTER TABLE `items`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;


-- AUTO_INCREMENT for table `locations`

ALTER TABLE `locations`
  MODIFY `location_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;


-- AUTO_INCREMENT for table `notifications`

ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;


-- AUTO_INCREMENT for table `users`

ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;


-- Constraints for table `logs`

ALTER TABLE `logs`
  ADD CONSTRAINT `audit_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;


-- Constraints for table `claims`

ALTER TABLE `claims`
  ADD CONSTRAINT `claims_claimant_fk` FOREIGN KEY (`claimant_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `claims_item_fk` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `claims_reviewer_fk` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_claims_claimant` FOREIGN KEY (`claimant_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_claims_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_claims_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;


-- Constraints for table `items`

ALTER TABLE `items`
  ADD CONSTRAINT `fk_items_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`),
  ADD CONSTRAINT `fk_items_location` FOREIGN KEY (`location_id`) REFERENCES `locations` (`location_id`),
  ADD CONSTRAINT `fk_items_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `items_category_fk` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`),
  ADD CONSTRAINT `items_location_fk` FOREIGN KEY (`location_id`) REFERENCES `locations` (`location_id`),
  ADD CONSTRAINT `items_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;


-- Constraints for table `notifications`

ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notif_claim` FOREIGN KEY (`claim_id`) REFERENCES `claims` (`claim_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_claim_fk` FOREIGN KEY (`claim_id`) REFERENCES `claims` (`claim_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `notifications_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
