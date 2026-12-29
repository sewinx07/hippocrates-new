<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

/** Catégories suivies par un utilisateur pour recevoir un SMS à chaque nouvel article (table `subscriptions`). */
class SubscriptionModel extends BaseModel
{
    /** @return array<int, int> */
    public static function categoryIdsForUser(int $userId): array
    {
        $rows = self::run('SELECT id_category FROM subscriptions WHERE id_user = :u', [':u' => $userId])->fetchAll();
        return array_map(fn($r) => (int) $r['id_category'], $rows);
    }

    /** Remplace les abonnements de l'utilisateur (suppression puis insertion, dans une transaction). */
    public static function saveForUser(int $userId, array $categoryIds): void
    {
        $pdo = Database::getConnexion();
        $pdo->beginTransaction();
        try {
            self::run('DELETE FROM subscriptions WHERE id_user = :u', [':u' => $userId]);
            foreach (array_unique(array_map('intval', $categoryIds)) as $categoryId) {
                self::run('INSERT INTO subscriptions (id_user, id_category) VALUES (:u, :c)', [':u' => $userId, ':c' => $categoryId]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** @return array<int, array{id: int, phone: string}> abonnés d'une catégorie ayant un numéro de téléphone */
    public static function subscribersWithPhone(int $categoryId): array
    {
        $rows = self::run(
            "SELECT u.id, u.phone FROM subscriptions s JOIN users u ON u.id = s.id_user "
            . "WHERE s.id_category = :c AND u.phone IS NOT NULL AND u.phone <> ''",
            [':c' => $categoryId]
        )->fetchAll();
        return array_map(fn($r) => ['id' => (int) $r['id'], 'phone' => (string) $r['phone']], $rows);
    }

    public static function countAll(): int
    {
        return (int) self::run('SELECT COUNT(*) FROM subscriptions')->fetchColumn();
    }
}
