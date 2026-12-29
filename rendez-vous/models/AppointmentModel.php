<?php
declare(strict_types=1);

/** Modele de l'entite R.V (table `rv`). */
final class AppointmentModel
{
    private ?int $id = null;
    private int $userId = 0;
    private ?int $doctorId = null;
    private string $userName = '';
    private string $doctorName = '';
    private string $doctorSpecialty = '';
    private string $filtre = '';
    private ?string $plats = null;
    private string $reason = '';
    private ?string $notes = null;
    private string $startDatetime = '';
    private string $location = '';
    private string $status = 'pending';
    private ?string $createdAt = null;
    private int $reminderCount = 0;

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function getDoctorId(): ?int { return $this->doctorId; }
    public function setDoctorId(?int $doctorId): void { $this->doctorId = $doctorId; }
    public function getUserName(): string { return $this->userName; }
    public function setUserName(string $userName): void { $this->userName = $userName; }
    public function getDoctorName(): string { return $this->doctorName; }
    public function setDoctorName(string $v): void { $this->doctorName = $v; }
    public function getDoctorSpecialty(): string { return $this->doctorSpecialty; }
    public function setDoctorSpecialty(string $v): void { $this->doctorSpecialty = $v; }
    public function getFiltre(): string { return $this->filtre; }
    public function setFiltre(string $filtre): void { $this->filtre = $filtre; }
    public function getPlats(): ?string { return $this->plats; }
    public function setPlats(?string $plats): void { $this->plats = $plats; }
    public function getReason(): string { return $this->reason; }
    public function setReason(string $reason): void { $this->reason = $reason; }
    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $notes): void { $this->notes = $notes; }
    public function getStartDatetime(): string { return $this->startDatetime; }
    public function setStartDatetime(string $startDatetime): void { $this->startDatetime = $startDatetime; }
    public function getLocation(): string { return $this->location; }
    public function setLocation(string $location): void { $this->location = $location; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function setCreatedAt(?string $createdAt): void { $this->createdAt = $createdAt; }
    public function getReminderCount(): int { return $this->reminderCount; }
    public function setReminderCount(int $reminderCount): void { $this->reminderCount = $reminderCount; }

    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id = isset($row['id']) ? (int)$row['id'] : null;
        $model->userId = (int)($row['user_id'] ?? 0);
        $model->doctorId = isset($row['doctor_id']) && $row['doctor_id'] !== null ? (int)$row['doctor_id'] : null;
        $model->userName = (string)($row['user_name'] ?? '');
        $model->doctorName = (string)($row['doctor_name'] ?? '');
        $model->doctorSpecialty = (string)($row['doctor_specialty'] ?? '');
        $model->filtre = (string)($row['filtre'] ?? '');
        $model->plats = isset($row['plats']) && $row['plats'] !== null ? (string)$row['plats'] : null;
        $model->reason = (string)($row['raison'] ?? $row['reason'] ?? '');
        $model->notes = isset($row['notes']) && $row['notes'] !== null ? (string)$row['notes'] : null;
        $model->startDatetime = (string)($row['date_heure_debut'] ?? $row['start_datetime'] ?? '');
        $model->location = (string)($row['lieu'] ?? $row['location'] ?? '');
        $model->status = (string)($row['status'] ?? 'pending');
        $model->createdAt = isset($row['created_at']) ? (string)$row['created_at'] : null;
        $model->reminderCount = (int)($row['reminder_count'] ?? 0);
        return $model;
    }
}
