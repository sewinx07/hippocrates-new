<?php
/**
 * app/Models/UserModel.php
 * Modèle : représente UNE donnée. Uniquement des attributs privés, des getters/setters
 * et fromArray(). Aucune requête SQL, aucune logique métier.
 */
class UserModel
{
    // ------------------------------------------------------------
    // ATTRIBUTES
    // ------------------------------------------------------------
    private int $id = 0;
    private string $username = '';
    private string $email = '';
    private string $password = '';
    private string $role = 'user';
    private string $status = 'active';
    private string $fullName = '';
    private int $failedAttempts = 0;
    private ?string $lockedUntil = null;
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

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getFullName(): string
    {
        return $this->fullName;
    }

    public function getFailedAttempts(): int
    {
        return $this->failedAttempts;
    }

    public function getLockedUntil(): ?string
    {
        return $this->lockedUntil;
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

    public function setUsername(string $username): void
    {
        $this->username = $username;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    public function setRole(string $role): void
    {
        $this->role = $role;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function setFullName(string $fullName): void
    {
        $this->fullName = $fullName;
    }

    public function setFailedAttempts(int $failedAttempts): void
    {
        $this->failedAttempts = $failedAttempts;
    }

    public function setLockedUntil(?string $lockedUntil): void
    {
        $this->lockedUntil = $lockedUntil;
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
        $m->setUsername((string) ($row['username'] ?? ''));
        $m->setEmail((string) ($row['email'] ?? ''));
        $m->setPassword((string) ($row['password'] ?? ''));
        $m->setRole((string) ($row['role'] ?? 'user'));
        $m->setStatus((string) ($row['status'] ?? 'active'));
        $m->setFullName((string) ($row['full_name'] ?? ''));
        $m->setFailedAttempts((int) ($row['failed_attempts'] ?? 0));
        $m->setLockedUntil(isset($row['locked_until']) ? (string) $row['locked_until'] : null);
        $m->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $m;
    }
}
