<?php
/**
 * app/core/Auth.php
 * État d'authentification et contrôle d'accès basé sur les rôles (lecture de $_SESSION).
 * Aucun accès base de données ici : voir AuthController pour la vérification des identifiants.
 */
final class Auth
{
    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function id(): int
    {
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    public static function role(): ?string
    {
        return $_SESSION['role'] ?? null;
    }

    public static function username(): string
    {
        return (string) ($_SESSION['username'] ?? '');
    }

    /** L'utilisateur connecté possède-t-il l'un de ces rôles ? */
    public static function hasRole(string ...$roles): bool
    {
        return self::isAuthenticated() && in_array(self::role(), $roles, true);
    }

    /** Ouvre la session applicative (appelé après vérification des identifiants). */
    public static function startSession(int $id, string $username, string $fullName, string $role): void
    {
        session_regenerate_id(true); // anti fixation de session
        $_SESSION['user_id']       = $id;
        $_SESSION['username']      = $username;
        $_SESSION['full_name']     = $fullName;
        $_SESSION['role']          = $role;
        $_SESSION['last_activity'] = time();
        unset($_SESSION['csrf_token']); // nouveau jeton après connexion
    }

    /** Détruit complètement la session (cookie + données serveur). */
    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    /** Page d'atterrissage selon le rôle. */
    public static function homeAction(): string
    {
        if (!self::isAuthenticated()) {
            return 'login';
        }
        return self::hasRole(ROLE_ADMIN) ? 'admin.nutrition' : 'nutrition';
    }

    /** Redirige vers la connexion si l'utilisateur n'est pas authentifié. */
    public static function requireAuth(): void
    {
        if (!self::isAuthenticated()) {
            flash('warning', 'Veuillez vous connecter pour accéder à cette page.');
            header('Location: ' . Hippo::urlConnexion('login'));
            exit;
        }
    }

    /** Erreur 403 si l'utilisateur n'a pas l'un des rôles exigés. */
    public static function requireRole(string ...$roles): void
    {
        self::requireAuth();
        if (!in_array(self::role(), $roles, true)) {
            Router::error(403);
        }
    }
}
