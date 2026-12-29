<?php
declare(strict_types=1);

/**
 * MODULE ARTICLES : contrôleur frontal (seul fichier appelé par le navigateur).
 * Ce module n'utilise aucun JavaScript.
 */
require_once __DIR__ . '/commun/Hippo.php';
Hippo::init('articles');

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'none'; style-src 'self' 'unsafe-inline'; img-src 'self' data:");

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/ArticleController.php';
require_once __DIR__ . '/controllers/CommentController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/AdminController.php';

Hippo::verifierCompte(Database::getConnexion());

$auth = new AuthController();
$action = is_string($_GET['action'] ?? null) ? $_GET['action'] : 'articles';
if ($action === '' || $action === 'home') {
    $action = 'articles';
}

// Routeur : une action de l'URL -> une méthode de contrôleur. Les contrôleurs sont créés à la demande
// (AdminController refuse l'accès dès sa construction si l'utilisateur n'est pas admin).
switch ($action) {
    // ---------- AUTHENTIFICATION ----------
    case 'login':          $auth->showLogin(); break;
    case 'login_submit':   $auth->login(); break;
    case 'logout':         $auth->logout(); break;
    case 'register':       $auth->showRegister(); break;
    case 'register_submit':$auth->register(); break;

    // ---------- FRONT OFFICE (utilisateurs) ----------
    case 'articles':         (new ArticleController())->showArticles(); break;
    case 'article_details':  (new ArticleController())->showArticleDetails(); break;
    case 'favorites':        (new ArticleController())->showFavorites(); break;
    case 'favorite_toggle':  (new ArticleController())->toggleFavorite(); break;
    case 'comment_create':   (new CommentController())->create(); break;
    case 'comment_delete':   (new CommentController())->delete(); break;
    case 'profile':          (new UserController())->showProfile(); break;
    case 'profile_save':     (new UserController())->saveProfile(); break;

    // ---------- ESPACE PROFESSIONNEL ----------
    case 'my_articles':    (new ArticleController())->showMyArticles(); break;
    case 'article_form':   (new ArticleController())->showArticleForm(); break;
    case 'article_create': (new ArticleController())->createArticle(); break;
    case 'article_edit':   (new ArticleController())->showEditArticle(); break;
    case 'article_update': (new ArticleController())->updateArticle(); break;
    case 'article_delete': (new ArticleController())->deleteArticle(); break;

    // ---------- BACK OFFICE (admin) ----------
    case 'admin_dashboard':      (new AdminController())->dashboard(); break;
    case 'admin_articles':       (new AdminController())->articles(); break;
    case 'admin_article_status': (new AdminController())->changeStatus(); break;
    case 'admin_article_delete': (new AdminController())->deleteArticle(); break;
    case 'admin_comments':       (new AdminController())->comments(); break;
    case 'admin_comment_status': (new AdminController())->moderateComment(); break;
    case 'admin_export':         (new AdminController())->exportCsv(); break;
    case 'admin_categories':     (new AdminController())->categories(); break;
    case 'admin_category_save':  (new AdminController())->saveCategory(); break;
    case 'admin_category_delete':(new AdminController())->deleteCategory(); break;
    case 'admin_sms':            (new AdminController())->sms(); break;
    case 'admin_sms_send':       (new AdminController())->sendSms(); break;

    default:
        http_response_code(404);
        Hippo::message('Page introuvable', 'Cette page n\'existe pas dans le module Articles.');
        break;
}
