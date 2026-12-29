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
    case 'grv_login':
        if (Security::isAuthenticated() || Hippo::estInstalle('utilisateurs')) {
            header('Location: ' . (Security::isAuthenticated() ? 'index.php?action=home' : Hippo::urlConnexion('grv_login')));
            exit;
        }
        $pageTitle = 'Connexion — Hippocrates G.RV';
        require __DIR__ . '/../views/front/login.php';
        $routeHandled = true;
        break;

    case 'grv_login_submit':
        AuthController::login();
        $routeHandled = true;
        break;

    case 'grv_register':
        if (Security::isAuthenticated() || Hippo::estInstalle('utilisateurs')) {
            header('Location: ' . (Security::isAuthenticated() ? 'index.php?action=home' : Hippo::urlInscription('grv_register')));
            exit;
        }
        $pageTitle = 'Créer un compte — Hippocrates';
        require __DIR__ . '/../views/front/register.php';
        $routeHandled = true;
        break;

    case 'grv_register_submit':
        AuthController::register();
        break;

    case 'grv_admin_accounts':
        Security::requireRole('admin');
        $pageTitle = 'Administrateurs - Administration';
        $admins = AuthController::admins();
        require __DIR__ . '/../views/back/admin_accounts.php';
        $routeHandled = true;
        break;

    case 'grv_admin_account_create':
        AuthController::createAdmin();
        break;

    case 'grv_logout':
        AuthController::logout();
        $routeHandled = true;
        break;
}
