<?php

declare(strict_types=1);

namespace App\Core;

/** Montants en centimes entiers : les comparaisons sont exactes. */
final class Money
{
    /** Plafond des colonnes DECIMAL(10,2) d'origine. */
    public const MAX = 9_999_999_999;

    /** Convertit une valeur lue en base (« 5000.00 », « .50 »). */
    public static function cents(string|int|null $decimal): int
    {
        $decimal = (string) $decimal;
        $negative = str_starts_with($decimal, '-');
        [$units, $fraction] = array_pad(explode('.', ltrim($decimal, '-'), 2), 2, '');
        $cents = (int) $units * 100 + (int) str_pad(substr($fraction, 0, 2), 2, '0');
        return $negative ? -$cents : $cents;
    }

    /** Lit une saisie (« 5 000,50 GNF »). Rend null si ce n'est pas un montant positif ou nul. */
    public static function parse(string $input): ?int
    {
        $input = str_replace([' ', "\u{00A0}", "\u{202F}"], '', preg_replace('/GNF$/i', '', trim($input)));
        if (!preg_match('/^\d{1,12}(?:[.,]\d{1,2})?$/', $input)) {
            return null;
        }
        return self::cents(str_replace(',', '.', $input));
    }

    public static function decimal(int $cents): string
    {
        return sprintf('%s%d.%02d', $cents < 0 ? '-' : '', intdiv(abs($cents), 100), abs($cents) % 100);
    }
}
