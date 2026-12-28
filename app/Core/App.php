<?php

declare(strict_types=1);

namespace App\Core;

use App\Middleware;
use Throwable;

final class App
{
    private const MIDDLEWARE = [
        Middleware\SecurityHeaders::class,
        Middleware\Authenticate::class,
        Middleware\VerifyCsrf::class,
        Middleware\Authorize::class,
    ];

    public static function run(): void
    {
        set_error_handler(static function (int $level, string $message, string $file, int $line): bool {
            if (error_reporting() & $level) {
                throw new \ErrorException($message, 0, $level, $file, $line);
            }
            return true;
        });

        $depth = ob_get_level();
        ob_start();
        try {
            Session::start();
            $request = Request::fromGlobals();
            $route = Route::match(require BASE_PATH . '/config/routes.php', $request->query('page', 'dashboard'), $request->query('action', 'index'));
            if (!in_array($request->method === 'HEAD' ? 'GET' : $request->method, $route->methods, true)) {
                header('Allow: ' . implode(', ', $route->methods));
                throw new HttpException(405, "Cette action doit être lancée depuis son bouton dans l'application.");
            }
            View::$shared = ['page' => $route->page, 'action' => $route->action, 'user' => null];
            $container = new Container($request->ip);
            $next = static fn () => $container->get($route->controller)->{$route->method}($request);
            foreach (array_reverse(self::MIDDLEWARE) as $middleware) {
                $next = static fn () => $container->get($middleware)->handle($request, $route, $next);
            }
            $next();
        } catch (Redirect $redirect) {
            Middleware\SecurityHeaders::send();
            header('Location: ' . $redirect->location, true, 303);
        } catch (Throwable $exception) {
            while (ob_get_level() > $depth + 1) {
                ob_end_clean();
            }
            ob_clean();
            self::fail($exception);
        }
        while (ob_get_level() > $depth) {
            ob_end_flush();
        }
    }

    private static function fail(Throwable $exception): void
    {
        $reference = null;
        if ($exception instanceof HttpException) {
            $status = $exception->status;
            $message = $exception->getMessage();
        } else {
            $status = 500;
            $reference = strtoupper(bin2hex(random_bytes(4)));
            Logger::error('Erreur non prévue', [
                'reference' => $reference,
                'page' => View::$shared['page'] ?? null,
                'action' => View::$shared['action'] ?? null,
                'utilisateur' => (View::$shared['user'] ?? null)?->id,
                'exception' => $exception,
            ]);
            $message = "L'opération n'a pas abouti et rien n'a été enregistré. Réessayez. Si l'erreur persiste, transmettez la référence {$reference} à l'administrateur.";
        }
        if (!headers_sent()) {
            Middleware\SecurityHeaders::send();
            // 419 n'est pas un code standard : Apache le remplacerait par une erreur 500.
            http_response_code($status === HttpException::EXPIRED_FORM ? 403 : $status);
        }
        $detail = Env::bool('APP_DEBUG') && $reference !== null ? (string) $exception : null;
        try {
            View::render('erreur', ['pageTitle' => self::title($status), 'message' => $message, 'detail' => $detail], (View::$shared['user'] ?? null) ? 'layout' : 'layout_simple');
        } catch (Throwable $second) {
            Logger::error("Échec de la page d'erreur", ['exception' => $second]);
            echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>Erreur</title><p>' . h($message) . '</p></html>';
        }
    }

    private static function title(int $status): string
    {
        return match ($status) {
            403 => 'Accès refusé',
            404 => 'Page introuvable',
            405 => 'Action non autorisée',
            HttpException::EXPIRED_FORM => 'Formulaire expiré',
            503 => 'Application indisponible',
            default => 'Une erreur est survenue',
        };
    }
}
