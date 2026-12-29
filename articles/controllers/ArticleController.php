<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/ArticleModel.php';
require_once __DIR__ . '/../models/CategoryModel.php';
require_once __DIR__ . '/../models/CommentModel.php';
require_once __DIR__ . '/../models/FavoriteModel.php';
require_once __DIR__ . '/../services/ImageUploader.php';
require_once __DIR__ . '/../services/NotificationService.php';

/**
 * Front Office (utilisateurs) + espace professionnel :
 * liste, recherche, détail, favoris, et création / modification / suppression de ses articles.
 * Aucun SQL ici : tout passe par les modèles.
 */
class ArticleController extends BaseController
{
    private const PER_PAGE = 6;
    private const TITLE_MIN = 5;
    private const TITLE_MAX = 200;
    private const CONTENT_MIN = 30;
    private const CONTENT_MAX = 5000;

    /* ======================= FRONT OFFICE ======================= */

    /** Liste publique : recherche (q), filtre catégorie, tri, pagination. */
    public function showArticles(): void
    {
        $filters = $this->readFilters(['status' => 'published']);
        $total = ArticleModel::countFiltered($filters);
        $pg = $this->paginate($total, self::PER_PAGE);
        $this->render('front/articles', [
            'articles'    => ArticleModel::search($filters, self::PER_PAGE, $pg['offset']),
            'categories'  => CategoryModel::findAll(true),
            'filters'     => $filters,
            'total'       => $total,
            'pg'          => $pg,
            'favoriteIds' => FavoriteModel::idsForUser($this->currentUserId()),
            'pageTitle'   => 'Articles de sensibilisation',
        ]);
    }

    public function showArticleDetails(): void
    {
        $article = ArticleModel::findById((int) ($_GET['id'] ?? 0));
        if ($article === null || !$this->canView($article)) {
            $this->redirect('articles', ['notice' => 'not_found']);
        }
        // Compteur de lectures : seulement les articles publiés, une fois par session, jamais pour l'auteur.
        if ($article->getStatus() === 'published'
            && $article->getAuthorId() !== $this->currentUserId()
            && empty($_SESSION['viewed'][$article->getId()])) {
            ArticleModel::incrementViews($article->getId());
            $_SESSION['viewed'][$article->getId()] = true;
            $article->setViews($article->getViews() + 1);
        }
        $this->render('front/article_details', [
            'article'    => $article,
            'related'    => ArticleModel::findRelated($article->getCategoryId(), $article->getId()),
            'favoriteIds' => FavoriteModel::idsForUser($this->currentUserId()),
            'isFavorite' => FavoriteModel::isFavorite($this->currentUserId(), $article->getId()),
            'comments'   => CommentModel::forArticle($article->getId(), $this->currentUserId()),
            'pageTitle'  => $article->getTitle(),
        ]);
    }

    public function showFavorites(): void
    {
        AuthController::requireAuth();
        $filters = $this->readFilters(['status' => 'published', 'favorite_of' => $this->currentUserId()]);
        $total = ArticleModel::countFiltered($filters);
        $pg = $this->paginate($total, self::PER_PAGE);
        $this->render('front/favorites', [
            'articles'    => ArticleModel::search($filters, self::PER_PAGE, $pg['offset']),
            'filters'     => $filters,
            'total'       => $total,
            'pg'          => $pg,
            'favoriteIds' => FavoriteModel::idsForUser($this->currentUserId()),
            'pageTitle'   => 'Mes favoris',
        ]);
    }

    public function toggleFavorite(): void
    {
        AuthController::requireAuth();
        $this->requirePost();
        $this->requireCsrfOrDie();
        $article = ArticleModel::findById((int) ($_POST['id_article'] ?? 0));
        $back = $this->safeReturnUrl((string) ($_POST['return_url'] ?? ''), 'articles');
        if ($article === null || $article->getStatus() !== 'published') {
            $this->redirect('articles', ['notice' => 'not_found']);
        }
        $added = FavoriteModel::toggle($this->currentUserId(), $article->getId());
        header('Location: ' . $back . (str_contains($back, 'notice=') ? '' : '&notice=' . ($added ? 'fav_added' : 'fav_removed')));
        exit;
    }

    /* ======================= ESPACE PROFESSIONNEL ======================= */

