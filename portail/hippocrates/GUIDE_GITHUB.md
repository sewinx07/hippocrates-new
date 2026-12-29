# Mettre Hippocrates sur GitHub

## L'idée

Chaque membre met **son module sur son propre compte GitHub**. Les six modules sont indépendants : personne n'a besoin d'attendre les autres.

## Qui reçoit quoi

Écrivez les noms avant d'envoyer les fichiers.

| Fichier à envoyer | Module | Membre | Adresse du dépôt |
|---|---|---|---|
| `profil-sante.zip` | Profil santé et consultations | | |
| `rendez-vous.zip` | Rendez-vous et rappels | | |
| `nutrition.zip` | Nutrition | | |
| `activite-sportive.zip` | Activité sportive | | |
| `sante-mentale.zip` | Santé mentale | | |
| `articles.zip` | Articles et prévention | | |

Deux fichiers sont communs au groupe et s'envoient séparément :

| Fichier | Contenu |
|---|---|
| `utilisateurs.zip` | Module commun : comptes et connexion |
| `portail.zip` | Page d'accueil qui réunit les modules (facultatif) |

## Ce que fait chaque membre

1. Il décompresse son zip.
2. Il ouvre le fichier `GUIDE_GITHUB.md` qui se trouve dedans et le suit. Les commandes y sont déjà écrites pour son module.
3. Il envoie l'adresse de son dépôt au groupe.

## Les deux fichiers communs

Une seule personne s'en charge.

- **`utilisateurs.zip`** : suivez le guide qui se trouve dedans.
- **`portail.zip`** : décompressez-le dans `C:\xampp\htdocs\`. Vous obtenez le dossier `hippocrates`. Créez sur GitHub un dépôt vide nommé `hippocrates`, puis lancez :

```bash
cd /c/xampp/htdocs/hippocrates
git init -b main
git config user.name "Prénom Nom"
git config user.email "votre-email-github@exemple.com"
git add .
git commit -m "Portail Hippocrates"
git remote add origin https://github.com/VOTRE-COMPTE/hippocrates.git
git push -u origin main
```

## Réunir tous les modules sur un ordinateur

Quand les dépôts sont en ligne, remplacez `COMPTE-1` à `COMPTE-7` par les comptes des membres :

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

Gardez exactement ces noms de dossiers à la fin de chaque ligne : le portail s'en sert pour trouver les modules.

Ouvrez ensuite http://localhost/hippocrates/installer.php, lancez l'installation, puis http://localhost/hippocrates/.

- [ ] Les sept modules apparaissent sur la page d'accueil.
- [ ] Une seule connexion suffit pour ouvrir tous les modules.

## En cas d'erreur

| Message | Solution |
|---|---|
| `Author identity unknown` | Refaites les deux commandes `git config`. |
| `remote origin already exists` | Lancez `git remote set-url origin https://github.com/VOTRE-COMPTE/hippocrates.git`, puis de nouveau `git push -u origin main`. |
| `Repository not found` | Vérifiez votre nom de compte dans l'adresse, et que le dépôt est bien créé. |
| `Permission denied` ou erreur `403` | L'ordinateur a gardé le compte d'une autre personne. Dans Windows, ouvrez **Gestionnaire d'identification**, **Informations d'identification Windows**, supprimez `git:https://github.com`, puis recommencez. |
| `Authentication failed` | GitHub n'accepte pas le mot de passe dans le terminal. Choisissez **Sign in with your browser**. |
| `rejected` ou `fetch first` | Le dépôt n'était pas vide. Supprimez-le sur GitHub, recréez-le sans rien cocher, puis refaites `git push -u origin main`. |
| `nothing to commit` | Tout est déjà enregistré, ou vous n'êtes pas dans le bon dossier. |
| Votre nom n'apparaît pas sur le commit | L'e-mail de `git config` n'est pas celui de votre compte GitHub. |
