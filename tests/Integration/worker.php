<?php

// Lance par ConcurrenceTest : une « caisse » dans son propre processus.
declare(strict_types=1);

use App\Core\BusinessException;
use App\Core\Container;
use App\Services\VenteService;

require __DIR__ . '/../../app/bootstrap.php';
[, $action, $start, $json] = $argv;
$args = json_decode($json, true);
$service = (new Container('worker'))->get(VenteService::class);
time_sleep_until((float) $start);
try {
    match ($action) {
        'pay' => $service->pay($args['id'], $args['amount'], 'especes'),
        'sell' => $service->create($args['client'], array_column($args['items'], 1, 0), 0, 'especes', null, $args['token'] ?? null),
        'cancel' => $service->cancel($args['id'], 'Test', 'especes'),
    };
    echo 'ok';
} catch (BusinessException) {
    echo 'refus';
}
