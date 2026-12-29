<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/AuthController.php';

/** Outils communs aux contrôleurs : rendu des vues, CSRF, messages flash, redirections, pagination. */
abstract class BaseController
{
    /** Messages affichés après une action (?notice=code). Le texte vient d'ici, jamais de l'URL. */
    protected const NOTICES = [
        'article_created'   => ['success', 'Article enregistré.'],
        'article_submitted' => ['success', 'Article envoyé : il sera visible après validation par un administrateur.'],
        'article_updated'   => ['success', 'Article mis à jour.'],
        'article_deleted'   => ['success', 'Article supprimé.'],
        'article_published' => ['success', 'Article publié.'],
        'article_rejected'  => ['success', 'Article rejeté.'],
        'category_saved'    => ['success', 'Catégorie enregistrée.'],
        'category_deleted'  => ['success', 'Catégorie supprimée.'],
        'category_in_use'   => ['error',   'Impossible de supprimer : cette catégorie contient des articles.'],
        'profile_saved'     => ['success', 'Profil mis à jour.'],
        'fav_added'         => ['success', 'Ajouté à vos favoris.'],
        'fav_removed'       => ['success', 'Retiré de vos favoris.'],
        'sms_sent'          => ['success', 'SMS traité : voir le journal ci-dessous.'],
        'sms_none'          => ['error',   'Aucun destinataire avec un numéro de téléphone valide.'],
        'comment_pending'   => ['success', 'Merci ! Votre commentaire sera visible après validation.'],
        'comment_published' => ['success', 'Commentaire publié.'],
        'comment_rejected'  => ['success', 'Commentaire refusé.'],
        'comment_deleted'   => ['success', 'Commentaire supprimé.'],
        'comment_invalid'   => ['error',   'Le commentaire doit contenir entre 3 et 1000 caractères.'],
        'comment_limit'     => ['error',   'Vous avez déjà 5 commentaires en attente de validation.'],
        'not_allowed'       => ['error',   'Action non autorisée sur cet article.'],
        'not_found'         => ['error',   'Élément introuvable.'],
    ];

    protected AuthController $auth;

    public function __construct()
    {
        $this->auth = new AuthController();
    }

    protected function render(string $view, array $vars = []): void
    {
        $csrfToken = $this->auth->getCsrfToken();
        $notice = $this->getNotice();
        extract($vars, EXTR_SKIP);
        require __DIR__ . '/../views/' . $view . '.php';
    }

    protected function getNotice(): ?array
    {
        $code = (string) ($_GET['notice'] ?? '');
        if (!isset(self::NOTICES[$code])) {
            return null;
        }
        return ['type' => self::NOTICES[$code][0], 'text' => self::NOTICES[$code][1]];
    }

    protected function redirect(string $action, array $params = []): void
    {
        header('Location: ' . url_for($action, $params));
        exit;
    }

    protected function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            Hippo::message('Action impossible', 'Cette adresse ne s\'ouvre pas directement : utilisez les boutons du site.');
            exit;
        }
    }

    protected function requireCsrfOrDie(): void
    {
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (empty($_SESSION['csrf_token']) || !hash_equals((string) $_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            Hippo::message('Formulaire expiré', 'Revenez à la page précédente, rechargez-la puis recommencez.');
            exit;
        }
    }

    protected function currentUserId(): int
    {
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    protected function currentRole(): string
    {
        return (string) ($_SESSION['role'] ?? '');
    }

    protected function isAdmin(): bool
    {
        return $this->currentRole() === 'admin';
    }

    /** @return array{page: int, pages: int, offset: int} */
    protected function paginate(int $total, int $perPage): array
    {
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
        return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage];
    }

    /** Valide une URL de retour interne (évite toute redirection ouverte). */
    protected function safeReturnUrl(string $url, string $fallbackAction): string
    {
        if (preg_match('/^index\.php\?[A-Za-z0-9_=&%.+\-]*$/', $url)) {
            return $url;
        }
        return url_for($fallbackAction);
    }
}
