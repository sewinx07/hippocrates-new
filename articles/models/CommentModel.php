<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

/** Commentaires des articles (table `article_comments`), publiés après modération. */
class CommentModel extends BaseModel
{
    public const STATUSES = ['pending', 'published', 'rejected'];

    private const SELECT = "SELECT c.id_comment, c.id_article, c.id_user, c.content, c.status, c.created_at, a.title, u.role, "
        . "COALESCE(NULLIF(u.full_name, ''), u.username) AS author_name FROM article_comments c "
        . 'JOIN articles a ON a.id_article = c.id_article JOIN users u ON u.id = c.id_user ';

    /** Commentaires publiés, plus ceux de l'utilisateur en attente. @return array<int, array<string, mixed>> */
    public static function forArticle(int $articleId, int $userId): array
    {
        return self::run(self::SELECT . "WHERE c.id_article = :a AND (c.status = 'published' OR (c.status = 'pending' AND c.id_user = :u)) ORDER BY c.id_comment",
            [':a' => $articleId, ':u' => $userId])->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public static function search(string $status, int $limit, int $offset): array
    {
        return self::run(self::SELECT . ($status !== '' ? 'WHERE c.status = :s ' : '') . 'ORDER BY c.id_comment DESC LIMIT :limit OFFSET :offset',
            ($status !== '' ? [':s' => $status] : []) + [':limit' => $limit, ':offset' => $offset])->fetchAll();
    }

    /** @return array<string, int> */
    public static function countByStatus(): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);
        foreach (self::run('SELECT status, COUNT(*) AS total FROM article_comments GROUP BY status')->fetchAll() as $row) {
            $counts[(string) $row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    /** @return array<string, mixed>|null */
    public static function findById(int $id): ?array
    {
        $row = self::run(self::SELECT . 'WHERE c.id_comment = :id', [':id' => $id])->fetch();
        return $row === false ? null : $row;
    }

    /** Évite d'inonder la modération. */
    public static function countPendingOf(int $userId): int
    {
        return (int) self::run("SELECT COUNT(*) FROM article_comments WHERE id_user = :u AND status = 'pending'", [':u' => $userId])->fetchColumn();
    }

    public static function create(int $articleId, int $userId, string $content, string $status): void
    {
        self::run('INSERT INTO article_comments (id_article, id_user, content, status) VALUES (:a, :u, :c, :s)',
            [':a' => $articleId, ':u' => $userId, ':c' => $content, ':s' => $status]);
    }

    public static function updateStatus(int $id, string $status): void
    {
        self::run('UPDATE article_comments SET status = :s WHERE id_comment = :id', [':s' => $status, ':id' => $id]);
    }

    public static function deleteById(int $id): void
    {
        self::run('DELETE FROM article_comments WHERE id_comment = :id', [':id' => $id]);
    }
}
