ALTER TABLE `items`
  ADD COLUMN IF NOT EXISTS `item_color` varchar(50) DEFAULT NULL AFTER `item_name`,
  ADD COLUMN IF NOT EXISTS `claim_verification` enum('admin','finder') NOT NULL DEFAULT 'admin' AFTER `contact_preference`;
