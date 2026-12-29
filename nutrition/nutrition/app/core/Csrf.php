<?php
/**
 * app/core/Csrf.php
 * Protection CSRF : un jeton unique par session, comparé avec hash_equals().
 * La vérification est appliquée automatiquement à TOUTE requête POST par le Router.
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verify(?string $token): bool
    {
        if (!$token || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }
}
