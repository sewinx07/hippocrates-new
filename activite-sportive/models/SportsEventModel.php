<?php
declare(strict_types=1);

/**
 * Entité SportsEvent (table `sports_events`).
 */
final class SportsEventModel
{
    private ?int $id = null;
    private int $sportId = 0;
    private string $sportName = '';
    private string $title = '';
    private string $description = '';
    private string $location = '';
    private string $eventDate = '';
    private int $maxParticipants = 0;
    private string $eventStatus = 'open';
    private ?string $createdAt = null;
    private int $registeredCount = 0;

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getSportId(): int { return $this->sportId; }
    public function setSportId(int $sportId): void { $this->sportId = $sportId; }
    public function getSportName(): string { return $this->sportName; }
    public function setSportName(string $sportName): void { $this->sportName = $sportName; }
    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): void { $this->title = $title; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function getLocation(): string { return $this->location; }
    public function setLocation(string $location): void { $this->location = $location; }
    public function getEventDate(): string { return $this->eventDate; }
    public function setEventDate(string $eventDate): void { $this->eventDate = $eventDate; }
    public function getMaxParticipants(): int { return $this->maxParticipants; }
    public function setMaxParticipants(int $maxParticipants): void { $this->maxParticipants = $maxParticipants; }
    public function getEventStatus(): string { return $this->eventStatus; }
    public function setEventStatus(string $eventStatus): void { $this->eventStatus = $eventStatus; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function setCreatedAt(?string $createdAt): void { $this->createdAt = $createdAt; }
    public function getRegisteredCount(): int { return $this->registeredCount; }
    public function setRegisteredCount(int $registeredCount): void { $this->registeredCount = $registeredCount; }
    public function getAvailablePlaces(): int { return max(0, $this->maxParticipants - $this->registeredCount); }
    public function isPast(): bool { return strtotime($this->eventDate) < time(); }

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->id = isset($row['id']) ? (int)$row['id'] : null;
        $m->sportId = (int)($row['sport_id'] ?? 0);
        $m->sportName = (string)($row['sport_name'] ?? '');
        $m->title = (string)($row['title'] ?? '');
        $m->description = (string)($row['description'] ?? '');
        $m->location = (string)($row['location'] ?? '');
        $m->eventDate = (string)($row['event_date'] ?? '');
        $m->maxParticipants = (int)($row['max_participants'] ?? 0);
        $m->eventStatus = (string)($row['event_status'] ?? 'open');
        $m->createdAt = isset($row['created_at']) ? (string)$row['created_at'] : null;
        $m->registeredCount = (int)($row['registered_count'] ?? 0);
        return $m;
    }
}
