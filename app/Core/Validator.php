<?php

declare(strict_types=1);

namespace App\Core;

/** Validation centralisee : accumule les erreurs par champ et rend des valeurs propres. */
final class Validator
{
    /** @var array<string,string> */
    public array $errors = [];
    /** @var array<string,mixed> */
    public array $clean = [];

    /** @param array<string,string> $data */
    public function __construct(private readonly array $data)
    {
    }

    public function text(string $field, string $label, int $max, bool $required = true): self
    {
        $value = $this->data[$field] ?? '';
        if ($this->missing($field, $label, $value, $required)) {
            return $this;
        }
        if (mb_strlen($value) > $max) {
            return $this->fail($field, "{$label} : {$max} caractères au maximum.");
        }
        return $this->keep($field, $value);
    }

    public function email(string $field, string $label, int $max = 150): self
    {
        $this->text($field, $label, $max, false);
        if (($this->clean[$field] ?? null) !== null && filter_var($this->clean[$field], FILTER_VALIDATE_EMAIL) === false) {
            $this->fail($field, "{$label} : adresse invalide. Exemple : nom@domaine.com.");
        }
        return $this;
    }

    /** Rend une chaine decimale (« 5000.00 »). */
    public function money(string $field, string $label, bool $positive = false, int $max = Money::MAX): self
    {
        $value = $this->data[$field] ?? '';
        if ($this->missing($field, $label, $value, true)) {
            return $this;
        }
        $cents = Money::parse($value);
        if ($cents === null) {
            return $this->fail($field, "{$label} : saisissez un nombre positif, avec 2 décimales au maximum.");
        }
        if ($positive && $cents === 0) {
            return $this->fail($field, "{$label} : le montant doit être supérieur à 0.");
        }
        if ($cents > $max) {
            return $this->fail($field, "{$label} : le maximum est " . formatMoney(Money::decimal($max)) . '.');
        }
        return $this->keep($field, Money::decimal($cents));
    }

    public function integer(string $field, string $label, int $min = 0, int $max = 1_000_000): self
    {
        $value = $this->data[$field] ?? '';
        if ($this->missing($field, $label, $value, true)) {
            return $this;
        }
        $number = self::parseInt($value);
        if ($number === null || $number < $min || $number > $max) {
            return $this->fail($field, "{$label} : saisissez un nombre entier entre " . formatNumber($min) . ' et ' . formatNumber($max) . '.');
        }
        return $this->keep($field, $number);
    }

    public function date(string $field, string $label, bool $required = true, ?string $max = null): self
    {
        $value = $this->data[$field] ?? '';
        if ($this->missing($field, $label, $value, $required)) {
            return $this;
        }
        if (!self::isDate($value)) {
            return $this->fail($field, "{$label} : date invalide.");
        }
        if ($max !== null && $value > $max) {
            return $this->fail($field, "{$label} : la date ne peut pas dépasser le " . formatDateValue($max) . '.');
        }
        return $this->keep($field, $value);
    }

    /** @param array<array-key,mixed> $allowed valeurs autorisees, en cles */
    public function choice(string $field, string $label, array $allowed, bool $required = true): self
    {
        $value = $this->data[$field] ?? '';
        if ($this->missing($field, $label, $value, $required)) {
            return $this;
        }
        if (!array_key_exists($value, $allowed)) {
            return $this->fail($field, "{$label} : choisissez une valeur de la liste.");
        }
        return $this->keep($field, $value);
    }

    public function fail(string $field, string $message): self
    {
        $this->errors[$field] ??= $message;
        return $this;
    }

    public function ok(): bool
    {
        return $this->errors === [];
    }

    public static function parseInt(string $value): ?int
    {
        return preg_match('/^\d{1,9}$/', $value) ? (int) $value : null;
    }

    public static function isDate(string $value): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            && (int) $m[1] >= 1900;
    }

    private function missing(string $field, string $label, string $value, bool $required): bool
    {
        if ($value !== '') {
            return false;
        }
        $this->clean[$field] = null;
        if ($required) {
            $this->fail($field, "{$label} : ce champ est obligatoire.");
        }
        return true;
    }

    private function keep(string $field, mixed $value): self
    {
        $this->clean[$field] = $value;
        return $this;
    }
}
