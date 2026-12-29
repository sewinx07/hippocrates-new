<?php
declare(strict_types=1);

/**
 * Entité HealthProfile (table `health_profiles`).
 * Attributs : id, userid, birthdate, genre, bloodtype, height_cm, weight_kg.
 */
final class HealthProfileModel
{
    private ?int $id = null;
    private int $userid = 0;
    private ?string $birthdate = null;
    private ?string $genre = null;
    private ?string $bloodtype = null;
    private ?int $heightCm = null;
    private ?float $weightKg = null;
    private ?string $updatedAt = null;

    public function __construct()
    {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getUserid(): int
    {
        return $this->userid;
    }

    public function setUserid(int $userid): void
    {
        $this->userid = $userid;
    }

    public function getBirthdate(): ?string
    {
        return $this->birthdate;
    }

    public function setBirthdate(?string $birthdate): void
    {
        $this->birthdate = $birthdate;
    }

    public function getGenre(): ?string
    {
        return $this->genre;
    }

    public function setGenre(?string $genre): void
    {
        $this->genre = $genre;
    }

    public function getBloodtype(): ?string
    {
        return $this->bloodtype;
    }

    public function setBloodtype(?string $bloodtype): void
    {
        $this->bloodtype = $bloodtype;
    }

    public function getHeightCm(): ?int
    {
        return $this->heightCm;
    }

    public function setHeightCm(?int $heightCm): void
    {
        $this->heightCm = $heightCm;
    }

    public function getWeightKg(): ?float
    {
        return $this->weightKg;
    }

    public function setWeightKg(?float $weightKg): void
    {
        $this->weightKg = $weightKg;
    }

    /** Indice de masse corporelle : poids (kg) / taille (m) au carré. */
    public function getBmi(): ?float
    {
        if ($this->heightCm === null || $this->weightKg === null || $this->heightCm <= 0) {
            return null;
        }
        return round($this->weightKg / ($this->heightCm / 100) ** 2, 1);
    }

    /** Catégorie de l'OMS, valable pour les adultes uniquement. */
    public function getBmiLabel(): string
    {
        $bmi = $this->getBmi();
        $age = $this->getCalculatedAge();
        if ($bmi === null || $age === null || $age < 18) {
            return '';
        }
        return match (true) {
            $bmi < 18.5 => 'Insuffisance pondérale',
            $bmi < 25   => 'Corpulence normale',
            $bmi < 30   => 'Surpoids',
            default     => 'Obésité',
        };
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?string $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }

    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id        = isset($row['id']) ? (int)$row['id'] : null;
        $model->userid    = (int)($row['userid'] ?? 0);
        $model->birthdate = isset($row['birthdate']) && $row['birthdate'] !== null ? (string)$row['birthdate'] : null;
        $model->genre     = isset($row['genre']) && $row['genre'] !== null ? (string)$row['genre'] : null;
        $model->bloodtype = isset($row['bloodtype']) && $row['bloodtype'] !== null ? (string)$row['bloodtype'] : null;
        $model->heightCm  = isset($row['height_cm']) ? (int)$row['height_cm'] : null;
        $model->weightKg  = isset($row['weight_kg']) ? (float)$row['weight_kg'] : null;
        $model->updatedAt = isset($row['updated_at']) ? (string)$row['updated_at'] : null;
        return $model;
    }

    /** Calcule l'âge en années à partir de `birthdate` si renseignée. */
    public function getCalculatedAge(): ?int
    {
        if ($this->birthdate === null || $this->birthdate === '') {
            return null;
        }
        try {
            $dob = new DateTimeImmutable($this->birthdate);
            $now = new DateTimeImmutable('today');
            return $dob->diff($now)->y;
        } catch (Throwable) {
            return null;
        }
    }
}
