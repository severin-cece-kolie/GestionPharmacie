<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Clock;
use App\Models\Medicament;
use App\Services\EnLigne;
use Tests\DbTestCase;

final class EnLigneTest extends DbTestCase
{
    public function testSummaryMatchesTheBooksAndNamesNobody(): void
    {
        $product = $this->product('1500.00', 12, 60);
        $this->addLot($product, 5, -3, 'PERIME');
        $before = $this->c->get(EnLigne::class)->summary();
        $this->sales()->create($this->clientId, [$product => 4], 200000, 'especes');
        $after = $this->c->get(EnLigne::class)->summary();

        self::assertSame($before['jour']['ventes'] + 1, $after['jour']['ventes']);
        self::assertSame(600000, \App\Core\Money::cents($after['jour']['montant']) - \App\Core\Money::cents($before['jour']['montant']));
        self::assertSame(200000, \App\Core\Money::cents($after['jour']['recu']) - \App\Core\Money::cents($before['jour']['recu']));
        self::assertSame(400000, \App\Core\Money::cents($after['dettes']['montant']) - \App\Core\Money::cents($before['dettes']['montant']));
        self::assertCount(14, $after['jours']);
        self::assertSame(Clock::today(), $after['jours'][13][0]);

        $name = self::$db->value('SELECT nom FROM medicaments WHERE id = ?', [$product]);
        $line = array_values(array_filter($after['stock'], static fn (array $m): bool => $m[0] === $name))[0];
        self::assertSame([$name, '1500.00', 8, $line[3], Clock::inDays(60)], $line);
        // La page compte les medicaments presque epuises comme l'application.
        $low = count(array_filter($after['stock'], static fn (array $m): bool => $m[2] <= $m[3]));
        self::assertSame($this->c->get(Medicament::class)->countLowStock(), $low);
        self::assertStringNotContainsString('Client test', json_encode($after, JSON_UNESCAPED_UNICODE));
    }
}
