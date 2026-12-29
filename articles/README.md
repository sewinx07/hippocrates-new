# Hippocrates : Articles et prévention

Articles de santé, favoris, commentaires et abonnements par catégorie.

Projet Technologies Web, ESPRIT 2026-2027. PHP, MySQL (PDO), architecture MVC, sans framework.

**Responsable du module :** à compléter

> Aucun vrai SMS n'est envoyé : les messages sont enregistrés dans la table `sms_log`.

## Fonctionnalités

**Front Office (visiteur et patient)**

- Lire et rechercher les articles, même sans compte
- Garder des articles en favoris et commenter
- S'abonner à des catégories pour recevoir une alerte SMS (envoi simulé)

**Back Office**

- **Professionnel** : écrire et modifier ses articles
- **Administrateur** : valider articles et commentaires, gérer les catégories, suivre les SMS, exporter en CSV

## Installer ce module seul

Il faut XAMPP avec PHP 8.1 ou plus récent.

1. Copiez le dossier `articles` dans `C:\xampp\htdocs\`.
2. Démarrez **Apache** et **MySQL** dans XAMPP.
3. Ouvrez http://localhost/phpmyadmin, puis l'onglet **Importer**, choisissez `articles/database.sql` et validez. La base `hippocrates_app` est créée toute seule.
4. Ouvrez http://localhost/articles/

## L'utiliser avec les autres modules

Ce module n'a besoin d'aucun autre pour fonctionner. Pour les réunir plus tard :

1. Placez ce dossier dans `modules/articles` du projet commun. Ne changez pas son nom.
2. Ouvrez http://localhost/hippocrates/installer.php et cliquez sur **Installer ou mettre à jour la base**.
3. Ouvrez http://localhost/hippocrates/

Il n'y a rien à modifier dans le code. Le module détecte ses voisins : la barre des modules apparaît et la connexion passe par le module Utilisateurs s’il est présent.

Pour l'envoi sur GitHub, suivez [GUIDE_GITHUB.md](GUIDE_GITHUB.md).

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
services/      envoi d'images et SMS simulés
uploads/       images ajoutées (non envoyées sur GitHub)
views/front/   pages du Front Office
views/back/    pages du Back Office
assets/        styles, images et scripts du module
commun/        style et session partagés, identiques dans tous les modules
```

Ne modifiez pas `commun/` dans un seul module : le style ne serait plus uniforme. Faites la modification dans le projet commun, qui la recopie partout avec `php outils/synchroniser.php`.

## Base de données

| Table | Contenu |
|---|---|
| `categories` | catégories |
| `articles` | articles |
| `favorites` | favoris |
| `subscriptions` | abonnements |
| `sms_log` | SMS simulés |
| `article_comments` | commentaires |

**Jointures :** `articles` est reliée à `categories` par `id_category` et à `users` par `author_id`. `favorites` relie `users` et `articles`.

Le fichier SQL contient aussi les tables communes `users` et `health_profiles`. Il peut être importé plusieurs fois et dans n'importe quel ordre, sans perte de données.

## Pages principales

| Adresse | Page |
|---|---|
| `index.php?action=articles` | liste des articles |
| `index.php?action=favorites` | mes favoris |
| `index.php?action=profile` | mes abonnements |
| `index.php?action=my_articles` | espace du professionnel |
| `index.php?action=admin_dashboard` | administration |
| `index.php?action=admin_comments` | modération des commentaires |

## Sécurité

- Requêtes préparées avec PDO et mots de passe hachés
- Jeton CSRF sur les formulaires et textes échappés à l'affichage
- Contrôle du rôle à chaque page réservée, session fermée après 30 minutes sans activité

## Corrections et ajouts par rapport à la version d'origine

**Problèmes corrigés**

- Le script SQL supprimait les tables à chaque nouvel import
- Les accents pouvaient être abîmés pendant l'import

**Ajouts**

- Commentaires avec modération
- Lecture sans compte et temps de lecture
- Export CSV

## En cas de problème

| Ce que vous voyez | Ce qu'il faut faire |
|---|---|
| « Connexion à la base impossible » | Démarrez MySQL dans XAMPP. Si MySQL a un mot de passe, copiez `config.local.exemple.php` sous le nom `config.local.php` et écrivez-le dedans. |
| Une table n'existe pas | Importez `database.sql` du module concerné. |
| Page « Not Found » | Vérifiez le nom du dossier, et qu'il n'est pas copié en double (`articles/articles/index.php`). |
| Le code PHP s'affiche | Passez par `http://localhost/...`. N'ouvrez pas le fichier par un double-clic. |
