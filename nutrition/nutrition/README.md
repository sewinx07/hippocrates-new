# Hippocrates : Nutrition

Profil nutritionnel, journal des repas et suivi de l'hydratation.

Projet Technologies Web, ESPRIT 2026-2027. PHP, MySQL (PDO), architecture MVC, sans framework.

**Responsable du module :** à compléter

> Les règles métier et les diagrammes sont dans [docs/nutrition.md](docs/nutrition.md).

## Fonctionnalités

**Front Office (visiteur et patient)**

- Définir son objectif, son régime et ses calories par jour, avec une recommandation calculée
- Noter ses repas à l'aide d'un catalogue de 33 aliments courants
- Suivre ses verres d'eau, son bilan du jour et sa tendance sur 7 jours
- Exporter ses repas en CSV

**Back Office**

- **Administrateur** : statistiques, gestion de tous les profils et de tous les repas

## Installer ce module seul

Il faut XAMPP avec PHP 8.1 ou plus récent.

1. Copiez le dossier `nutrition` dans `C:\xampp\htdocs\`.
2. Démarrez **Apache** et **MySQL** dans XAMPP.
3. Ouvrez http://localhost/phpmyadmin, puis l'onglet **Importer**, choisissez `nutrition/database.sql` et validez. La base `hippocrates_app` est créée toute seule.
4. Ouvrez http://localhost/nutrition/

## L'utiliser avec les autres modules

Ce module n'a besoin d'aucun autre pour fonctionner. Pour les réunir plus tard :

1. Placez ce dossier dans `modules/nutrition` du projet commun. Ne changez pas son nom.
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
app/           code MVC : Controllers, Models, Views, routes
docs/          règles métier et diagrammes
tests/         test automatique
app/Views/front/ pages du Front Office
app/Views/back/  pages du Back Office
assets/        styles, images et scripts du module
commun/        style et session partagés, identiques dans tous les modules
```

Ne modifiez pas `commun/` dans un seul module : le style ne serait plus uniforme. Faites la modification dans le projet commun, qui la recopie partout avec `php outils/synchroniser.php`.

## Base de données

| Table | Contenu |
|---|---|
| `nutritional_profiles` | objectif, régime, calories par jour |
| `meal_logs` | repas |
| `water_logs` | verres d'eau par jour |
| `nutrition_login_locks` | blocage après 5 mots de passe faux |

**Jointures :** `meal_logs` et `nutritional_profiles` sont reliées par `user_id`.

Le fichier SQL contient aussi les tables communes `users` et `health_profiles`. Il peut être importé plusieurs fois et dans n'importe quel ordre, sans perte de données.

## Pages principales

| Adresse | Page |
|---|---|
| `index.php?action=nutrition` | tableau de bord |
| `index.php?action=nutrition.profile` | profil nutritionnel |
| `index.php?action=nutrition.meals` | journal des repas |
| `index.php?action=nutrition.export` | export CSV |
| `index.php?action=admin.nutrition` | administration |

## Sécurité

- Requêtes préparées avec PDO et mots de passe hachés
- Jeton CSRF sur les formulaires et textes échappés à l'affichage
- Contrôle du rôle à chaque page réservée, session fermée après 30 minutes sans activité

## Corrections et ajouts par rapport à la version d'origine

**Problèmes corrigés**

- Les pages `profile` et `profile.edit` n'existaient pas (erreur 404)
- Le tableau de bord ne fonctionnait pas sans les autres modules
- L'écran de chargement pouvait cacher la page

**Ajouts**

- Suivi de l'hydratation
- Catalogue d'aliments
- Tableau de bord administrateur
- Blocage de 15 minutes après 5 échecs de connexion, quand le module est utilisé seul

## En cas de problème

| Ce que vous voyez | Ce qu'il faut faire |
|---|---|
| « Connexion à la base impossible » | Démarrez MySQL dans XAMPP. Si MySQL a un mot de passe, copiez `config.local.exemple.php` sous le nom `config.local.php` et écrivez-le dedans. |
| Une table n'existe pas | Importez `database.sql` du module concerné. |
| Page « Not Found » | Vérifiez le nom du dossier, et qu'il n'est pas copié en double (`nutrition/nutrition/index.php`). |
| Le code PHP s'affiche | Passez par `http://localhost/...`. N'ouvrez pas le fichier par un double-clic. |
