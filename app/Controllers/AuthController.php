<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\BusinessException;
use App\Core\Redirect;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Services\Audit;
use App\Services\AuthService;

final class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth, private readonly Audit $audit)
    {
    }

    public function login(Request $request): void
    {
        $error = null;
        if ($request->isPost()) {
            try {
                $login = $this->auth->attempt($request->input('identifiant'), $request->raw('mot_de_passe'));
                Session::login($login['id'], $login['version']);
                throw new Redirect(url('dashboard'));
            } catch (BusinessException $exception) {
                http_response_code(422);
                $error = $exception->getMessage();
            }
        }
        View::render('connexion', ['pageTitle' => 'Connexion', 'error' => $error, 'identifiant' => $request->input('identifiant')], 'layout_simple');
    }

    public function logout(): void
    {
        $this->audit->log('deconnexion', 'utilisateur', $this->audit->user->id);
        Session::reset();
        $this->redirect(url('connexion'), 'Vous êtes déconnecté.');
    }

    public function account(Request $request): void
    {
        $error = null;
        if ($request->isPost()) {
            try {
                $user = $this->audit->user;
                $version = $this->auth->changeOwnPassword($user->id, $request->raw('actuel'), $request->raw('nouveau'), $request->raw('confirmation'));
                Session::login($user->id, $version);
                $this->redirect(url('dashboard'), 'Mot de passe modifié. Vos autres sessions ont été fermées.');
            } catch (BusinessException $exception) {
                http_response_code(422);
                $error = $exception->getMessage();
            }
        }
        $this->render('compte', 'Mon compte', ['error' => $error]);
    }
}
