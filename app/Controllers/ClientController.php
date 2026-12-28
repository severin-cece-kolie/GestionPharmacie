<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Core\Form;
use App\Core\Validator;
use App\Models\Client;
use App\Services\Audit;

final class ClientController extends RessourceController
{
    protected array $meta = [
        'page' => 'clients', 'entity' => 'client', 'title' => 'Clients', 'singular' => 'le client', 'icon' => 'people',
        'add' => 'Ajouter un client', 'search' => 'Nom ou téléphone', 'manage' => 'clients.gerer', 'delete' => 'clients.supprimer',
        'empty' => 'Ajoutez un premier client pour pouvoir enregistrer une vente.',
    ];

    public function __construct(Client $model, Audit $audit, Db $db)
    {
        parent::__construct($model, $audit, $db);
    }

    protected function columns(): array
    {
        return [
            'Nom' => static fn (array $r): string => '<strong>' . h($r['nom']) . '</strong>',
            'Téléphone' => self::text('telephone'),
            'Ventes' => static fn (array $r): string => h($r['total_ventes']),
            'Dernière vente' => static fn (array $r): string => h(formatDateTimeValue($r['derniere_vente'])),
            'Reste dû' => static fn (array $r): string => (float) $r['du'] > 0 ? badge(formatMoney($r['du']), 'warning') : '–',
        ];
    }

    protected function fields(): array
    {
        return ['nom', 'telephone'];
    }

    protected function validate(Validator $validator): void
    {
        $validator->text('nom', 'Nom', 100)->text('telephone', 'Téléphone', 30);
    }

    protected function form(Form $form): string
    {
        return $form->input('nom', 'Nom', 'text', ['required' => true, 'maxlength' => 100])
            . $form->input('telephone', 'Téléphone', 'tel', ['required' => true, 'maxlength' => 30]);
    }
}
