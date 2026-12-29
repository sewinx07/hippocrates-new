<?php
declare(strict_types=1);

/**
 * Routes du module Santé mentale.
 * Préfixe réservé : « mh_ ».
 */
if ($routeHandled) {
    return;
}

require_once __DIR__ . '/../controllers/MentalHealthController.php';
require_once __DIR__ . '/../controllers/NotificationController.php';

switch ($action) {
    /* ---------------- Notifications (journal d'activité, JSON) ---------------- */
    case 'mh_notifications':
        NotificationController::sendJson();
        $routeHandled = true;
        break;

    case 'mh_notifications_read':
        NotificationController::markRead();
        $routeHandled = true;
        break;

    /* ---------------- Front Office : données de l'utilisateur connecté ---------------- */
    case 'mh_front':
        Security::requireAuth();
        $pageTitle = 'Mon journal d\'humeur — Hippocrates';
        $moods     = MentalHealthController::myMoodEntries(Security::currentUserId());
        $suivi     = MentalHealthController::summary($moods);
        require __DIR__ . '/../views/front/front_moods.php';
        $routeHandled = true;
        break;

    case 'mh_front_exercises':
        Security::requireAuth();
        $pageTitle = 'Mes exercices d\'activité — Hippocrates';
        $exercises = MentalHealthController::myExercises(Security::currentUserId());
        require __DIR__ . '/../views/front/front_exercises.php';
        $routeHandled = true;
        break;

    case 'mh_breathing':
        $pageTitle = 'Respiration guidée — Hippocrates';
        require __DIR__ . '/../views/front/breathing.php';
        $routeHandled = true;
        break;

    case 'mh_export':
        MentalHealthController::exportCsv();
        exit;

    case 'mh_mood_create':
        MentalHealthController::createMood(false);
        $routeHandled = true;
        break;

    case 'mh_mood_update':
        MentalHealthController::updateMood(false);
        $routeHandled = true;
        break;

    case 'mh_mood_delete':
        MentalHealthController::deleteMood(false);
        $routeHandled = true;
        break;

    case 'mh_exercise_create':
        MentalHealthController::createExercise(false);
        $routeHandled = true;
        break;

    case 'mh_exercise_update':
        MentalHealthController::updateExercise(false);
        $routeHandled = true;
        break;

    case 'mh_exercise_delete':
        MentalHealthController::deleteExercise(false);
        $routeHandled = true;
        break;

    /* ---------------- Back Office : toutes les données (admin) ---------------- */
    case 'mh_admin':
        Security::requireRole('admin');
        $pageTitle = 'Journal d\'humeur — Administration';
        $moods     = MentalHealthController::allMoodEntries();
        $users     = MentalHealthController::allUsers();
        require __DIR__ . '/../views/back/admin_moods.php';
        $routeHandled = true;
        break;

    case 'mh_admin_exercises':
        Security::requireRole('admin');
        $pageTitle = 'Exercices d\'activité — Administration';
        $exercises = MentalHealthController::allExercises();
        $users     = MentalHealthController::allUsers();
        require __DIR__ . '/../views/back/admin_exercises.php';
        $routeHandled = true;
        break;

    case 'mh_admin_mood_create':
        MentalHealthController::createMood(true);
        $routeHandled = true;
        break;

    case 'mh_admin_mood_update':
        MentalHealthController::updateMood(true);
        $routeHandled = true;
        break;

    case 'mh_admin_mood_delete':
        MentalHealthController::deleteMood(true);
        $routeHandled = true;
        break;

    case 'mh_admin_exercise_create':
        MentalHealthController::createExercise(true);
        $routeHandled = true;
        break;

    case 'mh_admin_exercise_update':
        MentalHealthController::updateExercise(true);
        $routeHandled = true;
        break;

    case 'mh_admin_exercise_delete':
        MentalHealthController::deleteExercise(true);
        $routeHandled = true;
        break;
}
