<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Clock;
use App\Core\Request;
use App\Models\Lot;
use App\Models\Medicament;
use App\Models\Rapport;
use App\Models\Vente;
use App\Services\Audit;

final class DashboardController extends Controller
{
    public function __construct(
        private readonly Rapport $rapport,
        private readonly Medicament $medicaments,
        private readonly Lot $lots,
        private readonly Vente $sales,
        private readonly Audit $audit
    ) {
    }

    /** Chaque bloc n'est calcule et envoye que si le role y a droit. */
    public function index(Request $request): void
    {
        $user = $this->audit->user;
        $today = Clock::today();
        $money = $user->can('rapports.voir');
        $data = [
            'counts' => array_filter([
                'medicaments' => $user->can('medicaments.voir') ? $this->rapport->count('medicaments') : null,
                'clients' => $user->can('clients.voir') ? $this->rapport->count('clients') : null,
                'ventes' => $user->can('ventes.voir') ? $this->rapport->count('ventes') : null,
            ], static fn (?int $n): bool => $n !== null),
            'receipts' => $money ? $this->rapport->totalReceipts() : null,
            'today' => $money ? $this->rapport->summary($today, $today) : null,
            'daily' => $money ? $this->rapport->daily(Clock::inDays(-13), $today) : null,
            'top' => $money ? $this->rapport->topProducts(5) : null,
            'timeline' => $user->can('medicaments.voir') ? $this->lots->expiryTimeline() : null,
            'low' => $user->can('medicaments.voir') ? $this->medicaments->lowStock(6) : null,
            'debts' => $user->can('ventes.voir') ? $this->sales->debts() : null,
            'lowCount' => $user->can('medicaments.voir') ? $this->medicaments->countLowStock() : 0,
        ];
        $this->render('dashboard', 'Accueil', $data);
    }
}
