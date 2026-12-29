<?php
declare(strict_types=1);

/**
 * Securite partagee : authentification, roles, CSRF, flash messages.
 */
class Security
{
    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function requireAuth(): void
    {
        if (!self::isAuthenticated()) {
            header('Location: ' . Hippo::urlConnexion('grv_login'));
            exit;
        }
    }

    public static function hasRole(string $role): bool
    {
        return self::isAuthenticated() && ($_SESSION['role'] ?? null) === $role;
    }

    public static function hasAnyRole(string ...$roles): bool
    {
        return self::isAuthenticated() && in_array($_SESSION['role'] ?? null, $roles, true);
    }

    public static function requireRole(string $role): void
    {
        self::requireAuth();
        if (($_SESSION['role'] ?? null) !== $role) {
            self::forbidden();
        }
    }

    public static function requireAnyRole(string ...$roles): void
    {
        self::requireAuth();
        if (!in_array($_SESSION['role'] ?? null, $roles, true)) {
            self::forbidden();
        }
    }

    /** Pages réservées au patient : l'administrateur est renvoyé vers son Back Office. */
    public static function requirePatient(): void
    {
        self::redirectAdmin('grv_admin_dashboard');
        self::requireRole('user');
    }

    /** Sépare les espaces : un administrateur qui ouvre une page du Front Office est redirigé. */
    public static function redirectAdmin(string $action): void
    {
        if (self::hasRole('admin')) {
            header('Location: index.php?action=' . $action);
            exit;
        }
    }

    public static function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrfToken(?string $token): bool
    {
        if ($token === null || $token === '' || empty($_SESSION['csrf_token'])) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /** Champ cache pret a etre insere dans chaque formulaire POST. */
    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="'
            . htmlspecialchars(self::getCsrfToken(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function currentUserId(): int
    {
        return (int)($_SESSION['user_id'] ?? 0);
    }

    public static function addToast(string $type, string $title, string $message): void
    {
        if (!isset($_SESSION['hippocrates_toasts']) || !is_array($_SESSION['hippocrates_toasts'])) {
            $_SESSION['hippocrates_toasts'] = [];
        }
        $_SESSION['hippocrates_toasts'][] = [
            'type'    => $type,
            'title'   => $title,
            'message' => $message,
        ];
    }

    /** @return array<int, array{type:string,title:string,message:string}> */
    public static function pullToasts(): array
    {
        $toasts = $_SESSION['hippocrates_toasts'] ?? [];
        unset($_SESSION['hippocrates_toasts']);
        if (!is_array($toasts)) {
            return [];
        }
        return $toasts;
    }

    public static function e(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    private static function forbidden(): void
    {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Accès refusé</title>'
            . '<link rel="stylesheet" href="views/layouts/hippocrates.css"><link rel="stylesheet" href="views/layouts/front.css"></head>'
            . '<body class="front"><main class="shell" style="padding:60px 20px;">'
            . '<div class="card" style="max-width:560px;margin:0 auto;text-align:center;">'
            . '<h1>Accès refusé</h1><p class="muted">Vous ne disposez pas des permissions necessaires.</p>'
            . '<a class="btn btn-primary" href="index.php">Retour a l\'accueil</a></div></main></body></html>';
        exit;
    }
}
