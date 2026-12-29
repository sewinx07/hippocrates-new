<?php
declare(strict_types=1);

/**
 * Entité SportsActivity (table `sports_activities`).
 */
final class SportsActivityModel
{
    private ?int $id = null;
    private int $userId = 0;
    private int $sportId = 0;
    private string $sportName = '';
    private string $activityDate = '';
    private int $durationMinutes = 0;
    private ?float $distanceKm = null;
    private string $intensity = 'medium';
    private ?string $personalNotes = null;
    private int $calories = 0;
    private ?string $createdAt = null;

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function getSportId(): int { return $this->sportId; }
    public function setSportId(int $sportId): void { $this->sportId = $sportId; }
    public function getSportName(): string { return $this->sportName; }
    public function setSportName(string $sportName): void { $this->sportName = $sportName; }
    public function getActivityDate(): string { return $this->activityDate; }
    public function setActivityDate(string $activityDate): void { $this->activityDate = $activityDate; }
    public function getDurationMinutes(): int { return $this->durationMinutes; }
    public function setDurationMinutes(int $durationMinutes): void { $this->durationMinutes = $durationMinutes; }
    public function getDistanceKm(): ?float { return $this->distanceKm; }
    public function setDistanceKm(?float $distanceKm): void { $this->distanceKm = $distanceKm; }
    public function getIntensity(): string { return $this->intensity; }
    public function setIntensity(string $intensity): void { $this->intensity = $intensity; }
    public function getPersonalNotes(): ?string { return $this->personalNotes; }
    public function setPersonalNotes(?string $personalNotes): void { $this->personalNotes = $personalNotes; }
    /** Estimation calculée par le contrôleur, jamais enregistrée. */
    public function getCalories(): int { return $this->calories; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function setCreatedAt(?string $createdAt): void { $this->createdAt = $createdAt; }

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->id = isset($row['id']) ? (int)$row['id'] : null;
        $m->userId = (int)($row['user_id'] ?? 0);
        $m->sportId = (int)($row['sport_id'] ?? 0);
        $m->sportName = (string)($row['sport_name'] ?? '');
        $m->activityDate = (string)($row['activity_date'] ?? '');
        $m->durationMinutes = (int)($row['duration_minutes'] ?? 0);
        $m->distanceKm = isset($row['distance_km']) && $row['distance_km'] !== null ? (float)$row['distance_km'] : null;
        $m->intensity = (string)($row['intensity'] ?? 'medium');
        $m->personalNotes = isset($row['personal_notes']) && $row['personal_notes'] !== null ? (string)$row['personal_notes'] : null;
        $m->calories = (int)round((float)($row['calories'] ?? 0));
        $m->createdAt = isset($row['created_at']) ? (string)$row['created_at'] : null;
        return $m;
    }
}
