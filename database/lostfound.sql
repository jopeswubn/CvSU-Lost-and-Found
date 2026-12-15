-- Demo accounts: admin@example.com / Admin123!; user accounts / User123!
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `categories` (
  `category_id` int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(255) NOT NULL,
  PRIMARY KEY (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `locations` (
  `location_id` int(11) NOT NULL AUTO_INCREMENT,
  `location_name` varchar(255) NOT NULL,
  `zone` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`location_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `items` (
  `item_id` int(11) NOT NULL AUTO_INCREMENT,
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
  `storage_status` varchar(255) DEFAULT NULL,
  `contact_preference` varchar(100) DEFAULT NULL,
  `claim_verification` enum('admin','finder') NOT NULL DEFAULT 'admin',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`item_id`),
  KEY `item_user` (`user_id`),
  KEY `item_category` (`category_id`),
  KEY `item_location` (`location_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `claims` (
  `claim_id` int(11) NOT NULL AUTO_INCREMENT,
  `item_id` int(11) NOT NULL,
  `claimant_id` int(11) NOT NULL,
  `proof_description` text NOT NULL,
  `claim_status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `admin_remarks` text DEFAULT NULL,
  `submitted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resolved_at` datetime DEFAULT NULL,
  PRIMARY KEY (`claim_id`),
  KEY `claim_item` (`item_id`),
  KEY `claim_claimant` (`claimant_id`),
  KEY `claim_reviewer` (`reviewed_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `notifications` (
  `notification_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `claim_id` int(11) DEFAULT NULL,
  `message` varchar(255) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`notification_id`),
  KEY `notification_user` (`user_id`),
  KEY `notification_claim` (`claim_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `items`
  ADD CONSTRAINT `items_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `items_category_fk` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`),
  ADD CONSTRAINT `items_location_fk` FOREIGN KEY (`location_id`) REFERENCES `locations` (`location_id`);

ALTER TABLE `claims`
  ADD CONSTRAINT `claims_item_fk` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `claims_claimant_fk` FOREIGN KEY (`claimant_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `claims_reviewer_fk` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_claim_fk` FOREIGN KEY (`claim_id`) REFERENCES `claims` (`claim_id`) ON DELETE SET NULL;

ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

INSERT INTO `categories` (`category_name`) VALUES
('Electronics'), ('Wallets & Cards'), ('Keys'), ('Clothing'), ('Books & Stationery'),
('Water Bottles & Umbrellas'), ('Jewelry & Accessories'), ('IDs & Documents'), ('Others');

INSERT INTO `locations` (`location_name`, `zone`) VALUES
('University Plaza', 'Campus Grounds'), ('Softball Field', 'Sports'), ('U-Mall', 'Common Areas'),
('Main Library', 'Academic'), ('CEIT Building', 'Academic');

INSERT IGNORE INTO `categories` (`category_id`, `category_name`) VALUES
(10, 'Bags');

INSERT IGNORE INTO `users` (`user_id`, `full_name`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'Alex Administrator', 'admin@example.com', '$2b$10$9bH.xsNjxAcdEFKfqovPD.hGY1EzJTFgu9kFkurkUtlUl4S179cW.', 'admin', '2026-09-01 08:00:00'),
(2, 'Maria Santos', 'maria@example.com', '$2b$10$AQMyVAEISTDADjp6pUOam.dm0ToxgHGpL2u5eo7tIxvfCbGZkH7nC', 'user', '2026-09-05 09:30:00'),
(3, 'John Reyes', 'john@example.com', '$2b$10$AQMyVAEISTDADjp6pUOam.dm0ToxgHGpL2u5eo7tIxvfCbGZkH7nC', 'user', '2026-09-06 10:15:00'),
(4, 'Liza Cruz', 'liza@example.com', '$2b$10$AQMyVAEISTDADjp6pUOam.dm0ToxgHGpL2u5eo7tIxvfCbGZkH7nC', 'user', '2026-09-10 13:45:00');

INSERT IGNORE INTO `items`
(`item_id`, `user_id`, `category_id`, `location_id`, `report_type`, `item_name`, `description`,
 `identifying_marks`, `date_time`, `photo_path`, `status`, `storage_status`, `contact_preference`,
 `created_at`) VALUES
(1, 2, 10, 4, 'found', 'Black Backpack', 'Black backpack with a laptop compartment, found under a table on the second floor.', 'Red keychain shaped like a fox; a notebook labeled "Physics 101" inside.', '2026-11-03 14:20:00', NULL, 'claimed', 'At security office', NULL, '2026-11-03 15:00:00'),
(2, 2, 1, 3, 'found', 'Smartphone (blue case)', 'Smartphone with a blue silicone case, left on a canteen table near the window.', 'Cracked screen protector on the top-left corner; lock screen shows a dog photo.', '2026-11-18 12:40:00', NULL, 'claim_pending', 'Turned over to admin', NULL, '2026-11-18 13:10:00'),
(3, 4, 8, 5, 'found', 'Student ID Card', 'Student ID card found near the CEIT Building entrance.', 'ID number begins with 2024; photo of a student with glasses.', '2026-11-22 09:05:00', NULL, 'open', 'With finder', NULL, '2026-11-22 09:30:00'),
(4, 3, 6, 2, 'lost', 'Blue Water Bottle', 'Insulated 750ml blue water bottle, lost after basketball practice.', 'Dent on the bottom and a sticker of a mountain on the side.', '2026-11-20 18:30:00', NULL, 'open', NULL, 'Message me through the app', '2026-11-20 19:00:00'),
(5, 4, 3, 1, 'lost', 'Motorcycle Keys', 'Set of motorcycle keys with a leather tag, lost near University Plaza.', 'Leather tag with initials "L.C." and a small bottle opener.', '2026-11-25 07:50:00', NULL, 'open', NULL, 'Email preferred', '2026-11-25 08:20:00'),
(6, 3, 1, 5, 'found', 'Scientific Calculator', 'Casio scientific calculator found in Lab Room 204.', 'Name "R. Dela Cruz" written in marker on the back cover.', '2026-10-28 15:10:00', NULL, 'returned', 'At security office', NULL, '2026-10-28 15:40:00'),
(7, 2, 1, 4, 'lost', 'Laptop Charger', '65W laptop charger with a white cable, lost in the Main Library study area.', 'Black tape wrapped around the cable near the plug.', '2026-11-27 16:00:00', NULL, 'open', NULL, 'Call or text 0917-555-0101', '2026-11-27 16:30:00'),
(8, 4, 4, 2, 'found', 'Gray Hoodie', 'Gray pullover hoodie, size M, found on the softball field bleachers.', 'Small ink stain on the left sleeve; tag says "Northwind".', '2026-09-30 17:25:00', NULL, 'unclaimed', 'Turned over to admin', NULL, '2026-09-30 18:00:00'),
(9, 3, 2, 3, 'found', 'Brown Leather Wallet', 'Brown leather wallet found near the U-Mall cashier counter.', 'Contains a movie ticket stub and a photo of a cat tucked behind the cards.', '2026-12-01 11:30:00', NULL, 'open', 'At security office', NULL, '2026-12-01 12:00:00'),
(10, 2, 7, 1, 'lost', 'Prescription Glasses', 'Black-framed prescription glasses in a gray hard case.', 'Case has a small tear on the zipper; left lens has a tiny scratch.', '2026-12-02 08:10:00', NULL, 'open', NULL, 'Message me through the app', '2026-12-02 08:45:00');

INSERT IGNORE INTO `claims`
(`claim_id`, `item_id`, `claimant_id`, `reviewed_by`, `proof_description`, `claim_status`,
 `admin_remarks`, `submitted_at`, `resolved_at`) VALUES
(1, 1, 3, 1, 'This is my bag. It has a red fox keychain and my Physics 101 notebook with my name on the first page.', 'approved', 'Details match exactly. Please pick up at the security office.', '2026-11-04 09:00:00', '2026-11-04 13:30:00'),
(2, 2, 3, NULL, 'My phone has a dog wallpaper and a crack on the top-left of the screen protector. I can unlock it to prove it.', 'pending', NULL, '2026-11-19 08:15:00', NULL),
(3, 6, 4, 1, 'The calculator is mine. My name is written on the back and it has a small scratch near the solar panel.', 'approved', 'Verified with student records. Returned.', '2026-10-29 10:00:00', '2026-10-30 10:00:00'),
(4, 8, 2, 1, 'I think this is my hoodie, I lost a gray one at the gym last month.', 'rejected', 'Proof was too general; could not confirm the stain or the brand tag.', '2026-10-02 14:00:00', '2026-10-03 09:00:00'),
(5, 9, 4, 1, 'It is a brown wallet, I lost it in the canteen.', 'rejected', 'Please describe the contents or unique marks of the wallet.', '2026-12-01 15:00:00', '2026-12-02 10:00:00');

INSERT IGNORE INTO `notifications`
(`notification_id`, `user_id`, `claim_id`, `message`, `is_read`, `created_at`) VALUES
(1, 1, 2, 'New claim awaiting review for "Smartphone (blue case)".', 0, '2026-11-19 08:15:00'),
(2, 2, 2, 'Someone submitted a claim on your found item "Smartphone (blue case)".', 0, '2026-11-19 08:15:00'),
(3, 3, 1, 'Your claim for "Black Backpack" was approved. Remarks: Details match exactly. Please pick up at the security office.', 1, '2026-11-04 13:30:00'),
(4, 4, 3, 'Your claim for "Scientific Calculator" was approved. Remarks: Verified with student records. Returned.', 1, '2026-10-30 10:00:00'),
(5, 2, 4, 'Your claim for "Gray Hoodie" was rejected. Remarks: Proof was too general; could not confirm the stain or the brand tag.', 1, '2026-10-03 09:00:00'),
(6, 4, 5, 'Your claim for "Brown Leather Wallet" was rejected. Remarks: Please describe the contents or unique marks of the wallet.', 0, '2026-12-02 10:00:00');

INSERT IGNORE INTO `audit_logs` (`log_id`, `user_id`, `action`, `details`, `created_at`) VALUES
(1, 1, 'login', 'Admin logged in.', '2026-11-04 13:00:00'),
(2, 1, 'claim_approved', 'Claim #1 approved for item #1 (Black Backpack).', '2026-11-04 13:30:00'),
(3, 1, 'claim_approved', 'Claim #3 approved for item #6 (Scientific Calculator).', '2026-10-30 10:00:00'),
(4, 1, 'claim_rejected', 'Claim #4 rejected for item #8 (Gray Hoodie).', '2026-10-03 09:00:00'),
(5, 1, 'claim_rejected', 'Claim #5 rejected for item #9 (Brown Leather Wallet).', '2026-12-02 10:00:00'),
(6, 2, 'report_found', 'Reported found item #2 (Smartphone (blue case)).', '2026-11-18 13:10:00');

COMMIT;
