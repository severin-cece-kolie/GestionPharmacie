<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Route;
use App\Core\Session;

final class SecurityHeaders
{
    public function handle(Request $request, Route $route, callable $next): void
    {
        self::send();
        $next();
    }

    public static function send(): void
    {
        header_remove('X-Powered-By');
        header("Content-Security-Policy: default-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header('Cross-Origin-Opener-Policy: same-origin');
        // Donnees de caisse et de clients : rien ne reste dans le cache du poste.
        header('Cache-Control: no-store');
        if (Session::https()) {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }
}
