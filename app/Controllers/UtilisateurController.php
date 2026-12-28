<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\BusinessException;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Employe;
use App\Models\Utilisateur;
use App\Services\Audit;
use App\Services\UtilisateurService;

final class UtilisateurController extends Controller
{
    public function __construct(
        private readonly Utilisateur $users,
        private readonly UtilisateurService $service,
        private readonly Employe $employes,
        private readonly Audit $audit
    ) {
    }

    public function index(Request $request): void
    {
        $keyword = $request->query('q');
        $this->render('utilisateurs/index', 'Utilisateurs', ['list' => $this->users->paginate($keyword, $request->pageNumber()), 'keyword' => $keyword]);
    }

    public function create(Request $request): void
    {
        $this->save($request, null);
    }

    public function edit(Request $request): void
    {
        $this->save($request, $this->service->editable($this->audit->user, $request->id()));
    }

    public function roles(Request $request): void
    {
        if ($request->isPost()) {
            $matrix = [];
            foreach ($request->list('droits') as $roleId => $permissions) {
                $matrix[(int) $roleId] = is_array($permissions) ? array_map(Request::text(...), array_values($permissions)) : [];
            }
            $this->service->savePermissions($this->audit->user, $matrix);
            $this->redirect(url('utilisateurs', ['action' => 'roles']), 'Droits enregistrés. Ils s\'appliquent dès maintenant.');
        }
        $this->render('utilisateurs/roles', 'Rôles et droits', ['roles' => $this->users->roles(), 'catalogue' => require BASE_PATH . '/config/permissions.php']);
    }

    private function save(Request $request, ?array $row): void
    {
        $actor = $this->audit->user;
        $roles = $this->service->assignableRoles($actor);
        $employees = $this->employes->options($row === null ? null : (int) $row['employe_id'], true);
        $values = $row ?? ['actif' => 1];
        $errors = [];
        if ($request->isPost()) {
            $values = $request->only('nom', 'identifiant', 'role_id', 'employe_id');
            $values['identifiant'] = mb_strtolower($values['identifiant']);
            $values['actif'] = $row === null ? 1 : (int) ($request->input('actif') === '1');
            $password = $request->raw('mot_de_passe');
            $validator = (new Validator($values))
                ->text('nom', 'Nom', 100)
                ->text('identifiant', 'Identifiant', 60)
                ->choice('role_id', 'Rôle', $roles)
                ->choice('employe_id', 'Employé', $employees, false);
            if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,59}$/', $values['identifiant'])) {
                $validator->fail('identifiant', 'Identifiant : 3 caractères au minimum, lettres sans accent, chiffres, point ou tiret.');
            }
            if ($validator->ok()) {
                $data = $validator->clean + ['actif' => $values['actif']];
                $data['role_id'] = (int) $data['role_id'];
                try {
                    $row === null
                        ? $this->service->create($actor, $data, $password)
                        : $this->service->update($actor, (int) $row['id'], $data, $password);
                    $this->redirect(url('utilisateurs'), $row === null ? 'Compte créé. Le mot de passe devra être changé à la première connexion.' : 'Compte modifié.');
                } catch (BusinessException $exception) {
                    $validator->fail('general', $exception->getMessage());
                }
            }
            http_response_code(422);
            $errors = $validator->errors;
        }
        $this->render('utilisateurs/form', $row === null ? 'Créer un compte' : 'Modifier un compte', [
            'row' => $row, 'values' => $values, 'errors' => $errors, 'roles' => $roles, 'employees' => $employees,
        ]);
    }
}
