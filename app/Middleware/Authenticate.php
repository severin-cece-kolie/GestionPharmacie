<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Redirect;
use App\Core\Request;
use App\Core\Route;
use App\Core\Session;
use App\Core\View;
use App\Models\Utilisateur;
use App\Services\Audit;

/** Relit le compte a chaque requete : une desactivation ou un changement de role prend effet aussitot. */
final class Authenticate
{
    public function __construct(private readonly Utilisateur $users, private readonly Audit $audit)
    {
    }

    public function handle(Request $request, Route $route, callable $next): void
    {
        $user = null;
        if (isset($_SESSION['user_id'])) {
            $user = $this->users->forSession((int) $_SESSION['user_id'], (int) ($_SESSION['version'] ?? 0));
            if ($user === null) {
                Session::reset();
                Session::flash('Votre session a été fermée. Reconnectez-vous.', 'warning');
            }
        }
        if ($user === null && !$route->isPublic()) {
            throw new Redirect(url('connexion'));
        }
        if ($user !== null) {
            $this->audit->user = $user;
            View::$shared['user'] = $user;
            if ($route->isPublic()) {
                throw new Redirect(url('dashboard'));
            }
            if ($user->doitChangerMdp && !in_array($route->page, ['compte', 'deconnexion'], true)) {
                throw new Redirect(url('compte'));
            }
        }
        $next();
    }
}
