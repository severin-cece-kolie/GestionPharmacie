<?php

declare(strict_types=1);

namespace App\Core;

final class Csv
{
    /**
     * @param list<string> $headers
     * @param iterable<array<mixed>> $rows
     */
    public static function send(string $filename, array $headers, iterable $rows): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9_.-]/i', '_', $filename) . '"');
        $out = fopen('php://output', 'wb');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers, ';', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, array_map(self::cell(...), array_values($row)), ';', '"', '');
        }
        fclose($out);
    }

    /** Neutralise les cellules qu'un tableur executerait comme une formule. */
    public static function cell(mixed $value): string
    {
        $value = (string) $value;
        return preg_match('/^[=+\-@\t\r]/', $value) && !is_numeric($value) ? "'" . $value : $value;
    }
}
