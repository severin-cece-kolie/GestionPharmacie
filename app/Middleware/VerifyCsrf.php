<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Route;

final class VerifyCsrf
{
    public function handle(Request $request, Route $route, callable $next): void
    {
        if ($request->isPost() && !Csrf::valid($request->raw('_csrf'))) {
            throw new HttpException(HttpException::EXPIRED_FORM, "Ce formulaire n'est plus valable. Revenez à la page précédente, rechargez-la, puis recommencez.");
        }
        $next();
    }
}
