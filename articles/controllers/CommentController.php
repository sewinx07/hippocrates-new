<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/ArticleModel.php';
require_once __DIR__ . '/../models/CommentModel.php';

/** Commentaires côté Front Office : publier et supprimer les siens. */
class CommentController extends BaseController
{
    private const MIN = 3;
    private const MAX = 1000;
    private const MAX_PENDING = 5;

    public function create(): void
    {
        AuthController::requireAuth();
        $this->requirePost();
        $this->requireCsrfOrDie();
        $article = ArticleModel::findById((int) ($_POST['id_article'] ?? 0));
        if ($article === null || $article->getStatus() !== 'published') {
            $this->redirect('articles', ['notice' => 'not_found']);
        }
        $content = trim(str_replace("\r\n", "\n", (string) ($_POST['content'] ?? '')));
        $length = mb_strlen($content);
        $notice = 'comment_invalid';
        if ($length >= self::MIN && $length <= self::MAX) {
            // Les professionnels et l'administrateur sont publiés tout de suite, les patients après modération.
            $direct = in_array($this->currentRole(), ['professionnel', 'admin'], true);
            if (!$direct && CommentModel::countPendingOf($this->currentUserId()) >= self::MAX_PENDING) {
                $notice = 'comment_limit';
            } else {
                CommentModel::create($article->getId(), $this->currentUserId(), $content, $direct ? 'published' : 'pending');
                $notice = $direct ? 'comment_published' : 'comment_pending';
            }
        }
        $this->redirect('article_details', ['id' => $article->getId(), 'notice' => $notice]);
    }

    public function delete(): void
    {
        AuthController::requireAuth();
        $this->requirePost();
        $this->requireCsrfOrDie();
        $comment = CommentModel::findById((int) ($_POST['id_comment'] ?? 0));
        if ($comment === null || (!$this->isAdmin() && (int) $comment['id_user'] !== $this->currentUserId())) {
            $this->redirect('articles', ['notice' => 'not_found']);
        }
        CommentModel::deleteById((int) $comment['id_comment']);
        if (($_POST['from'] ?? '') === 'admin' && $this->isAdmin()) {
            $this->redirect('admin_comments', ['notice' => 'comment_deleted']);
        }
        $this->redirect('article_details', ['id' => (int) $comment['id_article'], 'notice' => 'comment_deleted']);
    }
}
