<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Core\Form;
use App\Core\Validator;
use App\Models\Employe;
use App\Services\Audit;

final class EmployeController extends RessourceController
{
    protected bool $archivable = true;
    protected array $meta = [
        'page' => 'employes', 'entity' => 'employe', 'title' => 'Employés', 'singular' => "l'employé", 'icon' => 'person-badge',
        'add' => 'Ajouter un employé', 'search' => 'Nom, fonction ou téléphone', 'manage' => 'employes.gerer', 'delete' => 'employes.gerer',
        'empty' => 'Un employé peut ensuite être relié à un compte utilisateur.',
    ];

    public function __construct(Employe $model, Audit $audit, Db $db)
    {
        parent::__construct($model, $audit, $db);
    }

    protected function columns(): array
    {
        return [
            'Nom' => static fn (array $r): string => '<strong>' . h($r['nom']) . '</strong>',
            'Fonction' => self::text('fonction'),
            'Téléphone' => self::text('telephone'),
            'Embauche' => static fn (array $r): string => h(formatDateValue($r['date_embauche'])),
            'État' => self::active(),
        ];
    }

    protected function fields(): array
    {
        return ['nom', 'fonction', 'telephone', 'email', 'date_embauche'];
    }

    protected function validate(Validator $validator): void
    {
        $validator->text('nom', 'Nom', 100)->text('fonction', 'Fonction', 80)->text('telephone', 'Téléphone', 30, false)
            ->email('email', 'E-mail')->date('date_embauche', "Date d'embauche", false);
    }

    protected function form(Form $form): string
    {
        return '<div class="field-row">' . $form->input('nom', 'Nom', 'text', ['required' => true, 'maxlength' => 100])
            . $form->input('fonction', 'Fonction', 'text', ['required' => true, 'maxlength' => 80]) . '</div><div class="field-row">'
            . $form->input('telephone', 'Téléphone', 'tel', ['maxlength' => 30])
            . $form->input('email', 'E-mail', 'email', ['maxlength' => 150]) . '</div>'
            . $form->input('date_embauche', "Date d'embauche", 'date');
    }
}
