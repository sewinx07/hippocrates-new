#!/usr/bin/env bash
# tests/nutrition_smoke.sh - test de bout en bout du module Nutrition (serveur et base déjà lancés).
# Usage : bash tests/nutrition_smoke.sh http://localhost/hippocrates/modules/nutrition/index.php
cd "$(dirname "$0")/.." || exit 1
# Le module doit être lancé et database.sql importé. Le test utilise les comptes de démonstration, puis remet leurs données en place.
export BASE="${1:-http://127.0.0.1:8206/index.php}"; source tests/lib.sh
PASS=0; FAIL=0
ok() { # ok "libellé" "valeur obtenue" "motif attendu (regex)"
    if echo "$2" | grep -Eq "$3"; then PASS=$((PASS+1)); echo "  ✔ $1"; else FAIL=$((FAIL+1)); echo "  ✘ $1  (obtenu : $(echo "$2" | head -c 150))"; fi; }
D=$(date -d '-20 days' +%Y-%m-%d)

K=$(mktemp); S=$(mktemp); A=$(mktemp); ANON=$(mktemp)
login $K karim_b 'Hippocrates2026!' >/dev/null
login $S sophie_m 'Hippocrates2026!' >/dev/null
login $A admin 'Hippocrates2026!' >/dev/null

echo "== Accès et autorisations"
ok "anonyme → redirigé vers la connexion"          "$(code $ANON nutrition)" "^302$"
ok "utilisateur : tableau de bord nutrition"       "$(code $K nutrition)" "^200$"
ok "utilisateur → BO profils interdit (403)"       "$(code $K admin.nutrition.profiles)" "^403$"
ok "utilisateur → BO repas interdit (403)"         "$(code $K admin.nutrition.meals)" "^403$"
ok "admin : BO profils"                            "$(code $A admin.nutrition.profiles)" "^200$"
ok "POST sans jeton CSRF refusé (419)"             "$(curl -s -o /dev/null -w '%{http_code}' -b $K -X POST --data 'food_name=x' "$BASE?action=nutrition.meals.create")" "^419$"
ok "GET sur route POST-only refusé (405)"          "$(code $K nutrition.meals.delete)" "^405$"

echo "== Tableau de bord (jointure profil ⟷ journal)"
P=$(page $K nutrition)
ok "profil : objectif affiché"                     "$P" "Perte de poids"
ok "bilan du jour (objectif 1900 kcal)"            "$P" "1900 kcal"
ok "graphique des 7 jours présent"                 "$P" 'kcal-chart'
ok "conseils personnalisés"                        "$P" "Conseils personnalis"

echo "== CRUD journal des repas (Front)"
ok "création valide → redirection"                 "$(post $K nutrition.meals.create "eaten_at=${D}T12:00&meal_type=lunch&food_type=meat&food_name=Poulet+riz&total_calories=650&notes=test")" "^302 .*nutrition.meals"
ok "repas visible dans la liste (filtre du jour)"  "$(page $K "nutrition.meals&date=$D")" "Poulet riz"
ok "calories hors limites refusées"                "$(postbody $K nutrition.meals.create "eaten_at=${D}T19:00&meal_type=dinner&food_type=meat&food_name=Test&total_calories=99999")" "comprises entre 0 et 3000"
ok "date future refusée"                           "$(postbody $K nutrition.meals.create "eaten_at=2099-01-01T12:00&meal_type=dinner&food_type=meat&food_name=Test&total_calories=100")" "futur"
ok "date > 30 jours refusée"                       "$(postbody $K nutrition.meals.create "eaten_at=2020-01-01T12:00&meal_type=dinner&food_type=meat&food_name=Test&total_calories=100")" "30 derniers jours"
ok "2e déjeuner le même jour refusé (R3)"          "$(postbody $K nutrition.meals.create "eaten_at=${D}T13:00&meal_type=lunch&food_type=fish&food_name=Autre&total_calories=300")" "déjà enregistré"
ok "type de repas inventé refusé (R4)"             "$(postbody $K nutrition.meals.create "eaten_at=${D}T19:00&meal_type=hack&food_type=meat&food_name=Test&total_calories=100")" "non autorisé"
ok "nom vide refusé"                               "$(postbody $K nutrition.meals.create "eaten_at=${D}T19:00&meal_type=dinner&food_type=meat&food_name=&total_calories=100")" "obligatoire"
ID=$(page $K "nutrition.meals&date=$D" | grep -o 'action=nutrition.meals.edit&amp;id=[0-9]*' | head -1 | grep -o '[0-9]*$')
ok "formulaire de modification"                    "$(page $K "nutrition.meals.edit&id=$ID")" "Modifier le repas"
ok "modification → redirection"                    "$(post $K "nutrition.meals.edit&id=$ID" "eaten_at=${D}T12:30&meal_type=lunch&food_type=fish&food_name=Saumon&total_calories=700")" "^302"
ok "modification enregistrée"                      "$(page $K "nutrition.meals&date=$D")" "Saumon"
ok "filtre par jour"                               "$(page $K "nutrition.meals&date=$D")" "Total du"
ok "injection SQL dans un filtre neutralisée"      "$(code $K "nutrition.meals&date=%27%20OR%201%3D1--")" "^200$"

