<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

/**
 * Entité Article (table `articles`) + accès aux données.
 * Toutes les requêtes SQL sur `articles` (recherche, statistiques, écriture) sont ici.
 */
class ArticleModel extends BaseModel
{
    public const STATUSES = ['draft', 'pending', 'published', 'rejected'];

    private int $id = 0;
    private int $categoryId = 0;
    private int $authorId = 0;
    private string $title = '';
    private string $content = '';
    private ?string $image = null;
    private string $status = 'draft';
    private int $views = 0;
    private string $createdAt = '';
    private ?string $publishedAt = null;

    // Données jointes (affichage uniquement).
    private string $categoryName = '';
    private string $authorName = '';

    public function getId(): int { return $this->id; }
    public function getCategoryId(): int { return $this->categoryId; }
    public function getAuthorId(): int { return $this->authorId; }
    public function getTitle(): string { return $this->title; }
    public function getContent(): string { return $this->content; }
    public function getImage(): ?string { return $this->image; }
    public function getStatus(): string { return $this->status; }
    public function getViews(): int { return $this->views; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getPublishedAt(): ?string { return $this->publishedAt; }
    public function getCategoryName(): string { return $this->categoryName; }
    public function getAuthorName(): string { return $this->authorName; }

    public function setId(int $id): void { $this->id = $id; }
    public function setCategoryId(int $id): void { $this->categoryId = $id; }
    public function setAuthorId(int $id): void { $this->authorId = $id; }
    public function setTitle(string $title): void { $this->title = $title; }
    public function setContent(string $content): void { $this->content = $content; }
    public function setImage(?string $image): void { $this->image = $image; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setViews(int $views): void { $this->views = $views; }
    public function setCreatedAt(string $date): void { $this->createdAt = $date; }
    public function setPublishedAt(?string $date): void { $this->publishedAt = $date; }
    public function setCategoryName(string $name): void { $this->categoryName = $name; }
    public function setAuthorName(string $name): void { $this->authorName = $name; }

    public static function fromArray(array $row): self
    {
        $a = new self();
        $a->setId((int) ($row['id_article'] ?? 0));
        $a->setCategoryId((int) ($row['id_category'] ?? 0));
        $a->setAuthorId((int) ($row['author_id'] ?? 0));
        $a->setTitle((string) ($row['title'] ?? ''));
        $a->setContent((string) ($row['content'] ?? ''));
        $a->setImage(isset($row['image']) && $row['image'] !== '' ? (string) $row['image'] : null);
        $a->setStatus((string) ($row['status'] ?? 'draft'));
        $a->setViews((int) ($row['views'] ?? 0));
        $a->setCreatedAt((string) ($row['created_at'] ?? ''));
        $a->setPublishedAt(isset($row['published_at']) && $row['published_at'] !== '' ? (string) $row['published_at'] : null);
        $a->setCategoryName((string) ($row['category_name'] ?? ''));
        $a->setAuthorName((string) ($row['author_name'] ?? ''));
        return $a;
    }

    /* ------------------------- Lectures ------------------------- */

    /** Article + nom de sa catégorie + nom de son auteur (jointures). */
    private const SELECT = 'SELECT a.id_article, a.id_category, a.author_id, a.title, a.content, a.image, a.status, '
        . 'a.views, a.created_at, a.published_at, c.name AS category_name, COALESCE(NULLIF(u.full_name, \'\'), u.username) AS author_name '
        . 'FROM articles a '
        . 'JOIN categories c ON c.id_category = a.id_category '
        . 'JOIN users u ON u.id = a.author_id';

    /** @return array<int, self> */
    private static function hydrate(PDOStatement $stmt): array
    {
        $list = [];
        foreach ($stmt->fetchAll() as $row) {
            $list[] = self::fromArray($row);
        }
        return $list;
    }

    /**
     * Construit le WHERE à partir de filtres : status, category, author, q (mot-clé), favorite_of (id utilisateur).
     * Tous les critères passent par des paramètres liés (jamais de concaténation de saisie utilisateur).
     */
    private static function buildWhere(array $filters, array &$params): string
    {
        $where = [];
        if (!empty($filters['status'])) {
            $where[] = 'a.status = :status';
            $params[':status'] = (string) $filters['status'];
        }
        if (!empty($filters['category'])) {
            $where[] = 'a.id_category = :id_category';
            $params[':id_category'] = (int) $filters['category'];
        }
        if (!empty($filters['author'])) {
            $where[] = 'a.author_id = :author_id';
            $params[':author_id'] = (int) $filters['author'];
        }
        if (isset($filters['q']) && $filters['q'] !== '') {
            // Les jokers saisis par l'utilisateur (% _) sont neutralisés avec le caractère d'échappement « | ».
            $like = '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], (string) $filters['q']) . '%';
            $where[] = "(a.title LIKE :q_title ESCAPE '|' OR a.content LIKE :q_content ESCAPE '|')";
            $params[':q_title'] = $like;
            $params[':q_content'] = $like;
        }
        if (!empty($filters['favorite_of'])) {
            $where[] = 'a.id_article IN (SELECT f.id_article FROM favorites f WHERE f.id_user = :fav_user)';
            $params[':fav_user'] = (int) $filters['favorite_of'];
        }
        return $where ? ' WHERE ' . implode(' AND ', $where) : '';
    }

    /** Recherche paginée. $filters['sort'] : 'recent' (défaut) ou 'popular'. @return array<int, self> */
    public static function search(array $filters, int $limit, int $offset): array
    {
        $params = [];
        $where = self::buildWhere($filters, $params);
        $order = (($filters['sort'] ?? 'recent') === 'popular')
            ? ' ORDER BY a.views DESC, a.id_article DESC'
            : ' ORDER BY COALESCE(a.published_at, a.created_at) DESC, a.id_article DESC';
        $params[':limit'] = $limit;
        $params[':offset'] = $offset;
        return self::hydrate(self::run(self::SELECT . $where . $order . ' LIMIT :limit OFFSET :offset', $params));
    }

    public static function countFiltered(array $filters): int
    {
        $params = [];
        $where = self::buildWhere($filters, $params);
        return (int) self::run('SELECT COUNT(*) FROM articles a' . $where, $params)->fetchColumn();
    }

    public static function findById(int $id): ?self
    {
        $list = self::hydrate(self::run(self::SELECT . ' WHERE a.id_article = :id LIMIT 1', [':id' => $id]));
        return $list[0] ?? null;
    }

    /** Articles publiés de la même catégorie (« À lire aussi »). @return array<int, self> */
    public static function findRelated(int $categoryId, int $excludeId, int $limit = 3): array
    {
        return self::hydrate(self::run(
            self::SELECT . " WHERE a.status = 'published' AND a.id_category = :cat AND a.id_article <> :id "
            . 'ORDER BY a.views DESC, a.id_article DESC LIMIT :limit',
            [':cat' => $categoryId, ':id' => $excludeId, ':limit' => $limit]
        ));
    }

    /* ------------------------- Statistiques (Back Office) ------------------------- */

    /** @return array<string, int> */
    public static function countByStatus(): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);
        foreach (self::run('SELECT status, COUNT(*) AS total FROM articles GROUP BY status')->fetchAll() as $row) {
            $counts[(string) $row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    /** @return array<int, array{label: string, total: int}> nombre d'articles par catégorie */
    public static function countByCategory(): array
    {
        $rows = self::run(
            'SELECT c.name AS label, COUNT(a.id_article) AS total FROM categories c '
            . 'LEFT JOIN articles a ON a.id_category = c.id_category '
            . 'GROUP BY c.id_category, c.name ORDER BY total DESC, c.name ASC'
        )->fetchAll();
        return array_map(fn($r) => ['label' => (string) $r['label'], 'total' => (int) $r['total']], $rows);
    }

    /** @return array<string, int> articles créés par mois (clé « AAAA-MM »), les $months derniers mois */
    public static function monthlyCounts(int $months = 6): array
    {
        $result = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $result[date('Y-m', strtotime('first day of -' . $i . ' month'))] = 0;
        }
        $since = date('Y-m-01 00:00:00', strtotime('first day of -' . ($months - 1) . ' month'));
        foreach (self::run('SELECT created_at FROM articles WHERE created_at >= :since', [':since' => $since])->fetchAll() as $row) {
            $key = substr((string) $row['created_at'], 0, 7);
            if (isset($result[$key])) {
                $result[$key]++;
            }
        }
        return $result;
    }

    /** @return array<int, self> les articles publiés les plus lus */
    public static function topViewed(int $limit = 5): array
    {
        return self::hydrate(self::run(
            self::SELECT . " WHERE a.status = 'published' ORDER BY a.views DESC, a.id_article DESC LIMIT :limit",
            [':limit' => $limit]
        ));
    }

    /** @return array<int, array{label: string, total: int}> */
    public static function topAuthors(int $limit = 5): array
    {
        $rows = self::run(
            'SELECT COALESCE(NULLIF(u.full_name, \'\'), u.username) AS label, COUNT(a.id_article) AS total FROM articles a '
            . 'JOIN users u ON u.id = a.author_id GROUP BY u.id, u.full_name, u.username '
            . 'ORDER BY total DESC, label ASC LIMIT :limit',
            [':limit' => $limit]
        )->fetchAll();
        return array_map(fn($r) => ['label' => (string) $r['label'], 'total' => (int) $r['total']], $rows);
    }

    public static function totalViews(): int
    {
        return (int) self::run('SELECT COALESCE(SUM(views), 0) FROM articles')->fetchColumn();
    }

    /* ------------------------- Écritures ------------------------- */

    public function create(): void
    {
        $publishedExpr = $this->status === 'published' ? 'NOW()' : 'NULL';
        self::run(
            'INSERT INTO articles (id_category, author_id, title, content, image, status, published_at) '
            . 'VALUES (:id_category, :author_id, :title, :content, :image, :status, ' . $publishedExpr . ')',
            [
                ':id_category' => $this->categoryId,
                ':author_id'   => $this->authorId,
                ':title'       => $this->title,
                ':content'     => $this->content,
                ':image'       => $this->image,
                ':status'      => $this->status,
            ]
        );
    }

    /** UPDATE : published_at reçoit NOW() uniquement au premier passage à « published ». */
    public function update(): void
    {
        self::run(
            'UPDATE articles SET id_category = :id_category, title = :title, content = :content, image = :image, '
            . "status = :status, published_at = CASE WHEN :status_check = 'published' AND published_at IS NULL "
            . 'THEN NOW() ELSE published_at END WHERE id_article = :id_article',
            [
                ':id_category'  => $this->categoryId,
                ':title'        => $this->title,
                ':content'      => $this->content,
                ':image'        => $this->image,
                ':status'       => $this->status,
                ':status_check' => $this->status,
                ':id_article'   => $this->id,
            ]
        );
    }

    /** Changement de statut seul (modération). */
    public static function updateStatus(int $id, string $status): void
    {
        self::run(
            "UPDATE articles SET status = :status, published_at = CASE WHEN :status_check = 'published' "
            . 'AND published_at IS NULL THEN NOW() ELSE published_at END WHERE id_article = :id_article',
            [':status' => $status, ':status_check' => $status, ':id_article' => $id]
        );
    }

    public static function incrementViews(int $id): void
    {
        self::run('UPDATE articles SET views = views + 1 WHERE id_article = :id', [':id' => $id]);
    }

    public static function deleteById(int $id): void
    {
        self::run('DELETE FROM articles WHERE id_article = :id', [':id' => $id]);
    }
}
