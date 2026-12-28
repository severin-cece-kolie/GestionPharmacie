<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\BusinessException;
use App\Core\Clock;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Achat;
use App\Models\Fournisseur;
use App\Models\Medicament;
use App\Services\AchatService;

final class AchatController extends Controller
{
    private const LINE_FIELDS = ['medicament_id', 'numero_lot', 'date_expiration', 'quantite', 'prix_achat'];

    public function __construct(
        private readonly Achat $achats,
        private readonly AchatService $service,
        private readonly Fournisseur $fournisseurs,
        private readonly Medicament $medicaments
    ) {
    }

    public function index(Request $request): void
    {
        $keyword = $request->query('q');
        $this->render('achats/index', 'Livraisons', ['list' => $this->achats->paginate($keyword, $request->pageNumber()), 'keyword' => $keyword]);
    }

    public function show(Request $request): void
    {
        $purchase = $this->achats->find($request->id()) ?? throw HttpException::notFound('Livraison introuvable.');
        $this->render('achats/show', 'Livraison n° ' . $purchase['id'], ['purchase' => $purchase, 'lines' => $this->achats->lines((int) $purchase['id'])]);
    }

    public function create(Request $request): void
    {
        $products = $this->medicaments->options(null, true);
        $suppliers = $this->fournisseurs->options(null, true);
        $values = ['date_achat' => Clock::today(), 'jeton' => bin2hex(random_bytes(16))];
        $rows = [[]];
        $errors = [];
        if ($request->isPost()) {
            $values = $request->only('fournisseur_id', 'numero_facture', 'date_achat', 'jeton');
            $validator = (new Validator($values))
                ->choice('fournisseur_id', 'Fournisseur', $suppliers)
                ->text('numero_facture', 'Numéro de facture', 60, false)
                ->date('date_achat', 'Date de la livraison', true, Clock::today());
            $rows = [];
            $lines = [];
            foreach (array_slice(array_values($request->list('lignes')), 0, 200) as $raw) {
                $row = array_map(Request::text(...), array_intersect_key(is_array($raw) ? $raw : [], array_flip(self::LINE_FIELDS))) + array_fill_keys(self::LINE_FIELDS, '');
                if (implode('', $row) === '') {
                    continue;
                }
                $line = (new Validator($row))
                    ->choice('medicament_id', 'Médicament', $products)
                    ->text('numero_lot', 'Numéro de lot', 60)
                    ->date('date_expiration', 'Expiration')
                    ->integer('quantite', 'Quantité', 1)
                    ->money('prix_achat', "Prix d'achat unitaire");
                if (($line->clean['date_expiration'] ?? '9999') <= Clock::today()) {
                    $line->fail('date_expiration', 'Expiration : ce lot est déjà périmé, refusez-le à la livraison.');
                }
                if (!$line->ok()) {
                    $validator->fail('lignes', 'Ligne ' . (count($rows) + 1) . '. ' . implode(' ', $line->errors));
                }
                $rows[] = $row;
                $lines[] = ['medicament_id' => (int) $row['medicament_id']] + $line->clean;
            }
            if ($lines === []) {
                $validator->fail('lignes', 'Ajoutez au moins une ligne.');
                $rows = [[]];
            }
            if ($validator->ok()) {
                try {
                    $id = $this->service->create([
                        'fournisseur_id' => (int) $validator->clean['fournisseur_id'],
                        'numero_facture' => $validator->clean['numero_facture'],
                        'date_achat' => $validator->clean['date_achat'],
                    ], $lines, self::token($values['jeton']));
                    $this->redirect(url('achats', ['action' => 'show', 'id' => $id]), 'Livraison enregistrée. Le stock est à jour.');
                } catch (BusinessException $exception) {
                    $validator->fail('lignes', $exception->getMessage());
                }
            }
            http_response_code(422);
            $errors = $validator->errors;
        }
        $this->render('achats/create', 'Recevoir une livraison', ['values' => $values, 'rows' => $rows, 'errors' => $errors, 'products' => $products, 'suppliers' => $suppliers]);
    }

    public function cancel(Request $request): void
    {
        $id = $request->id();
        $show = url('achats', ['action' => 'show', 'id' => $id]);
        $validator = (new Validator($request->only('motif')))->text('motif', 'Motif', 255);
        if (!$validator->ok()) {
            $this->redirect($show, implode(' ', $validator->errors), 'danger');
        }
        try {
            $this->service->cancel($id, $validator->clean['motif']);
        } catch (BusinessException $exception) {
            $this->redirect($show, $exception->getMessage(), 'danger');
        }
        $this->redirect($show, 'Livraison annulée. Les quantités ont été retirées du stock.');
    }
}
