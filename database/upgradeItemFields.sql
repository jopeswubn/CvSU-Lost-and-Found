ALTER TABLE `items`
  ADD COLUMN IF NOT EXISTS `item_color` varchar(50) DEFAULT NULL AFTER `item_name`,
  ADD COLUMN IF NOT EXISTS `claim_verification` enum('admin','finder') NOT NULL DEFAULT 'admin' AFTER `contact_preference`;

ALTER TABLE `claims`
  ADD COLUMN IF NOT EXISTS `proof_photo` varchar(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `proof_photo_description` varchar(255) DEFAULT NULL;

ALTER TABLE `locations`
  DROP COLUMN `zone`;
