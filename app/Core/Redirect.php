<?php

declare(strict_types=1);

namespace App\Core;

/** Leve par un controleur pour rediriger ; traite par App. */
final class Redirect extends \Exception
{
    public function __construct(public readonly string $location)
    {
        parent::__construct();
    }
}
