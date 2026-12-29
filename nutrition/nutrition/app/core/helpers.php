<?php
/**
 * app/core/helpers.php
 * Fonctions utilitaires globales utilisées par les contrôleurs et les vues.
 */

const ROLE_USER  = 'user';
const ROLE_PRO   = 'professionnel';
const ROLE_ADMIN = 'admin';

/** Lit la configuration (notation pointée : config('db.host')). */
function config(?string $key = null, $default = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/../config/config.php';
    }
    if ($key === null) {
        return $cfg;
    }
    $value = $cfg;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** Échappement HTML systématique (protection XSS en sortie). */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** URL d'une action : index.php?action=xxx&param=yyy */
function url(string $action = 'home', array $params = []): string
{
    $query = ['action' => $action] + $params;
    return 'index.php?' . http_build_query($query);
}

/** Jeton CSRF + champ caché de formulaire. */
function csrf_token(): string
{
    return Csrf::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(Csrf::token()) . '">';
}

/**
 * Messages flash : flash('success', 'Message') pour écrire,
 * flash() pour lire et vider.
 */
function flash(?string $type = null, ?string $message = null): array
{
    if ($type !== null && $message !== null) {
        $_SESSION['flash'][$type][] = $message;
        return [];
    }
    $all = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $all;
}

/** Valeur échappée d'un champ de formulaire ($old = anciennes saisies ou modèle). */
function old_value(array $old, string $key, $default = ''): string
{
    return e($old[$key] ?? $default);
}

/** Classe CSS d'un champ en erreur. */
function is_invalid(array $errors, string $key): string
{
    return isset($errors[$key]) ? 'input-invalid' : '';
}

/** Message d'erreur sous un champ. */
function feedback(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<div class="field-error">' . e($errors[$key]) . '</div>' : '';
}

/** Formatage de date/heure lisible. */
function format_date(?string $value, string $format = 'd/m/Y H:i'): string
{
    if (!$value) {
        return '—';
    }
    $ts = strtotime($value);
    return $ts ? date($format, $ts) : e($value);
}

/** Tronque un texte (sans couper un mot) pour les cartes/listes. */
function excerpt(?string $text, int $length = 140): string
{
    $text = trim(strip_tags((string) $text));
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $length)) . '…';
}

/** Messages flash (success | danger | warning | info). */
function flash_messages(): string
{
    $html = '';
    foreach (flash() as $type => $messages) {
        $class = in_array($type, ['success', 'danger', 'warning', 'info'], true) ? $type : 'info';
        foreach ($messages as $message) {
            $html .= '<div class="alert alert-' . $class . '" role="alert">' . e($message) . '</div>';
        }
    }
    return $html;
}

/**
 * Liens de pagination.
 * $pagination = résultat de Pagination::make() ; $params = filtres à conserver dans l'URL.
 */
function pagination_links(array $pagination, string $action, array $params = []): string
{
    if (($pagination['pages'] ?? 1) <= 1) {
        return '';
    }
    $html = '<nav class="pagination" aria-label="Pagination">';
    for ($i = 1; $i <= $pagination['pages']; $i++) {
        $href  = e(url($action, array_filter($params, fn($v) => $v !== '' && $v !== null) + ['page' => $i]));
        $html .= '<a href="' . $href . '"' . ($i === $pagination['page'] ? ' aria-current="page"' : '') . '>' . $i . '</a>';
    }
    return $html . '</nav>';
}
