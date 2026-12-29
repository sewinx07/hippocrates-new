<?php
declare(strict_types=1);

/**
 * MODULE PROFIL SANTÉ ET CONSULTATIONS : contrôleur frontal (seul fichier appelé par le navigateur).
 */
require_once __DIR__ . '/commun/Hippo.php';
Hippo::init('profil-sante');

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; script-src 'self' 'unsafe-inline'");

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/Security.php';
Hippo::verifierCompte(Database::getConnexion());

$csrfToken       = Security::csrfToken();
$currentUserId   = Security::currentUserId();
$currentUsername = Security::currentUsername();
$currentRole     = Security::currentRole();

$errors  = $_SESSION['hippocrates_errors'] ?? [];
$old     = $_SESSION['hippocrates_old'] ?? [];
$success = $_SESSION['hippocrates_success'] ?? '';
unset($_SESSION['hippocrates_errors'], $_SESSION['hippocrates_old'], $_SESSION['hippocrates_success']);

/** Page d'accueil du module selon le rôle. */
$accueil = $currentUserId > 0
    ? match ($currentRole) {
        'admin'         => 'mod1_admin_consultations',
        'professionnel' => 'mod1_pro_consultations',
        default         => 'mod1_profile',
    }
    : 'mod1_login';

$action = isset($_GET['action']) && is_string($_GET['action']) ? trim($_GET['action']) : '';
if ($action === '') {
    header('Location: index.php?action=' . $accueil);
    exit;
}

$routeHandled = false;
foreach (glob(__DIR__ . '/routes/*_routes.php') ?: [] as $routeFile) {
    require $routeFile;
    if ($routeHandled) {
        break;
    }
}

if (!$routeHandled) {
    http_response_code(404);
    Hippo::message('Page introuvable', 'Cette page n\'existe pas dans le module Profil santé et consultations.');
}
