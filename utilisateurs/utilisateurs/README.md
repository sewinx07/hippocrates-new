# Hippocrates : Utilisateurs

Module commun : comptes, connexion et gestion des utilisateurs. Quand il est présent, une seule connexion suffit pour tous les autres modules.

Projet Technologies Web, ESPRIT 2026-2027. PHP, MySQL (PDO), architecture MVC, sans framework.

**Responsable du module :** à compléter

## Fonctionnalités

**Front Office (visiteur et patient)**

- Créer un compte et se connecter
- Changer ses coordonnées et son mot de passe

**Back Office**

- **Administrateur** : créer, bloquer, débloquer ou supprimer un compte, exporter la liste en CSV

## Installer ce module seul

Il faut XAMPP avec PHP 8.1 ou plus récent.

1. Copiez le dossier `utilisateurs` dans `C:\xampp\htdocs\`.
2. Démarrez **Apache** et **MySQL** dans XAMPP.
3. Ouvrez http://localhost/phpmyadmin, puis l'onglet **Importer**, choisissez `utilisateurs/database.sql` et validez. La base `hippocrates_app` est créée toute seule.
4. Ouvrez http://localhost/utilisateurs/

## L'utiliser avec les autres modules

Ce module n'a besoin d'aucun autre pour fonctionner. Pour les réunir plus tard :

1. Placez ce dossier dans `modules/utilisateurs` du projet commun. Ne changez pas son nom.
2. Ouvrez http://localhost/hippocrates/installer.php et cliquez sur **Installer ou mettre à jour la base**.
3. Ouvrez http://localhost/hippocrates/

Il n'y a rien à modifier dans le code. Le module détecte ses voisins : la barre des modules apparaît et il fournit la connexion à tous les autres.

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
| `users` | comptes (table commune à tous les modules) |

**Jointures :** les tables des autres modules sont reliées à `users`.

Le fichier SQL contient aussi les tables communes `users` et `health_profiles`. Il peut être importé plusieurs fois et dans n'importe quel ordre, sans perte de données.

## Pages principales

| Adresse | Page |
|---|---|
| `index.php?action=mod1_login` | connexion |
| `index.php?action=mod1_register` | inscription |
| `index.php?action=mod1_account` | mon compte |
| `index.php?action=mod1_admin_users` | gestion des comptes, administrateur |

## Sécurité

- Requêtes préparées avec PDO et mots de passe hachés
- Jeton CSRF sur les formulaires et textes échappés à l'affichage
- Contrôle du rôle à chaque page réservée, session fermée après 30 minutes sans activité

## Corrections et ajouts par rapport à la version d'origine

**Problèmes corrigés**

- Le script SQL effaçait une base existante (`DROP DATABASE`)
- Des liens menaient vers des modules absents

**Ajouts**

- Page « Mon compte »
- Blocage d'un compte et export CSV
- Retour au module d'origine après la connexion

## En cas de problème

| Ce que vous voyez | Ce qu'il faut faire |
|---|---|
| « Connexion à la base impossible » | Démarrez MySQL dans XAMPP. Si MySQL a un mot de passe, copiez `config.local.exemple.php` sous le nom `config.local.php` et écrivez-le dedans. |
| Une table n'existe pas | Importez `database.sql` du module concerné. |
| Page « Not Found » | Vérifiez le nom du dossier, et qu'il n'est pas copié en double (`utilisateurs/utilisateurs/index.php`). |
| Le code PHP s'affiche | Passez par `http://localhost/...`. N'ouvrez pas le fichier par un double-clic. |
