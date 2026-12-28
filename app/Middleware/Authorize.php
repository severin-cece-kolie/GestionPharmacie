<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Route;
use App\Services\Audit;

final class Authorize
{
    public function __construct(private readonly Audit $audit)
    {
    }

    public function handle(Request $request, Route $route, callable $next): void
    {
        if (!$route->isPublic() && $route->permission !== null && !$this->audit->user?->can($route->permission)) {
            $this->audit->log('acces.refuse', null, null, ['page' => $route->page, 'action' => $route->action]);
            throw HttpException::forbidden();
        }
        $next();
    }
}
