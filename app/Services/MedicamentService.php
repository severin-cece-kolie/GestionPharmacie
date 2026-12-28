<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessException;
use App\Core\Db;
use App\Models\Medicament;

final class MedicamentService
{
    public function __construct(
        private readonly Db $db,
        private readonly Medicament $medicaments,
        private readonly StockService $stock,
        private readonly Audit $audit
    ) {
    }

    /** @param array<string,mixed> $data fiche ; @param array<string,mixed> $lot premier lot */
    public function create(array $data, array $lot): int
    {
        return $this->db->transaction(function () use ($data, $lot): int {
            $id = $this->medicaments->create($data + ['quantite' => 0, 'date_expiration' => $lot['date_expiration']]);
            if ($lot['quantite'] > 0) {
                $this->stock->receive($id, $lot['numero_lot'] ?? 'INITIAL', $lot['date_expiration'], $lot['quantite'], $lot['prix_achat'], 'initial');
            }
            $this->audit->log('medicament.creation', 'medicament', $id, $data + $lot);
            return $id;
        });
    }

    /** @param array<string,mixed> $data */
    public function update(int $id, array $data): void
    {
        $this->db->transaction(function () use ($id, $data): void {
            $before = $this->stock->lock([$id])[$id];
            $this->medicaments->update($id, $data);
            $this->audit->log('medicament.modification', 'medicament', $id, Audit::diff($before, $data));
        });
    }

    /** Fiche creee par erreur : ni vente ni achat. Son contenu reste dans le journal d'audit. */
    public function delete(int $id): void
    {
        $this->db->transaction(function () use ($id): void {
            $before = $this->stock->lock([$id])[$id];
            if ($reason = $this->medicaments->deletionBlocker($id)) {
                throw new BusinessException($reason);
            }
            $lots = $this->db->all('SELECT numero_lot, date_expiration, quantite, prix_achat FROM lots WHERE medicament_id = ?', [$id]);
            $this->db->run('DELETE FROM mouvements_stock WHERE medicament_id = ?', [$id]);
            $this->db->run('DELETE FROM lots WHERE medicament_id = ?', [$id]);
            $this->medicaments->delete($id);
            $this->audit->log('medicament.suppression', 'medicament', $id, ['fiche' => $before, 'lots' => $lots]);
        });
    }
}
