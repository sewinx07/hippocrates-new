# Envoyer le module « Activité sportive » sur votre GitHub

Vous avez reçu `activite-sportive.zip`. Ce guide explique comment le mettre sur **votre propre compte GitHub**. Comptez une quinzaine de minutes.

## 1. Préparer votre ordinateur

1. Créez votre compte sur https://github.com et validez votre adresse e-mail.
2. Installez Git depuis https://git-scm.com/downloads en gardant les réglages proposés.

## 2. Tester le module

1. Décompressez le zip et copiez le dossier `activite-sportive` dans `C:\xampp\htdocs\`.
2. Ce fichier doit exister : `C:\xampp\htdocs\activite-sportive\index.php`. Si vous voyez `activite-sportive\activite-sportive\index.php`, remontez le dossier d'un niveau.
3. Démarrez **Apache** et **MySQL** dans XAMPP.
4. Ouvrez http://localhost/phpmyadmin, onglet **Importer**, choisissez `activite-sportive/database.sql` et validez.
5. Ouvrez http://localhost/activite-sportive/ et connectez-vous avec `sophie_m` et `Hippocrates2026!`.

Ouvrez aussi `README.md` et écrivez votre nom à la ligne « Responsable du module ».

## 3. Créer le dépôt sur GitHub

1. Connectez-vous à **votre** compte, cliquez sur **+** en haut à droite, puis **New repository**.
2. Dans **Repository name**, écrivez `activite-sportive`.
3. Choisissez **Public** ou **Private**.
4. **Ne cochez rien** : ni README, ni .gitignore, ni licence. Ils sont déjà dans le dossier.
5. Cliquez sur **Create repository**.

## 4. Envoyer le dossier

Ouvrez **Git Bash** (menu Démarrer) et lancez ces commandes une par une. Remplacez le nom, l'e-mail et `VOTRE-COMPTE`. Prenez l'e-mail de votre compte GitHub : c'est lui qui affiche votre nom sur votre travail.

```bash
cd /c/xampp/htdocs/activite-sportive
git init -b main
git config user.name "Prénom Nom"
git config user.email "votre-email-github@exemple.com"
git add .
git commit -m "Module activite-sportive"
git remote add origin https://github.com/VOTRE-COMPTE/activite-sportive.git
git push -u origin main
```

Au premier envoi, une fenêtre s'ouvre : choisissez **Sign in with your browser** et connectez-vous à votre compte.

## 5. Vérifier

Rechargez la page du dépôt sur GitHub. Vous devez voir :

- [ ] `index.php`, `database.sql`, `README.md` et le dossier `commun` dès la première page
- [ ] votre nom à côté du dernier commit
- [ ] **pas** de fichier `config.local.php`, qui peut contenir un mot de passe

Envoyez ensuite l'adresse de votre dépôt au responsable du projet. S'il est privé, ajoutez les autres membres dans **Settings**, **Collaborators**, **Add people**.

## Envoyer une modification plus tard

```bash
cd /c/xampp/htdocs/activite-sportive
git add .
git commit -m "Décrire la modification"
git push
```

## Sans ligne de commande

GitHub accepte jusqu'à 100 fichiers à la fois et 25 Mio par fichier dans le navigateur. Ce module tient en un seul envoi.

1. Créez le dépôt comme à l'étape 3, mais cochez cette fois l'ajout d'un README.
2. Sur la page du dépôt, cliquez sur **Add file**, puis **Upload files**.
3. Ouvrez le dossier `activite-sportive` sur votre ordinateur, sélectionnez **tout son contenu** (Ctrl + A) et faites-le glisser dans la page. Attendez la fin de l'envoi.
4. Écrivez un message, puis validez l'envoi.

## En cas d'erreur

| Message | Solution |
|---|---|
| `Author identity unknown` | Refaites les deux commandes `git config`. |
| `remote origin already exists` | Lancez `git remote set-url origin https://github.com/VOTRE-COMPTE/activite-sportive.git`, puis de nouveau `git push -u origin main`. |
| `Repository not found` | Vérifiez votre nom de compte dans l'adresse, et que le dépôt est bien créé. |
| `Permission denied` ou erreur `403` | L'ordinateur a gardé le compte d'une autre personne. Dans Windows, ouvrez **Gestionnaire d'identification**, **Informations d'identification Windows**, supprimez `git:https://github.com`, puis recommencez. |
| `Authentication failed` | GitHub n'accepte pas le mot de passe dans le terminal. Choisissez **Sign in with your browser**. |
| `rejected` ou `fetch first` | Le dépôt n'était pas vide. Supprimez-le sur GitHub, recréez-le sans rien cocher, puis refaites `git push -u origin main`. |
| `nothing to commit` | Tout est déjà enregistré, ou vous n'êtes pas dans le bon dossier. |
| Votre nom n'apparaît pas sur le commit | L'e-mail de `git config` n'est pas celui de votre compte GitHub. |
