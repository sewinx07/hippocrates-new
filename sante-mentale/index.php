<?php
declare(strict_types=1);

/**
 * MODULE SANTÉ MENTALE : contrôleur frontal (seul fichier appelé par le navigateur).
 */
require_once __DIR__ . '/commun/Hippo.php';
Hippo::init('sante-mentale');

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; script-src 'self' 'unsafe-inline'");

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/Security.php';

Hippo::verifierCompte(Database::getConnexion());

$csrfToken       = Security::getCsrfToken();
$currentUsername = (string)($_SESSION['username'] ?? '');
$currentRole     = (string)($_SESSION['role'] ?? '');
$userId          = Security::currentUserId();
$pageTitle       = 'Hippocrates — Santé mentale';

// Messages flash : extraits une seule fois puis effacés de la session.
$errors  = $_SESSION['hippocrates_errors'] ?? [];
$old     = $_SESSION['hippocrates_old'] ?? [];
$success = $_SESSION['hippocrates_success'] ?? '';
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

// Redirection centrale selon le rôle.
if ($action === 'home') {
    if (Security::isAuthenticated()) {
        $destination = $currentRole === 'admin' ? 'mh_admin' : 'mh_front';
    } else {
        $destination = 'mh_login';
    }
    header('Location: index.php?action=' . $destination);
    exit;
}

// Auto-chargement des routeurs du module.
foreach (glob(__DIR__ . '/routes/*.php') ?: [] as $routeFile) {
    require $routeFile;
    if ($routeHandled) {
        break;
    }
}

if (!$routeHandled) {
    http_response_code(404);
    Hippo::message('Page introuvable', 'Cette page n\'existe pas dans le module Santé mentale.');
}
