<?php

declare(strict_types=1);

namespace App\Core;

final class Route
{
    /** @param list<string> $methods */
    public function __construct(
        public readonly string $page,
        public readonly string $action,
        public readonly array $methods,
        public readonly string $controller,
        public readonly string $method,
        public readonly ?string $permission
    ) {
    }

    public static function match(array $table, string $page, string $action): self
    {
        $definition = $table[$page][$action] ?? throw HttpException::notFound();
        return new self($page, $action, explode('|', $definition[0]), $definition[1], $definition[2], $definition[3]);
    }

    public function isPublic(): bool
    {
        return $this->permission === 'public';
    }
}
