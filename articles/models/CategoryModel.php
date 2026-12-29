<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

/**
 * Entité Catégorie (table `categories`) + accès aux données.
 */
class CategoryModel extends BaseModel
{
    private int $id = 0;
    private string $name = '';
    private ?string $description = null;
    private int $itemCount = 0;

    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getDescription(): ?string { return $this->description; }
    public function getItemCount(): int { return $this->itemCount; }

    public function setId(int $id): void { $this->id = $id; }
    public function setName(string $name): void { $this->name = $name; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function setItemCount(int $count): void { $this->itemCount = $count; }

    public static function fromArray(array $row): self
    {
        $category = new self();
        $category->setId((int) ($row['id_category'] ?? 0));
        $category->setName((string) ($row['name'] ?? ''));
        $category->setDescription(isset($row['description']) && $row['description'] !== '' ? (string) $row['description'] : null);
        $category->setItemCount((int) ($row['item_count'] ?? 0));
        return $category;
    }

    /**
     * Toutes les catégories avec leur nombre d'articles.
     * @param bool $publishedOnly true = ne compter que les articles publiés (Front Office)
     * @return array<int, self>
     */
    public static function findAll(bool $publishedOnly = false): array
    {
        $join = $publishedOnly ? " AND a.status = 'published'" : '';
        $rows = self::run(
            'SELECT c.id_category, c.name, c.description, COUNT(a.id_article) AS item_count '
            . 'FROM categories c LEFT JOIN articles a ON a.id_category = c.id_category' . $join . ' '
            . 'GROUP BY c.id_category, c.name, c.description ORDER BY c.name ASC'
        )->fetchAll();
        return array_map([self::class, 'fromArray'], $rows);
    }

    public static function findById(int $id): ?self
    {
        if ($id <= 0) {
            return null;
        }
        $row = self::run(
            'SELECT c.id_category, c.name, c.description, COUNT(a.id_article) AS item_count '
            . 'FROM categories c LEFT JOIN articles a ON a.id_category = c.id_category '
            . 'WHERE c.id_category = :id GROUP BY c.id_category, c.name, c.description LIMIT 1',
            [':id' => $id]
        )->fetch();
        return $row === false ? null : self::fromArray($row);
    }

    /** Le nom est-il déjà pris ? (en modification on exclut la catégorie courante) */
    public static function nameExists(string $name, int $excludeId = 0): bool
    {
        return self::run(
            'SELECT id_category FROM categories WHERE name = :name AND id_category <> :id LIMIT 1',
            [':name' => $name, ':id' => $excludeId]
        )->fetch() !== false;
    }

    public function create(): void
    {
        self::run('INSERT INTO categories (name, description) VALUES (:name, :description)',
            [':name' => $this->name, ':description' => $this->description]);
    }

    public function update(): void
    {
        self::run('UPDATE categories SET name = :name, description = :description WHERE id_category = :id',
            [':name' => $this->name, ':description' => $this->description, ':id' => $this->id]);
    }

    public static function deleteById(int $id): void
    {
        self::run('DELETE FROM categories WHERE id_category = :id', [':id' => $id]);
    }
}
