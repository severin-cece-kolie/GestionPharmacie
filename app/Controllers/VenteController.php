<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\BusinessException;
use App\Core\Clock;
use App\Core\HttpException;
use App\Core\Money;
use App\Core\Request;
use App\Core\Validator;
use App\Core\View;
use App\Models\Client;
use App\Models\Medicament;
use App\Models\Parametre;
use App\Models\Vente;
use App\Services\VenteService;

final class VenteController extends Controller
{
    public function __construct(
        private readonly Vente $ventes,
        private readonly VenteService $service,
        private readonly Client $clients,
        private readonly Medicament $medicaments,
        private readonly Parametre $settings
    ) {
    }

    public function index(Request $request): void
    {
        $filters = ['q' => $request->query('q'), 'etat' => $request->query('etat'), 'du' => $request->date('du'), 'au' => $request->date('au')];
        $this->render('ventes/index', 'Ventes', ['list' => $this->ventes->search($filters, $request->pageNumber()), 'filters' => $filters]);
    }

    public function create(Request $request): void
    {
        $values = ['client_id' => $this->settings->all()['client_defaut_id'], 'mode' => 'especes', 'montant_paye' => '', 'jeton' => bin2hex(random_bytes(16))];
        $items = [];
        $errors = [];
        if ($request->isPost()) {
            $values = $request->only('client_id', 'mode', 'montant_paye', 'total_affiche', 'jeton');
            $validator = (new Validator($values))
                ->integer('client_id', 'Client', 1)
                ->money('montant_paye', 'Montant payé')
                ->choice('mode', 'Mode de paiement', Vente::MODES);
            $items = $this->readItems($request, $validator);
            if ($validator->ok()) {
                try {
                    $id = $this->service->create(
                        $validator->clean['client_id'],
                        $items,
                        Money::cents($validator->clean['montant_paye']),
                        $validator->clean['mode'],
                        Money::parse($values['total_affiche']),
                        self::token($values['jeton'])
                    );
                    $this->redirect(url('ventes', ['action' => 'show', 'id' => $id]), 'Vente enregistrée.');
                } catch (BusinessException $exception) {
                    $validator->fail('panier', $exception->getMessage());
                }
            }
            http_response_code(422);
            $errors = $validator->errors;
        }
        $cart = array_map(
            static fn (array $m): array => self::product($m) + ['quantite' => $items[(int) $m['id']]],
            $this->medicaments->sellableByIds(array_keys($items))
        );
        $this->render('ventes/create', 'Nouvelle vente', ['values' => $values, 'errors' => $errors, 'cart' => $cart, 'clients' => $this->clients->choices()]);
    }

