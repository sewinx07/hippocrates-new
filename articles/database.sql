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
-- MODULE ARTICLES
-- Ces instructions ne suppriment aucune donnée.
-- ---------------------------------------------------------------------
-- ---------- Entité 1 : Catégorie ----------
CREATE TABLE IF NOT EXISTS categories (
  id_category INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Entité 2 : Article ----------
CREATE TABLE IF NOT EXISTS articles (
  id_article   INT AUTO_INCREMENT PRIMARY KEY,
  id_category  INT NOT NULL,                              -- 1 catégorie -> 0..N articles
  author_id    INT NOT NULL,                              -- 1 utilisateur -> 0..N articles
  title        VARCHAR(200) NOT NULL,
  content      TEXT NOT NULL,
  image        VARCHAR(100) NULL,                         -- nom du fichier dans uploads/
  status       ENUM('draft', 'pending', 'published', 'rejected') NOT NULL DEFAULT 'draft',
  views        INT NOT NULL DEFAULT 0,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  published_at TIMESTAMP NULL DEFAULT NULL,
  KEY idx_articles_status (status),
  KEY idx_articles_category (id_category),
  CONSTRAINT fk_articles_category FOREIGN KEY (id_category) REFERENCES categories(id_category) ON DELETE RESTRICT,
  CONSTRAINT fk_articles_author   FOREIGN KEY (author_id)   REFERENCES users(id)               ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Favoris : utilisateur <-> article (N..N) ----------
CREATE TABLE IF NOT EXISTS favorites (
  id_user    INT NOT NULL,
  id_article INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_user, id_article),
  CONSTRAINT fk_fav_user    FOREIGN KEY (id_user)    REFERENCES users(id)               ON DELETE CASCADE,
  CONSTRAINT fk_fav_article FOREIGN KEY (id_article) REFERENCES articles(id_article)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Abonnements : utilisateur <-> catégorie (N..N), pour les SMS ----------
CREATE TABLE IF NOT EXISTS subscriptions (
  id_user     INT NOT NULL,
  id_category INT NOT NULL,
  PRIMARY KEY (id_user, id_category),
  CONSTRAINT fk_sub_user     FOREIGN KEY (id_user)     REFERENCES users(id)                ON DELETE CASCADE,
  CONSTRAINT fk_sub_category FOREIGN KEY (id_category) REFERENCES categories(id_category)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Journal des SMS ----------
CREATE TABLE IF NOT EXISTS sms_log (
  id_sms     INT AUTO_INCREMENT PRIMARY KEY,
  id_user    INT NULL,
  phone      VARCHAR(25)  NOT NULL,
  message    VARCHAR(255) NOT NULL,
  driver     VARCHAR(20)  NOT NULL,                       -- log | twilio
  status     ENUM('simulated', 'sent', 'failed') NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sms_user FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Commentaires (modérés avant publication) ----------
CREATE TABLE IF NOT EXISTS article_comments (
  id_comment INT AUTO_INCREMENT PRIMARY KEY,
  id_article INT NOT NULL,
  id_user    INT NOT NULL,
  content    VARCHAR(1000) NOT NULL,
  status     ENUM('pending', 'published', 'rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_comments_status (status),
  CONSTRAINT fk_comment_article FOREIGN KEY (id_article) REFERENCES articles(id_article) ON DELETE CASCADE,
  CONSTRAINT fk_comment_user    FOREIGN KEY (id_user)    REFERENCES users(id)            ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Données de démo ----------
INSERT IGNORE INTO categories (id_category, name, description) VALUES
  (1, 'Nutrition',          'Conseils pour une alimentation équilibrée'),
  (2, 'Activité physique',  'Bouger au quotidien en toute sécurité'),
  (3, 'Sommeil',            'Mieux dormir pour mieux vivre'),
  (4, 'Bien-être mental',   'Gérer le stress et les émotions'),
  (5, 'Prévention',         'Dépistage et gestes de prévention');

INSERT IGNORE INTO articles (id_article, id_category, author_id, title, content, status, views, created_at, published_at) VALUES
  (1, 1, 2, '5 habitudes pour mieux manger',
   'Manger équilibré ne demande pas de tout changer du jour au lendemain.\n\nCommencez par ajouter des légumes à chaque repas, privilégiez les céréales complètes, limitez les boissons sucrées et prenez le temps de mastiquer. Cinq petites habitudes tenues dans la durée valent mieux qu''un régime strict abandonné après une semaine.',
   'published', 128, NOW() - INTERVAL 150 DAY, NOW() - INTERVAL 149 DAY),
  (2, 3, 2, 'Les clés d''un sommeil réparateur',
   'Un adulte a besoin de sept à neuf heures de sommeil par nuit.\n\nCouchez-vous à heure fixe, éloignez les écrans une heure avant de dormir, gardez la chambre fraîche et sombre, et évitez la caféine en fin d''après-midi. Si les troubles persistent plus de trois semaines, parlez-en à un professionnel de santé.',
   'published', 212, NOW() - INTERVAL 120 DAY, NOW() - INTERVAL 119 DAY),
  (3, 2, 3, 'Bouger 30 minutes par jour',
   'Trente minutes d''activité modérée par jour réduisent le risque de maladies cardiovasculaires.\n\nMarche rapide, vélo, escaliers : tout compte. Fractionnez en trois séances de dix minutes si besoin, et augmentez progressivement l''intensité pour éviter les blessures.',
   'published', 95, NOW() - INTERVAL 100 DAY, NOW() - INTERVAL 99 DAY),
  (4, 4, 3, 'Gérer le stress par la respiration',
   'La respiration abdominale calme le système nerveux en quelques minutes.\n\nAsseyez-vous confortablement, inspirez par le nez pendant quatre secondes en gonflant le ventre, puis expirez lentement pendant six secondes. Répétez pendant cinq minutes, matin et soir.',
   'published', 160, NOW() - INTERVAL 80 DAY, NOW() - INTERVAL 79 DAY),
  (5, 5, 2, 'Pourquoi faire un bilan de santé annuel',
   'Un bilan annuel permet de détecter tôt une hypertension, un diabète ou un taux de cholestérol trop élevé, souvent sans symptômes au début.\n\nPrenez rendez-vous avec votre médecin traitant et apportez votre carnet de vaccination.',
   'pending', 0, NOW() - INTERVAL 5 DAY, NULL),
  (6, 1, 3, 'Hydratation : combien boire par jour ?',
   'On recommande environ un litre et demi d''eau par jour, davantage en cas de chaleur ou d''effort.\n\nLa couleur de l''urine est un bon indicateur : claire, vous êtes bien hydraté. Gardez une bouteille à portée de main.',
   'pending', 0, NOW() - INTERVAL 3 DAY, NULL),
  (7, 2, 2, 'Reprendre le sport après une pause',
   'Après plusieurs semaines d''arrêt, reprenez doucement : deux séances courtes par semaine, un échauffement soigné et des étirements.\n\nÉcoutez votre corps et ne cherchez pas à retrouver votre niveau précédent en une seule séance.',
   'pending', 0, NOW() - INTERVAL 2 DAY, NULL),
  (8, 4, 3, 'Article refusé (démonstration)',
   'Ce contenu a été refusé par la modération car il ne contenait pas de source fiable. Il sert à démontrer le statut « rejeté ».',
   'rejected', 0, NOW() - INTERVAL 20 DAY, NULL),
  (9, 3, 3, 'Sieste : amie ou ennemie ?',
   'Une sieste courte de vingt minutes améliore la vigilance sans perturber le sommeil de nuit.\n\nAu-delà de trente minutes, vous risquez de vous réveiller groggy et de retarder l''endormissement du soir.',
   'published', 54, NOW() - INTERVAL 60 DAY, NOW() - INTERVAL 59 DAY),
  (10, 5, 2, 'Les vaccins à ne pas oublier à l''âge adulte',
   'Le rappel contre le tétanos, la diphtérie et la poliomyélite est recommandé tous les dix ans.\n\nLa vaccination contre la grippe est conseillée chaque automne pour les personnes fragiles. Demandez conseil à votre médecin.',
   'published', 77, NOW() - INTERVAL 45 DAY, NOW() - INTERVAL 44 DAY),
  (11, 1, 2, 'Petit-déjeuner : l''indispensable ou un mythe ?',
   'Le petit-déjeuner n''est pas obligatoire pour tout le monde, mais il aide à éviter les fringales de fin de matinée.\n\nUn bon petit-déjeuner associe protéines, fibres et un fruit, avec peu de sucres ajoutés.',
   'published', 41, NOW() - INTERVAL 30 DAY, NOW() - INTERVAL 29 DAY),
  (12, 4, 2, 'Méditation de pleine conscience : par où commencer ?',
   'Cinq minutes par jour suffisent pour commencer.\n\nInstallez-vous au calme, portez votre attention sur le souffle et, quand votre esprit s''échappe, ramenez-le doucement sans vous juger.',
   'published', 33, NOW() - INTERVAL 15 DAY, NOW() - INTERVAL 14 DAY),
  (13, 2, 3, 'Marcher : le sport le plus simple',
   'Marcher dix mille pas par jour n''est pas un dogme, mais chaque pas supplémentaire compte.\n\nChoisissez des chaussures confortables et variez les parcours pour garder la motivation.',
   'published', 18, NOW() - INTERVAL 7 DAY, NOW() - INTERVAL 6 DAY),
  (14, 3, 2, 'Brouillon : rythmes de sommeil des adolescents',
   'Brouillon en cours de rédaction. Les adolescents ont besoin de huit à dix heures de sommeil et leur horloge biologique se décale naturellement.',
   'draft', 0, NOW() - INTERVAL 1 DAY, NULL);

INSERT IGNORE INTO favorites (id_user, id_article) VALUES (4, 2), (4, 4), (4, 10), (5, 3), (5, 13), (6, 12);
INSERT IGNORE INTO subscriptions (id_user, id_category) VALUES (4, 1), (4, 3), (5, 2), (2, 5);
INSERT IGNORE INTO article_comments (id_comment, id_article, id_user, content, status, created_at) VALUES
  (1, 2, 4, 'Merci pour ces conseils. Éloigner le téléphone le soir a vraiment changé mes nuits.', 'published', NOW() - INTERVAL 20 DAY),
  (2, 2, 2, 'Ravie de vous lire ! Gardez surtout des horaires réguliers, même le week-end.', 'published', NOW() - INTERVAL 19 DAY),
  (3, 13, 5, 'Est-ce que marcher sur un tapis compte autant que marcher dehors ?', 'pending', NOW() - INTERVAL 1 DAY),
  (4, 4, 6, 'Exercice très simple, je le fais avant chaque examen.', 'published', NOW() - INTERVAL 12 DAY);
