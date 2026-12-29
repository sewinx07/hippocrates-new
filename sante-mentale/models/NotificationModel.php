<?php
declare(strict_types=1);

/**
 * Entité Notification (table `mh_notifications`).
 * Une ligne représente une notification destinée à un utilisateur précis.
 */
final class NotificationModel
{
    private ?int $id = null;
    private int $userId = 0;
    private ?int $actorId = null;
    private string $actorUsername = '';
    private string $actionType = 'create';
    private string $entityType = 'mood';
    private ?int $entityId = null;
    private string $message = '';
    private bool $isRead = false;
    private ?string $createdAt = null;

    public function __construct()
    {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getActorId(): ?int
    {
        return $this->actorId;
    }

    public function getActorUsername(): string
    {
        return $this->actorUsername;
    }

    public function getActionType(): string
    {
        return $this->actionType;
    }

    public function getEntityType(): string
    {
        return $this->entityType;
    }

    public function getEntityId(): ?int
    {
        return $this->entityId;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function isRead(): bool
    {
        return $this->isRead;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    /** Construit l'entité à partir d'une ligne PDO (FETCH_ASSOC). */
    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id            = isset($row['id']) ? (int)$row['id'] : null;
        $model->userId        = (int)($row['user_id'] ?? 0);
        $model->actorId       = isset($row['actor_id']) && $row['actor_id'] !== null ? (int)$row['actor_id'] : null;
        $model->actorUsername = (string)($row['actor_username'] ?? '');
        $model->actionType    = (string)($row['action_type'] ?? 'create');
        $model->entityType    = (string)($row['entity_type'] ?? 'mood');
        $model->entityId      = isset($row['entity_id']) && $row['entity_id'] !== null ? (int)$row['entity_id'] : null;
        $model->message       = (string)($row['message'] ?? '');
        $model->isRead        = (int)($row['is_read'] ?? 0) === 1;
        $model->createdAt     = isset($row['created_at']) ? (string)$row['created_at'] : null;
        return $model;
    }
}
