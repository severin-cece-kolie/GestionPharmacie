<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Utilisateur;
use App\Services\Audit;
use App\Services\AuthService;

/** Construit les objets a la demande, une seule fois par requete. */
final class Container
{
    /** @var array<class-string,object> */
    private array $instances = [];

    public function __construct(private readonly string $ip = '', ?Db $db = null)
    {
        $this->instances[self::class] = $this;
        if ($db !== null) {
            $this->instances[Db::class] = $db;
        }
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    public function get(string $class): object
    {
        return $this->instances[$class] ??= match ($class) {
            Db::class => Db::connect(),
            Audit::class => new Audit($this->get(Db::class), $this->ip),
            AuthService::class => new AuthService($this->get(Db::class), $this->get(Utilisateur::class), $this->get(Audit::class), $this->ip),
            default => $this->build($class),
        };
    }

    private function build(string $class): object
    {
        $constructor = (new \ReflectionClass($class))->getConstructor();
        $arguments = array_map(
            fn (\ReflectionParameter $p): object => $this->get($p->getType()->getName()),
            $constructor?->getParameters() ?? []
        );
        return new $class(...$arguments);
    }
}
