<?php
declare(strict_types=1);

/**
 * MODULE RENDEZ-VOUS : contrôleur frontal (seul fichier appelé par le navigateur).
 */
require_once __DIR__ . '/commun/Hippo.php';
Hippo::init('rendez-vous');

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https://tile.openstreetmap.org; script-src 'self' 'unsafe-inline'");

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/Security.php';
require_once __DIR__ . '/config/Validator.php';

if (!function_exists('h')) {
    function h(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

Hippo::verifierCompte(Database::getConnexion());

$csrfToken       = Security::getCsrfToken();
$currentUsername = (string)($_SESSION['username'] ?? '');
$currentRole     = (string)($_SESSION['role'] ?? '');
$userId          = Security::currentUserId();
$pageTitle       = 'Rendez-vous - Hippocrates';

// Flash messages (compat + toasts)
$errors  = $_SESSION['hippocrates_errors'] ?? [];
$old     = $_SESSION['hippocrates_old'] ?? [];
$success = $_SESSION['hippocrates_success'] ?? '';
$toasts  = Security::pullToasts();
// Erreurs de validation par champ (renseignées par les contrôleurs PHP, affichées sous chaque champ).
$formErrors = is_array($_SESSION['hippocrates_field_errors'] ?? null) ? $_SESSION['hippocrates_field_errors'] : [];
unset($_SESSION['hippocrates_field_errors']);
if (!function_exists('fe')) {
    function fe(string $key): string
    {
        global $formErrors;
        return '<span class="field-error" role="alert">' . h($formErrors[$key] ?? '') . '</span>';
    }
}
unset($_SESSION['hippocrates_errors'], $_SESSION['hippocrates_old'], $_SESSION['hippocrates_success']);
if (!is_array($errors)) {
    $errors = [];
}
if (!is_array($old)) {
    $old = [];
}
// Les anciens messages sont affichés comme les autres notifications.
if ($success !== '') {
    $toasts[] = ['type' => 'success', 'title' => 'Succès', 'message' => (string)$success];
    $success = '';
}
foreach ($errors as $err) {
    $toasts[] = ['type' => 'error', 'title' => 'Erreur', 'message' => (string)$err];
}

$routeHandled = false;

$action = $_GET['action'] ?? 'home';
if (!is_string($action) || $action === '') {
    $action = 'home';
}
$_GET['action'] = $action;

foreach (glob(__DIR__ . '/routes/*.php') ?: [] as $routeFile) {
    require $routeFile;
    if ($routeHandled) {
        break;
    }
}

if (!$routeHandled) {
    http_response_code(404);
    Hippo::message('Page introuvable', 'Cette page n\'existe pas dans le module Rendez-vous.');
}
