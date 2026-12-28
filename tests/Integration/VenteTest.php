<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\BusinessException;
use App\Core\Clock;
use App\Models\Rapport;
use App\Models\Vente;
use Tests\DbTestCase;

final class VenteTest extends DbTestCase
{
    public function testSaleUsesEarliestExpiryAndSkipsExpiredLots(): void
    {
        $p = $this->product('1000.00', 5, 400);
        $soon = $this->addLot($p, 3, 20, 'TOT');
        $expired = $this->addLot($p, 9, -1, 'PERIME');
        $id = $this->sales()->create($this->clientId, [$p => 4], 400000, 'especes');
        self::assertSame(13, $this->quantity($p));
        self::assertSame('0', (string) self::$db->value('SELECT quantite FROM lots WHERE id = ?', [$soon]));
        self::assertSame('9', (string) self::$db->value('SELECT quantite FROM lots WHERE id = ?', [$expired]));
        self::assertSame('payee', $this->sale($id)['etat']);
        $this->assertConsistent();
    }

    public function testFailureLeavesNothingBehind(): void
    {
        $a = $this->product(quantity: 5);
        $b = $this->product(quantity: 1);
        $count = fn (): array => array_map(fn (string $t) => self::$db->value("SELECT COUNT(*) FROM {$t}"), ['ventes', 'vente_medicaments', 'paiements', 'mouvements_stock', 'audit_log']);
        $before = $count();
        try {
            $this->sales()->create($this->clientId, [$a => 2, $b => 2], 0, 'especes');
            self::fail('La vente aurait dû échouer.');
        } catch (BusinessException $e) {
            self::assertStringContainsString('stock insuffisant', $e->getMessage());
        }
        self::assertSame($before, $count());
        self::assertSame(5, $this->quantity($a));
    }

    /** @return list<array{callable}> */
    public function testRefusedSales(): void
    {
        $p = $this->product('1000.00', 5);
        $expired = $this->product('1000.00', 5, -1);
        $archived = $this->product();
        self::$db->update('medicaments', $archived, ['actif' => 0]);
        $cases = [
            'périmé' => [$this->clientId, [$expired => 1], 0, null],
            'archivé' => [$this->clientId, [$archived => 1], 0, null],
            'Client introuvable' => [999999, [$p => 1], 0, null],
            'Médicament introuvable' => [$this->clientId, [999999 => 1], 0, null],
            'dépasse le total' => [$this->clientId, [$p => 1], 100001, null],
            'prix a changé' => [$this->clientId, [$p => 1], 0, 100],
            'supérieure à 0' => [$this->clientId, [$p => -1], 0, null],
            'au moins un' => [$this->clientId, [], 0, null],
        ];
        foreach ($cases as $message => [$client, $items, $paid, $expected]) {
            try {
                $this->sales()->create($client, $items, $paid, 'especes', $expected);
                self::fail("Accepté à tort : {$message}");
            } catch (BusinessException $e) {
                self::assertStringContainsString($message, $e->getMessage());
            }
        }
        self::assertSame(5, $this->quantity($p));
    }

    public function testSameFormSentTwiceCreatesOneSale(): void
    {
        $p = $this->product(quantity: 10);
        $token = bin2hex(random_bytes(16));
        $first = $this->sales()->create($this->clientId, [$p => 1], 0, 'especes', null, $token);
        self::assertSame($first, $this->sales()->create($this->clientId, [$p => 1], 0, 'especes', null, $token));
        self::assertSame(9, $this->quantity($p));
    }

    public function testPaymentNeverExceedsWhatIsDue(): void
    {
        $id = $this->sales()->create($this->clientId, [$this->product('0.10') => 3], 10, 'especes');
        $this->sales()->pay($id, 20, 'mobile_money');
        self::assertSame('payee', $this->sale($id)['etat']);
        $this->expectException(BusinessException::class);
        $this->sales()->pay($id, 1, 'especes');
    }

    public function testReturnReducesDebtBeforeRefunding(): void
    {
        $p = $this->product('1000.00', 10);
        $id = $this->sales()->create($this->clientId, [$p => 4], 250000, 'especes');
        $line = (int) self::$db->value('SELECT id FROM vente_medicaments WHERE vente_id = ?', [$id]);
        self::assertSame(0, $this->sales()->returnItems($id, [$line => 1], true, 'Trop', 'especes'));
        self::assertSame(7, $this->quantity($p));
        self::assertEquals(500, $this->sale($id)['reste']);
        self::assertSame(50000, $this->sales()->returnItems($id, [$line => 1], false, 'Ouvert', 'especes'));
        self::assertSame(7, $this->quantity($p), 'Article détruit : pas remis en stock');
        try {
            $this->sales()->returnItems($id, [$line => 3], true, 'Fraude', 'especes');
            self::fail('Retour supérieur à la vente accepté.');
        } catch (BusinessException) {
        }
        $this->sales()->cancel($id, 'Client parti', 'especes');
        self::assertSame(9, $this->quantity($p), 'Seuls les 2 articles non rendus reviennent');
        self::assertEquals(0, $this->sale($id)['montant_paye']);
        $this->assertConsistent();
    }

