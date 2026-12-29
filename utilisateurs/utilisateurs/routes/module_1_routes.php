<?php
declare(strict_types=1);

/**
 * MODULE UTILISATEURS : connexion, compte personnel et gestion des utilisateurs (admin).
 */
if ($routeHandled) {
    return;
}

require_once __DIR__ . '/../controllers/UserSecurityController.php';

/** Une personne déjà connectée n'a rien à faire sur les pages de connexion et d'inscription. */
$dejaConnecte = static function () use ($accueil): void {
    if (Security::currentUserId() > 0) {
        unset($_SESSION['retour_module']);
        header('Location: index.php?action=' . $accueil);
        exit;
    }
};

switch ($action) {
    /* ------------------ Authentification ------------------ */
    case 'mod1_login':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            UserSecurityController::login();
        }
        UserSecurityController::memoriserRetour();
        $dejaConnecte();
        $pageTitle = 'Connexion — Hippocrates';
        $viewMode  = 'login';
        require __DIR__ . '/../views/front/auth.php';
        $routeHandled = true;
        break;

    case 'mod1_register':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            UserSecurityController::register();
        }
        UserSecurityController::memoriserRetour();
        $dejaConnecte();
        $pageTitle = 'Inscription — Hippocrates';
        $viewMode  = 'register';
        require __DIR__ . '/../views/front/auth.php';
        $routeHandled = true;
        break;

    case 'mod1_logout':
        UserSecurityController::logout();
        break;

    /* ------------------ Mon compte (tous les rôles) ------------------ */
    case 'mod1_account':
        Security::requireAuth();
        $pageTitle = 'Mon compte — Hippocrates';
        $user      = UserSecurityController::findUser(Security::currentUserId());
        require __DIR__ . '/../views/front/account.php';
        $routeHandled = true;
        break;

    case 'mod1_account_save':
        UserSecurityController::updateAccount();
        break;

    case 'mod1_password_save':
        UserSecurityController::changePassword();
        break;

    /* ------------------ BACK OFFICE ADMIN : utilisateurs (liste, création, suppression) ------------------ */
    case 'mod1_admin_users':
        Security::requireRole('admin');
        $pageTitle = 'Gestion des utilisateurs — Hippocrates';
        $users     = UserSecurityController::managedUsers();
        $stats     = UserSecurityController::userStats();
        require __DIR__ . '/../views/back/admin_users.php';
        $routeHandled = true;
        break;

    case 'mod1_admin_users_create':
        UserSecurityController::createUser();
        break;

    case 'mod1_admin_users_status':
        UserSecurityController::toggleStatus();
        break;

    case 'mod1_admin_users_export':
        UserSecurityController::exportUsers();
        break;

    case 'mod1_admin_users_delete':
        UserSecurityController::deleteUser();
        break;
}
