# Module Nutrition

> Module individuel du projet **Hippocrates** (Technologies Web 2A) · Architecture MVC · POO · PDO

Le module permet à un utilisateur de définir un **profil nutritionnel** (objectif, régime, calories visées)
et de tenir un **journal de ses repas**, puis de comparer l'un à l'autre. Les deux entités sont reliées
par une **jointure sur `user_id`**.

## 1. Entités et jointure

| Entité | Table | Rôle |
|---|---|---|
| Profil nutritionnel | `nutritional_profiles` | objectif, régime alimentaire, calories par jour (**un seul profil par utilisateur**) |
| Journal des repas | `meal_logs` | repas par date/heure : type de repas, type d'aliment, aliment, calories, notes |

Les deux tables portent une clé étrangère `user_id → users(id)` (le profil santé appartient au module Profil santé). La jointure métier est :

```sql
SELECT m.*, p.calories_per_day
  FROM meal_logs m
  LEFT JOIN nutritional_profiles p ON p.user_id = m.user_id
 WHERE m.user_id = ?
```

### Diagramme de classes

```mermaid
classDiagram
    class UserModel {
        -int id
        -string username
        -string email
        -string role
    }
    class NutritionalProfileModel {
        -int id
        -int userId
        -string objective
        -string diet
        -int caloriesPerDay
        +getObjective() string
        +setCaloriesPerDay(int)
        +fromArray(array) NutritionalProfileModel
    }
    class MealLogModel {
        -int id
        -int userId
        -string eatenAt
        -string mealType
        -string foodType
        -string foodName
        -int totalCalories
        -string notes
        +fromArray(array) MealLogModel
    }
    class NutritionProfileController {
        +form()
        +delete()
        +adminIndex()
        +adminCreate()
        +adminEdit()
        +adminDelete()
        -recommendations(userId)
    }
    class MealLogController {
        +index()
        +create()
        +edit()
        +delete()
        +adminIndex()
        +adminCreate()
        +adminEdit()
        +adminDelete()
        -flashWarnings(meal)
    }
    class NutritionController {
        +index()
        -advice()
    }
    UserModel "1" --> "0..1" NutritionalProfileModel : possède
    UserModel "1" --> "0..*" MealLogModel : saisit
    NutritionalProfileModel .. MealLogModel : jointure sur user_id
    NutritionProfileController ..> NutritionalProfileModel
    MealLogController ..> MealLogModel
    NutritionController ..> NutritionalProfileModel
    NutritionController ..> MealLogModel
```

### Cas d'utilisation

```mermaid
flowchart LR
    U([Utilisateur]) --- C1(Créer / modifier / supprimer mon profil nutritionnel)
    U --- C2(Ajouter / modifier / supprimer un repas)
    U --- C3(Consulter mon journal avec filtres)
    U --- C4(Voir mon bilan du jour et mes conseils)
    C1 -. include .-> V(Valider les saisies)
    C2 -. include .-> V
    C4 -. extend .-> C5(Obtenir une recommandation calorique)
    A([Administrateur]) --- B1(Gérer tous les profils nutritionnels)
    A --- B2(Gérer tout le journal des repas)
    B1 -. include .-> V
    B2 -. include .-> V
```

## 2. Règles métier

### Règles simples (implémentées)

| # | Règle | Où |
|---|---|---|
| S1 | Un seul profil nutritionnel par utilisateur (`UNIQUE user_id` + contrôle applicatif) | `NutritionProfileController` |
| S2 | Objectif, régime, type de repas et type d'aliment : **listes fermées** (refus de toute autre valeur) | `Validator::in()` |
| S3 | Calories par jour entre 800 et 6000 kcal | `NutritionProfileController::validate()` |
| S4 | Calories d'un repas entre 0 et 3000 kcal | `MealLogController::validate()` |
| S5 | Date de repas valide, **non future**, pas plus ancienne que 30 jours | `MealLogController::validate()` |
| S6 | Au plus 1 petit-déjeuner, 1 déjeuner et 1 dîner par jour (4 collations maximum) | `MealLogController::validate()` |
| S7 | Un utilisateur ne voit et ne modifie **que ses propres** données (filtre `user_id` dans chaque requête, 404 sinon) | `MealLogController` |
| S8 | Suppression du profil ⇒ le journal est conservé ; suppression de l'utilisateur ⇒ tout est supprimé (`ON DELETE CASCADE`) | SQL |

