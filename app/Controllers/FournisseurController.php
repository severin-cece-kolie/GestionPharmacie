<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Core\Form;
use App\Core\Validator;
use App\Models\Fournisseur;
use App\Services\Audit;

final class FournisseurController extends RessourceController
{
    protected bool $archivable = true;
    protected array $meta = [
        'page' => 'fournisseurs', 'entity' => 'fournisseur', 'title' => 'Fournisseurs', 'singular' => 'le fournisseur', 'icon' => 'truck',
        'add' => 'Ajouter un fournisseur', 'search' => 'Nom, téléphone ou e-mail', 'manage' => 'fournisseurs.gerer', 'delete' => 'fournisseurs.gerer',
        'empty' => 'Ajoutez un fournisseur pour pouvoir enregistrer un achat.',
    ];

    public function __construct(Fournisseur $model, Audit $audit, Db $db)
    {
        parent::__construct($model, $audit, $db);
    }

    protected function columns(): array
    {
        return [
            'Nom' => static fn (array $r): string => '<strong>' . h($r['nom']) . '</strong>',
            'Téléphone' => self::text('telephone'),
            'E-mail' => self::text('email'),
            'Adresse' => self::text('adresse'),
            'État' => self::active(),
        ];
    }

    protected function fields(): array
    {
        return ['nom', 'telephone', 'email', 'adresse'];
    }

    protected function validate(Validator $validator): void
    {
        $validator->text('nom', 'Nom', 120)->text('telephone', 'Téléphone', 30, false)->email('email', 'E-mail')->text('adresse', 'Adresse', 255, false);
    }

    protected function form(Form $form): string
    {
        return $form->input('nom', 'Nom', 'text', ['required' => true, 'maxlength' => 120])
            . '<div class="field-row">' . $form->input('telephone', 'Téléphone', 'tel', ['maxlength' => 30])
            . $form->input('email', 'E-mail', 'email', ['maxlength' => 150]) . '</div>'
            . $form->input('adresse', 'Adresse', 'text', ['maxlength' => 255]);
    }
}
