<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Clock;
use App\Core\Db;
use App\Core\Logger;
use App\Core\User;

/** Trace des operations sensibles. Ecrite dans la meme transaction que l'operation. */
final class Audit
{
    public ?User $user = null;

    public function __construct(private readonly Db $db, private readonly string $ip)
    {
    }

    /** @param array<string,mixed> $details */
    public function log(string $action, ?string $entity = null, ?int $entityId = null, array $details = [], ?string $identifiant = null): void
    {
        $this->db->run(
            'INSERT INTO audit_log (utilisateur_id, identifiant, action, entite, entite_id, details, ip, cree_le) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $this->user?->id,
                mb_substr($identifiant ?? $this->user?->identifiant ?? '', 0, 60) ?: null,
                $action,
                $entity,
                $entityId,
                $details === [] ? null : json_encode(Logger::clean($details), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                substr($this->ip, 0, 45),
                Clock::now(),
            ]
        );
    }

    /** Ne garde que les champs modifies. @return array<string,array{avant:mixed,apres:mixed}> */
    public static function diff(array $before, array $after): array
    {
        $diff = [];
        foreach ($after as $key => $value) {
            if (array_key_exists($key, $before) && (string) $before[$key] !== (string) $value) {
                $diff[$key] = ['avant' => $before[$key], 'apres' => $value];
            }
        }
        return $diff;
    }
}
