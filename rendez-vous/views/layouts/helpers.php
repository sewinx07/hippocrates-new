<?php
declare(strict_types=1);

/** Fonctions d'affichage partagées par les layouts et les vues (aucun SQL ici). */

if (!function_exists('h')) {
    function h(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

/** Icône du socle commun. */
function icon(string $name, int $size = 18): string
{
    return Hippo::icone($name, $size);
}

function specialty_icon(string $specialty): string
{
    $s = mb_strtolower($specialty);
    if (str_contains($s, 'cardio')) { return 'heart'; }
    if (str_contains($s, 'diatr')) { return 'child'; }
    if (str_contains($s, 'dermato')) { return 'skin'; }
    if (str_contains($s, 'gyn')) { return 'female'; }
    return 'stetho';
}

function initials(string $name): string
{
    return Hippo::initiales($name);
}

/** Photo réelle du médecin si elle existe, sinon ses initiales (aucune photo fictive). */
function doctor_avatar(string $name, ?string $photo, string $class = ''): string
{
    $classes = trim('doc-avatar ' . $class);
    if ($photo !== null && preg_match('#^assets/uploads/doctors/[A-Za-z0-9_.-]+$#', $photo) && is_file(__DIR__ . '/../../' . $photo)) {
        return '<span class="' . h($classes) . '"><img src="' . h($photo) . '" alt="Photo de ' . h($name) . '"></span>';
    }
    return '<span class="' . h($classes) . '" aria-hidden="true">' . h(initials($name)) . '</span>';
}

function fr_month(int $month): string
{
    return ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'][$month - 1];
}

/** Exemple : « mardi 5 janvier 2027 ». */
function fr_long_date(string $sql): string
{
    $t = strtotime($sql);
    if ($t === false) { return $sql; }
    $days = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];
    return $days[(int)date('N', $t) - 1] . ' ' . (int)date('j', $t) . ' ' . fr_month((int)date('n', $t)) . ' ' . date('Y', $t);
}

function fr_month_short(int $month): string
{
    return ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'][$month - 1];
}

/** Pastille de date (jour + mois abrégé). */
function date_block(string $sql): string
{
    $t = strtotime($sql);
    return '<span class="date-block"><strong>' . date('d', $t) . '</strong><span>' . h(fr_month_short((int)date('n', $t))) . '</span><em>' . date('H:i', $t) . '</em></span>';
}

function status_badge(string $status): string
{
    return '<span class="badge ' . h($status) . '">' . h(GrvController::statusLabel($status)) . '</span>';
}

function reminder_badge(string $status): string
{
    return '<span class="badge ' . ($status === 'Active' ? 'active' : 'disabled') . '">' . h($status) . '</span>';
}

function render_toasts(array $toasts): void
{
    if ($toasts === []) { return; }
    echo '<div class="toast-wrap" aria-live="polite" aria-label="Notifications">';
    foreach ($toasts as $toast) {
        $type = (string)($toast['type'] ?? 'info');
        echo '<div class="toast ' . h($type) . '" data-toast><span class="toast-icon">' . icon($type === 'error' ? 'x' : 'check') . '</span>'
            . '<div><div class="toast-title">' . h($toast['title'] ?? 'Notification') . '</div><p class="toast-msg">' . h($toast['message'] ?? '') . '</p></div>'
            . '<button type="button" class="toast-close" data-toast-close aria-label="Fermer">&times;</button></div>';
    }
    echo '</div>';
}