    /** Recherche de la caisse, en JSON. */
    public function searchProducts(Request $request): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(array_map(self::product(...), $this->medicaments->sellable($request->query('q'))), JSON_THROW_ON_ERROR);
    }

    public function show(Request $request): void
    {
        $sale = $this->sale($request);
        $this->render('ventes/show', 'Vente ' . Vente::numero($sale['id']), [
            'sale' => $sale,
            'lines' => $this->ventes->lines((int) $sale['id']),
            'payments' => $this->ventes->payments((int) $sale['id']),
            'returns' => $this->ventes->returns((int) $sale['id']),
        ]);
    }

    public function invoice(Request $request): void
    {
        $sale = $this->sale($request);
        View::render('ventes/facture', [
            'pageTitle' => 'Facture ' . Vente::numero($sale['id']),
            'sale' => $sale,
            'lines' => $this->ventes->lines((int) $sale['id']),
            'payments' => $this->ventes->payments((int) $sale['id']),
            'settings' => $this->settings->all(),
        ], 'layout_impression');
    }

    public function pay(Request $request): void
    {
        $sale = $this->sale($request);
        $show = url('ventes', ['action' => 'show', 'id' => $sale['id']]);
        if ((float) $sale['reste'] <= 0) {
            $this->redirect($show, $sale['statut'] === 'annulee' ? 'Cette vente est annulée.' : 'Cette vente est déjà totalement payée.', 'warning');
        }
        $values = ['montant_complementaire' => $sale['reste'], 'mode' => 'especes'];
        $errors = [];
        if ($request->isPost()) {
            $values = $request->only('montant_complementaire', 'mode');
            $validator = (new Validator($values))->money('montant_complementaire', 'Montant', true)->choice('mode', 'Mode de paiement', Vente::MODES);
            if ($validator->ok()) {
                try {
                    $this->service->pay((int) $sale['id'], Money::cents($validator->clean['montant_complementaire']), $validator->clean['mode']);
                    $this->redirect($show, 'Paiement enregistré.');
                } catch (BusinessException $exception) {
                    $validator->fail('montant_complementaire', $exception->getMessage());
                    $sale = $this->sale($request);
                }
            }
            http_response_code(422);
            $errors = $validator->errors;
        }
        $this->render('ventes/regler', 'Encaisser le reste', ['sale' => $sale, 'values' => $values, 'errors' => $errors]);
    }

    public function returnItems(Request $request): void
    {
        $sale = $this->sale($request);
        $show = url('ventes', ['action' => 'show', 'id' => $sale['id']]);
        if ($sale['statut'] === 'annulee' || (int) $sale['nombre_articles'] === 0) {
            $this->redirect($show, "Il n'y a plus rien à rendre sur cette vente.", 'warning');
        }
        $values = ['mode' => 'especes'];
        $quantities = [];
        $errors = [];
        if ($request->isPost()) {
            $values = $request->only('motif', 'mode', 'remettre_en_stock');
            $validator = (new Validator($values))->text('motif', 'Motif', 255)->choice('mode', 'Mode de remboursement', Vente::MODES);
            foreach ($request->list('quantites') as $lineId => $quantity) {
                $quantity = Request::text($quantity);
                $number = Validator::parseInt($quantity === '' ? '0' : $quantity);
                if ($number === null) {
                    $validator->fail('quantites', 'Les quantités doivent être des nombres entiers.');
                }
                $quantities[(int) $lineId] = (int) $number;
            }
            if ($validator->ok()) {
                try {
                    $refund = $this->service->returnItems((int) $sale['id'], $quantities, $values['remettre_en_stock'] === '1', $validator->clean['motif'], $validator->clean['mode']);
                    $this->redirect($show, $refund > 0
                        ? 'Retour enregistré. À rembourser au client : ' . formatMoney(Money::decimal($refund)) . '.'
                        : 'Retour enregistré. Aucun remboursement : le reste à payer a été réduit.');
                } catch (BusinessException $exception) {
                    $validator->fail('quantites', $exception->getMessage());
                }
            }
            http_response_code(422);
            $errors = $validator->errors;
        }
        $this->render('ventes/retour', 'Reprendre un article', [
            'sale' => $sale, 'lines' => $this->ventes->lines((int) $sale['id']), 'values' => $values, 'quantities' => $quantities, 'errors' => $errors,
        ]);
    }

    public function cancel(Request $request): void
    {
        $id = $request->id();
        $show = url('ventes', ['action' => 'show', 'id' => $id]);
        $validator = (new Validator($request->only('motif', 'mode')))->text('motif', 'Motif', 255)->choice('mode', 'Mode de remboursement', Vente::MODES);
        if (!$validator->ok()) {
            $this->redirect($show, implode(' ', $validator->errors), 'danger');
        }
        try {
            $this->service->cancel($id, $validator->clean['motif'], $validator->clean['mode']);
        } catch (BusinessException $exception) {
            $this->redirect($show, $exception->getMessage(), 'danger');
        }
        $this->redirect($show, 'Vente annulée. Le stock a été remis en place.');
    }

    private function sale(Request $request): array
    {
        return $this->ventes->find($request->id()) ?? throw HttpException::notFound('Vente introuvable.');
    }

    /** Champs d'origine : medicaments[] et quantites[id]. Un doublon ne compte qu'une fois. @return array<int,int> */
    private function readItems(Request $request, Validator $validator): array
    {
        $quantities = $request->list('quantites');
        $items = [];
        foreach ($request->list('medicaments') as $raw) {
            $id = Validator::parseInt(Request::text($raw));
            $quantity = $id === null ? null : Validator::parseInt(Request::text($quantities[$id] ?? ''));
            if ($id === null || $quantity === null || $quantity < 1 || $quantity > 100_000) {
                $validator->fail('panier', 'Chaque médicament doit avoir une quantité entière supérieure à 0.');
                continue;
            }
            $items[$id] = $quantity;
        }
        if (count($items) > 200) {
            $validator->fail('panier', '200 médicaments différents au maximum par vente.');
            return [];
        }
        if ($items === []) {
            $validator->fail('panier', 'Ajoutez au moins un médicament.');
        }
        return $items;
    }

    private static function product(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'nom' => $row['nom'],
            'prix' => Money::cents($row['prix']),
            'stock' => (int) $row['stock'],
            'expiration' => formatDateValue($row['expiration']),
            'bientot' => $row['expiration'] <= Clock::inDays(30),
        ];
    }
}
