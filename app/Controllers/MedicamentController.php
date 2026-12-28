<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\BusinessException;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Categorie;
use App\Models\Medicament;
use App\Models\Parametre;
use App\Services\MedicamentService;

final class MedicamentController extends Controller
{
    private const FIELDS = ['nom', 'categorie_id', 'prix', 'seuil_alerte'];
    private const LOT_FIELDS = ['quantite', 'date_expiration', 'numero_lot', 'prix_achat'];

    public function __construct(
        private readonly Medicament $medicaments,
        private readonly MedicamentService $service,
        private readonly Categorie $categories,
        private readonly Parametre $settings
    ) {
    }

    public function index(Request $request): void
    {
        $filters = ['q' => $request->query('q'), 'categorie' => (int) $request->query('categorie'), 'statut' => $request->query('statut')];
        $this->render('medicaments/index', 'Médicaments', [
            'list' => $this->medicaments->search($filters, $request->pageNumber(), $this->settings->alertDays()),
            'filters' => $filters,
            'categories' => $this->categories->options(),
        ]);
    }

    public function create(Request $request): void
    {
        $values = ['seuil_alerte' => '10'];
        $errors = [];
        if ($request->isPost()) {
            $values = $request->only(...self::FIELDS, ...self::LOT_FIELDS);
            $validator = $this->validator($values)
                ->integer('quantite', 'Quantité')
                ->date('date_expiration', "Date d'expiration")
                ->text('numero_lot', 'Numéro de lot', 60, false);
            if ($values['prix_achat'] !== '') {
                $validator->money('prix_achat', "Prix d'achat");
            }
            if ($validator->ok()) {
                $clean = $validator->clean + ['prix_achat' => null];
                $this->service->create(
                    array_intersect_key($clean, array_flip(self::FIELDS)),
                    array_intersect_key($clean, array_flip(self::LOT_FIELDS))
                );
                $this->redirect(url('medicaments'), 'Médicament ajouté.');
            }
            http_response_code(422);
            $errors = $validator->errors;
        }
        $this->form('Ajouter un médicament', null, $values, $errors);
    }

    public function edit(Request $request): void
    {
        $row = $this->medicaments->find($request->id()) ?? throw HttpException::notFound('Médicament introuvable.');
        $values = $row;
        $errors = [];
        if ($request->isPost()) {
            $values = $request->only(...self::FIELDS);
            $values['actif'] = (int) ($request->input('actif') === '1');
            $validator = $this->validator($values);
            if ($validator->ok()) {
                $this->service->update((int) $row['id'], $validator->clean + ['actif' => $values['actif']]);
                $this->redirect(url('medicaments'), 'Médicament modifié.');
            }
            http_response_code(422);
            $errors = $validator->errors;
        }
        $this->form('Modifier un médicament', $row, $values, $errors);
    }

    public function delete(Request $request): void
    {
        try {
            $this->service->delete($request->id());
        } catch (BusinessException $exception) {
            $this->redirect(url('medicaments'), $exception->getMessage(), 'danger');
        }
        $this->redirect(url('medicaments'), 'Médicament supprimé.');
    }

    /** @param array<string,string> $values */
    private function validator(array $values): Validator
    {
        $validator = (new Validator($values))
            ->text('nom', 'Nom', 150)
            ->choice('categorie_id', 'Catégorie', $this->categories->options(), false)
            ->money('prix', 'Prix de vente')
            ->integer('seuil_alerte', "Seuil d'alerte");
        return $validator;
    }

    private function form(string $title, ?array $row, array $values, array $errors): void
    {
        $this->render('medicaments/form', $title, [
            'row' => $row,
            'values' => $values,
            'errors' => $errors,
            'categories' => $this->categories->options(),
        ]);
    }
}
