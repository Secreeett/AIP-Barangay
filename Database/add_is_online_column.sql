-- Add is_online column to Users table if it doesn't exist
-- This column tracks whether a user is currently logged in

-- Check and add is_online column
ALTER TABLE `Users` 
ADD COLUMN `is_online` TINYINT(1) DEFAULT 0 AFTER `last_login`;

-- Update all existing users to offline status (default)
UPDATE `Users` SET `is_online` = 0 WHERE `is_online` IS NULL;

