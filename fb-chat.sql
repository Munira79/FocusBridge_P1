-- FocusBridge Chat Feature Schema
-- New table for scoped messaging between students and CRs

USE `fb-part2new`;

CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sender_id` INT UNSIGNED NOT NULL,
  `sender_name` VARCHAR(190) NOT NULL,
  `sender_role` ENUM('student','cr') NOT NULL,
  `department` VARCHAR(20) NOT NULL,
  `batch` VARCHAR(20) NOT NULL,
  `section` VARCHAR(20) NOT NULL,
  `message_text` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_messages_scope` (`department`,`batch`,`section`,`created_at`),
  KEY `idx_messages_sender` (`sender_id`,`created_at`),
  CONSTRAINT `fk_messages_sender`
    FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



