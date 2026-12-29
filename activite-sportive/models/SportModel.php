<?php
declare(strict_types=1);

/**
 * Entité Sport (table `sports`).
 * Modèle purement orienté données : AUCUNE requete SQL ici.
 */
final class SportModel
{
    private ?int $id = null;
    private string $name = '';
    private string $description = '';
    private string $category = 'outdoor';
    private string $difficultyLevel = 'beginner';
    private string $requiredEquipment = '';
    private ?string $image = null;
    private float $met = 5.0;
    private ?string $createdAt = null;

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name = $name; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function getCategory(): string { return $this->category; }
    public function setCategory(string $category): void { $this->category = $category; }
    public function getDifficultyLevel(): string { return $this->difficultyLevel; }
    public function setDifficultyLevel(string $difficultyLevel): void { $this->difficultyLevel = $difficultyLevel; }
    public function getRequiredEquipment(): string { return $this->requiredEquipment; }
    public function setRequiredEquipment(string $requiredEquipment): void { $this->requiredEquipment = $requiredEquipment; }
    public function getImage(): ?string { return $this->image; }
    public function setImage(?string $image): void { $this->image = $image; }
    /** Coût énergétique moyen (MET), utilisé pour estimer les calories. */
    public function getMet(): float { return $this->met; }
    public function setMet(float $met): void { $this->met = $met; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function setCreatedAt(?string $createdAt): void { $this->createdAt = $createdAt; }

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->id = isset($row['id']) ? (int)$row['id'] : null;
        $m->name = (string)($row['name'] ?? '');
        $m->description = (string)($row['description'] ?? '');
        $m->category = (string)($row['category'] ?? 'outdoor');
        $m->difficultyLevel = (string)($row['difficulty_level'] ?? 'beginner');
        $m->requiredEquipment = (string)($row['required_equipment'] ?? '');
        $m->image = isset($row['image']) && $row['image'] !== null ? (string)$row['image'] : null;
        $m->met = (float)($row['met'] ?? 5);
        $m->createdAt = isset($row['created_at']) ? (string)$row['created_at'] : null;
        return $m;
    }
}
