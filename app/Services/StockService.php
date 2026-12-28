<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessException;
use App\Core\Clock;
use App\Core\Db;

/**
 * Seul point d'ecriture du stock.
 *
 * Regles : chaque variation touche un lot, laisse un mouvement et met a jour
 * medicaments.quantite dans la meme transaction. Les medicaments sont toujours
 * verrouilles avant leurs lots, par identifiant croissant : deux caisses
 * s'attendent au lieu de se bloquer.
 */
final class StockService
{
    public function __construct(private readonly Db $db, private readonly Audit $audit)
    {
    }

    /**
     * @param list<int> $ids
     * @return array<int,array<string,mixed>> medicaments verrouilles, par identifiant
     */
    public function lock(array $ids): array
    {
        $ids = array_unique($ids);
        sort($ids);
        $rows = [];
        foreach ($ids as $id) {
            $row = $this->db->one('SELECT * FROM medicaments WITH (UPDLOCK, HOLDLOCK, ROWLOCK) WHERE id = ?', [$id]);
            if ($row === null) {
                throw new BusinessException('Médicament introuvable. Rechargez la page.');
            }
            $rows[$id] = $row;
        }
        return $rows;
    }

    public function receive(int $medicamentId, string $numero, string $expiration, int $quantity, ?string $cost, string $type, ?int $achatId = null, ?string $motif = null): int
    {
        $lotId = $this->db->insert('lots', [
            'medicament_id' => $medicamentId,
            'numero_lot' => $numero,
            'date_expiration' => $expiration,
            'quantite' => 0,
            'prix_achat' => $cost,
            'achat_id' => $achatId,
            'cree_le' => Clock::now(),
        ]);
        $this->move($lotId, $medicamentId, $quantity, $type, $motif, $achatId);
        return $lotId;
    }

    /**
     * Sort une quantite des lots non perimes, celui qui perime en premier d'abord.
     * @param array<string,mixed> $medicament ligne rendue par lock()
     * @return list<array{lot_id:int,quantite:int,prix_achat:?string}>
     */
    public function withdraw(array $medicament, int $quantity, int $venteId): array
    {
        $medicamentId = (int) $medicament['id'];
        $lots = $this->db->all(
            'SELECT id, quantite, prix_achat FROM lots WITH (UPDLOCK)
             WHERE medicament_id = ? AND quantite > 0 AND date_expiration >= ? ORDER BY date_expiration, id',
            [$medicamentId, Clock::today()]
        );
        $available = array_sum(array_column($lots, 'quantite'));
        if ($available < $quantity) {
            throw new BusinessException(
                $available === 0 && (int) $medicament['quantite'] > 0
                    ? "« {$medicament['nom']} » : tout le stock est périmé et ne peut pas être vendu."
                    : "« {$medicament['nom']} » : stock insuffisant. Demandé : {$quantity}, disponible : {$available}."
            );
        }
        $taken = [];
        foreach ($lots as $lot) {
            if ($quantity === 0) {
                break;
            }
            $part = min($quantity, (int) $lot['quantite']);
            $this->move((int) $lot['id'], $medicamentId, -$part, 'vente', null, $venteId);
            $taken[] = ['lot_id' => (int) $lot['id'], 'quantite' => $part, 'prix_achat' => $lot['prix_achat']];
            $quantity -= $part;
        }
        return $taken;
    }

    public function move(int $lotId, int $medicamentId, int $delta, string $type, ?string $motif = null, ?int $referenceId = null): void
    {
        if ($delta === 0) {
            return;
        }
        $updated = $this->db->run(
            'UPDATE lots SET quantite = quantite + ? WHERE id = ? AND medicament_id = ? AND quantite + ? >= 0',
            [$delta, $lotId, $medicamentId, $delta]
        );
        if ($updated->rowCount() !== 1) {
            throw new BusinessException('Le stock de ce lot a changé entre-temps. Rechargez la page.');
        }
        $this->db->run(
            'INSERT INTO mouvements_stock (medicament_id, lot_id, type, quantite, motif, reference_id, utilisateur_id, cree_le) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$medicamentId, $lotId, $type, $delta, $motif, $referenceId, $this->audit->user?->id, Clock::now()]
        );
        $this->synchronize($medicamentId);
    }

    /** Lot de reprise, pour une vente anterieure a la gestion des lots. */
    public function initialLot(int $medicamentId): int
    {
        $id = $this->db->value("SELECT TOP 1 id FROM lots WHERE medicament_id = ? AND numero_lot = N'INITIAL' ORDER BY id", [$medicamentId]);
        if ($id !== null) {
            return (int) $id;
        }
        return $this->db->insert('lots', [
            'medicament_id' => $medicamentId,
            'numero_lot' => 'INITIAL',
            'date_expiration' => $this->db->value('SELECT CONVERT(CHAR(10), date_expiration, 23) FROM medicaments WHERE id = ?', [$medicamentId]),
            'quantite' => 0,
            'prix_achat' => null,
            'cree_le' => Clock::now(),
        ]);
    }

    /** Correction d'un lot apres comptage, perte ou retrait. $expected = quantite que l'utilisateur voyait. */
    public function adjust(int $lotId, int $newQuantity, int $expected, string $expiration, string $type, string $motif): void
    {
        $this->db->transaction(function () use ($lotId, $newQuantity, $expected, $expiration, $type, $motif): void {
            $medicamentId = $this->db->value('SELECT medicament_id FROM lots WHERE id = ?', [$lotId]);
            if ($medicamentId === null) {
                throw new BusinessException('Lot introuvable.');
            }
            $medicamentId = (int) $medicamentId;
            $this->lock([$medicamentId]);
            $lot = $this->db->one('SELECT * FROM lots WITH (UPDLOCK) WHERE id = ?', [$lotId]);
            if ((int) $lot['quantite'] !== $expected) {
                throw new BusinessException("Ce lot contient maintenant {$lot['quantite']} unités (vente ou achat entre-temps). Vérifiez, puis enregistrez de nouveau.");
            }
            if ($type !== 'inventaire' && $newQuantity > $expected) {
                throw new BusinessException('Une perte ou un retrait ne peut pas augmenter le stock. Choisissez « Inventaire ».');
            }
            if ($newQuantity === $expected && $expiration === $lot['date_expiration']) {
                throw new BusinessException('Rien à enregistrer : ni la quantité ni la date ne changent.');
            }
            $this->db->update('lots', $lotId, ['date_expiration' => $expiration]);
            $this->move($lotId, $medicamentId, $newQuantity - $expected, $type, $motif);
            $this->synchronize($medicamentId);
            $this->audit->log('stock.ajustement', 'lot', $lotId, [
                'type' => $type,
                'motif' => $motif,
                'quantite' => ['avant' => $expected, 'apres' => $newQuantity],
                'date_expiration' => ['avant' => $lot['date_expiration'], 'apres' => $expiration],
            ]);
        });
    }

    /** Aligne les colonnes d'origine sur les lots ; la date reste inchangee si le stock est vide. */
    private function synchronize(int $medicamentId): void
    {
        $this->db->run(
            'UPDATE m SET quantite = s.quantite, date_expiration = ISNULL(s.expiration, m.date_expiration)
             FROM medicaments m CROSS APPLY (
                SELECT ISNULL(SUM(quantite), 0) AS quantite, MIN(CASE WHEN quantite > 0 THEN date_expiration END) AS expiration
                FROM lots WHERE medicament_id = m.id
             ) s WHERE m.id = ?',
            [$medicamentId]
        );
    }
}
