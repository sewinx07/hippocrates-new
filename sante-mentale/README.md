# Hippocrates : Santé mentale

Journal d'humeur, exercices de bien-être et respiration guidée.

Projet Technologies Web, ESPRIT 2026-2027. PHP, MySQL (PDO), architecture MVC, sans framework.

**Responsable du module :** à compléter

> Ce module ne remplace pas un avis médical.

## Fonctionnalités

**Front Office (visiteur et patient)**

- Noter son humeur de 1 à 10 avec les facteurs qui l'influencent
- Voir son évolution sur 30 jours et sa série de jours notés
- Enregistrer des exercices de bien-être
- Suivre un exercice de respiration guidée, même sans compte
- Exporter son journal en CSV

**Back Office**

- **Administrateur** : gérer les entrées et les exercices, voir les statistiques

## Installer ce module seul

Il faut XAMPP avec PHP 8.1 ou plus récent.

1. Copiez le dossier `sante-mentale` dans `C:\xampp\htdocs\`.
2. Démarrez **Apache** et **MySQL** dans XAMPP.
3. Ouvrez http://localhost/phpmyadmin, puis l'onglet **Importer**, choisissez `sante-mentale/database.sql` et validez. La base `hippocrates_app` est créée toute seule.
4. Ouvrez http://localhost/sante-mentale/

## L'utiliser avec les autres modules

Ce module n'a besoin d'aucun autre pour fonctionner. Pour les réunir plus tard :

1. Placez ce dossier dans `modules/sante-mentale` du projet commun. Ne changez pas son nom.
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
| `mood_entries` | entrées du journal d'humeur |
| `activity_exercises` | exercices |
| `mh_notifications` | notifications |

**Jointures :** Les trois tables sont reliées à `users` par `user_id`.

Le fichier SQL contient aussi les tables communes `users` et `health_profiles`. Il peut être importé plusieurs fois et dans n'importe quel ordre, sans perte de données.

## Pages principales

| Adresse | Page |
|---|---|
| `index.php?action=mh_front` | journal d'humeur |
| `index.php?action=mh_front_exercises` | exercices |
| `index.php?action=mh_breathing` | respiration guidée |
| `index.php?action=mh_notifications` | notifications |
| `index.php?action=mh_admin` | administration |

## Sécurité

- Requêtes préparées avec PDO et mots de passe hachés
- Jeton CSRF sur les formulaires et textes échappés à l'affichage
- Contrôle du rôle à chaque page réservée, session fermée après 30 minutes sans activité

## Corrections et ajouts par rapport à la version d'origine

**Problèmes corrigés**

- Le script SQL effaçait la table `users`, donc les comptes des autres modules
- Le dossier `files/` contenait une seconde copie du module

**Ajouts**

- Graphique sur 30 jours et tendance sur 7 jours
- Respiration guidée
- Inscription propre au module
- Message de soutien après plusieurs jours difficiles
- Export CSV

## En cas de problème

| Ce que vous voyez | Ce qu'il faut faire |
|---|---|
| « Connexion à la base impossible » | Démarrez MySQL dans XAMPP. Si MySQL a un mot de passe, copiez `config.local.exemple.php` sous le nom `config.local.php` et écrivez-le dedans. |
| Une table n'existe pas | Importez `database.sql` du module concerné. |
| Page « Not Found » | Vérifiez le nom du dossier, et qu'il n'est pas copié en double (`sante-mentale/sante-mentale/index.php`). |
| Le code PHP s'affiche | Passez par `http://localhost/...`. N'ouvrez pas le fichier par un double-clic. |