echo "== Propriété des données"
SID=$(page $S nutrition.meals | grep -o 'action=nutrition.meals.edit&amp;id=[0-9]*' | head -1 | grep -o '[0-9]*$')
ok "Karim ne peut pas modifier un repas de Sophie"  "$(code $K "nutrition.meals.edit&id=$SID")" "^404$"
ok "Karim ne peut pas supprimer un repas de Sophie" "$(post $K "nutrition.meals.delete&id=$SID" "")" "^404"

echo "== Règles avancées"
ok "R5 : viande pour une végétarienne → avertissement" "$(curl -s -L -b $S -c $S -X POST --data "csrf_token=$(csrf $S)&eaten_at=${D}T20:00&meal_type=dinner&food_type=meat&food_name=Steak&total_calories=500" "$BASE?action=nutrition.meals.create")" "pas compatible avec votre régime"
ok "R6 : dépassement de l'objectif du jour"        "$(curl -s -L -b $S -c $S -X POST --data "csrf_token=$(csrf $S)&eaten_at=${D}T16:00&meal_type=snack&food_type=sweets&food_name=Gateau&total_calories=2900" "$BASE?action=nutrition.meals.create")" "Objectif dépassé"
ok "suppression → redirection"                     "$(post $K "nutrition.meals.delete&id=$ID" "")" "^302"

echo "== CRUD profil nutritionnel (Front)"
ok "recommandation Mifflin-St Jeor affichée"       "$(page $K nutrition.profile)" "Recommandation calorique.*kcal|Utiliser"
ok "préremplissage depuis une recommandation"      "$(page $K 'nutrition.profile&objective=muscle_gain&calories=2900')" 'value="2900"'
ok "calories < 800 refusées"                       "$(postbody $K nutrition.profile "objective=weight_loss&diet=vegan&calories_per_day=300")" "comprises entre 800 et 6000"
ok "objectif inventé refusé"                       "$(postbody $K nutrition.profile "objective=hack&diet=vegan&calories_per_day=2000")" "non autorisé"
ok "mise à jour du profil"                         "$(post $K nutrition.profile "objective=muscle_gain&diet=mediterranean&calories_per_day=2600")" "^302"
ok "profil mis à jour visible"                     "$(page $K nutrition)" "Prise de masse.*|2600 kcal"
ok "suppression du profil"                         "$(post $K nutrition.profile.delete "")" "^302"
ok "recréation (un seul profil par utilisateur)"   "$(post $K nutrition.profile "objective=maintenance&diet=omnivore&calories_per_day=2200")" "^302"

echo "== Back Office"
ok "liste des profils + filtre"                    "$(page $A 'admin.nutrition.profiles&objective=heart_health')" "Sophie"
ok "création : doublon refusé (R1)"                "$(postbody $A admin.nutrition.profiles.create "user_id=4&objective=maintenance&diet=vegan&calories_per_day=2000")" "possède déjà"
ok "création pour un autre utilisateur"            "$(post $A admin.nutrition.profiles.create "user_id=6&objective=general_wellbeing&diet=halal&calories_per_day=2300")" "^302"
PID=$(page $A 'admin.nutrition.profiles&q=ines_t' | grep -o 'profiles.edit&amp;id=[0-9]*' | head -1 | grep -o '[0-9]*$')
ok "modification d'un profil"                      "$(post $A "admin.nutrition.profiles.edit&id=$PID" "objective=maintenance&diet=keto&calories_per_day=1800")" "^302"
ok "suppression d'un profil"                       "$(post $A "admin.nutrition.profiles.delete&id=$PID" "")" "^302"
ok "liste du journal (admin) + recherche"          "$(page $A 'admin.nutrition.meals&q=karim')" "Poulet|Saumon|Flocons"
ok "création d'un repas par l'admin"               "$(post $A admin.nutrition.meals.create "user_id=6&eaten_at=${D}T08:00&meal_type=breakfast&food_type=dairy&food_name=Lait&total_calories=150")" "^302"
MID=$(page $A 'admin.nutrition.meals&q=ines_t' | grep -o 'meals.edit&amp;id=[0-9]*' | head -1 | grep -o '[0-9]*$')
ok "modification d'un repas par l'admin"           "$(post $A "admin.nutrition.meals.edit&id=$MID" "eaten_at=${D}T08:30&meal_type=breakfast&food_type=dairy&food_name=Lait+chaud&total_calories=170")" "^302"
ok "suppression d'un repas par l'admin"            "$(post $A "admin.nutrition.meals.delete&id=$MID" "")" "^302"
ok "menu Nutrition dans la barre latérale"         "$(page $A admin.nutrition)" "Profils nutritionnels"
ok "XSS : le HTML saisi est échappé"               "$(post $K nutrition.meals.create "eaten_at=${D}T19:00&meal_type=dinner&food_type=other&food_name=%3Cscript%3Ealert(1)%3C%2Fscript%3E&total_calories=10" >/dev/null; page $K "nutrition.meals&date=$D")" "&lt;script&gt;"

echo "== Remise en place des données de démonstration"
for J in $K $S; do for M in $(page $J "nutrition.meals&date=$D" | grep -o 'action=nutrition.meals.edit&amp;id=[0-9]*' | grep -o '[0-9]*$' | sort -u); do post $J "nutrition.meals.delete&id=$M" "" >/dev/null; done; done
ok "profil de Karim rétabli"                       "$(post $K nutrition.profile "objective=weight_loss&diet=omnivore&calories_per_day=1900")" "^302"

echo; echo "Résultat : $PASS réussis, $FAIL échecs"
[ "$FAIL" -eq 0 ]
