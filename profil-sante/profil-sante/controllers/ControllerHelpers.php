<?php
declare(strict_types=1);

/**
 * Outils communs aux contrôleurs (messages flash, redirections, CSRF).
 * Utilisé par AuthController, HealthProfileController et ConsultationController (principe DRY).
 * Les classes qui l'utilisent étendent Security (verifyCsrfToken).
 */
trait ControllerHelpers
{
    private static function redirect(string $action): void
    {
        header('Location: index.php?action=' . $action);
        exit;
    }

    /** Enregistre les erreurs (et les anciennes valeurs saisies) puis redirige. */
    private static function failWith(string $action, array $errors, array $old = []): void
    {
        $_SESSION['hippocrates_errors'] = $errors;
        $_SESSION['hippocrates_old']    = $old;
        self::redirect($action);
    }

    private static function succeed(string $action, string $message): void
    {
        $_SESSION['hippocrates_success'] = $message;
        self::redirect($action);
    }

    private static function requireCsrf(): void
    {
        if (!self::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Jeton CSRF invalide ou expiré.');
        }
    }
}
