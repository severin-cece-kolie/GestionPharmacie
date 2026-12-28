<?php

declare(strict_types=1);

namespace App\Core;

/** Regle metier non respectee. Son message est ecrit pour l'utilisateur et peut etre affiche. */
final class BusinessException extends \RuntimeException
{
}
