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
-- MODULE SANTÉ MENTALE : JOURNAL D'HUMEUR
-- Une entrée = un utilisateur, une date/heure, un niveau 1..10 et 5 facteurs.
-- `entry_date` est une colonne générée : elle sert à imposer la règle
-- « au plus une entrée par utilisateur et par jour ».
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS mood_entries (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    user_id           INT NOT NULL,
    entry_datetime    DATETIME NOT NULL,
    entry_date        DATE GENERATED ALWAYS AS (DATE(entry_datetime)) STORED,
    mood_level        TINYINT NOT NULL,
    factor_sleep      TINYINT(1) NOT NULL DEFAULT 0,
    factor_work       TINYINT(1) NOT NULL DEFAULT 0,
    factor_relations  TINYINT(1) NOT NULL DEFAULT 0,
    factor_sport      TINYINT(1) NOT NULL DEFAULT 0,
    factor_motivation TINYINT(1) NOT NULL DEFAULT 0,
    note              TEXT NULL,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_mood_user_day (user_id, entry_date),
    KEY idx_mood_user_datetime (user_id, entry_datetime),
    CONSTRAINT fk_mood_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_mood_level CHECK (mood_level BETWEEN 1 AND 10),
    CONSTRAINT chk_factor_sleep CHECK (factor_sleep IN (0, 1)),
    CONSTRAINT chk_factor_work CHECK (factor_work IN (0, 1)),
    CONSTRAINT chk_factor_relations CHECK (factor_relations IN (0, 1)),
    CONSTRAINT chk_factor_sport CHECK (factor_sport IN (0, 1)),
    CONSTRAINT chk_factor_motivation CHECK (factor_motivation IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- EXERCICES D'ACTIVITÉ
-- `duration` est exprimée en minutes (entier strictement positif).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_exercises (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    title         VARCHAR(150) NOT NULL,
    activity_type ENUM('walking', 'running', 'swimming', 'cycling', 'yoga', 'strength', 'other')
                  NOT NULL DEFAULT 'other',
    duration      INT NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_exercise_user (user_id),
    KEY idx_exercise_type (activity_type),
    CONSTRAINT fk_exercise_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_exercise_duration CHECK (duration BETWEEN 1 AND 600)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- NOTIFICATIONS (journal d'activité)
-- Une ligne = une notification destinée à un utilisateur précis.
-- L'auteur, le propriétaire des données et tous les administrateurs
-- reçoivent chacun leur ligne.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS mh_notifications (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    user_id        INT NOT NULL,
    actor_id       INT NULL,
    actor_username VARCHAR(50) NOT NULL DEFAULT '',
    action_type    ENUM('create', 'update', 'delete') NOT NULL,
    entity_type    ENUM('mood', 'exercise') NOT NULL,
    entity_id      INT NULL,
    message        VARCHAR(255) NOT NULL,
    is_read        TINYINT(1) NOT NULL DEFAULT 0,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_mh_notif_recipient (user_id, is_read, id),
    KEY idx_mh_notif_created (created_at),
    CONSTRAINT fk_mh_notif_recipient FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_mh_notif_actor FOREIGN KEY (actor_id)
        REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_mh_notif_read CHECK (is_read IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DONNÉES DE DÉMONSTRATION
-- =====================================================================

-- INSERT IGNORE et identifiants fixes : réimporter le fichier ne crée pas de doublon.
INSERT IGNORE INTO mood_entries
    (id, user_id, entry_datetime, mood_level, factor_sleep, factor_work, factor_relations, factor_sport, factor_motivation, note)
VALUES
(1, 4, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '21:00:00'), 7, 0, 1, 1, 0, 1, 'Journée chargée au travail, mais discussion utile.'),
(2, 4, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '20:30:00'), 8, 1, 0, 0, 1, 1, 'Bonne journée après une marche.'),
(3, 4, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '21:15:00'), 6, 0, 1, 0, 0, 0, NULL),
(4, 4, TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '20:00:00'), 7, 1, 0, 1, 0, 0, NULL),
(5, 4, TIMESTAMP(CURDATE() - INTERVAL 8 DAY, '22:00:00'), 5, 0, 1, 0, 0, 0, 'Nuit trop courte.'),
(6, 4, TIMESTAMP(CURDATE() - INTERVAL 10 DAY, '20:45:00'), 6, 1, 1, 0, 0, 0, NULL),
(7, 4, TIMESTAMP(CURDATE() - INTERVAL 13 DAY, '21:30:00'), 4, 0, 1, 0, 0, 0, 'Fatigue et beaucoup de travail.'),
(8, 4, TIMESTAMP(CURDATE() - INTERVAL 17 DAY, '20:10:00'), 6, 0, 0, 1, 1, 0, NULL),
(9, 4, TIMESTAMP(CURDATE() - INTERVAL 22 DAY, '21:00:00'), 7, 1, 0, 0, 1, 1, 'Première séance de sport du mois.'),
(10, 5, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '19:15:00'), 7, 1, 1, 0, 0, 0, 'Sommeil correct, pression professionnelle.'),
(11, 5, TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '19:30:00'), 6, 0, 1, 0, 0, 0, NULL),
(12, 6, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '08:00:00'), 9, 0, 0, 0, 1, 1, 'Natation matinale très motivante.');

INSERT IGNORE INTO activity_exercises (id, user_id, title, activity_type, duration) VALUES
(1, 4, 'Marche au parc',      'walking',  45),
(2, 4, 'Yoga du soir',        'yoga',     30),
(3, 5, 'Course matinale',     'running',  30),
(4, 6, 'Natation détente',    'swimming', 60),
(5, 4, 'Renforcement doux',   'strength', 25);
