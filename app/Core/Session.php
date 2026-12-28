<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    private const ABSOLUTE_SECONDS = 12 * 3600;

    public static function start(): void
    {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) self::ABSOLUTE_SECONDS);
        session_name('gp_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => self::https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $now = time();
        $idle = max(1, (int) Env::get('SESSION_IDLE_MINUTES', '30')) * 60;
        if (isset($_SESSION['user_id'])
            && ($now - ($_SESSION['seen_at'] ?? 0) > $idle || $now - ($_SESSION['started_at'] ?? 0) > self::ABSOLUTE_SECONDS)) {
            self::reset();
            self::flash('Votre session a expiré. Reconnectez-vous.', 'warning');
        }
        $_SESSION['seen_at'] = $now;
    }

    public static function https(): bool
    {
        return Env::bool('APP_HTTPS') || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    }

    public static function login(int $userId, int $version): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION = ['user_id' => $userId, 'version' => $version, 'started_at' => time(), 'seen_at' => time()];
    }

    /** Vide la session et change son identifiant. */
    public static function reset(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public static function flash(string $message, string $type = 'success'): void
    {
        $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
    }

    /** @return list<array{message:string,type:string}> */
    public static function takeFlash(): array
    {
        $flash = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $flash;
    }
}