    /** Les calculs en un seul passage (accueil, filtres, rapports) donnent les chiffres de vue_ventes. */
    public function testFastTotalsMatchTheSalesView(): void
    {
        $p = $this->product('1000.00', 50);
        $this->sales()->create($this->clientId, [$p => 2], 200000, 'especes');
        $this->sales()->create($this->clientId, [$p => 3], 0, 'especes');
        $partial = $this->sales()->create($this->clientId, [$p => 4], 100000, 'especes');
        $this->sales()->returnItems($partial, [(int) self::$db->value('SELECT id FROM vente_medicaments WHERE vente_id = ?', [$partial]) => 1], true, 'Trop', 'especes');
        $this->sales()->cancel($this->sales()->create($this->clientId, [$p => 1], 0, 'especes'), 'Erreur', 'especes');
        $sales = new Vente(self::$db);
        $view = static fn (string $what, string $where) => self::$db->value("SELECT {$what} FROM vue_ventes WHERE {$where}");
        foreach (['payee' => "= 'payee'", 'partielle' => "= 'partielle'", 'impayee' => "= 'impayee'", 'annulee' => "= 'annulee'", 'a_encaisser' => "IN ('partielle', 'impayee')"] as $state => $condition) {
            self::assertGreaterThan(0, $sales->search(['etat' => $state], 1)['total']);
            self::assertEquals($view('COUNT(*)', "etat {$condition}"), $sales->search(['etat' => $state], 1)['total'], $state);
        }
        self::assertEquals([$view('COUNT(*)', 'reste > 0'), $view('SUM(reste)', 'reste > 0')], array_values($sales->debts()));
        $report = new Rapport(self::$db);
        $summary = $report->summary('2000-01-01', Clock::today());
        self::assertEquals($view('SUM(total_net)', "statut = 'validee'"), $summary['ca'] / 100);
        self::assertEquals($view('SUM(total_retours)', "statut = 'validee'"), $summary['retours'] / 100);
        self::assertEquals($view('SUM(reste)', "statut = 'validee'"), $summary['reste'] / 100);
        self::assertEquals($summary['ca'] / 100, array_sum(array_column($report->bySeller('2000-01-01', Clock::today()), 'ca')));
    }

    public function testReturnRejectsLineOfAnotherSale(): void
    {
        $p = $this->product();
        $mine = $this->sales()->create($this->clientId, [$p => 1], 0, 'especes');
        $other = $this->sales()->create($this->clientId, [$p => 1], 100000, 'especes');
        $line = (int) self::$db->value('SELECT id FROM vente_medicaments WHERE vente_id = ?', [$other]);
        $this->expectException(BusinessException::class);
        $this->sales()->returnItems($mine, [$line => 1], true, 'IDOR', 'especes');
    }

    public function testCancelKeepsHistoryAndCannotRunTwice(): void
    {
        $p = $this->product(quantity: 10);
        $id = $this->sales()->create($this->clientId, [$p => 4], 100000, 'especes');
        $this->sales()->cancel($id, 'Erreur', 'especes');
        self::assertSame(10, $this->quantity($p));
        self::assertSame('annulee', $this->sale($id)['etat']);
        self::assertSame('1', (string) self::$db->value('SELECT COUNT(*) FROM vente_medicaments WHERE vente_id = ?', [$id]));
        foreach ([fn () => $this->sales()->cancel($id, 'x', 'especes'), fn () => $this->sales()->pay($id, 1, 'especes')] as $again) {
            try {
                $again();
                self::fail('Action acceptée sur une vente annulée.');
            } catch (BusinessException $e) {
                self::assertStringContainsString('annulée', $e->getMessage());
            }
        }
        $this->assertConsistent();
    }

    public function testMarginIsExactAndUnknownCostIsReportedSeparately(): void
    {
        $report = $this->c->get(Rapport::class);
        $day = Clock::today();
        $before = $report->summary($day, $day);
        $known = $this->product('1000.00', 10, 400, '600.00');
        $unknown = $this->product('500.00', 10, 400, null);
        $id = $this->sales()->create($this->clientId, [$known => 3, $unknown => 2], 400000, 'especes');
        $line = (int) self::$db->value('SELECT id FROM vente_medicaments WHERE vente_id = ? AND medicament_id = ?', [$id, $known]);
        $this->sales()->returnItems($id, [$line => 1], false, 'Casse', 'especes');
        $after = $report->summary($day, $day);
        $delta = static fn (string $k): int => $after[$k] - $before[$k];
        self::assertSame(300000, $delta('ca'));            // 2 x 1000 + 2 x 500
        self::assertSame(100000, $delta('ca_sans_cout'));
        self::assertSame(180000, $delta('cout'));          // l'article detruit reste une charge
        self::assertSame(20000, $delta('marge'));
        self::assertSame(300000, $delta('encaisse'));      // 4000 encaisses, 1000 rembourses
    }
}
