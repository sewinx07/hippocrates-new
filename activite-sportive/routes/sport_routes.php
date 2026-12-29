<?php
declare(strict_types=1);

/**
 * Routes Activité Sportive.
 * Fichier chargé automatiquement par index.php (routes/*.php).
 * Ce routeur ne traite que les actions prefixees par "mod6_".
 */
if ($routeHandled) {
    return;
}

require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/SportController.php';
require_once __DIR__ . '/../controllers/SportEventController.php';
require_once __DIR__ . '/../controllers/SportsActivityController.php';

switch ($action) {
    /* ------------------ Connexion (utilisée quand le module Utilisateurs est absent) ------------------ */
    case 'mod6_login':
    case 'mod6_register':
        if (Security::isAuthenticated() || Hippo::estInstalle('utilisateurs')) {
            header('Location: ' . (Security::isAuthenticated() ? 'index.php?action=home'
                : ($action === 'mod6_login' ? Hippo::urlConnexion('mod6_login') : Hippo::urlInscription('mod6_register'))));
            exit;
        }
        $pageTitle = ($action === 'mod6_login' ? 'Connexion' : 'Inscription') . ' - Hippocrates';
        require __DIR__ . '/../views/front/' . ($action === 'mod6_login' ? 'login' : 'register') . '.php';
        $routeHandled = true;
        break;

    case 'mod6_login_submit':
        AuthController::login();
        break;

    case 'mod6_register_submit':
        AuthController::register();
        break;

    case 'mod6_logout':
        AuthController::logout();
        break;

    /* ------------------ Front Office : Dashboard ------------------ */
    case 'mod6_dashboard':
        Security::requireAuth();
        $pageTitle = 'Activité Sportive - Hippocrates';
        $userId = Security::currentUserId();
        $stats = SportsActivityController::statsForUser($userId);
        $progress = SportsActivityController::weeklyProgress($userId);
        // Seulement les événements qui n'ont pas encore eu lieu.
        $upcomingRegistered = array_values(array_filter(SportEventController::myRegisteredEvents($userId),
            static fn (array $e): bool => strtotime((string)$e['event_date']) >= time() && $e['event_status'] !== 'cancelled'));
        $availableSportsCount = SportController::countSports();
        $upcomingCount = SportEventController::countUpcomingForUser($userId);
        $sports = SportController::allSports();
        require __DIR__ . '/../views/front/dashboard.php';
        $routeHandled = true;
        break;

    /* ------------------ Part 1 : Catalogue des sports ------------------ */
    case 'mod6_sports':
        $pageTitle = 'Activités sportives - Hippocrates';
        $search = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
        $category = isset($_GET['category']) ? trim((string)$_GET['category']) : '';
        $difficulty = isset($_GET['difficulty']) ? trim((string)$_GET['difficulty']) : '';
        $sports = SportController::allSports($search, $category, $difficulty);
        require __DIR__ . '/../views/front/sports.php';
        $routeHandled = true;
        break;

    /* ------------------ Part 2 : Événements sportifs ------------------ */
    case 'mod6_events':
        $pageTitle = 'Événements sportifs - Hippocrates';
        $sportFilter = isset($_GET['sport_id']) ? (int)$_GET['sport_id'] : 0;
        $events = SportEventController::upcomingEvents($sportFilter > 0 ? $sportFilter : null);
        $sports = SportController::allSports();
        $myRegistrations = SportEventController::myRegisteredEvents(Security::currentUserId());
        $registeredEventIds = array_map(static fn(array $r): int => (int)$r['id'], $myRegistrations);
        require __DIR__ . '/../views/front/events.php';
        $routeHandled = true;
        break;

    case 'mod6_event_details':
        $eventId = (int)($_GET['id'] ?? 0);
        $event = $eventId > 0 ? SportEventController::find($eventId) : null;
        if ($event === null) {
            http_response_code(404);
            $_SESSION['hippocrates_errors'] = ['Événement introuvable.'];
            header('Location: index.php?action=mod6_events');
            exit;
        }
        $pageTitle = 'Détails événement - Hippocrates';
        $isRegistered = SportEventController::isRegistered($eventId, Security::currentUserId());
        $participants = SportEventController::participants($eventId);
        require __DIR__ . '/../views/front/event_details.php';
        $routeHandled = true;
        break;

    case 'mod6_register_event':
        SportEventController::register();
        break;

    case 'mod6_cancel_registration':
        SportEventController::cancelRegistration();
        break;

    /* ------------------ Part 3 : Suivi personnel ------------------ */
    case 'mod6_my_activities':
        Security::requireAuth();
        $pageTitle = 'Mes activités sportives - Hippocrates';
        $userId = Security::currentUserId();
        $activities = SportsActivityController::forUser($userId);
        $progress = SportsActivityController::weeklyProgress($userId);
        $stats = SportsActivityController::statsForUser($userId);
        $sports = SportController::allSports();
        $editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
        $editActivity = $editId > 0 ? SportsActivityController::findForUser($editId, $userId) : null;
        require __DIR__ . '/../views/front/my_activities.php';
        $routeHandled = true;
        break;

    case 'mod6_export':
        SportsActivityController::exportCsv();
        exit;

    case 'mod6_add_activity':
        SportsActivityController::create();
        break;

    case 'mod6_edit_activity':
        SportsActivityController::update();
        break;

    case 'mod6_delete_activity':
        SportsActivityController::delete();
        break;

    /* ------------------ Back Office / Pro : Sports ------------------ */
    case 'mod6_admin_sports':
        Security::requireAnyRole('admin', 'professionnel');
        $pageTitle = 'Gestion des activités sportives - Hippocrates';
        $sports = SportController::allSports();
        require __DIR__ . '/../views/back/admin_sports.php';
        $routeHandled = true;
        break;

    case 'mod6_sport_create':
        SportController::create();
        break;

    case 'mod6_sport_update':
        SportController::update();
        break;

    case 'mod6_sport_delete':
        SportController::delete();
        break;

    /* ------------------ Back Office / Pro : Événements ------------------ */
    case 'mod6_admin_events':
        Security::requireAnyRole('admin', 'professionnel');
        $pageTitle = 'Gestion des événements sportifs - Hippocrates';
        $events = SportEventController::allEvents();
        $sports = SportController::allSports();
        $participantsEventId = isset($_GET['participants']) ? (int)$_GET['participants'] : 0;
        $participantsEvent = $participantsEventId > 0 ? SportEventController::find($participantsEventId) : null;
        $participants = $participantsEvent ? SportEventController::participants($participantsEventId) : [];
        require __DIR__ . '/../views/back/admin_events.php';
        $routeHandled = true;
        break;

    case 'mod6_event_create':
        SportEventController::create();
        break;

    case 'mod6_event_update':
        SportEventController::update();
        break;

    case 'mod6_event_delete':
        SportEventController::delete();
        break;

    case 'mod6_admin_cancel_registration':
        SportEventController::adminCancelRegistration();
        break;
}
