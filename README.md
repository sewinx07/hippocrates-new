# Hippocrates : portail commun

Page d'accueil qui réunit les modules du projet Hippocrates. Le portail est facultatif : chaque module fonctionne aussi seul, depuis son propre dépôt.

Projet Technologies Web, ESPRIT 2026-2027. PHP, MySQL (PDO), architecture MVC, sans framework.

## Les modules

| Dossier | Module | Rôle | Responsable | Dépôt GitHub |
|---|---|---|---|---|
| `modules/utilisateurs` | Utilisateurs | Module commun : comptes, connexion et gestion des utilisateurs. Quand il est présent, une seule connexion suffit pour tous les autres modules. | commun | à compléter |
| `modules/profil-sante` | Profil santé et consultations | Health care profile : profil santé, consultations et prescriptions. | à compléter | à compléter |
| `modules/rendez-vous` | Rendez-vous et rappels | Recherche d'un médecin en Tunisie, prise de rendez-vous et rappels. | à compléter | à compléter |
| `modules/nutrition` | Nutrition | Profil nutritionnel, journal des repas et suivi de l'hydratation. | à compléter | à compléter |
| `modules/activite-sportive` | Activité sportive | Sports, événements sportifs et suivi des séances. | à compléter | à compléter |
| `modules/sante-mentale` | Santé mentale | Journal d'humeur, exercices de bien-être et respiration guidée. | à compléter | à compléter |
| `modules/articles` | Articles et prévention | Articles de santé, favoris, commentaires et abonnements par catégorie. | à compléter | à compléter |

## Installer le projet complet

Il faut XAMPP avec PHP 8.1 ou plus récent.

1. Placez ce dossier dans `C:\xampp\htdocs\hippocrates`.
2. Ajoutez les modules dans `modules/`. Remplacez `COMPTE-1` à `COMPTE-7` par les comptes GitHub des membres :

```bash
cd /c/xampp/htdocs/hippocrates
git clone https://github.com/COMPTE-1/utilisateurs.git modules/utilisateurs
git clone https://github.com/COMPTE-2/profil-sante.git modules/profil-sante
git clone https://github.com/COMPTE-3/rendez-vous.git modules/rendez-vous
git clone https://github.com/COMPTE-4/nutrition.git modules/nutrition
git clone https://github.com/COMPTE-5/activite-sportive.git modules/activite-sportive
git clone https://github.com/COMPTE-6/sante-mentale.git modules/sante-mentale
git clone https://github.com/COMPTE-7/articles.git modules/articles
```

3. Démarrez **Apache** et **MySQL** dans XAMPP.
4. Ouvrez http://localhost/hippocrates/installer.php et cliquez sur **Installer ou mettre à jour la base**.
5. Ouvrez http://localhost/hippocrates/

L'installation peut être relancée après l'ajout d'un module. Elle ne supprime rien. Sans cette page, importez le `database.sql` de chaque module dans phpMyAdmin, dans n'importe quel ordre.

Pour récupérer plus tard la nouvelle version d'un module : `git -C modules/nutrition pull`, avec le nom du module voulu.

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

## Organisation

```
index.php         page d'accueil commune
installer.php     création de la base, seulement depuis l'ordinateur qui héberge le site
commun/           style, session et menus partagés
modules/          les modules, chacun complet et séparé
outils/           vérification et synchronisation
GUIDE_GITHUB.md   envoi sur GitHub, vue d'ensemble
```

Dans chaque module, les pages du Front Office et du Back Office sont dans deux dossiers séparés : `views/front` et `views/back` (`app/Views/front` et `app/Views/back` pour Nutrition).

## Comment les modules fonctionnent ensemble

- Chaque module contient sa propre copie de `commun/`. Il n'a besoin de rien d'autre pour fonctionner.
- Dès que deux modules sont côte à côte, la barre des modules apparaît.
- Quand le module Utilisateurs est présent, on se connecte une seule fois pour tous les modules. Sinon, chaque module utilise sa propre page de connexion.
- S'il manque un module, les autres continuent de fonctionner.
- Tous les modules utilisent la base `hippocrates_app` et partagent la table `users`.

## Vérifier le projet

```bash
/c/xampp/php/php.exe outils/verifier.php
```

La commande contrôle PHP, les fichiers, la syntaxe, le dossier `commun/` et la base.

Pour changer le style de tous les modules, modifiez `commun/` à la racine, puis lancez `outils/synchroniser.php` de la même façon. Chaque membre renvoie ensuite son module.

## En cas de problème

| Ce que vous voyez | Ce qu'il faut faire |
|---|---|
| « Connexion à la base impossible » | Démarrez MySQL dans XAMPP. Si MySQL a un mot de passe, copiez `config.local.exemple.php` sous le nom `config.local.php` et écrivez-le dedans. |
| Une table n'existe pas | Importez `database.sql` du module concerné. |
| Page « Not Found » | Vérifiez le nom du dossier, et qu'il n'est pas copié en double (`hippocrates/hippocrates/index.php`). |
| Le code PHP s'affiche | Passez par `http://localhost/...`. N'ouvrez pas le fichier par un double-clic. |
