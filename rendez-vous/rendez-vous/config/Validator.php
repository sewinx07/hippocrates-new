<?php
declare(strict_types=1);

/**
 * Validation serveur unique pour tous les formulaires de l'application.
 * Chaque méthode retourne un message d'erreur (string) ou null si la valeur est valide.
 * Aucune validation n'est faite en HTML ni en JavaScript : le navigateur n'est jamais cru.
 */
final class Validator
{
    /** Téléphone accepté par l'application : + facultatif, chiffres et espaces, 8 à 20 caractères. */
    public const PHONE_REGEX = '/^\+?[0-9 ]{8,20}$/';
    public const USERNAME_REGEX = '/^[A-Za-z0-9_.-]{3,50}$/';
    /** Noms de personnes : lettres (accents inclus), espaces, point, apostrophe, tiret. */
    public const PERSON_REGEX = '/^\p{L}[\p{L}\p{M} .\'’-]*$/u';
    /** Libellés (spécialité, ville, délégation) : lettres + ponctuation courante, chiffres interdits. */
    public const LABEL_REGEX = '/^\p{L}[\p{L}\p{M} .,\'’()\/&-]*$/u';

    /** Lit une valeur POST/GET texte : toujours une chaîne, jamais un tableau, espaces supprimés. */
    public static function str(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    /** Longueur obligatoire (ou facultative si $required = false). */
    public static function length(string $value, int $min, int $max, string $label, bool $required = true): ?string
    {
        $len = mb_strlen($value);
        if ($len === 0) {
            return $required ? "$label est obligatoire." : null;
        }
        if ($len < $min) { return "$label : $min caractères minimum."; }
        if ($len > $max) { return "$label : $max caractères maximum."; }
        return null;
    }

    public static function fullName(string $value, string $label = 'Le nom complet'): ?string
    {
        $e = self::length($value, 2, 100, $label);
        if ($e !== null) { return $e; }
        return preg_match(self::PERSON_REGEX, $value) ? null : "$label contient des caractères non autorisés (lettres, espaces, . ' - uniquement).";
    }

    public static function label(string $value, string $label, int $min = 2, int $max = 100, bool $required = true): ?string
    {
        $e = self::length($value, $min, $max, $label, $required);
        if ($e !== null || $value === '') { return $e; }
        return preg_match(self::LABEL_REGEX, $value) ? null : "$label contient des caractères non autorisés.";
    }

    public static function username(string $value): ?string
    {
        if ($value === '') { return 'Le nom d\'utilisateur est obligatoire.'; }
        return preg_match(self::USERNAME_REGEX, $value) ? null : 'Nom d\'utilisateur : 3 à 50 caractères, lettres sans accent, chiffres, . _ -';
    }

    public static function email(string $value): ?string
    {
        if ($value === '') { return 'L\'email est obligatoire.'; }
        if (!str_contains($value, '@')) { return 'L\'email doit contenir le caractère @.'; }
        if (mb_strlen($value) > 150) { return 'L\'email est trop long (150 caractères maximum).'; }
        $domain = substr($value, (int)strrpos($value, '@') + 1);
        if ($domain === '') { return 'L\'email doit comporter un domaine après @ (ex. gmail.com).'; }
        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false
            || !preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/i', $domain)) {
            return 'Adresse email invalide (exemple : nom@domaine.com).';
        }
        return null;
    }

    public static function phone(string $value, bool $required = false): ?string
    {
        if ($value === '') { return $required ? 'Le téléphone est obligatoire.' : null; }
        return preg_match(self::PHONE_REGEX, $value) ? null : 'Numéro de téléphone invalide (chiffres et espaces, + facultatif au début, 8 à 20 caractères).';
    }

    /** Règles de mot de passe : 8 caractères, majuscule, minuscule, chiffre, caractère spécial, 72 octets max. */
    public static function password(string $value): ?string
    {
        if ($value === '') { return 'Le mot de passe est obligatoire.'; }
        $missing = [];
        foreach (['8 caractères' => '/.{8,}/u', 'une majuscule' => '/\p{Lu}/u', 'une minuscule' => '/\p{Ll}/u',
                  'un chiffre' => '/[0-9]/', 'un caractère spécial' => '/[^\p{L}\p{N}\s]/u'] as $label => $rx) {
            if (!preg_match($rx, $value)) { $missing[] = $label; }
        }
        if ($missing !== []) { return 'Il manque : ' . implode(', ', $missing) . '.'; }
        return strlen($value) > 72 ? 'Mot de passe trop long (72 octets maximum).' : null;
    }

    public static function passwordConfirm(string $password, string $confirm): ?string
    {
        if ($confirm === '') { return 'Veuillez confirmer le mot de passe.'; }
        return hash_equals($password, $confirm) ? null : 'Les mots de passe ne correspondent pas.';
    }

    /** Identifiant d'enregistrement : entier strictement positif, sous forme de chiffres uniquement. */
    public static function id(mixed $value): int
    {
        return is_string($value) && ctype_digit($value) && strlen($value) <= 10 && (int)$value > 0 ? (int)$value : 0;
    }

    /** Valeur dans une liste blanche (statut, fréquence, gouvernorat...). */
    public static function inList(string $value, array $allowed, string $message): ?string
    {
        return in_array($value, $allowed, true) ? null : $message;
    }

    /** Date Y-m-d réelle (rejette 2026-02-30). */
    public static function date(string $value): ?DateTime
    {
        $d = DateTime::createFromFormat('!Y-m-d', $value);
        $err = DateTime::getLastErrors();
        if (!$d instanceof DateTime || (is_array($err) && ($err['warning_count'] > 0 || $err['error_count'] > 0))) { return null; }
        return $d->format('Y-m-d') === $value ? $d : null;
    }

    /** Nombre décimal dans un intervalle. */
    public static function decimal(string $value, float $min, float $max, string $label): ?string
    {
        if ($value === '' || !is_numeric($value)) { return "$label doit être un nombre."; }
        $n = (float)$value;
        return ($n < $min || $n > $max) ? "$label doit être compris entre $min et $max." : null;
    }

    /** Paramètre de recherche GET : chaîne tronquée, jamais un tableau. */
    public static function query(string $key, int $max = 100): string
    {
        return mb_substr(self::str($_GET[$key] ?? null), 0, $max);
    }

    /** Filtre de date GET : renvoie '' si le format n'est pas une vraie date Y-m-d. */
    public static function queryDate(string $key): string
    {
        $v = self::str($_GET[$key] ?? null);
        return self::date($v) !== null ? $v : '';
    }

    /** Retire les null d'une liste de résultats de validation : ['champ' => erreur|null] => ['champ' => erreur]. */
    public static function collect(array $results): array
    {
        return array_filter($results, static fn($m) => $m !== null);
    }
}
