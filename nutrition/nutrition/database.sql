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
-- MODULE NUTRITION
-- Ces instructions ne suppriment aucune donnée.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS nutritional_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    objective ENUM('weight_loss', 'muscle_gain', 'maintenance', 'heart_health', 'diabetes_control', 'general_wellbeing') NOT NULL DEFAULT 'maintenance',
    diet ENUM('omnivore', 'vegetarian', 'vegan', 'gluten_free', 'lactose_free', 'halal', 'keto', 'mediterranean') NOT NULL DEFAULT 'omnivore',
    calories_per_day INT NOT NULL DEFAULT 2000,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS meal_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    eaten_at DATETIME NOT NULL,
    meal_type ENUM('breakfast', 'lunch', 'dinner', 'snack') NOT NULL,
    food_type ENUM('fruits', 'vegetables', 'cereals', 'legumes', 'meat', 'fish', 'eggs', 'dairy', 'sweets', 'fast_food', 'drinks', 'other') NOT NULL DEFAULT 'other',
    food_name VARCHAR(120) NOT NULL,
    total_calories INT NOT NULL,
    notes VARCHAR(500) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verres d'eau (250 ml) bus par jour.
CREATE TABLE IF NOT EXISTS water_logs (
    user_id INT NOT NULL,
    log_date DATE NOT NULL,
    glasses TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (user_id, log_date),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tentatives de connexion échouées (connexion propre au module, quand il est utilisé seul).
CREATE TABLE IF NOT EXISTS nutrition_login_locks (
    user_id INT PRIMARY KEY,
    failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until DATETIME NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Données de démonstration : 4 = Sophie, 5 = Karim (dates calculées au moment de l'importation)
INSERT IGNORE INTO nutritional_profiles (id, user_id, objective, diet, calories_per_day) VALUES
(1, 5, 'weight_loss', 'omnivore', 1900),
(2, 4, 'heart_health', 'vegetarian', 2100);

INSERT IGNORE INTO meal_logs (id, user_id, eaten_at, meal_type, food_type, food_name, total_calories, notes) VALUES
(1, 5, LEAST(NOW(), TIMESTAMP(CURDATE() - INTERVAL 0 DAY, '08:00')), 'breakfast', 'cereals', 'Flocons d''avoine et banane', 380, 'Avec lait demi-écrémé'),
(2, 5, LEAST(NOW(), TIMESTAMP(CURDATE() - INTERVAL 0 DAY, '13:00')), 'lunch', 'meat', 'Poulet grillé, riz et légumes', 720, NULL),
(3, 5, LEAST(NOW(), TIMESTAMP(CURDATE() - INTERVAL 0 DAY, '16:30')), 'snack', 'fruits', 'Pomme et amandes', 210, NULL),
(4, 5, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '08:15'), 'breakfast', 'eggs', 'Omelette 2 oeufs, pain complet', 430, NULL),
(5, 5, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '13:10'), 'lunch', 'fast_food', 'Burger et frites', 980, 'Repas pris à l''extérieur'),
(6, 5, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '20:00'), 'dinner', 'fish', 'Saumon vapeur, brocolis', 560, NULL),
(7, 5, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '08:00'), 'breakfast', 'dairy', 'Yaourt nature et miel', 250, NULL),
(8, 5, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '13:00'), 'lunch', 'legumes', 'Lentilles et salade', 610, NULL),
(9, 5, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '20:15'), 'dinner', 'meat', 'Escalope de dinde, courgettes', 540, NULL),
(10, 5, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '12:45'), 'lunch', 'cereals', 'Pâtes à la tomate', 780, NULL),
(11, 5, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '19:30'), 'dinner', 'sweets', 'Crêpes au chocolat', 690, 'Soirée entre amis'),
(12, 4, LEAST(NOW(), TIMESTAMP(CURDATE() - INTERVAL 0 DAY, '07:45')), 'breakfast', 'dairy', 'Fromage blanc, fruits rouges', 290, NULL),
(13, 4, LEAST(NOW(), TIMESTAMP(CURDATE() - INTERVAL 0 DAY, '12:30')), 'lunch', 'vegetables', 'Salade méditerranéenne et pois chiches', 520, NULL),
(14, 4, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:30'), 'lunch', 'legumes', 'Houmous, pain complet, crudités', 560, NULL),
(15, 4, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '19:45'), 'dinner', 'vegetables', 'Soupe de légumes et fromage', 470, NULL),
(16, 5, TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '12:30'), 'lunch', 'fish', 'Couscous au poisson', 760, NULL),
(17, 5, TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '20:00'), 'dinner', 'vegetables', 'Salade mechouia et pain', 480, NULL),
(18, 5, TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '13:00'), 'lunch', 'meat', 'Kafteji et escalope', 870, NULL),
(19, 5, TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '20:10'), 'dinner', 'eggs', 'Chakchouka', 520, NULL),
(20, 5, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '08:00'), 'breakfast', 'cereals', 'Pain complet et fromage', 340, NULL),
(21, 5, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '13:15'), 'lunch', 'legumes', 'Lablabi', 690, NULL),
(22, 4, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '08:00'), 'breakfast', 'cereals', 'Bsissa au lait', 330, NULL),
(23, 4, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '08:00'), 'breakfast', 'fruits', 'Salade de fruits et yaourt', 280, NULL),
(24, 4, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '13:00'), 'lunch', 'cereals', 'Pâtes aux légumes', 640, NULL),
(25, 4, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '20:00'), 'dinner', 'legumes', 'Soupe de lentilles', 430, NULL),
(26, 4, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '12:45'), 'lunch', 'vegetables', 'Gratin de légumes', 590, NULL),
(27, 4, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '20:00'), 'dinner', 'eggs', 'Omelette aux herbes', 410, NULL),
(28, 4, TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '13:00'), 'lunch', 'cereals', 'Couscous aux légumes', 720, NULL),
(29, 4, TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '12:30'), 'lunch', 'legumes', 'Salade de pois chiches', 540, NULL),
(30, 4, TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '19:30'), 'dinner', 'dairy', 'Tarte au fromage', 610, NULL),
(31, 4, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '13:00'), 'lunch', 'vegetables', 'Ojja aux légumes', 500, NULL);

INSERT IGNORE INTO water_logs (user_id, log_date, glasses) VALUES
(4, CURDATE() - INTERVAL 0 DAY, 3),
(4, CURDATE() - INTERVAL 1 DAY, 7),
(4, CURDATE() - INTERVAL 2 DAY, 8),
(4, CURDATE() - INTERVAL 3 DAY, 6),
(4, CURDATE() - INTERVAL 4 DAY, 7),
(4, CURDATE() - INTERVAL 5 DAY, 5),
(4, CURDATE() - INTERVAL 6 DAY, 8),
(5, CURDATE() - INTERVAL 0 DAY, 2),
(5, CURDATE() - INTERVAL 1 DAY, 5),
(5, CURDATE() - INTERVAL 2 DAY, 4),
(5, CURDATE() - INTERVAL 3 DAY, 6),
(5, CURDATE() - INTERVAL 4 DAY, 5),
(5, CURDATE() - INTERVAL 5 DAY, 7),
(5, CURDATE() - INTERVAL 6 DAY, 4);
