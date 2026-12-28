<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Clock;
use App\Core\Csv;
use App\Core\Request;
use App\Models\Lot;
use App\Models\Rapport;
use App\Models\Vente;
use App\Services\Audit;

final class RapportController extends Controller
{
    private const MAX_DAYS = 366;

    public function __construct(private readonly Rapport $rapport, private readonly Lot $lots, private readonly Audit $audit)
    {
    }

    public function index(Request $request): void
    {
        [$from, $to] = $this->period($request);
        $this->render('statistiques', 'Rapports', [
            'from' => $from,
            'to' => $to,
            'summary' => $this->rapport->summary($from, $to),
            'daily' => $this->rapport->daily($from, $to),
            'top' => $this->rapport->topProducts(10, $from, $to),
            'topAll' => $this->rapport->topProducts(10),
            'sellers' => $this->rapport->bySeller($from, $to),
            'receipts' => $this->rapport->totalReceipts(),
            'timeline' => $this->lots->expiryTimeline(),
        ]);
    }

    public function export(Request $request): void
    {
        [$from, $to] = $this->period($request);
        $this->audit->log('rapport.export', null, null, ['du' => $from, 'au' => $to]);
        $rows = (function () use ($from, $to): \Generator {
            foreach ($this->rapport->salesRows($from, $to) as $row) {
                yield [
                    Vente::numero($row['id']), formatDateTimeValue($row['date_vente']), $row['nom'],
                    ...array_map(static fn ($v): string => number_format((float) $v, 2, ',', ''), [$row['total_net'], $row['montant_paye'], $row['reste']]),
                    Vente::ETATS[$row['etat']][0], $row['vendeur'] ?? '',
                ];
            }
        })();
        Csv::send("ventes_{$from}_{$to}.csv", ['Facture', 'Date', 'Client', 'Total net', 'Payé', 'Reste', 'État', 'Vendeur'], $rows);
    }

    /** @return array{string,string} */
    private function period(Request $request): array
    {
        $to = min($request->date('au', Clock::today()), Clock::today());
        $from = $request->date('du', date('Y-m-01', strtotime($to)));
        if ($from > $to) {
            $from = $to;
        }
        return [max($from, date('Y-m-d', strtotime($to . ' -' . (self::MAX_DAYS - 1) . ' days'))), $to];
    }
}
