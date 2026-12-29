<?php
declare(strict_types=1);

/**
 * Sécurité du module : jeton CSRF, compte connecté et contrôle des rôles.
 * La session elle-même est ouverte par commun/Hippo.php (identique dans tous les modules).
 */
class Security
{
    public static function csrfToken(): string
    {
        return Hippo::csrf();
    }

    public static function verifyCsrfToken(?string $token): bool
    {
        return is_string($token) && $token !== '' && !empty($_SESSION['csrf_token']) && hash_equals((string)$_SESSION['csrf_token'], $token);
    }

    public static function currentUserId(): int
    {
        return (int)($_SESSION['user_id'] ?? 0);
    }

    public static function currentUsername(): string
    {
        return (string)($_SESSION['username'] ?? '');
    }

    public static function currentRole(): string
    {
        return (string)($_SESSION['role'] ?? '');
    }

    public static function requireAuth(): void
    {
        if (self::currentUserId() <= 0) {
            $_SESSION['hippocrates_errors'] = ['Veuillez vous connecter pour accéder à cette page.'];
            header('Location: ' . Hippo::urlConnexion('mod1_login'));
            exit;
        }
    }

    public static function requireRole(string|array $roles): void
    {
        self::requireAuth();
        if (!in_array(self::currentRole(), (array)$roles, true)) {
            http_response_code(403);
            Hippo::message('Accès refusé', 'Votre compte n\'a pas les droits nécessaires pour ouvrir cette page.');
            exit;
        }
    }
}
