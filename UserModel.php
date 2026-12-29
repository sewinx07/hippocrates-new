<?php
declare(strict_types=1);

/**
 * Entité User (table `users`).
 * Modèle purement orienté données : AUCUNE requête SQL n'est présente ici.
 */
final class UserModel
{
    private ?int $id = null;
    private string $username = '';
    private string $email = '';
    private string $password = '';
    private string $role = 'user';
    private string $status = 'active';
    private string $fullName = '';
    private string $phone = '';
    private ?string $createdAt = null;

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

    public function getUsername(): string
    {
        return $this->username;
    }

    public function setUsername(string $username): void
    {
        $this->username = $username;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): void
    {
        $this->role = $role;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getFullName(): string
    {
        return $this->fullName;
    }

    public function setFullName(string $fullName): void
    {
        $this->fullName = $fullName;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function setPhone(string $phone): void
    {
        $this->phone = $phone;
    }

    /** Nom complet s'il est renseigné, sinon le nom d'utilisateur. */
    public function getDisplayName(): string
    {
        return $this->fullName !== '' ? $this->fullName : $this->username;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    /** Construit l'entité à partir d'une ligne PDO (FETCH_ASSOC). */
    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id = isset($row['id']) ? (int)$row['id'] : null;
        $model->username = (string)($row['username'] ?? '');
        $model->email = (string)($row['email'] ?? '');
        $model->password = (string)($row['password'] ?? '');
        $model->role = (string)($row['role'] ?? 'user');
        $model->status = (string)($row['status'] ?? 'active');
        $model->fullName = (string)($row['full_name'] ?? '');
        $model->phone = (string)($row['phone'] ?? '');
        $model->createdAt = isset($row['created_at']) ? (string)$row['created_at'] : null;
        return $model;
    }
}
