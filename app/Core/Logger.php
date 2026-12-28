<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

/** Journal technique : une ligne JSON par evenement, un fichier par jour, secrets masques. */
final class Logger
{
    private const SECRET_KEYS = '/pass|mdp|mot_de_passe|secret|token|jeton|csrf|cookie|authorization/i';

    public static function error(string $message, array $context = []): void
    {
        self::write('error', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::write('warning', $message, $context);
    }

    /** @internal public pour les tests */
    public static function clean(array $context): array
    {
        foreach ($context as $key => $value) {
            if (is_string($key) && preg_match(self::SECRET_KEYS, $key)) {
                $context[$key] = '[masqué]';
            } elseif ($value instanceof Throwable) {
                // Pas de trace avec arguments : elle pourrait contenir un mot de passe.
                $context[$key] = [
                    'type' => $value::class,
                    'message' => $value->getMessage(),
                    'at' => $value->getFile() . ':' . $value->getLine(),
                    'trace' => array_map(
                        static fn (array $f): string => ($f['class'] ?? '') . ($f['type'] ?? '') . $f['function'] . ' ' . basename($f['file'] ?? '?') . ':' . ($f['line'] ?? 0),
                        array_slice($value->getTrace(), 0, 12)
                    ),
                ];
            } elseif (is_array($value)) {
                $context[$key] = self::clean($value);
            }
        }
        return $context;
    }

    private static function write(string $level, string $message, array $context): void
    {
        $line = json_encode([
            'time' => date('c'),
            'level' => $level,
            'message' => $message,
            'context' => self::clean($context),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        $file = BASE_PATH . '/storage/logs/app-' . date('Y-m-d') . '.log';
        if (@file_put_contents($file, $line . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            error_log((string) $line);
        }
    }
}
