-- =====================================================================
-- Lost and Found Management System - schema + sample data
-- Import with phpMyAdmin (Import tab) or:  mysql -u root < lostfound.sql
-- Sample logins:  admin@example.com / Admin123!   |   others / User123!
-- =====================================================================
CREATE DATABASE IF NOT EXISTS lostfound_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lostfound_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS audit_logs, notifications, claims, items, locations, categories, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    user_id       INT AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
    category_id   INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE locations (
    location_id   INT AUTO_INCREMENT PRIMARY KEY,
    location_name VARCHAR(100) NOT NULL,
    zone          VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE items (
    item_id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id            INT NOT NULL,
    category_id        INT NOT NULL,
    location_id        INT NOT NULL,
    report_type        ENUM('lost','found') NOT NULL,
    item_name          VARCHAR(100) NOT NULL,
    description        TEXT NOT NULL,
    identifying_marks  TEXT NULL,
    date_time          DATETIME NOT NULL,
    photo_path         VARCHAR(255) NULL,
    status             ENUM('open','claim_pending','claimed','returned','unclaimed') NOT NULL DEFAULT 'open',
    storage_status     VARCHAR(100) NULL,
    contact_preference VARCHAR(100) NULL,
    created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_items_user     FOREIGN KEY (user_id)     REFERENCES users(user_id)           ON DELETE CASCADE,
    CONSTRAINT fk_items_category FOREIGN KEY (category_id) REFERENCES categories(category_id),
    CONSTRAINT fk_items_location FOREIGN KEY (location_id) REFERENCES locations(location_id)
) ENGINE=InnoDB;

CREATE TABLE claims (
    claim_id          INT AUTO_INCREMENT PRIMARY KEY,
    item_id           INT NOT NULL,
    claimant_id       INT NOT NULL,
    reviewed_by       INT NULL,
    proof_description TEXT NOT NULL,
    claim_status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    admin_remarks     TEXT NULL,
    submitted_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at       DATETIME NULL,
    CONSTRAINT fk_claims_item     FOREIGN KEY (item_id)     REFERENCES items(item_id) ON DELETE CASCADE,
    CONSTRAINT fk_claims_claimant FOREIGN KEY (claimant_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_claims_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    claim_id        INT NULL,
    message         VARCHAR(255) NOT NULL,
    is_read         TINYINT(1) NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_user  FOREIGN KEY (user_id)  REFERENCES users(user_id)   ON DELETE CASCADE,
    CONSTRAINT fk_notif_claim FOREIGN KEY (claim_id) REFERENCES claims(claim_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
    log_id     INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NULL,
    action     VARCHAR(100) NOT NULL,
    details    TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------- SAMPLE DATA ------------------------------
INSERT INTO users (user_id, full_name, email, password_hash, role, created_at) VALUES
(1, 'Alex Administrator', 'admin@example.com',   '$2b$10$9bH.xsNjxAcdEFKfqovPD.hGY1EzJTFgu9kFkurkUtlUl4S179cW.', 'admin', '2026-09-01 08:00:00'),
(2, 'Maria Santos',       'maria@example.com',   '$2b$10$AQMyVAEISTDADjp6pUOam.dm0ToxgHGpL2u5eo7tIxvfCbGZkH7nC', 'user',  '2026-09-05 09:30:00'),
(3, 'John Reyes',         'john@example.com',    '$2b$10$AQMyVAEISTDADjp6pUOam.dm0ToxgHGpL2u5eo7tIxvfCbGZkH7nC', 'user',  '2026-09-06 10:15:00'),
(4, 'Liza Cruz',          'liza@example.com',    '$2b$10$AQMyVAEISTDADjp6pUOam.dm0ToxgHGpL2u5eo7tIxvfCbGZkH7nC', 'user',  '2026-09-10 13:45:00');

INSERT INTO categories (category_id, category_name) VALUES
(1, 'Electronics'), (2, 'Bags'), (3, 'IDs & Cards'), (4, 'Clothing'), (5, 'Keys'), (6, 'Accessories');

INSERT INTO locations (location_id, location_name, zone) VALUES
(1, 'Library',          'Academic'),
(2, 'Canteen',          'Commons'),
(3, 'Gymnasium',        'Sports'),
(4, 'Main Gate',        'Entrance'),
(5, 'Science Building', 'Academic');

INSERT INTO items (item_id, user_id, category_id, location_id, report_type, item_name, description, identifying_marks, date_time, photo_path, status, storage_status, contact_preference, created_at) VALUES
(1, 2, 2, 1, 'found', 'Black Backpack', 'Black backpack with a laptop compartment, found under a table on the second floor.', 'Red keychain shaped like a fox; a notebook labeled "Physics 101" inside.', '2026-11-03 14:20:00', NULL, 'claimed', 'At security office', NULL, '2026-11-03 15:00:00'),
(2, 2, 1, 2, 'found', 'Smartphone (blue case)', 'Smartphone with a blue silicone case, left on a canteen table near the window.', 'Cracked screen protector on the top-left corner; lock screen shows a dog photo.', '2026-11-18 12:40:00', NULL, 'claim_pending', 'Turned over to admin', NULL, '2026-11-18 13:10:00'),
(3, 4, 3, 5, 'found', 'Student ID Card', 'Student ID card found near the Science Building entrance.', 'ID number begins with 2024; photo of a student with glasses.', '2026-11-22 09:05:00', NULL, 'open', 'With finder', NULL, '2026-11-22 09:30:00'),
(4, 3, 6, 3, 'lost', 'Blue Water Bottle', 'Insulated 750ml blue water bottle, lost after basketball practice.', 'Dent on the bottom and a sticker of a mountain on the side.', '2026-11-20 18:30:00', NULL, 'open', NULL, 'Message me through the app', '2026-11-20 19:00:00'),
(5, 4, 5, 4, 'lost', 'Motorcycle Keys', 'Set of motorcycle keys with a leather tag, lost near the Main Gate.', 'Leather tag with initials "L.C." and a small bottle opener.', '2026-11-25 07:50:00', NULL, 'open', NULL, 'Email preferred', '2026-11-25 08:20:00'),
(6, 3, 1, 5, 'found', 'Scientific Calculator', 'Casio scientific calculator found in Lab Room 204.', 'Name "R. Dela Cruz" written in marker on the back cover.', '2026-10-28 15:10:00', NULL, 'returned', 'At security office', NULL, '2026-10-28 15:40:00'),
(7, 2, 1, 1, 'lost', 'Laptop Charger', '65W laptop charger with a white cable, lost in the Library study area.', 'Black tape wrapped around the cable near the plug.', '2026-11-27 16:00:00', NULL, 'open', NULL, 'Call or text 0917-555-0101', '2026-11-27 16:30:00'),
(8, 4, 4, 3, 'found', 'Gray Hoodie', 'Gray pullover hoodie, size M, found on the bleachers.', 'Small ink stain on the left sleeve; tag says "Northwind".', '2026-09-30 17:25:00', NULL, 'unclaimed', 'Turned over to admin', NULL, '2026-09-30 18:00:00'),
(9, 3, 3, 2, 'found', 'Brown Leather Wallet', 'Brown leather wallet found near the cashier counter.', 'Contains a movie ticket stub and a photo of a cat tucked behind the cards.', '2026-12-01 11:30:00', NULL, 'open', 'At security office', NULL, '2026-12-01 12:00:00'),
(10, 2, 6, 4, 'lost', 'Prescription Glasses', 'Black-framed prescription glasses in a gray hard case.', 'Case has a small tear on the zipper; left lens has a tiny scratch.', '2026-12-02 08:10:00', NULL, 'open', NULL, 'Message me through the app', '2026-12-02 08:45:00');

INSERT INTO claims (claim_id, item_id, claimant_id, reviewed_by, proof_description, claim_status, admin_remarks, submitted_at, resolved_at) VALUES
(1, 1, 3, 1,    'This is my bag. It has a red fox keychain and my Physics 101 notebook with my name on the first page.', 'approved', 'Details match exactly. Please pick up at the security office.', '2026-11-04 09:00:00', '2026-11-04 13:30:00'),
(2, 2, 3, NULL, 'My phone has a dog wallpaper and a crack on the top-left of the screen protector. I can unlock it to prove it.', 'pending', NULL, '2026-11-19 08:15:00', NULL),
(3, 6, 4, 1,    'The calculator is mine. My name is written on the back and it has a small scratch near the solar panel.', 'approved', 'Verified with student records. Returned.', '2026-10-29 10:00:00', '2026-10-30 10:00:00'),
(4, 8, 2, 1,    'I think this is my hoodie, I lost a gray one at the gym last month.', 'rejected', 'Proof was too general; could not confirm the stain or the brand tag.', '2026-10-02 14:00:00', '2026-10-03 09:00:00'),
(5, 9, 4, 1,    'It is a brown wallet, I lost it in the canteen.', 'rejected', 'Please describe the contents or unique marks of the wallet.', '2026-12-01 15:00:00', '2026-12-02 10:00:00');

INSERT INTO notifications (notification_id, user_id, claim_id, message, is_read, created_at) VALUES
(1, 1, 2,    'New claim awaiting review for "Smartphone (blue case)".', 0, '2026-11-19 08:15:00'),
(2, 2, 2,    'Someone submitted a claim on your found item "Smartphone (blue case)".', 0, '2026-11-19 08:15:00'),
(3, 3, 1,    'Your claim for "Black Backpack" was approved. Remarks: Details match exactly. Please pick up at the security office.', 1, '2026-11-04 13:30:00'),
(4, 4, 3,    'Your claim for "Scientific Calculator" was approved. Remarks: Verified with student records. Returned.', 1, '2026-10-30 10:00:00'),
(5, 2, 4,    'Your claim for "Gray Hoodie" was rejected. Remarks: Proof was too general; could not confirm the stain or the brand tag.', 1, '2026-10-03 09:00:00'),
(6, 4, 5,    'Your claim for "Brown Leather Wallet" was rejected. Remarks: Please describe the contents or unique marks of the wallet.', 0, '2026-12-02 10:00:00');

INSERT INTO audit_logs (log_id, user_id, action, details, created_at) VALUES
(1, 1, 'login',          'Admin logged in.', '2026-11-04 13:00:00'),
(2, 1, 'claim_approved', 'Claim #1 approved for item #1 (Black Backpack).', '2026-11-04 13:30:00'),
(3, 1, 'claim_approved', 'Claim #3 approved for item #6 (Scientific Calculator).', '2026-10-30 10:00:00'),
(4, 1, 'claim_rejected', 'Claim #4 rejected for item #8 (Gray Hoodie).', '2026-10-03 09:00:00'),
(5, 1, 'claim_rejected', 'Claim #5 rejected for item #9 (Brown Leather Wallet).', '2026-12-02 10:00:00'),
(6, 2, 'report_found',   'Reported found item #2 (Smartphone (blue case)).', '2026-11-18 13:10:00');
