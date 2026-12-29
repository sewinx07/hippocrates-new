# Hippocrates : Rendez-vous et rappels

Recherche d'un médecin en Tunisie, prise de rendez-vous et rappels.

Projet Technologies Web, ESPRIT 2026-2027. PHP, MySQL (PDO), architecture MVC, sans framework.

**Responsable du module :** à compléter

> Le fond de carte vient d'OpenStreetMap : il faut une connexion Internet pour le voir. Le reste du module fonctionne sans Internet.

## Fonctionnalités

**Front Office (visiteur et patient)**

- Chercher un médecin par nom, spécialité ou ville, et voir son cabinet sur une carte
- Réserver un créneau libre, le modifier ou l'annuler
- Supprimer un rendez-vous annulé
- Programmer, modifier ou supprimer des rappels et recevoir des notifications
- Voir son calendrier et ajouter un rendez-vous à son agenda (fichier .ics)

**Back Office**

- **Médecin** : confirmer, terminer ou annuler les rendez-vous qui lui sont associés
- **Administrateur** : gérer rendez-vous, médecins, cabinets, patients et rappels, voir les statistiques, exporter en CSV

## Installer ce module seul

Il faut XAMPP avec PHP 8.1 ou plus récent.

1. Copiez le dossier `rendez-vous` dans `C:\xampp\htdocs\`.
2. Démarrez **Apache** et **MySQL** dans XAMPP.
3. Ouvrez http://localhost/phpmyadmin, puis l'onglet **Importer**, choisissez `rendez-vous/database.sql` et validez. La base `hippocrates_app` est créée toute seule.
4. Ouvrez http://localhost/rendez-vous/

## L'utiliser avec les autres modules

Ce module n'a besoin d'aucun autre pour fonctionner. Pour les réunir plus tard :

1. Placez ce dossier dans `modules/rendez-vous` du projet commun. Ne changez pas son nom.
2. Ouvrez http://localhost/hippocrates/installer.php et cliquez sur **Installer ou mettre à jour la base**.
3. Ouvrez http://localhost/hippocrates/

Il n'y a rien à modifier dans le code. Le module détecte ses voisins : la barre des modules apparaît et la connexion passe par le module Utilisateurs s’il est présent.

Pour l'envoi sur GitHub, suivez [GUIDE_GITHUB.md](GUIDE_GITHUB.md). Pour tester le CRUD du Front Office et du Back Office, suivez [TESTS.md](TESTS.md).

## Comptes de démonstration

Mot de passe de tous les comptes : `Hippocrates2026!`

| Rôle | Nom d'utilisateur | E-mail |
|---|---|---|
| Administrateur | `admin` | admin@hippocrates.com |
| Professionnel | `dr_bensalah` | pro@hippocrates.com |
| Professionnel | `dr_trabelsi` | pro2@hippocrates.com |
| Patient | `sophie_m` | user@hippocrates.com |
| Patient | `karim_b` | user2@hippocrates.com |
| Patient | `ines_t` | user3@hippocrates.com |

Ces comptes servent à la démonstration. Supprimez-les ou changez leur mot de passe avant toute mise en ligne.

## Organisation des fichiers

```
index.php      point d'entrée du module
database.sql   tables et données de démonstration
controllers/   traitement des demandes
models/        accès à la base de données (PDO)
routes/        liste des adresses du module
views/front/   pages du Front Office
views/back/    pages du Back Office
assets/        styles, images et scripts du module
commun/        style et session partagés, identiques dans tous les modules
```

Ne modifiez pas `commun/` dans un seul module : le style ne serait plus uniforme. Faites la modification dans le projet commun, qui la recopie partout avec `php outils/synchroniser.php`.

## Base de données

| Table | Contenu |
|---|---|
| `doctors` | fiches des médecins |
| `doctor_locations` | cabinets et position sur la carte |
| `rv` | rendez-vous |
| `rappel` | rappels liés à un rendez-vous |

**Jointures :** `rappel` est reliée à `rv` par (`rv_id`, `user_id`), `rv` à `doctors` par `doctor_id` et à `users` par `user_id`.

Le fichier SQL contient aussi les tables communes `users` et `health_profiles`. Il peut être importé plusieurs fois et dans n'importe quel ordre, sans perte de données.

## Pages principales

| Adresse | Page |
|---|---|
| `index.php?action=home` | accueil et recherche |
| `index.php?action=grv_doctors` | liste des médecins |
| `index.php?action=grv_book` | prendre rendez-vous |
| `index.php?action=grv_front` | mes rendez-vous |
| `index.php?action=grv_reminders` | mes rappels |
| `index.php?action=grv_doctor_dashboard` | espace du médecin |
| `index.php?action=grv_admin_dashboard` | administration |

## Sécurité

- Requêtes préparées avec PDO et mots de passe hachés
- Jeton CSRF sur les formulaires et textes échappés à l'affichage
- Contrôle du rôle à chaque page réservée, session fermée après 30 minutes sans activité

## Corrections et ajouts par rapport à la version d'origine

**Problèmes corrigés**

- Aucun compte n'existait après l'installation
- Deux patients pouvaient réserver le même créneau
- Rien ne permettait de relier une fiche de médecin à un compte
- La suppression des rappels et des cabinets, et l'ajout d'un rendez-vous par l'administrateur, étaient bloqués

**Ajouts**

- Créneaux libres de 8 h 30 à 17 h, sauf le dimanche
- Actions du médecin sur ses rendez-vous
- Export CSV et fichier d'agenda

## En cas de problème

| Ce que vous voyez | Ce qu'il faut faire |
|---|---|
| « Connexion à la base impossible » | Démarrez MySQL dans XAMPP. Si MySQL a un mot de passe, copiez `config.local.exemple.php` sous le nom `config.local.php` et écrivez-le dedans. |
| Une table n'existe pas | Importez `database.sql` du module concerné. |
| Page « Not Found » | Vérifiez le nom du dossier, et qu'il n'est pas copié en double (`rendez-vous/rendez-vous/index.php`). |
| Le code PHP s'affiche | Passez par `http://localhost/...`. N'ouvrez pas le fichier par un double-clic. |
