# Hippocrates : Activité sportive

Sports, événements sportifs et suivi des séances.

Projet Technologies Web, ESPRIT 2026-2027. PHP, MySQL (PDO), architecture MVC, sans framework.

**Responsable du module :** à compléter

## Fonctionnalités

**Front Office (visiteur et patient)**

- Parcourir les sports et les événements, même sans compte
- S'inscrire à un événement ou annuler son inscription
- Noter ses séances : les calories sont estimées selon le sport et le poids
- Suivre son objectif de 150 minutes par semaine et exporter ses séances en CSV

**Back Office**

- **Professionnel** : gérer les événements et les inscriptions
- **Administrateur** : gérer aussi les sports

## Installer ce module seul

Il faut XAMPP avec PHP 8.1 ou plus récent.

1. Copiez le dossier `activite-sportive` dans `C:\xampp\htdocs\`.
2. Démarrez **Apache** et **MySQL** dans XAMPP.
3. Ouvrez http://localhost/phpmyadmin, puis l'onglet **Importer**, choisissez `activite-sportive/database.sql` et validez. La base `hippocrates_app` est créée toute seule.
4. Ouvrez http://localhost/activite-sportive/

## L'utiliser avec les autres modules

Ce module n'a besoin d'aucun autre pour fonctionner. Pour les réunir plus tard :

1. Placez ce dossier dans `modules/activite-sportive` du projet commun. Ne changez pas son nom.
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
| `sports` | sports et coût énergétique (MET) |
| `sports_events` | événements |
| `event_registrations` | inscriptions |
| `sports_activities` | séances |

**Jointures :** `event_registrations` relie `users` et `sports_events`. `sports_activities` et `sports_events` sont reliées à `sports` par `sport_id`.

Le fichier SQL contient aussi les tables communes `users` et `health_profiles`. Il peut être importé plusieurs fois et dans n'importe quel ordre, sans perte de données.

## Pages principales

| Adresse | Page |
|---|---|
| `index.php?action=mod6_sports` | liste des sports |
| `index.php?action=mod6_events` | événements |
| `index.php?action=mod6_dashboard` | tableau de bord |
| `index.php?action=mod6_my_activities` | mes séances |
| `index.php?action=mod6_admin_sports` | gestion des sports |
| `index.php?action=mod6_admin_events` | gestion des événements |

## Sécurité

- Requêtes préparées avec PDO et mots de passe hachés
- Jeton CSRF sur les formulaires et textes échappés à l'affichage
- Contrôle du rôle à chaque page réservée, session fermée après 30 minutes sans activité

## Corrections et ajouts par rapport à la version d'origine

**Problèmes corrigés**

- Les images étaient bloquées par la règle de sécurité du navigateur
- Les accents s'affichaient mal
- Des événements passés étaient annoncés à venir
- Une modification refusée se transformait en création
- Le menu ouvrait des pages d'autres modules, avec des erreurs SQL

**Ajouts**

- Connexion propre au module
- Calcul des calories
- Objectif hebdomadaire et graphique sur 8 semaines
- Images incluses dans le module

## En cas de problème

| Ce que vous voyez | Ce qu'il faut faire |
|---|---|
| « Connexion à la base impossible » | Démarrez MySQL dans XAMPP. Si MySQL a un mot de passe, copiez `config.local.exemple.php` sous le nom `config.local.php` et écrivez-le dedans. |
| Une table n'existe pas | Importez `database.sql` du module concerné. |
| Page « Not Found » | Vérifiez le nom du dossier, et qu'il n'est pas copié en double (`activite-sportive/activite-sportive/index.php`). |
| Le code PHP s'affiche | Passez par `http://localhost/...`. N'ouvrez pas le fichier par un double-clic. |