    public function showMyArticles(): void
    {
        AuthController::requireAnyRole(['professionnel', 'admin']);
        $filters = $this->readFilters(['author' => $this->currentUserId()]);
        $filters['status'] = in_array($_GET['status'] ?? '', ArticleModel::STATUSES, true) ? (string) $_GET['status'] : '';
        $total = ArticleModel::countFiltered($filters);
        $pg = $this->paginate($total, 10);
        $this->render('front/my_articles', [
            'articles'  => ArticleModel::search($filters, 10, $pg['offset']),
            'filters'   => $filters,
            'total'     => $total,
            'pg'        => $pg,
            'pageTitle' => 'Mes articles',
        ]);
    }

    public function showArticleForm(): void
    {
        AuthController::requireAnyRole(['professionnel', 'admin']);
        $this->renderForm('create', ['status' => $this->isAdmin() ? 'published' : 'draft']);
    }

    public function showEditArticle(): void
    {
        AuthController::requireAnyRole(['professionnel', 'admin']);
        $article = $this->findEditable((int) ($_GET['id'] ?? 0));
        $this->renderForm('edit', [
            'id'       => $article->getId(),
            'title'    => $article->getTitle(),
            'content'  => $article->getContent(),
            'category' => $article->getCategoryId(),
            'status'   => $article->getStatus(),
            'image'    => $article->getImage(),
        ]);
    }

    public function createArticle(): void
    {
        AuthController::requireAnyRole(['professionnel', 'admin']);
        $this->requirePost();
        $this->requireCsrfOrDie();

        $data = $this->collect();
        $file = $_FILES['image'] ?? null;
        $errors = $this->validate($data, $file);
        if ($errors) {
            $this->renderForm('create', $data, $errors);
            return;
        }

        $status = $this->decideStatus($data, '');
        $article = new ArticleModel();
        $article->setAuthorId($this->currentUserId());
        $article->setCategoryId($data['category']);
        $article->setTitle($data['title']);
        $article->setContent($data['content']);
        $article->setStatus($status);
        $article->setImage(ImageUploader::hasFile($file) ? ImageUploader::store($file) : null);
        $article->create();

        $this->notify($article, 'new');
        $this->redirect($this->isAdmin() ? 'admin_articles' : 'my_articles',
            ['notice' => $status === 'pending' ? 'article_submitted' : 'article_created']);
    }

    public function updateArticle(): void
    {
        AuthController::requireAnyRole(['professionnel', 'admin']);
        $this->requirePost();
        $this->requireCsrfOrDie();

        $existing = $this->findEditable((int) ($_POST['id_article'] ?? 0));
        $data = $this->collect();
        $data['id'] = $existing->getId();
        $data['image'] = $existing->getImage();
        $file = $_FILES['image'] ?? null;
        $errors = $this->validate($data, $file);
        if ($errors) {
            $this->renderForm('edit', $data, $errors);
            return;
        }

        $previousStatus = $existing->getStatus();
        $oldImage = $existing->getImage();
        $newImage = $oldImage;
        if (ImageUploader::hasFile($file)) {
            $newImage = ImageUploader::store($file);
        } elseif (!empty($_POST['remove_image'])) {
            $newImage = null;
        }

        $existing->setCategoryId($data['category']);
        $existing->setTitle($data['title']);
        $existing->setContent($data['content']);
        $existing->setImage($newImage);
        $existing->setStatus($this->decideStatus($data, $previousStatus));
        $existing->update();

        if ($oldImage !== null && $oldImage !== $newImage) {
            ImageUploader::delete($oldImage);
        }
        $this->notify($existing, $previousStatus);
        $this->redirect($this->isAdmin() ? 'admin_articles' : 'my_articles',
            ['notice' => $existing->getStatus() === 'pending' ? 'article_submitted' : 'article_updated']);
    }

    public function deleteArticle(): void
    {
        AuthController::requireAnyRole(['professionnel', 'admin']);
        $this->requirePost();
        $this->requireCsrfOrDie();
        $article = $this->findEditable((int) ($_POST['id_article'] ?? 0));
        ArticleModel::deleteById($article->getId());
        ImageUploader::delete($article->getImage());
        $this->redirect($this->isAdmin() ? 'admin_articles' : 'my_articles', ['notice' => 'article_deleted']);
    }

