<?php
/**
 * app/core/Validator.php
 * Validation des saisies côté serveur (Input Validation).
 *
 *   $v = new Validator($_POST);
 *   $v->field('email', 'Adresse e-mail')->required()->email()->max(150);
 *   $v->field('age', 'Âge')->optional()->int(0, 120);
 *   if ($v->fails()) { $errors = $v->errors(); }   // ['email' => 'message', ...]
 *
 * Une seule erreur (la première) est conservée par champ.
 */
final class Validator
{
    private array $data;
    private array $errors = [];
    private ?string $current = null;
    private string $label = '';
    private bool $optional = false;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function field(string $name, string $label = ''): self
    {
        $this->current  = $name;
        $this->label    = $label !== '' ? $label : $name;
        $this->optional = false;
        return $this;
    }

    /** Valeur nettoyée (trim) d'un champ. */
    public function value(?string $name = null): string
    {
        $name ??= $this->current;
        $v = $this->data[$name] ?? '';
        return is_string($v) ? trim($v) : '';
    }

    public function optional(): self
    {
        $this->optional = true;
        return $this;
    }

    public function required(?string $msg = null): self
    {
        if ($this->value() === '') {
            $this->fail($msg ?? "{$this->label} est obligatoire.");
        }
        return $this;
    }

    public function min(int $n, ?string $msg = null): self
    {
        if ($this->check() && mb_strlen($this->value()) < $n) {
            $this->fail($msg ?? "{$this->label} doit contenir au moins {$n} caractères.");
        }
        return $this;
    }

    public function max(int $n, ?string $msg = null): self
    {
        if ($this->check() && mb_strlen($this->value()) > $n) {
            $this->fail($msg ?? "{$this->label} ne doit pas dépasser {$n} caractères.");
        }
        return $this;
    }

    public function email(?string $msg = null): self
    {
        if ($this->check() && !filter_var($this->value(), FILTER_VALIDATE_EMAIL)) {
            $this->fail($msg ?? 'Adresse e-mail invalide.');
        }
        return $this;
    }

    public function regex(string $pattern, string $msg): self
    {
        if ($this->check() && !preg_match($pattern, $this->value())) {
            $this->fail($msg);
        }
        return $this;
    }

    /** Valeur parmi une liste autorisée (listes déroulantes, rôles, statuts…). */
    public function in(array $allowed, ?string $msg = null): self
    {
        if ($this->check() && !in_array($this->value(), $allowed, true)) {
            $this->fail($msg ?? "{$this->label} : valeur non autorisée.");
        }
        return $this;
    }

    public function int(?int $min = null, ?int $max = null, ?string $msg = null): self
    {
        if (!$this->check()) {
            return $this;
        }
        $v = $this->value();
        if (filter_var($v, FILTER_VALIDATE_INT) === false) {
            $this->fail($msg ?? "{$this->label} doit être un nombre entier.");
        } elseif (($min !== null && (int) $v < $min) || ($max !== null && (int) $v > $max)) {
            $this->fail($msg ?? "{$this->label} doit être compris entre {$min} et {$max}.");
        }
        return $this;
    }

    public function decimal(?float $min = null, ?float $max = null, ?string $msg = null): self
    {
        if (!$this->check()) {
            return $this;
        }
        $v = str_replace(',', '.', $this->value());
        if (!is_numeric($v)) {
            $this->fail($msg ?? "{$this->label} doit être un nombre.");
        } elseif (($min !== null && (float) $v < $min) || ($max !== null && (float) $v > $max)) {
            $this->fail($msg ?? "{$this->label} doit être compris entre {$min} et {$max}.");
        }
        return $this;
    }

    /** Date valide au format Y-m-d. */
    public function date(string $format = 'Y-m-d', ?string $msg = null): self
    {
        if ($this->check()) {
            $d = DateTime::createFromFormat($format, $this->value());
            if (!$d || $d->format($format) !== $this->value()) {
                $this->fail($msg ?? "{$this->label} : date invalide.");
            }
        }
        return $this;
    }

    /** Date (ou date-heure) strictement postérieure à maintenant. */
    public function future(string $format = 'Y-m-d\TH:i', ?string $msg = null): self
    {
        if ($this->check()) {
            $d = DateTime::createFromFormat($format, $this->value());
            if (!$d || $d <= new DateTime()) {
                $this->fail($msg ?? "{$this->label} doit être dans le futur.");
            }
        }
        return $this;
    }

    /** Date antérieure ou égale à aujourd'hui (ex. date de naissance, mesure). */
    public function notFuture(string $format = 'Y-m-d', ?string $msg = null): self
    {
        if ($this->check()) {
            $d = DateTime::createFromFormat($format, $this->value());
            if (!$d || $d > new DateTime()) {
                $this->fail($msg ?? "{$this->label} ne peut pas être dans le futur.");
            }
        }
        return $this;
    }

    /** Le champ doit être identique à un autre (confirmation de mot de passe). */
    public function matches(string $other, ?string $msg = null): self
    {
        if ($this->value() !== $this->value($other)) {
            $this->fail($msg ?? 'Les deux valeurs ne correspondent pas.');
        }
        return $this;
    }

    /** Politique de mot de passe : 8+ caractères, une lettre et un chiffre. */
    public function password(?string $msg = null): self
    {
        $v = $this->data[$this->current] ?? '';
        if ($this->check() && (strlen((string) $v) < 8 || !preg_match('/[a-z]/', $v) || !preg_match('/[A-Z]/', $v) || !preg_match('/\d/', $v))) {
            $this->fail($msg ?? 'Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule et un chiffre.');
        }
        return $this;
    }

    /** Ajoute une erreur manuelle (ex. doublon détecté en base). */
    public function addError(string $field, string $message): self
    {
        $this->errors[$field] ??= $message;
        return $this;
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    // ---------------------------------------------------------------

    /** Faut-il exécuter la règle ? (pas déjà en erreur, et pas ignoré car optionnel vide) */
    private function check(): bool
    {
        if (isset($this->errors[$this->current])) {
            return false;
        }
        if ($this->optional && $this->value() === '') {
            return false;
        }
        return true;
    }

    private function fail(string $message): void
    {
        $this->errors[$this->current] ??= $message;
    }
}
