-- =====================================================
-- Structure complète de la base de données
-- BarberReservation System
-- Base de données: barberss
-- =====================================================

-- Créer la base de données si elle n'existe pas
CREATE DATABASE IF NOT EXISTS `barberss` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `barberss`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- =====================================================
-- Table: user
-- Description: Utilisateurs du système (clients et barbers)
-- =====================================================
DROP TABLE IF EXISTS `user`;
CREATE TABLE `user` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email` varchar(180) NOT NULL,
  `roles` json NOT NULL,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `last_name` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `coins` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_IDENTIFIER_EMAIL` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: barber
-- Description: Profils des barbiers
-- =====================================================
DROP TABLE IF EXISTS `barber`;
CREATE TABLE `barber` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `IDX_7C48A9A4A76ED395` (`user_id`),
  CONSTRAINT `FK_7C48A9A4A76ED395` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: reservation
-- Description: Réservations des clients chez les barbiers
-- =====================================================
DROP TABLE IF EXISTS `reservation`;
CREATE TABLE `reservation` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `barber_id` int NOT NULL,
  `requested_time` datetime NOT NULL,
  `service` varchar(255) NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'pending',
  PRIMARY KEY (`id`),
  KEY `IDX_42C84955A76ED395` (`user_id`),
  KEY `IDX_42C84955BFF2FEF2` (`barber_id`),
  CONSTRAINT `FK_42C84955A76ED395` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`),
  CONSTRAINT `FK_42C84955BFF2FEF2` FOREIGN KEY (`barber_id`) REFERENCES `barber` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: doctrine_migration_versions
-- Description: Suivi des migrations Doctrine
-- =====================================================
DROP TABLE IF EXISTS `doctrine_migration_versions`;
CREATE TABLE `doctrine_migration_versions` (
  `version` varchar(191) NOT NULL,
  `executed_at` datetime DEFAULT NULL,
  `execution_time` int DEFAULT NULL,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- Données d'exemple (optionnel)
-- =====================================================

-- Exemple d'utilisateur client
-- INSERT INTO `user` (`email`, `roles`, `password`, `first_name`, `last_name`, `coins`, `created_at`) 
-- VALUES ('client@example.com', '["ROLE_USER"]', '$2y$13$...', 'Jean', 'Dupont', 0, NOW());

-- Exemple d'utilisateur barber
-- INSERT INTO `user` (`email`, `roles`, `password`, `first_name`, `last_name`, `coins`, `created_at`) 
-- VALUES ('barber@example.com', '["ROLE_BARBER"]', '$2y$13$...', 'Pierre', 'Martin', 0, NOW());

-- =====================================================
-- Notes importantes:
-- =====================================================
-- 1. Le champ 'status' dans reservation peut avoir les valeurs:
--    - 'pending' (en attente)
--    - 'accepted' (acceptée)
--    - 'rejected' (refusée)
--    - 'completed' (terminée)
--
-- 2. Le champ 'photo' dans barber stocke le nom du fichier
--    Les fichiers sont stockés dans /public/uploads/barbers/
--
-- 3. Le champ 'roles' dans user est de type JSON
--    Exemples: ["ROLE_USER"], ["ROLE_BARBER"]
--
-- 4. Le champ 'coins' représente la monnaie virtuelle du système
-- =====================================================

