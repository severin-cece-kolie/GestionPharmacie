<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    /** @var array<string,mixed> valeurs communes a toutes les vues */
    public static array $shared = ['page' => '', 'action' => '', 'user' => null];

    /** @param array<string,mixed> $data */
    public static function render(string $view, array $data = [], string $layout = 'layout'): void
    {
        $data += self::$shared;
        $content = self::partial($view, $data);
        echo self::partial($layout, ['content' => $content] + $data);
    }

    /** @param array<string,mixed> $data */
    public static function partial(string $__view, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require BASE_PATH . '/views/' . $__view . '.php';
        } catch (\Throwable $exception) {
            ob_end_clean();
            throw $exception;
        }
        return (string) ob_get_clean();
    }
}
