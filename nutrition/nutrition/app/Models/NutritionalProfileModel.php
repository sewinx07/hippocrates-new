<?php
/**
 * app/Models/NutritionalProfileModel.php
 * Modèle : représente UNE donnée. Uniquement des attributs privés, des getters/setters
 * et fromArray(). Aucune requête SQL, aucune logique métier.
 */
class NutritionalProfileModel
{
    // Valeurs autorisées (alignées sur les ENUM de la table nutritional_profiles)
    public const OBJECTIVES = [
        'weight_loss'       => 'Perte de poids',
        'muscle_gain'       => 'Prise de masse',
        'maintenance'       => 'Maintien du poids',
        'heart_health'      => 'Santé cardiaque',
        'diabetes_control'  => 'Contrôle de la glycémie',
        'general_wellbeing' => 'Bien-être général',
    ];
    public const DIETS = [
        'omnivore'      => 'Omnivore',
        'vegetarian'    => 'Végétarien',
        'vegan'         => 'Végétalien (vegan)',
        'gluten_free'   => 'Sans gluten',
        'lactose_free'  => 'Sans lactose',
        'halal'         => 'Halal',
        'keto'          => 'Cétogène (keto)',
        'mediterranean' => 'Méditerranéen',
    ];
    public const MIN_CALORIES = 800;
    public const MAX_CALORIES = 6000;

    // ------------------------------------------------------------
    // ATTRIBUTES
    // ------------------------------------------------------------
    private int $id = 0;
    private int $userId = 0;
    private string $objective = 'maintenance';
    private string $diet = 'omnivore';
    private int $caloriesPerDay = 2000;
    private string $createdAt = '';
    private ?string $updatedAt = null;

    // ------------------------------------------------------------
    // CONSTRUCTOR
    // ------------------------------------------------------------
    public function __construct()
    {
    }

    // ------------------------------------------------------------
    // GETTERS
    // ------------------------------------------------------------
    public function getId(): int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getObjective(): string
    {
        return $this->objective;
    }

    public function getDiet(): string
    {
        return $this->diet;
    }

    public function getCaloriesPerDay(): int
    {
        return $this->caloriesPerDay;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }

    // ------------------------------------------------------------
    // SETTERS
    // ------------------------------------------------------------
    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function setUserId(int $userId): void
    {
        $this->userId = $userId;
    }

    public function setObjective(string $objective): void
    {
        $this->objective = $objective;
    }

    public function setDiet(string $diet): void
    {
        $this->diet = $diet;
    }

    public function setCaloriesPerDay(int $caloriesPerDay): void
    {
        $this->caloriesPerDay = $caloriesPerDay;
    }

    public function setCreatedAt(string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function setUpdatedAt(?string $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }

    // ------------------------------------------------------------
    // CONVERT ARRAY (ligne SQL) TO OBJECT
    // ------------------------------------------------------------
    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->setId((int) ($row['id'] ?? 0));
        $m->setUserId((int) ($row['user_id'] ?? 0));
        $m->setObjective((string) ($row['objective'] ?? 'maintenance'));
        $m->setDiet((string) ($row['diet'] ?? 'omnivore'));
        $m->setCaloriesPerDay((int) ($row['calories_per_day'] ?? 2000));
        $m->setCreatedAt((string) ($row['created_at'] ?? ''));
        $m->setUpdatedAt(isset($row['updated_at']) ? (string) $row['updated_at'] : null);
        return $m;
    }
}
