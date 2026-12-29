<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

/**
 * Lecture de la table partagée `users` (module Utilisateurs) + numéro de téléphone pour les SMS.
 */
class UserModel extends BaseModel
{
    private int $id = 0;
    private string $username = '';
    private string $email = '';
    private string $passwordHash = '';
    private string $role = 'user';
    private ?string $phone = null;
    private string $fullName = '';
    private bool $active = true;

    public function getId(): int { return $this->id; }
    public function getUsername(): string { return $this->username; }
    public function getEmail(): string { return $this->email; }
    public function getPasswordHash(): string { return $this->passwordHash; }
    public function getRole(): string { return $this->role; }
    public function getPhone(): ?string { return $this->phone; }
    public function getFullName(): string { return $this->fullName; }
    public function isActive(): bool { return $this->active; }

    public static function fromArray(array $row): self
    {
        $user = new self();
        $user->id = (int) ($row['id'] ?? 0);
        $user->username = (string) ($row['username'] ?? '');
        $user->email = (string) ($row['email'] ?? '');
        $user->passwordHash = (string) ($row['password'] ?? '');
        $user->role = (string) ($row['role'] ?? 'user');
        $user->phone = isset($row['phone']) && $row['phone'] !== '' ? (string) $row['phone'] : null;
        $user->fullName = (string) ($row['full_name'] ?? '');
        $user->active = ($row['status'] ?? 'active') === 'active';
        return $user;
    }

    private const COLUMNS = 'id, username, email, password, role, phone, full_name, status';

    /** Connexion par nom d'utilisateur OU e-mail. */
    public static function findByLogin(string $login): ?self
    {
        $row = self::run(
            'SELECT ' . self::COLUMNS . ' FROM users WHERE username = :login_name OR email = :login_mail LIMIT 1',
            [':login_name' => $login, ':login_mail' => $login]
        )->fetch();
        return $row === false ? null : self::fromArray($row);
    }

    public static function findById(int $id): ?self
    {
        $row = self::run('SELECT ' . self::COLUMNS . ' FROM users WHERE id = :id LIMIT 1', [':id' => $id])->fetch();
        return $row === false ? null : self::fromArray($row);
    }

    public static function updatePhone(int $id, ?string $phone): void
    {
        self::run('UPDATE users SET phone = :phone WHERE id = :id', [':phone' => $phone, ':id' => $id]);
    }

    /** @return array<int, array{id: int, phone: string}> administrateurs joignables par SMS */
    public static function findAdminsWithPhone(): array
    {
        $rows = self::run(
            "SELECT id, phone FROM users WHERE role = 'admin' AND phone IS NOT NULL AND phone <> ''"
        )->fetchAll();
        return array_map(fn($r) => ['id' => (int) $r['id'], 'phone' => (string) $r['phone']], $rows);
    }

    public static function countAll(): int
    {
        return (int) self::run('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    /** @return array<int, array{id: int, phone: string}> tous les utilisateurs joignables par SMS */
    public static function findAllWithPhone(): array
    {
        $rows = self::run("SELECT id, phone FROM users WHERE phone IS NOT NULL AND phone <> ''")->fetchAll();
        return array_map(fn($r) => ['id' => (int) $r['id'], 'phone' => (string) $r['phone']], $rows);
    }

    public static function usernameExists(string $username): bool
    {
        return self::run('SELECT 1 FROM users WHERE username = :u LIMIT 1', [':u' => $username])->fetch() !== false;
    }

    public static function emailExists(string $email): bool
    {
        return self::run('SELECT 1 FROM users WHERE email = :e LIMIT 1', [':e' => $email])->fetch() !== false;
    }

    /** Crée un compte. $passwordHash doit déjà être haché (password_hash). */
    public static function create(string $fullName, string $username, string $email, string $passwordHash, string $role, ?string $phone): void
    {
        self::run(
            'INSERT INTO users (full_name, username, email, password, role, phone) VALUES (:full_name, :username, :email, :password, :role, :phone)',
            [':full_name' => $fullName, ':username' => $username, ':email' => $email, ':password' => $passwordHash, ':role' => $role, ':phone' => $phone]
        );
    }
}