    /* ======================= Utilitaires ======================= */

    /** Filtres de la liste lus dans l'URL ; $forced écrase ce que l'utilisateur pourrait envoyer. */
    private function readFilters(array $forced): array
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $filters = [
            'q'        => mb_substr($q, 0, 100),
            'category' => (int) ($_GET['category'] ?? 0),
            'sort'     => (($_GET['sort'] ?? '') === 'popular') ? 'popular' : 'recent',
        ];
        return $forced + $filters;
    }

    private function canView(ArticleModel $article): bool
    {
        return $article->getStatus() === 'published'
            || $this->isAdmin()
            || $article->getAuthorId() === $this->currentUserId();
    }

    /** Article modifiable par l'utilisateur courant : le sien, ou n'importe lequel pour un admin. */
    private function findEditable(int $id): ArticleModel
    {
        $article = ArticleModel::findById($id);
        if ($article === null) {
            $this->redirect($this->isAdmin() ? 'admin_articles' : 'my_articles', ['notice' => 'not_found']);
        }
        if (!$this->isAdmin() && $article->getAuthorId() !== $this->currentUserId()) {
            $this->redirect('my_articles', ['notice' => 'not_allowed']);
        }
        return $article;
    }

    /** @return array{id: int, title: string, content: string, category: int, status: string, action: string} */
    private function collect(): array
    {
        return [
            'id'       => (int) ($_POST['id_article'] ?? 0),
            'title'    => trim((string) ($_POST['title'] ?? '')),
            'content'  => trim(str_replace("\r\n", "\n", (string) ($_POST['content'] ?? ''))),
            'category' => (int) ($_POST['id_category'] ?? 0),
            'status'   => (string) ($_POST['status'] ?? ''),
            'action'   => (string) ($_POST['submit_action'] ?? 'submit'),
        ];
    }

    /** @return array<int, string> */
    private function validate(array $data, ?array $file): array
    {
        $errors = [];
        $len = mb_strlen($data['title']);
        if ($len < self::TITLE_MIN || $len > self::TITLE_MAX) {
            $errors[] = 'Le titre doit contenir entre ' . self::TITLE_MIN . ' et ' . self::TITLE_MAX . ' caractères.';
        }
        $len = mb_strlen($data['content']);
        if ($len < self::CONTENT_MIN || $len > self::CONTENT_MAX) {
            $errors[] = 'Le contenu doit contenir entre ' . self::CONTENT_MIN . ' et ' . self::CONTENT_MAX . ' caractères.';
        }
        if (CategoryModel::findById($data['category']) === null) {
            $errors[] = 'Choisissez une catégorie valide.';
        }
        if (ImageUploader::hasFile($file)) {
            $imageError = ImageUploader::validate($file);
            if ($imageError !== null) {
                $errors[] = $imageError;
            }
        }
        return $errors;
    }

    /**
     * Statut final :
     *  - admin : celui choisi dans le formulaire (publié par défaut) ;
     *  - professionnel : brouillon s'il le demande, sinon « en attente de validation ».
     */
    private function decideStatus(array $data, string $previous): string
    {
        if ($this->isAdmin()) {
            return in_array($data['status'], ArticleModel::STATUSES, true) ? $data['status'] : 'published';
        }
        return $data['action'] === 'draft' ? 'draft' : 'pending';
    }

    private function renderForm(string $mode, array $old, array $errors = []): void
    {
        $old += ['id' => 0, 'title' => '', 'content' => '', 'category' => 0, 'status' => 'draft', 'image' => null];
        $this->render($this->isAdmin() ? 'back/article_form' : 'front/article_form', [
            'mode'       => $mode,
            'old'        => $old,
            'errors'     => $errors,
            'categories' => CategoryModel::findAll(),
            'pageTitle'  => $mode === 'edit' ? 'Modifier l\'article' : 'Nouvel article',
        ]);
    }

    private function notify(ArticleModel $article, string $previousStatus): void
    {
        $category = CategoryModel::findById($article->getCategoryId());
        $article->setCategoryName($category !== null ? $category->getName() : '');
        (new NotificationService())->onStatusChange($article, $previousStatus, $this->currentUserId());
    }
}
