<?php
declare(strict_types=1);

/**
 * MODULE ACTIVITÉ SPORTIVE : contrôleur frontal (seul fichier appelé par le navigateur).
 */
require_once __DIR__ . '/commun/Hippo.php';
Hippo::init('activite-sportive');

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
// « https: » pour les images : l'administrateur peut donner l'adresse d'une photo en ligne.
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; script-src 'self' 'unsafe-inline'");

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/Security.php';

Hippo::verifierCompte(Database::getConnexion());

$csrfToken       = Security::getCsrfToken();
$currentUsername = (string)($_SESSION['username'] ?? '');
$currentRole     = (string)($_SESSION['role'] ?? '');
$userId          = Security::currentUserId();
$pageTitle       = 'Hippocrates';

// Messages flash : extraits une seule fois puis effacés de la session.
$errors   = $_SESSION['hippocrates_errors'] ?? [];
$old      = $_SESSION['hippocrates_old'] ?? [];
$success  = $_SESSION['hippocrates_success'] ?? '';
unset($_SESSION['hippocrates_errors'], $_SESSION['hippocrates_old'], $_SESSION['hippocrates_success']);
if (!is_array($errors)) {
    $errors = [];
}
if (!is_array($old)) {
    $old = [];
}
$routeHandled = false;

$action = $_GET['action'] ?? 'home';
if (!is_string($action) || $action === '') {
    $action = 'home';
}

// Page d'accueil selon le rôle.
if ($action === 'home') {
    $destination = match ($currentRole) {
        'admin'                 => 'mod6_admin_sports',
        'professionnel'         => 'mod6_admin_events',
        'user'                  => 'mod6_dashboard',
        default                 => 'mod6_sports',
    };
    header('Location: index.php?action=' . $destination);
    exit;
}

foreach (glob(__DIR__ . '/routes/*.php') ?: [] as $routeFile) {
    require $routeFile;
    if ($routeHandled) {
        break;
    }
}

if (!$routeHandled) {
    http_response_code(404);
    Hippo::message('Page introuvable', 'Cette page n\'existe pas dans le module Activité sportive.');
}
