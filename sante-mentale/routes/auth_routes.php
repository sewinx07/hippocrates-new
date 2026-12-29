<?php
declare(strict_types=1);

/**
 * Routes d'authentification.
 * Fichier chargé automatiquement par index.php (routes/*.php).
 */
if ($routeHandled) {
    return;
}

require_once __DIR__ . '/../controllers/AuthController.php';

switch ($action) {
    case 'mh_login':
        if (Security::isAuthenticated() || Hippo::estInstalle('utilisateurs')) {
            header('Location: ' . (Security::isAuthenticated() ? 'index.php?action=home' : Hippo::urlConnexion('mh_login')));
            exit;
        }
        $pageTitle = 'Connexion — Hippocrates Santé mentale';
        require __DIR__ . '/../views/front/login.php';
        $routeHandled = true;
        break;

    case 'mh_register':
        if (Security::isAuthenticated() || Hippo::estInstalle('utilisateurs')) {
            header('Location: ' . (Security::isAuthenticated() ? 'index.php?action=home' : Hippo::urlInscription('mh_register')));
            exit;
        }
        $pageTitle = 'Inscription — Hippocrates Santé mentale';
        require __DIR__ . '/../views/front/register.php';
        $routeHandled = true;
        break;

    case 'mh_register_submit':
        AuthController::register();
        $routeHandled = true;
        break;

    case 'mh_login_submit':
        AuthController::login();
        $routeHandled = true;
        break;

    case 'mh_logout':
        AuthController::logout();
        $routeHandled = true;
        break;
}
