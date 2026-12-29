<?php
declare(strict_types=1);

/**
 * Notifications (journal d'activité).
 *
 * Chaque création / modification / suppression effectuée par un utilisateur ou
 * un administrateur enregistre une notification pour :
 *   - l'auteur de l'action ;
 *   - le propriétaire des données concernées (si différent) ;
 *   - tous les administrateurs.
 * Chaque personne ne voit donc que les notifications qui la concernent :
 * l'administrateur voit toute l'activité, un utilisateur voit ses propres
 * actions (et celles faites par un administrateur sur ses données).
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../models/NotificationModel.php';

final class NotificationController
{
    private const MAX_ITEMS = 40;

    /* ================================================================
       Enregistrement d'une action
       ================================================================ */

    /**
     * @param string $action 'create' | 'update' | 'delete'
     * @param string $entity 'mood' | 'exercise'
     */
    public static function record(
        int $actorId,
        string $actorUsername,
        string $action,
        string $entity,
        ?int $entityId,
        int $targetUserId,
        string $message
    ): void {
        $recipients = [];

        if ($targetUserId > 0) {
            $recipients[$targetUserId] = true;
        }
        if ($actorId > 0) {
            $recipients[$actorId] = true;
        }
        foreach (self::adminIds() as $adminId) {
            $recipients[$adminId] = true;
        }

        if ($recipients === []) {
            return;
        }

        $message = mb_substr(trim($message), 0, 255);
        if ($message === '') {
            return;
        }

        try {
            $stmt = Database::getConnexion()->prepare(
                'INSERT INTO mh_notifications
                    (user_id, actor_id, actor_username, action_type, entity_type, entity_id, message)
                 VALUES
                    (:user_id, :actor_id, :actor_username, :action_type, :entity_type, :entity_id, :message)'
            );

            foreach (array_keys($recipients) as $recipientId) {
                $stmt->execute([
                    ':user_id'        => (int)$recipientId,
                    ':actor_id'       => $actorId > 0 ? $actorId : null,
                    ':actor_username' => mb_substr($actorUsername, 0, 50),
                    ':action_type'    => $action,
                    ':entity_type'    => $entity,
                    ':entity_id'      => $entityId,
                    ':message'        => $message,
                ]);
            }
        } catch (Throwable $exception) {
            // Ne jamais casser une action métier à cause du journal de notifications.
            error_log('Notification non enregistrée : ' . $exception->getMessage());
        }
    }

    /** @return array<int, int> */
    private static function adminIds(): array
    {
        try {
            $stmt = Database::getConnexion()->query("SELECT id FROM users WHERE role = 'admin'");
            return array_map(static fn ($id): int => (int)$id, $stmt->fetchAll(PDO::FETCH_COLUMN));
        } catch (Throwable $exception) {
            return [];
        }
    }

    /* ================================================================
       Lecture
       ================================================================ */

    /** @return array<int, NotificationModel> */
    public static function forUser(int $userId, int $limit = self::MAX_ITEMS): array
    {
        $limit = max(1, min(100, $limit));
        $stmt  = Database::getConnexion()->prepare(
            'SELECT * FROM mh_notifications
             WHERE user_id = :uid
             ORDER BY id DESC
             LIMIT ' . $limit
        );
        $stmt->execute([':uid' => $userId]);

        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = NotificationModel::fromArray($row);
        }
        return $items;
    }

    public static function unreadCount(int $userId): int
    {
        $stmt = Database::getConnexion()->prepare(
            'SELECT COUNT(*) FROM mh_notifications WHERE user_id = :uid AND is_read = 0'
        );
        $stmt->execute([':uid' => $userId]);

        return (int)$stmt->fetchColumn();
    }

    public static function markAllRead(int $userId): void
    {
        $stmt = Database::getConnexion()->prepare(
            'UPDATE mh_notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0'
        );
        $stmt->execute([':uid' => $userId]);
    }

    /* ================================================================
       Points d'entrée HTTP (JSON)
       ================================================================ */

    /** GET index.php?action=mh_notifications */
    public static function sendJson(): void
    {
        Security::requireAuth();
        $userId = Security::currentUserId();

        $items = [];
        foreach (self::forUser($userId) as $notification) {
            $items[] = [
                'id'          => $notification->getId(),
                'action'      => $notification->getActionType(),
                'entity'      => $notification->getEntityType(),
                'message'     => $notification->getMessage(),
                'is_read'     => $notification->isRead(),
                'created_at'  => $notification->getCreatedAt(),
                'time_ago'    => self::relativeTime((string)$notification->getCreatedAt()),
            ];
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(
            ['unread' => self::unreadCount($userId), 'items' => $items],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }

    /** POST index.php?action=mh_notifications_read */
    public static function markRead(): void
    {
        Security::requireAuth();

        $token = $_POST['csrf_token'] ?? null;
        if (!Security::verifyCsrfToken(is_string($token) ? $token : null)) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'csrf']);
            exit;
        }

        self::markAllRead(Security::currentUserId());

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['ok' => true]);
        exit;
    }

    /* ================================================================
       Affichage « il y a X »
       ================================================================ */

    public static function relativeTime(string $sqlDateTime): string
    {
        $sqlDateTime = trim($sqlDateTime);
        if ($sqlDateTime === '') {
            return '';
        }

        $timestamp = strtotime($sqlDateTime);
        if ($timestamp === false) {
            return '';
        }

        $diff = time() - $timestamp;
        if ($diff < 0) {
            $diff = 0;
        }

        if ($diff < 60) {
            return 'à l\'instant';
        }
        if ($diff < 3600) {
            $minutes = (int)floor($diff / 60);
            return 'il y a ' . $minutes . ' min';
        }
        if ($diff < 86400) {
            $hours = (int)floor($diff / 3600);
            return 'il y a ' . $hours . ' h';
        }
        if ($diff < 604800) {
            $days = (int)floor($diff / 86400);
            return 'il y a ' . $days . ' j';
        }

        return date('d/m/Y H:i', $timestamp);
    }
}
