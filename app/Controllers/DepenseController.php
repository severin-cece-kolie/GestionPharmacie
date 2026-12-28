<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Clock;
use App\Core\Db;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Depense;
use App\Services\Audit;

final class DepenseController extends Controller
{
    private const MAX_CENTS = 999_999_999_999;

    public function __construct(private readonly Depense $depenses, private readonly Audit $audit, private readonly Db $db)
    {
    }

    public function index(Request $request): void
    {
        $filters = ['q' => $request->query('q'), 'type' => $request->query('type')];
        $this->render('depenses/index', 'Dépenses', ['list' => $this->depenses->search($filters, $request->pageNumber()), 'filters' => $filters]);
    }

    public function create(Request $request): void
    {
        $values = ['date_depense' => Clock::today()];
        $errors = [];
        if ($request->isPost()) {
            $values = $request->only('type', 'libelle', 'montant', 'date_depense');
            $validator = (new Validator($values))
                ->choice('type', 'Type', Depense::TYPES)
                ->text('libelle', 'Libellé', 150)
                ->money('montant', 'Montant', true, self::MAX_CENTS)
                ->date('date_depense', 'Date', true, Clock::today());
            if ($validator->ok()) {
                $this->db->transaction(function () use ($validator): void {
                    $id = $this->depenses->create($validator->clean + ['utilisateur_id' => $this->audit->user->id, 'cree_le' => Clock::now()]);
                    $this->audit->log('depense.creation', 'depense', $id, $validator->clean);
                });
                $this->redirect(url('depenses'), 'Dépense enregistrée.');
            }
            http_response_code(422);
            $errors = $validator->errors;
        }
        $this->render('depenses/create', 'Enregistrer une dépense', ['values' => $values, 'errors' => $errors]);
    }

    public function cancel(Request $request): void
    {
        $id = $request->id();
        $validator = (new Validator($request->only('motif')))->text('motif', 'Motif', 255);
        if (!$validator->ok()) {
            $this->redirect(url('depenses'), implode(' ', $validator->errors), 'danger');
        }
        $done = $this->db->transaction(function () use ($id, $validator): bool {
            $updated = $this->db->run(
                "UPDATE depenses SET statut = 'annulee', motif_annulation = ? WHERE id = ? AND statut = 'validee'",
                [$validator->clean['motif'], $id]
            )->rowCount() === 1;
            if ($updated) {
                $this->audit->log('depense.annulation', 'depense', $id, $validator->clean);
            }
            return $updated;
        });
        $done
            ? $this->redirect(url('depenses'), 'Dépense annulée.')
            : $this->redirect(url('depenses'), 'Cette dépense est introuvable ou déjà annulée.', 'danger');
    }
}
