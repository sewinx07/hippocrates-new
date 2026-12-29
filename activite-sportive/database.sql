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
-- MODULE ACTIVITÉ SPORTIVE : sports, événements, inscriptions, séances
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sports (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    name               VARCHAR(120) NOT NULL UNIQUE,
    description        TEXT NOT NULL,
    category           ENUM('indoor', 'outdoor') NOT NULL DEFAULT 'outdoor',
    difficulty_level   ENUM('beginner', 'intermediate', 'advanced') NOT NULL DEFAULT 'beginner',
    required_equipment VARCHAR(255) NULL,
    image              VARCHAR(500) NULL,
    met                DECIMAL(4,1) NOT NULL DEFAULT 5.0, -- coût énergétique moyen, pour estimer les calories
    created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_sports_category (category),
    KEY idx_sports_difficulty (difficulty_level),
    KEY idx_sports_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sports_events (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    sport_id         INT NOT NULL,
    title            VARCHAR(150) NOT NULL,
    description      TEXT NOT NULL,
    location         VARCHAR(180) NOT NULL,
    event_date       DATETIME NOT NULL,
    max_participants INT NOT NULL,
    event_status     ENUM('open', 'closed', 'cancelled') NOT NULL DEFAULT 'open',
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_events_sport (sport_id),
    KEY idx_events_date (event_date),
    KEY idx_events_status (event_status),
    CONSTRAINT fk_events_sport FOREIGN KEY (sport_id) REFERENCES sports(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS event_registrations (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    event_id      INT NOT NULL,
    user_id       INT NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_event_user (event_id, user_id),
    KEY idx_reg_event (event_id),
    KEY idx_reg_user (user_id),
    CONSTRAINT fk_reg_event FOREIGN KEY (event_id) REFERENCES sports_events(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reg_user  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sports_activities (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT NOT NULL,
    sport_id         INT NOT NULL,
    activity_date    DATE NOT NULL,
    duration_minutes INT NOT NULL,
    distance_km      DECIMAL(6,2) NULL,
    intensity        ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
    personal_notes   TEXT NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_act_user_date (user_id, activity_date),
    KEY idx_act_sport (sport_id),
    CONSTRAINT fk_act_user  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_act_sport FOREIGN KEY (sport_id) REFERENCES sports(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Données de démonstration. Les dates sont calculées à partir du jour de l'import.
INSERT IGNORE INTO sports (id, name, description, category, difficulty_level, required_equipment, image, met) VALUES
(1, 'Football', 'Sport collectif dynamique qui améliore l''endurance, la coordination et l''esprit d''équipe.', 'outdoor', 'intermediate', 'Ballon, chaussures à crampons, protège-tibias', 'assets/images/football.jpg', 7.0),
(2, 'Basketball', 'Sport collectif intense, idéal pour travailler l''explosivité, l''agilité et le cardio.', 'indoor', 'intermediate', 'Ballon de basket, chaussures de sport', 'assets/images/basketball.jpg', 6.5),
(3, 'Natation', 'Activité complète à faible impact, excellente pour le souffle et le renforcement musculaire.', 'indoor', 'beginner', 'Maillot de bain, lunettes, bonnet', 'assets/images/natation.jpg', 6.0),
(4, 'Course à pied', 'Activité accessible pour développer l''endurance et la santé cardiovasculaire.', 'outdoor', 'beginner', 'Chaussures de course, tenue confortable', 'assets/images/course-a-pied.jpg', 8.0),
(5, 'Cyclisme', 'Sorties à vélo pour renforcer les jambes et travailler l''endurance en plein air.', 'outdoor', 'intermediate', 'Vélo, casque, gourde', 'assets/images/cyclisme.jpg', 7.0),
(6, 'Tennis', 'Sport de raquette qui combine vitesse, réflexes et stratégie.', 'outdoor', 'advanced', 'Raquette, balles, chaussures de tennis', 'assets/images/tennis.jpg', 7.0),
(7, 'Yoga', 'Pratique douce pour améliorer la souplesse, la respiration et la gestion du stress.', 'indoor', 'beginner', 'Tapis de yoga, tenue confortable', 'assets/images/yoga.jpg', 2.5),
(8, 'Musculation', 'Renforcement musculaire et remise en forme avec exercices encadrés.', 'indoor', 'beginner', 'Tenue de sport, serviette, bouteille d''eau', 'assets/images/musculation.jpg', 5.0);

INSERT IGNORE INTO sports_events (id, sport_id, title, description, location, event_date, max_participants, event_status) VALUES
(1, 4, 'Course matinale du parc', 'Séance de course en groupe pour bien commencer la journée. Rythme adapté aux débutants.', 'Parc du Belvédère, Tunis', TIMESTAMP(CURDATE() + INTERVAL 5 DAY, '07:30:00'), 20, 'open'),
(2, 7, 'Yoga douceur', 'Séance de yoga relaxante axée sur la respiration et les étirements.', 'Studio Hippocrates, salle B', TIMESTAMP(CURDATE() + INTERVAL 8 DAY, '18:00:00'), 15, 'open'),
(3, 1, 'Match amical de football', 'Match amical 7 contre 7 pour se dépenser dans la bonne humeur.', 'Terrain municipal, Ariana', TIMESTAMP(CURDATE() + INTERVAL 10 DAY, '16:00:00'), 14, 'open'),
(4, 3, 'Initiation à la natation', 'Atelier d''initiation aux techniques de base de la nage.', 'Piscine olympique, Radès', TIMESTAMP(CURDATE() + INTERVAL 14 DAY, '10:00:00'), 10, 'open'),
(5, 5, 'Sortie vélo', 'Balade cycliste de 25 km sur un parcours sécurisé.', 'Lac 2, Tunis', TIMESTAMP(CURDATE() + INTERVAL 21 DAY, '09:00:00'), 12, 'open');

INSERT IGNORE INTO event_registrations (id, event_id, user_id) VALUES (1, 1, 4), (2, 1, 5), (3, 2, 4), (4, 3, 6);

INSERT IGNORE INTO sports_activities (id, user_id, sport_id, activity_date, duration_minutes, distance_km, intensity, personal_notes) VALUES
(1, 4, 4, CURDATE() - INTERVAL 0 DAY, 35, 5.20, 'medium', 'Bonne séance, rythme stable.'),
(2, 4, 7, CURDATE() - INTERVAL 1 DAY, 45, NULL, 'low', 'Séance relaxante, bonne récupération.'),
(3, 4, 4, CURDATE() - INTERVAL 5 DAY, 40, 6.00, 'high', 'Fractionné, un peu difficile.'),
(4, 4, 8, CURDATE() - INTERVAL 9 DAY, 50, NULL, 'medium', NULL),
(5, 4, 4, CURDATE() - INTERVAL 12 DAY, 45, 6.40, 'medium', NULL),
(6, 4, 5, CURDATE() - INTERVAL 18 DAY, 90, 24.00, 'medium', 'Sortie en groupe.'),
(7, 4, 7, CURDATE() - INTERVAL 23 DAY, 60, NULL, 'low', NULL),
(8, 4, 4, CURDATE() - INTERVAL 30 DAY, 30, 4.10, 'medium', 'Reprise en douceur.'),
(9, 4, 3, CURDATE() - INTERVAL 37 DAY, 45, 1.20, 'medium', NULL),
(10, 5, 8, CURDATE() - INTERVAL 2 DAY, 60, NULL, 'medium', 'Séance haut du corps.'),
(11, 5, 5, CURDATE() - INTERVAL 4 DAY, 75, 22.50, 'medium', 'Sortie à vélo en groupe.'),
(12, 6, 3, CURDATE() - INTERVAL 3 DAY, 50, 1.50, 'medium', 'Travail sur la respiration.');
