<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\BusinessException;
use App\Core\Clock;
use App\Services\MedicamentService;
use Tests\DbTestCase;

final class StockTest extends DbTestCase
{
    public function testPurchaseCreatesLotsAndCanBeCancelledWhileUntouched(): void
    {
        $p = $this->product(quantity: 0);
        $header = ['fournisseur_id' => self::$db->insert('fournisseurs', ['nom' => 'F']), 'numero_facture' => 'A1', 'date_achat' => Clock::today()];
        $line = ['medicament_id' => $p, 'numero_lot' => 'X', 'date_expiration' => Clock::inDays(90), 'quantite' => 20, 'prix_achat' => '300.00'];
        $token = bin2hex(random_bytes(16));
        $first = $this->purchases()->create($header, [$line], $token);
        self::assertSame($first, $this->purchases()->create($header, [$line], $token), 'Double envoi');
        self::assertSame(20, $this->quantity($p));
        self::assertSame(Clock::inDays(90), self::$db->value('SELECT date_expiration FROM medicaments WHERE id = ?', [$p]));
        $this->purchases()->cancel($first, 'Erreur');
        self::assertSame(0, $this->quantity($p));

        $second = $this->purchases()->create($header, [$line]);
        $this->sales()->create($this->clientId, [$p => 1], 0, 'especes');
        try {
            $this->purchases()->cancel($second, 'Trop tard');
            self::fail('Achat entamé annulé.');
        } catch (BusinessException) {
        }
        self::assertSame(19, $this->quantity($p));
        $this->assertConsistent();
    }

    public function testAdjustmentIsTracedAndDetectsConcurrentChange(): void
    {
        $p = $this->product(quantity: 10);
        $lot = (int) self::$db->value('SELECT id FROM lots WHERE medicament_id = ?', [$p]);
        $date = Clock::inDays(400);
        $this->stock()->adjust($lot, 7, 10, $date, 'inventaire', 'Comptage');
        self::assertSame(7, $this->quantity($p));
        $trace = self::$db->one("SELECT TOP 1 * FROM audit_log WHERE action = 'stock.ajustement' ORDER BY id DESC");
        self::assertStringContainsString('Comptage', $trace['details']);
        foreach ([[5, 10, 'inventaire'], [9, 7, 'perte'], [7, 7, 'inventaire']] as [$new, $seen, $type]) {
            try {
                $this->stock()->adjust($lot, $new, $seen, $date, $type, 'x');
                self::fail('Ajustement accepté à tort.');
            } catch (BusinessException) {
            }
        }
        self::assertSame(7, $this->quantity($p));
        $this->assertConsistent();
    }

    public function testProductWithSalesCannotBeDeleted(): void
    {
        $service = $this->c->get(MedicamentService::class);
        $mistake = $this->product();
        $service->delete($mistake);
        self::assertNull(self::$db->one('SELECT id FROM medicaments WHERE id = ?', [$mistake]));
        $sold = $this->product();
        $this->sales()->create($this->clientId, [$sold => 1], 0, 'especes');
        $this->expectException(BusinessException::class);
        $service->delete($sold);
    }

    public function testDatabaseItselfRefusesInconsistentValues(): void
    {
        $p = $this->product();
        foreach ([
            "UPDATE lots SET quantite = -1 WHERE medicament_id = {$p}",
            "UPDATE medicaments SET quantite = -1 WHERE id = {$p}",
            "INSERT INTO paiements (vente_id, type, mode, montant, cree_le) VALUES (999999, 'encaissement', 'especes', 5, SYSDATETIME())",
            "INSERT INTO depenses (type, libelle, montant, date_depense, utilisateur_id, cree_le) VALUES ('autre', 'x', -5, '2026-01-01', 1, SYSDATETIME())",
        ] as $sql) {
            try {
                self::$db->run($sql);
                self::fail("Accepté : {$sql}");
            } catch (\PDOException) {
                self::addToAssertionCount(1);
            }
        }
    }
}
