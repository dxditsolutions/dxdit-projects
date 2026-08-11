-- ============================================================
-- Aplicatie de Ticketing IT - Schema baza de date
-- Import acest fisier in phpMyAdmin (tab "Import" sau ruleaza in "SQL")
-- ============================================================

CREATE DATABASE IF NOT EXISTS `it_ticketing` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `it_ticketing`;

-- ------------------------------------------------------------
-- Tabela utilizatori
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('user','tehnician','admin') NOT NULL DEFAULT 'user',
  `department` VARCHAR(100) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela categorii tichete
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela tichete
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tickets` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED DEFAULT NULL,
  `assigned_to` INT UNSIGNED DEFAULT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `description` TEXT NOT NULL,
  `priority` ENUM('scazuta','medie','ridicata','urgenta') NOT NULL DEFAULT 'medie',
  `status` ENUM('deschis','in_lucru','rezolvat','inchis') NOT NULL DEFAULT 'deschis',
  `attachment` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela comentarii / istoric discutii pe tichet
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ticket_comments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `ticket_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `comment` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Categorii implicite
-- ------------------------------------------------------------
INSERT INTO `categories` (`name`) VALUES
('Hardware'),
('Software'),
('Retea / Internet'),
('Cont utilizator / Parole'),
('Imprimante'),
('Altele');

-- ------------------------------------------------------------
-- Cont administrator implicit
-- Email: admin@firma.ro | Parola: admin123
-- IMPORTANT: schimba parola imediat dupa prima autentificare!
-- ------------------------------------------------------------
INSERT INTO `users` (`name`, `email`, `password`, `role`) VALUES
('Administrator', 'admin@firma.ro', '$2y$12$R/O.d.78h/DMCudndc.enuvO9UArFL4WsA5nms.ilahhwWWH09H.y', 'admin');
