<?php

declare(strict_types=1);

namespace App\Core;

/** Interrompt la requete avec un code HTTP et un message affichable. */
final class HttpException extends \RuntimeException
{
    /** Jeton CSRF absent ou perime (repond 403 au navigateur). */
    public const EXPIRED_FORM = 419;

    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message);
    }

    public static function notFound(string $message = "Cette page ou cet élément n'existe pas."): self
    {
        return new self(404, $message);
    }

    public static function forbidden(): self
    {
        return new self(403, "Votre rôle ne donne pas accès à cette action. Demandez à un administrateur si vous en avez besoin.");
    }
}
