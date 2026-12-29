<?php
declare(strict_types=1);

final class DoctorModel
{
    private ?int $id = null;
    private ?int $userId = null;
    private string $name = '';
    private string $specialty = '';
    private ?string $phone = null;
    private ?string $photo = null;
    private ?string $createdAt = null;

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getUserId(): ?int { return $this->userId; }
    public function setUserId(?int $userId): void { $this->userId = $userId; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name = $name; }
    public function getSpecialty(): string { return $this->specialty; }
    public function setSpecialty(string $specialty): void { $this->specialty = $specialty; }
    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): void { $this->phone = $phone; }
    public function getPhoto(): ?string { return $this->photo; }
    public function setPhoto(?string $photo): void { $this->photo = $photo; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function setCreatedAt(?string $createdAt): void { $this->createdAt = $createdAt; }

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->id = isset($row['id']) ? (int)$row['id'] : null;
        $m->userId = isset($row['user_id']) && $row['user_id'] !== null ? (int)$row['user_id'] : null;
        $m->name = (string)($row['name'] ?? '');
        $m->specialty = (string)($row['specialty'] ?? '');
        $m->phone = isset($row['phone']) && $row['phone'] !== '' ? (string)$row['phone'] : null;
        $m->photo = isset($row['photo']) && $row['photo'] !== '' ? (string)$row['photo'] : null;
        $m->createdAt = isset($row['created_at']) ? (string)$row['created_at'] : null;
        return $m;
    }
}
