<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\BusinessException;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Lot;
use App\Models\Parametre;
use App\Services\StockService;

final class StockController extends Controller
{
    private const TYPES = ['inventaire' => 'Inventaire (comptage)', 'perte' => 'Perte ou casse', 'peremption' => 'Retrait de produits périmés'];

    public function __construct(
        private readonly Lot $lots,
        private readonly StockService $stock,
        private readonly Parametre $settings
    ) {
    }

    public function index(Request $request): void
    {
        $filters = ['q' => $request->query('q'), 'etat' => $request->query('etat'), 'medicament' => (int) $request->query('medicament')];
        $this->render('stocks/index', 'Stock par lot', [
            'list' => $this->lots->search($filters, $request->pageNumber(), $this->settings->alertDays()),
            'filters' => $filters,
            'alertDays' => $this->settings->alertDays(),
        ]);
    }

    public function expired(Request $request): void
    {
        $days = $this->settings->alertDays();
        $this->render('stocks/expires', 'Péremptions', [
            'expired' => $this->lots->search(['etat' => 'expire'], $request->pageNumber(), $days),
            'soon' => $this->lots->search(['etat' => 'bientot'], max(1, (int) $request->query('p2', '1')), $days),
            'days' => $days,
        ]);
    }

    public function movements(Request $request): void
    {
        $filters = ['medicament' => (int) $request->query('medicament'), 'lot' => (int) $request->query('lot'), 'type' => $request->query('type')];
        $this->render('stocks/mouvements', 'Entrées et sorties', ['list' => $this->lots->movements($filters, $request->pageNumber()), 'filters' => $filters]);
    }

    public function adjust(Request $request): void
    {
        $lot = $this->lots->find($request->id()) ?? throw HttpException::notFound('Lot introuvable.');
        $values = ['quantite' => $lot['quantite'], 'date_expiration' => $lot['date_expiration'], 'type' => $request->query('type'), 'attendu' => $lot['quantite']];
        if ($values['type'] === 'peremption') {
            $values['quantite'] = 0;
            $values['motif'] = 'Retrait de produits périmés';
        }
        $errors = [];
        if ($request->isPost()) {
            $values = $request->only('quantite', 'date_expiration', 'type', 'motif', 'attendu');
            $validator = (new Validator($values))
                ->integer('quantite', 'Quantité réelle')
                ->integer('attendu', 'Quantité affichée')
                ->date('date_expiration', "Date d'expiration")
                ->choice('type', 'Raison', self::TYPES)
                ->text('motif', 'Motif', 255);
            if ($validator->ok()) {
                $c = $validator->clean;
                try {
                    $this->stock->adjust((int) $lot['id'], $c['quantite'], $c['attendu'], $c['date_expiration'], $c['type'], $c['motif']);
                    $this->redirect(url('stocks'), 'Lot ajusté.');
                } catch (BusinessException $exception) {
                    $validator->fail('quantite', $exception->getMessage());
                    $lot = $this->lots->find((int) $lot['id']);
                    $values['attendu'] = $lot['quantite'];
                }
            }
            http_response_code(422);
            $errors = $validator->errors;
        }
        $this->render('stocks/ajuster', 'Corriger un lot', ['lot' => $lot, 'values' => $values, 'errors' => $errors, 'types' => self::TYPES]);
    }
}
