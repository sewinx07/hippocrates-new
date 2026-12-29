# Tester le module « Rendez-vous et rappels »

Installez d'abord le module comme indiqué dans [README.md](README.md). Mot de passe de tous les comptes : `Hippocrates2026!`

Les adresses commencent par `http://localhost/rendez-vous/`. Le Front Office et le Back Office se testent séparément : déconnectez-vous entre les deux et utilisez le compte indiqué.

## Front Office

Pages : `views/front/`

| Table | Compte | Page à ouvrir | Créer | Lire | Modifier | Supprimer |
|---|---|---|---|---|---|---|
| `rv` | `sophie_m` | `index.php?action=grv_front` | Nouveau rendez-vous | Détails | Modifier | Annuler, puis Supprimer dans l'onglet Annulés |
| `rappel` | `sophie_m` | `index.php?action=grv_reminders` | Ajouter le rappel | Mes rappels | Modifier | Supprimer |

## Back Office

Pages : `views/back/`

| Table | Compte | Page à ouvrir | Créer | Lire | Modifier | Supprimer |
|---|---|---|---|---|---|---|
| `rv` | `admin` | `index.php?action=grv_admin` | Ajouter un rendez-vous | Tous les rendez-vous | Modifier | Supprimer |
| `rappel` | `admin` | `index.php?action=grv_admin_reminders` | Ajouter | Liste des rappels | Modifier | Supprimer |
| `doctors` | `admin` | `index.php?action=grv_admin_doctors` | Ajouter un médecin | Liste des médecins | Modifier | Supprimer |
| `doctor_locations` | `admin` | `index.php?action=grv_admin_locations` | Ajouter un cabinet | Cabinets enregistrés | Modifier | Supprimer |

## Contrôler en base

Après chaque action, ouvrez la table indiquée dans phpMyAdmin (base `hippocrates_app`) : la ligne est ajoutée, modifiée ou supprimée.

## Vérifier aussi

- [ ] Un formulaire vide affiche des messages d'erreur et n'enregistre rien.
- [ ] Avec le compte `sophie_m`, une page du Back Office affiche « Accès refusé ».
- [ ] Sans connexion, une page personnelle renvoie vers la connexion.
