<?php
/**
 * app/Models/MealLogModel.php
 * Modèle : représente UNE donnée. Uniquement des attributs privés, des getters/setters
 * et fromArray(). Aucune requête SQL, aucune logique métier.
 */
class MealLogModel
{
    // Valeurs autorisées (alignées sur les ENUM de la table meal_logs)
    public const MEAL_TYPES = [
        'breakfast' => 'Petit-déjeuner',
        'lunch'     => 'Déjeuner',
        'dinner'    => 'Dîner',
        'snack'     => 'Collation',
    ];
    public const FOOD_TYPES = [
        'fruits'     => 'Fruits',
        'vegetables' => 'Légumes',
        'cereals'    => 'Céréales / féculents',
        'legumes'    => 'Légumineuses',
        'meat'       => 'Viande',
        'fish'       => 'Poisson / fruits de mer',
        'eggs'       => 'Œufs',
        'dairy'      => 'Produits laitiers',
        'sweets'     => 'Sucreries / pâtisseries',
        'fast_food'  => 'Fast-food',
        'drinks'     => 'Boissons',
        'other'      => 'Autre',
    ];
    public const MAX_CALORIES_PER_MEAL = 3000;

    // ------------------------------------------------------------
    // ATTRIBUTES
    // ------------------------------------------------------------
    private int $id = 0;
    private int $userId = 0;
    private string $eatenAt = '';
    private string $mealType = 'breakfast';
    private string $foodType = 'other';
    private string $foodName = '';
    private int $totalCalories = 0;
    private ?string $notes = null;
    private string $createdAt = '';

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

    public function getEatenAt(): string
    {
        return $this->eatenAt;
    }

    public function getMealType(): string
    {
        return $this->mealType;
    }

    public function getFoodType(): string
    {
        return $this->foodType;
    }

    public function getFoodName(): string
    {
        return $this->foodName;
    }

    public function getTotalCalories(): int
    {
        return $this->totalCalories;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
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

    public function setEatenAt(string $eatenAt): void
    {
        $this->eatenAt = $eatenAt;
    }

    public function setMealType(string $mealType): void
    {
        $this->mealType = $mealType;
    }

    public function setFoodType(string $foodType): void
    {
        $this->foodType = $foodType;
    }

    public function setFoodName(string $foodName): void
    {
        $this->foodName = $foodName;
    }

    public function setTotalCalories(int $totalCalories): void
    {
        $this->totalCalories = $totalCalories;
    }

    public function setNotes(?string $notes): void
    {
        $this->notes = $notes;
    }

    public function setCreatedAt(string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    // ------------------------------------------------------------
    // CONVERT ARRAY (ligne SQL) TO OBJECT
    // ------------------------------------------------------------
    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->setId((int) ($row['id'] ?? 0));
        $m->setUserId((int) ($row['user_id'] ?? 0));
        $m->setEatenAt((string) ($row['eaten_at'] ?? ''));
        $m->setMealType((string) ($row['meal_type'] ?? 'breakfast'));
        $m->setFoodType((string) ($row['food_type'] ?? 'other'));
        $m->setFoodName((string) ($row['food_name'] ?? ''));
        $m->setTotalCalories((int) ($row['total_calories'] ?? 0));
        $m->setNotes(isset($row['notes']) ? (string) $row['notes'] : null);
        $m->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $m;
    }
}
