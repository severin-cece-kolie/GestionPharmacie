<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Core\Form;
use App\Core\Validator;
use App\Models\Categorie;
use App\Services\Audit;

final class CategorieController extends RessourceController
{
    protected array $meta = [
        'page' => 'categories', 'entity' => 'categorie', 'title' => 'Catégories', 'singular' => 'la catégorie', 'icon' => 'tags',
        'add' => 'Ajouter une catégorie', 'search' => 'Nom', 'manage' => 'categories.gerer', 'delete' => 'categories.gerer',
        'empty' => 'Les catégories servent à classer et à filtrer les médicaments.',
    ];

    public function __construct(Categorie $model, Audit $audit, Db $db)
    {
        parent::__construct($model, $audit, $db);
    }

    protected function columns(): array
    {
        return [
            'Nom' => static fn (array $r): string => '<strong>' . h($r['nom']) . '</strong>',
            'Description' => self::text('description'),
            'Médicaments' => static fn (array $r): string => '<a href="' . h(url('medicaments', ['categorie' => $r['id']])) . '">' . h($r['medicaments']) . '</a>',
        ];
    }

    protected function fields(): array
    {
        return ['nom', 'description'];
    }

    protected function validate(Validator $validator): void
    {
        $validator->text('nom', 'Nom', 80)->text('description', 'Description', 255, false);
    }

    protected function form(Form $form): string
    {
        return $form->input('nom', 'Nom', 'text', ['required' => true, 'maxlength' => 80])
            . $form->input('description', 'Description', 'text', ['maxlength' => 255]);
    }
}