### Règles avancées (valeur ajoutée)

| # | Règle | Description |
|---|---|---|
| A1 | **Recommandation calorique** | Équation de Mifflin-St Jeor (âge, sexe, taille, poids lus dans le profil santé) × 1,375, ajustée selon l'objectif (−500 perte de poids, +350 prise de masse…). Lien « Utiliser » qui pré-remplit le formulaire. Dégradation gracieuse si le profil santé est incomplet ou absent. |
| A2 | **Compatibilité régime / aliment** | Après chaque saisie, avertissement si l'aliment contredit le régime (viande pour un végétarien, produit laitier pour un régime sans lactose, céréales pour sans gluten…). |
| A3 | **Dépassement de l'objectif** | Avertissement si le total de la journée dépasse l'objectif calorique du profil. |
| A4 | **Bilan du jour** | Calories consommées / restantes / % de l'objectif, répartition par repas. |
| A5 | **Tendance sur 7 jours** | Graphique calories vs objectif, répartition par type d'aliment. |
| A6 | **Conseils personnalisés** | Part de fast-food + sucreries > 30 % (20 % si objectif perte de poids, santé cardiaque ou diabète), aucun fruit/légume depuis 3 jours, journal inactif depuis 2 jours, objectif largement non atteint le soir. |
| A7 | **Hydratation** | Verres de 250 ml comptés par jour, repère de 35 ml par kg de poids (entre 6 et 12 verres). |
| A8 | **Catalogue d'aliments** | Choisir un aliment courant remplit son type et ses calories, modifiables ensuite. |

> Les conseils sont des règles de prévention, **pas un diagnostic médical** (principe d'IA responsable du projet).

## 3. Routes

| Action | Méthode | Accès | Rôle |
|---|---|---|---|
| `nutrition` | GET | connecté | tableau de bord (jointure profil ⟷ journal) |
| `nutrition.water` | POST | connecté | ajouter ou retirer un verre d'eau |
| `nutrition.export` | GET | connecté | télécharger mes repas en CSV |
| `nutrition.profile` | GET/POST | connecté | créer / modifier mon profil |
| `nutrition.profile.delete` | POST | connecté | supprimer mon profil |
| `nutrition.meals` | GET | connecté | journal + filtres (jour, type) + pagination |
| `nutrition.meals.create` / `.edit` | GET/POST | connecté | ajouter / modifier un repas |
| `nutrition.meals.delete` | POST | connecté | supprimer un repas |
| `admin.nutrition` | GET | **admin** | statistiques du module |
| `admin.nutrition.profiles` (+ `.create` `.edit` `.delete`) | GET/POST | **admin** | CRUD de tous les profils |
| `admin.nutrition.meals` (+ `.create` `.edit` `.delete`) | GET/POST | **admin** | CRUD de tous les repas |

## 4. Sécurité et validation

- **PDO** uniquement, requêtes préparées (`Controller::query()`), liaison typée des entiers.
- **MVC** : modèles purs (attributs + getters/setters + `fromArray`), SQL et règles dans les contrôleurs, vues en HTML.
- **CSRF** vérifié automatiquement par le routeur sur tout POST ; suppressions en POST uniquement.
- **Autorisation** par rôle dans la table de routes (`access`), rôle relu en base à chaque requête.
- **XSS** : toute sortie passe par `e()`.
- **Validation double** : JavaScript (`assets/js/validation.js` : `required`, `min/max`, `data-not-future`) et PHP (`Validator`). La validation PHP fait foi.

## 5. Fichiers du module

```
index.php                    contrôleur frontal
app/core/                    routeur, contrôleur de base, validation, CSRF
app/routes/60_nutrition.php  toutes les routes et les menus
app/Controllers/             Nutrition, NutritionProfile, MealLog, Auth
app/Models/                  NutritionalProfileModel, MealLogModel, UserModel, FoodCatalog
app/Views/front/             pages du Front Office
app/Views/back/              pages du Back Office
app/Views/nutrition/         champs de formulaire partagés
assets/                      style et scripts propres au module
commun/                      socle partagé, identique dans les six modules
```

## 6. Tester

```bash
bash tests/nutrition_smoke.sh http://localhost/hippocrates/modules/nutrition/index.php
```

Comptes de démonstration (mot de passe `Hippocrates2026!`) : `karim_b` (perte de poids), `sophie_m` (végétarienne, santé cardiaque), `admin`.
