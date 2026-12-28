<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Redirect;
use App\Core\Session;
use App\Core\View;

abstract class Controller
{
    /** @param array<string,mixed> $data */
    protected function render(string $view, string $title, array $data = []): void
    {
        View::render($view, ['pageTitle' => $title] + $data);
    }

    protected function redirect(string $url, string $message, string $type = 'success'): never
    {
        Session::flash($message, $type);
        throw new Redirect($url);
    }

    protected static function token(string $value): ?string
    {
        return preg_match('/^[a-f0-9]{32}$/', $value) ? $value : null;
    }
}
