-- Fichier à importer dans phpMyAdmin (onglet Importer). Peut être réimporté sans perte de données.
-- ---------------------------------------------------------------------
-- SOCLE COMMUN (identique dans tous les modules)
-- Base : hippocrates_app
-- Ce bloc ne supprime rien et peut être importé plusieurs fois, dans
-- n'importe quel ordre. Mot de passe de tous les comptes de
-- démonstration : Hippocrates2026!
-- ---------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS hippocrates_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hippocrates_app;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    email      VARCHAR(150) NOT NULL UNIQUE,
    full_name  VARCHAR(150) NULL,
    phone      VARCHAR(20)  NULL,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('user', 'professionnel', 'admin') NOT NULL DEFAULT 'user',
    status     ENUM('active', 'blocked') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_users_role (role),
    KEY idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS health_profiles (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    userid     INT NOT NULL UNIQUE,
    birthdate  DATE NULL,
    genre      ENUM('female', 'male') NULL,
    bloodtype  ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NULL,
    height_cm  SMALLINT NULL,
    weight_kg  DECIMAL(5,2) NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_hp_user FOREIGN KEY (userid) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO users (id, username, email, full_name, phone, password, role) VALUES
(1, 'admin',     'admin@hippocrates.com', 'Administrateur Hippocrates', '+21671000001', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'admin'),
(2, 'dr_bensalah', 'pro@hippocrates.com',  'Dr. Amira Ben Salah',        '+21620000002', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'professionnel'),
(3, 'dr_trabelsi', 'pro2@hippocrates.com', 'Dr. Mohamed Trabelsi',       '+21620000003', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'professionnel'),
(4, 'sophie_m',  'user@hippocrates.com',  'Sophie Mansour',             '+21620000004', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'user'),
(5, 'karim_b',   'user2@hippocrates.com', 'Karim Bouzid',               '+21620000005', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'user'),
(6, 'ines_t',    'user3@hippocrates.com', 'Ines Trabelsi',              '+21620000006', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'user');

INSERT IGNORE INTO health_profiles (id, userid, birthdate, genre, bloodtype, height_cm, weight_kg) VALUES
(1, 4, '1998-05-14', 'female', 'A+', 168, 62.50),
(2, 5, '1991-09-22', 'male',   'O+', 181, 88.00),
(3, 6, '2002-03-08', 'female', 'B+', 165, 55.00);

-- ---------------------------------------------------------------------
-- MODULE RENDEZ-VOUS : médecins, cabinets, rendez-vous (rv), rappels (rappel)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `doctors` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `specialty` varchar(100) NOT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_doctor_user` (`user_id`),
  CONSTRAINT `fk_doctor_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `doctor_locations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `doctor_id` int NOT NULL,
  `clinic_name` varchar(150) NOT NULL,
  `address` varchar(255) NOT NULL,
  `city` varchar(100) NOT NULL DEFAULT 'Tunis',
  `postal_code` varchar(20) NOT NULL DEFAULT '',
  `neighborhood` varchar(100) NOT NULL DEFAULT '',
  `x` decimal(6,2) DEFAULT NULL,
  `y` decimal(6,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `governorate` varchar(50) DEFAULT NULL,
  `delegation` varchar(100) DEFAULT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `latitude` decimal(9,6) DEFAULT NULL,
  `longitude` decimal(9,6) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_doctor_location` (`doctor_id`),
  KEY `idx_location_governorate` (`governorate`),
  CONSTRAINT `fk_location_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rv` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `doctor_id` int DEFAULT NULL,
  `filtre` varchar(100) NOT NULL,
  `plats` varchar(255) DEFAULT NULL,
  `raison` varchar(255) NOT NULL,
  `notes` text DEFAULT NULL,
  `date_heure_debut` datetime NOT NULL,
  `lieu` varchar(255) NOT NULL,
  `status` enum('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rv_user_start` (`user_id`, `date_heure_debut`),
  UNIQUE KEY `uq_rv_id_user` (`id`, `user_id`),
  KEY `idx_rv_start` (`date_heure_debut`),
  KEY `idx_rv_status` (`status`),
  KEY `idx_rv_doctor` (`doctor_id`, `date_heure_debut`),
  CONSTRAINT `fk_rv_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_rv_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_rv_filtre` CHECK (char_length(`filtre`) BETWEEN 1 AND 100),
  CONSTRAINT `chk_rv_raison` CHECK (char_length(`raison`) BETWEEN 3 AND 255),
  CONSTRAINT `chk_rv_lieu` CHECK (char_length(`lieu`) BETWEEN 2 AND 255)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- La clé composite (rv_id, user_id) garantit qu'un rappel appartient au même patient que son rendez-vous.
CREATE TABLE IF NOT EXISTS `rappel` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `rv_id` int NOT NULL,
  `filtre` varchar(100) NOT NULL,
  `title` varchar(150) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `date_heure_rappel` datetime NOT NULL,
  `frequence` enum('Ponctuel','Quotidien','Hebdomadaire') NOT NULL DEFAULT 'Ponctuel',
  `statut` enum('Active','Désactivée') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_reminder_user` (`user_id`),
  KEY `idx_reminder_at` (`date_heure_rappel`),
  KEY `idx_rappel_rv_user` (`rv_id`, `user_id`),
  CONSTRAINT `fk_reminder_rv_user` FOREIGN KEY (`rv_id`, `user_id`) REFERENCES `rv` (`id`, `user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reminder_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_reminder_filtre` CHECK (char_length(`filtre`) BETWEEN 1 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Données de démonstration. Les dates sont calculées à partir du jour de l'import.
INSERT IGNORE INTO `doctors` (`id`, `user_id`, `name`, `specialty`, `phone`) VALUES
(1, 2, 'Dr. Amira Ben Salah', 'Cardiologie', '+216 71 100 200'),
(2, 3, 'Dr. Mohamed Trabelsi', 'Médecine générale', '+216 71 100 201'),
(3, NULL, 'Dr. Sana Gharbi', 'Pédiatrie', '+216 71 100 202'),
(4, NULL, 'Dr. Youssef Kacem', 'Dermatologie', '+216 71 100 203'),
(5, NULL, 'Dr. Ines Mejri', 'Gynécologie', '+216 71 100 204');

INSERT IGNORE INTO `doctor_locations` (`id`, `doctor_id`, `clinic_name`, `address`, `city`, `postal_code`, `governorate`, `latitude`, `longitude`) VALUES
(1, 1, 'Cabinet Ben Salah', 'Avenue Habib Bourguiba', 'Tunis', '1000', 'Tunis', 36.800200, 10.185800),
(2, 2, 'Cabinet Trabelsi', 'Avenue de l''Indépendance', 'Ariana', '2080', 'Ariana', 36.862500, 10.195600),
(3, 3, 'Cabinet Gharbi', 'Avenue Habib Bourguiba', 'Sousse', '4000', 'Sousse', 35.828800, 10.640500),
(4, 4, 'Cabinet Kacem', 'Avenue Hédi Chaker', 'Sfax', '3000', 'Sfax', 34.734000, 10.763000);

INSERT IGNORE INTO `rv` (`id`, `user_id`, `doctor_id`, `filtre`, `raison`, `date_heure_debut`, `lieu`, `status`) VALUES
(1, 4, 1, 'Suivi', 'Contrôle de la tension', TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '10:00:00'), 'Cabinet Ben Salah, Avenue Habib Bourguiba, Tunis', 'confirmed'),
(2, 4, 2, 'Consultation', 'Bilan annuel', TIMESTAMP(CURDATE() - INTERVAL 20 DAY, '09:00:00'), 'Cabinet Trabelsi, Avenue de l''Indépendance, Ariana', 'completed'),
(3, 5, 1, 'Consultation', 'Douleurs à l''effort', TIMESTAMP(CURDATE() + INTERVAL 5 DAY, '11:30:00'), 'Cabinet Ben Salah, Avenue Habib Bourguiba, Tunis', 'pending'),
(4, 6, 2, 'Consultation', 'Fatigue persistante', TIMESTAMP(CURDATE() + INTERVAL 6 DAY, '14:00:00'), 'Cabinet Trabelsi, Avenue de l''Indépendance, Ariana', 'pending');

INSERT IGNORE INTO `rappel` (`id`, `user_id`, `rv_id`, `filtre`, `title`, `description`, `date_heure_rappel`, `frequence`) VALUES
(1, 4, 1, 'Rendez-vous', 'Préparer le carnet de tension', 'Apporter les mesures de la semaine.', TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '18:00:00'), 'Ponctuel');
