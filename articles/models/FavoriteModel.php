<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

/** Articles favoris d'un utilisateur (table `favorites`, clé primaire composée). */
class FavoriteModel extends BaseModel
{
    /** @return array<int, int> identifiants des articles favoris de l'utilisateur */
    public static function idsForUser(int $userId): array
    {
        $rows = self::run('SELECT id_article FROM favorites WHERE id_user = :u', [':u' => $userId])->fetchAll();
        return array_map(fn($r) => (int) $r['id_article'], $rows);
    }

    public static function isFavorite(int $userId, int $articleId): bool
    {
        return self::run(
            'SELECT 1 FROM favorites WHERE id_user = :u AND id_article = :a LIMIT 1',
            [':u' => $userId, ':a' => $articleId]
        )->fetch() !== false;
    }

    /** Ajoute ou retire le favori. @return bool true si l'article est maintenant en favori */
    public static function toggle(int $userId, int $articleId): bool
    {
        if (self::isFavorite($userId, $articleId)) {
            self::run('DELETE FROM favorites WHERE id_user = :u AND id_article = :a', [':u' => $userId, ':a' => $articleId]);
            return false;
        }
        self::run('INSERT INTO favorites (id_user, id_article) VALUES (:u, :a)', [':u' => $userId, ':a' => $articleId]);
        return true;
    }

    public static function countForUser(int $userId): int
    {
        return (int) self::run('SELECT COUNT(*) FROM favorites WHERE id_user = :u', [':u' => $userId])->fetchColumn();
    }
}
