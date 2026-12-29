<?php
declare(strict_types=1);

/** Modele de l'entite Rappel (table `rappel`). */
final class ReminderModel
{
    private ?int $id = null;
    private int $userId = 0;
    private string $userName = '';
    private int $rvId = 0;
    private string $rvStart = '';
    private string $rvReason = '';
    private string $filtre = '';
    private string $title = '';
    private string $description = '';
    private string $remindAt = '';
    private string $frequency = 'Ponctuel';
    private string $status = 'Active';
    private ?string $createdAt = null;

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function getUserName(): string { return $this->userName; }
    public function setUserName(string $userName): void { $this->userName = $userName; }
    public function getRvId(): int { return $this->rvId; }
    public function setRvId(int $rvId): void { $this->rvId = $rvId; }
    public function getRvStart(): string { return $this->rvStart; }
    public function setRvStart(string $rvStart): void { $this->rvStart = $rvStart; }
    public function getRvReason(): string { return $this->rvReason; }
    public function setRvReason(string $rvReason): void { $this->rvReason = $rvReason; }
    public function getFiltre(): string { return $this->filtre; }
    public function setFiltre(string $filtre): void { $this->filtre = $filtre; }
    public function getTitle(): string { return $this->title; }
    public function setTitle(string $v): void { $this->title = $v; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $v): void { $this->description = $v; }
    public function getRemindAt(): string { return $this->remindAt; }
    public function setRemindAt(string $remindAt): void { $this->remindAt = $remindAt; }
    public function getFrequency(): string { return $this->frequency; }
    public function setFrequency(string $frequency): void { $this->frequency = $frequency; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function setCreatedAt(?string $createdAt): void { $this->createdAt = $createdAt; }

    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id = isset($row['id']) ? (int)$row['id'] : null;
        $model->userId = (int)($row['user_id'] ?? 0);
        $model->userName = (string)($row['user_name'] ?? '');
        $model->rvId = (int)($row['rv_id'] ?? 0);
        $model->rvStart = (string)($row['rv_start'] ?? '');
        $model->rvReason = (string)($row['rv_reason'] ?? '');
        $model->filtre = (string)($row['filtre'] ?? '');
        $model->title = (string)($row['title'] ?? $row['filtre'] ?? '');
        $model->description = (string)($row['description'] ?? '');
        $model->remindAt = (string)($row['date_heure_rappel'] ?? $row['remind_at'] ?? '');
        $model->frequency = (string)($row['frequence'] ?? $row['frequency'] ?? 'Ponctuel');
        $model->status = (string)($row['statut'] ?? $row['status'] ?? 'Active');
        $model->createdAt = isset($row['created_at']) ? (string)$row['created_at'] : null;
        return $model;
    }
}
