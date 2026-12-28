<?php

declare(strict_types=1);

namespace Tests\Integration;

use Tests\DbTestCase;

/** Plusieurs caisses, dans des processus distincts, au meme instant. */
final class ConcurrenceTest extends DbTestCase
{
    /** @param list<array{string,array}> $jobs @return array<string,int> */
    private function together(array $jobs): array
    {
        $start = microtime(true) + 1.2;
        $running = [];
        foreach ($jobs as [$action, $args]) {
            $process = proc_open([PHP_BINARY, __DIR__ . '/worker.php', $action, (string) $start, json_encode($args)], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            $running[] = [$process, $pipes];
        }
        $results = [];
        foreach ($running as [$process, $pipes]) {
            $output = trim(stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]));
            proc_close($process);
            $results[$output] = ($results[$output] ?? 0) + 1;
        }
        ksort($results);
        return $results;
    }

    /** Defaut C4 de l'audit : l'ancienne version encaissait plusieurs fois le meme reste. */
    public function testSimultaneousPaymentsAreCollectedOnce(): void
    {
        $id = $this->sales()->create($this->clientId, [$this->product('5000.00') => 2], 500000, 'especes');
        self::assertSame(['ok' => 1, 'refus' => 7], $this->together(array_fill(0, 8, ['pay', ['id' => $id, 'amount' => 500000]])));
        self::assertEquals(10000, $this->sale($id)['montant_paye']);
        $this->assertConsistent();
    }

    public function testStockIsNeverOversold(): void
    {
        $p = $this->product(quantity: 5);
        self::assertSame(['ok' => 5, 'refus' => 5], $this->together(array_fill(0, 10, ['sell', ['client' => $this->clientId, 'items' => [[$p, 1]]]])));
        self::assertSame(0, $this->quantity($p));
        $this->assertConsistent();
    }

    public function testCrossedBasketsDoNotDeadlock(): void
    {
        $a = $this->product(quantity: 50);
        $b = $this->product(quantity: 50);
        $jobs = [];
        for ($i = 0; $i < 10; $i++) {
            $jobs[] = ['sell', ['client' => $this->clientId, 'items' => $i % 2 ? [[$a, 1], [$b, 1]] : [[$b, 1], [$a, 1]]]];
        }
        self::assertSame(['ok' => 10], $this->together($jobs));
        self::assertSame([40, 40], [$this->quantity($a), $this->quantity($b)]);
    }

    public function testSameFormSentSimultaneouslyCreatesOneSale(): void
    {
        $p = $this->product(quantity: 10);
        self::assertSame(['ok' => 6], $this->together(array_fill(0, 6, ['sell', ['client' => $this->clientId, 'items' => [[$p, 1]], 'token' => bin2hex(random_bytes(16))]])));
        self::assertSame(9, $this->quantity($p));
    }

    public function testCancelAndPaymentTogetherStayConsistent(): void
    {
        $p = $this->product('1000.00', 5);
        $id = $this->sales()->create($this->clientId, [$p => 1], 0, 'especes');
        $this->together([['cancel', ['id' => $id]], ['pay', ['id' => $id, 'amount' => 100000]], ['cancel', ['id' => $id]]]);
        self::assertSame(['annulee', 5], [$this->sale($id)['etat'], $this->quantity($p)]);
        self::assertEquals(0, $this->sale($id)['montant_paye']);
        $this->assertConsistent();
    }
}
