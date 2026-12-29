<?php
declare(strict_types=1);

/**
 * Entité EventRegistration (table `event_registrations`).
 */
final class EventRegistrationModel
{
    private ?int $id = null;
    private int $eventId = 0;
    private int $userId = 0;
    private string $username = '';
    private string $email = '';
    private string $registeredAt = '';

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getEventId(): int { return $this->eventId; }
    public function setEventId(int $eventId): void { $this->eventId = $eventId; }
    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function getUsername(): string { return $this->username; }
    public function setUsername(string $username): void { $this->username = $username; }
    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): void { $this->email = $email; }
    public function getRegisteredAt(): string { return $this->registeredAt; }
    public function setRegisteredAt(string $registeredAt): void { $this->registeredAt = $registeredAt; }

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->id = isset($row['id']) ? (int)$row['id'] : null;
        $m->eventId = (int)($row['event_id'] ?? 0);
        $m->userId = (int)($row['user_id'] ?? 0);
        $m->username = (string)($row['username'] ?? '');
        $m->email = (string)($row['email'] ?? '');
        $m->registeredAt = (string)($row['registered_at'] ?? '');
        return $m;
    }
}
