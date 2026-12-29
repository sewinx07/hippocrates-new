<?php
/**
 * app/routes/60_nutrition.php - Routes du module NUTRITION.
 * Entités : profil nutritionnel (nutritional_profiles) + journal des repas (meal_logs).
 */
return [
    'module' => 'nutrition',

    'routes' => [
        // ---------- Accueil et connexion du module (utilisée quand il est installé seul) ----------
        'home'     => ['controller' => 'NutritionController', 'method' => 'home',     'access' => 'public'],
        'login'    => ['controller' => 'AuthController',      'method' => 'login',    'verbs' => ['GET', 'POST'], 'access' => 'guest'],
        'register' => ['controller' => 'AuthController',      'method' => 'register', 'verbs' => ['GET', 'POST'], 'access' => 'guest'],
        'logout'   => ['controller' => 'AuthController',      'method' => 'logout',   'verbs' => ['POST'],        'access' => 'auth'],

        // ---------- FRONT OFFICE (utilisateur connecté, données personnelles uniquement) ----------
        'nutrition'                => ['controller' => 'NutritionController',        'method' => 'index',   'access' => 'auth'],
        'nutrition.water'          => ['controller' => 'NutritionController',        'method' => 'water',   'verbs' => ['POST'],        'access' => 'auth'],
        'nutrition.export'         => ['controller' => 'MealLogController',          'method' => 'export',  'access' => 'auth'],
        'nutrition.profile'        => ['controller' => 'NutritionProfileController', 'method' => 'form',    'verbs' => ['GET', 'POST'], 'access' => 'auth'],
        'nutrition.profile.delete' => ['controller' => 'NutritionProfileController', 'method' => 'delete',  'verbs' => ['POST'],        'access' => 'auth'],
        'nutrition.meals'          => ['controller' => 'MealLogController',          'method' => 'index',   'access' => 'auth'],
        'nutrition.meals.create'   => ['controller' => 'MealLogController',          'method' => 'create',  'verbs' => ['GET', 'POST'], 'access' => 'auth'],
        'nutrition.meals.edit'     => ['controller' => 'MealLogController',          'method' => 'edit',    'verbs' => ['GET', 'POST'], 'access' => 'auth'],
        'nutrition.meals.delete'   => ['controller' => 'MealLogController',          'method' => 'delete',  'verbs' => ['POST'],        'access' => 'auth'],

        // ---------- BACK OFFICE (administrateur) ----------
        'admin.nutrition'                 => ['controller' => 'NutritionController',        'method' => 'admin',       'access' => [ROLE_ADMIN]],
        'admin.nutrition.profiles'        => ['controller' => 'NutritionProfileController', 'method' => 'adminIndex',  'access' => [ROLE_ADMIN]],
        'admin.nutrition.profiles.create' => ['controller' => 'NutritionProfileController', 'method' => 'adminCreate', 'verbs' => ['GET', 'POST'], 'access' => [ROLE_ADMIN]],
        'admin.nutrition.profiles.edit'   => ['controller' => 'NutritionProfileController', 'method' => 'adminEdit',   'verbs' => ['GET', 'POST'], 'access' => [ROLE_ADMIN]],
        'admin.nutrition.profiles.delete' => ['controller' => 'NutritionProfileController', 'method' => 'adminDelete', 'verbs' => ['POST'],        'access' => [ROLE_ADMIN]],
        'admin.nutrition.meals'           => ['controller' => 'MealLogController',          'method' => 'adminIndex',  'access' => [ROLE_ADMIN]],
        'admin.nutrition.meals.create'    => ['controller' => 'MealLogController',          'method' => 'adminCreate', 'verbs' => ['GET', 'POST'], 'access' => [ROLE_ADMIN]],
        'admin.nutrition.meals.edit'      => ['controller' => 'MealLogController',          'method' => 'adminEdit',   'verbs' => ['GET', 'POST'], 'access' => [ROLE_ADMIN]],
        'admin.nutrition.meals.delete'    => ['controller' => 'MealLogController',          'method' => 'adminDelete', 'verbs' => ['POST'],        'access' => [ROLE_ADMIN]],
    ],

    'menu' => [
        'front' => [
            ['action' => 'nutrition',       'label' => 'Ma nutrition',      'icon' => 'food', 'roles' => 'auth', 'order' => 10, 'also' => []],
            ['action' => 'nutrition.meals', 'label' => 'Journal des repas', 'icon' => 'book', 'roles' => 'auth', 'order' => 20, 'also' => ['nutrition.meals.create', 'nutrition.meals.edit']],
            ['action' => 'nutrition.profile', 'label' => 'Mon profil',      'icon' => 'user', 'roles' => 'auth', 'order' => 30, 'also' => []],
            ['action' => 'admin.nutrition', 'label' => 'Administration',    'icon' => 'grid', 'roles' => [ROLE_ADMIN], 'order' => 90, 'also' => []],
        ],
        'back' => [
            ['action' => 'admin.nutrition',          'label' => 'Tableau de bord',       'icon' => 'grid', 'roles' => [ROLE_ADMIN], 'order' => 10, 'group' => 'Nutrition', 'also' => []],
            ['action' => 'admin.nutrition.profiles', 'label' => 'Profils nutritionnels', 'icon' => 'user', 'roles' => [ROLE_ADMIN], 'order' => 20, 'group' => 'Nutrition', 'also' => ['admin.nutrition.profiles.create', 'admin.nutrition.profiles.edit']],
            ['action' => 'admin.nutrition.meals',    'label' => 'Journal des repas',     'icon' => 'book', 'roles' => [ROLE_ADMIN], 'order' => 30, 'group' => 'Nutrition', 'also' => ['admin.nutrition.meals.create', 'admin.nutrition.meals.edit']],
            ['action' => 'nutrition',                'label' => 'Voir le site',          'icon' => 'home', 'roles' => [ROLE_ADMIN], 'order' => 90, 'group' => 'Navigation', 'also' => []],
        ],
    ],
];
