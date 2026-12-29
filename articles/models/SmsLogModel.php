<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

/** Journal de tous les SMS (envoyés, simulés ou en échec) — table `sms_log`. */
class SmsLogModel extends BaseModel
{
    public static function log(?int $userId, string $phone, string $message, string $driver, string $status): void
    {
        self::run(
            'INSERT INTO sms_log (id_user, phone, message, driver, status) VALUES (:u, :phone, :message, :driver, :status)',
            [':u' => $userId, ':phone' => $phone, ':message' => $message, ':driver' => $driver, ':status' => $status]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public static function findRecent(int $limit = 50): array
    {
        return self::run(
            'SELECT l.id_sms, l.phone, l.message, l.driver, l.status, l.created_at, COALESCE(NULLIF(u.full_name, \'\'), u.username) AS username '
            . 'FROM sms_log l LEFT JOIN users u ON u.id = l.id_user '
            . 'ORDER BY l.id_sms DESC LIMIT :limit',
            [':limit' => $limit]
        )->fetchAll();
    }

    public static function countAll(): int
    {
        return (int) self::run('SELECT COUNT(*) FROM sms_log')->fetchColumn();
    }
}
