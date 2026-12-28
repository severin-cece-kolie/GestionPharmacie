<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessException;
use App\Core\Clock;
use App\Core\Db;
use App\Core\Money;

/**
 * Ventes, encaissements, retours et annulations. Chaque operation est atomique
 * et verrouille la vente avant tout calcul de reste a payer.
 */
final class VenteService
{
    public function __construct(
        private readonly Db $db,
        private readonly StockService $stock,
        private readonly Audit $audit
    ) {
    }

    /**
     * @param array<int,int> $items medicament => quantite
     * @param int $paid montant encaisse, en centimes
     * @param ?int $expectedTotal total affiche au vendeur, en centimes
     * @param ?string $token jeton du formulaire : un double envoi rend la vente deja creee
     */
    public function create(int $clientId, array $items, int $paid, string $mode, ?int $expectedTotal = null, ?string $token = null): int
    {
        if ($items === []) {
            throw new BusinessException('Ajoutez au moins un médicament.');
        }
        try {
            return $this->db->transaction(function () use ($clientId, $items, $paid, $mode, $expectedTotal, $token): int {
                if ($token !== null && ($existing = $this->db->value('SELECT id FROM ventes WHERE jeton = ?', [$token])) !== null) {
                    return (int) $existing;
                }
                if ($this->db->value('SELECT 1 FROM clients WHERE id = ?', [$clientId]) === null) {
                    throw new BusinessException('Client introuvable. Choisissez un client de la liste.');
                }
                $products = $this->stock->lock(array_keys($items));
                $total = 0;
                foreach ($items as $id => $quantity) {
                    if ($quantity <= 0) {
                        throw new BusinessException("« {$products[$id]['nom']} » : la quantité doit être supérieure à 0.");
                    }
                    if (!(int) $products[$id]['actif']) {
                        throw new BusinessException("« {$products[$id]['nom']} » est archivé et ne peut pas être vendu.");
                    }
                    // Le prix vient toujours de la base, jamais du navigateur.
                    $total += $quantity * Money::cents($products[$id]['prix']);
                }
                if ($total > Money::MAX) {
                    throw new BusinessException('Le total dépasse ' . formatMoney(Money::decimal(Money::MAX)) . '. Répartissez la vente en plusieurs.');
                }
                if ($expectedTotal !== null && $expectedTotal !== $total) {
                    throw new BusinessException('Un prix a changé pendant la saisie. Le nouveau total est ' . formatMoney(Money::decimal($total)) . ' : vérifiez-le avec le client.');
                }
                if ($paid < 0 || $paid > $total) {
                    throw new BusinessException('Le montant payé dépasse le total de la vente (' . formatMoney(Money::decimal($total)) . ').');
                }

                $venteId = $this->db->insert('ventes', [
                    'client_id' => $clientId,
                    'date_vente' => Clock::now(),
                    'montant_paye' => '0.00',
                    'utilisateur_id' => $this->audit->user?->id,
                    'jeton' => $token,
                ]);
                foreach ($items as $id => $quantity) {
                    $lineId = $this->db->insert('vente_medicaments', [
                        'vente_id' => $venteId,
                        'medicament_id' => $id,
                        'quantite' => $quantity,
                        'prix_unitaire' => $products[$id]['prix'],
                    ]);
                    foreach ($this->stock->withdraw($products[$id], $quantity, $venteId) as $part) {
                        $this->db->insert('vente_medicament_lots', ['vente_medicament_id' => $lineId] + $part);
                    }
                }
                if ($paid > 0) {
                    $this->recordPayment($venteId, $paid, $mode);
                }
                $this->audit->log('vente.creation', 'vente', $venteId, ['total' => Money::decimal($total), 'paye' => Money::decimal($paid), 'mode' => $mode]);
                return $venteId;
            });
        } catch (\PDOException $exception) {
            // Double envoi strictement simultane : l'index unique a refuse le second.
            if ($token !== null && Db::isUniqueViolation($exception)) {
                $existing = $this->db->value('SELECT id FROM ventes WHERE jeton = ?', [$token]);
                if ($existing !== null) {
                    return (int) $existing;
                }
            }
            throw $exception;
        }
    }

    public function pay(int $venteId, int $amount, string $mode): void
    {
        $this->db->transaction(function () use ($venteId, $amount, $mode): void {
            $sale = $this->lockSale($venteId);
            $due = Money::cents($sale['reste']);
            if ($due === 0) {
                throw new BusinessException('Cette vente est déjà totalement payée.');
            }
            if ($amount <= 0) {
                throw new BusinessException('Le montant doit être supérieur à 0.');
            }
            if ($amount > $due) {
                throw new BusinessException('Le montant dépasse le reste à payer (' . formatMoney(Money::decimal($due)) . ').');
            }
            $this->recordPayment($venteId, $amount, $mode);
            $this->audit->log('vente.encaissement', 'vente', $venteId, ['montant' => Money::decimal($amount), 'mode' => $mode]);
        });
    }

    /**
     * Retour partiel ou total. Le remboursement est le trop-percu apres deduction
     * des articles rendus : un client qui devait encore de l'argent voit d'abord sa dette baisser.
     * @param array<int,int> $quantities ligne de vente => quantite rendue
     * @return int montant rembourse, en centimes
     */
    public function returnItems(int $venteId, array $quantities, bool $restock, string $motif, string $mode): int
    {
        return $this->db->transaction(function () use ($venteId, $quantities, $restock, $motif, $mode): int {
            $sale = $this->lockSale($venteId);
            $quantities = array_filter($quantities);
            $lines = array_column($this->lines($venteId), null, 'id');
            if ($quantities === []) {
                throw new BusinessException('Indiquez la quantité rendue pour au moins un médicament.');
            }
            $value = 0;
            foreach ($quantities as $lineId => $quantity) {
                // La ligne doit appartenir a CETTE vente.
                $line = $lines[$lineId] ?? throw new BusinessException('Ligne de vente introuvable.');
                $left = (int) $line['quantite'] - (int) $line['retournee'];
                if ($quantity < 0 || $quantity > $left) {
                    throw new BusinessException("« {$line['nom']} » : {$left} au maximum peuvent encore être rendus.");
                }
                $value += $quantity * Money::cents($line['prix_unitaire']);
            }
            $netAfter = Money::cents($sale['total_net']) - $value;
            $refund = max(0, Money::cents($sale['montant_paye']) - $netAfter);
            $returnId = $this->db->insert('retours', [
                'vente_id' => $venteId,
                'motif' => $motif,
                'montant_rembourse' => Money::decimal($refund),
                'utilisateur_id' => $this->audit->user?->id,
                'cree_le' => Clock::now(),
            ]);
            $this->stock->lock(array_map(static fn (int $id): int => (int) $lines[$id]['medicament_id'], array_keys($quantities)));
            foreach ($quantities as $lineId => $quantity) {
                $this->db->insert('retour_lignes', [
                    'retour_id' => $returnId,
                    'vente_medicament_id' => $lineId,
                    'quantite' => $quantity,
                    'remis_en_stock' => $restock,
                ]);
                $this->giveBack($lines[$lineId], $quantity, $restock, 'retour', $venteId, $motif);
            }
            if ($refund > 0) {
                $this->recordPayment($venteId, -$refund, $mode);
            }
            $this->audit->log('vente.retour', 'vente', $venteId, [
                'retour' => $returnId,
                'valeur' => Money::decimal($value),
                'rembourse' => Money::decimal($refund),
                'remis_en_stock' => $restock,
                'motif' => $motif,
            ]);
            return $refund;
        });
    }

    /** Remplace la suppression : stock rendu, argent rembourse, vente conservee. */
    public function cancel(int $venteId, string $motif, string $mode): void
    {
        $this->db->transaction(function () use ($venteId, $motif, $mode): void {
            $sale = $this->lockSale($venteId);
            $lines = $this->lines($venteId);
            $this->stock->lock(array_map(intval(...), array_column($lines, 'medicament_id')));
            foreach ($lines as $line) {
                $this->giveBack($line, (int) $line['quantite'] - (int) $line['retournee'], true, 'annulation_vente', $venteId, $motif);
            }
            $paid = Money::cents($sale['montant_paye']);
            if ($paid > 0) {
                $this->recordPayment($venteId, -$paid, $mode);
            }
            $this->db->update('ventes', $venteId, [
                'statut' => 'annulee',
                'annulee_le' => Clock::now(),
                'annulee_par' => $this->audit->user?->id,
                'motif_annulation' => $motif,
            ]);
            $this->audit->log('vente.annulation', 'vente', $venteId, ['motif' => $motif, 'rembourse' => Money::decimal($paid)]);
        });
    }

    /** @return array<string,mixed> */
    private function lockSale(int $venteId): array
    {
        $status = $this->db->value('SELECT statut FROM ventes WITH (UPDLOCK, HOLDLOCK, ROWLOCK) WHERE id = ?', [$venteId]);
        if ($status === null) {
            throw new BusinessException('Vente introuvable.');
        }
        if ($status === 'annulee') {
            throw new BusinessException('Cette vente est annulée.');
        }
        return $this->db->one('SELECT * FROM vue_ventes WHERE id = ?', [$venteId]);
    }

    private function lines(int $venteId): array
    {
        return $this->db->all(
            'SELECT vm.*, m.nom, ISNULL((SELECT SUM(quantite) FROM retour_lignes WHERE vente_medicament_id = vm.id), 0) AS retournee
             FROM vente_medicaments vm INNER JOIN medicaments m ON m.id = vm.medicament_id WHERE vm.vente_id = ? ORDER BY vm.id',
            [$venteId]
        );
    }

    /** Rend des unites aux lots d'ou elles sont sorties. */
    private function giveBack(array $line, int $quantity, bool $restock, string $type, int $venteId, string $motif): void
    {
        $medicamentId = (int) $line['medicament_id'];
        $parts = $this->db->all('SELECT * FROM vente_medicament_lots WHERE vente_medicament_id = ? ORDER BY id DESC', [(int) $line['id']]);
        if ($parts === []) {
            if ($restock) {
                $this->stock->move($this->stock->initialLot($medicamentId), $medicamentId, $quantity, $type, $motif, $venteId);
            }
            return;
        }
        foreach ($parts as $part) {
            $take = min($quantity, (int) $part['quantite'] - (int) $part['quantite_retournee']);
            if ($take <= 0) {
                continue;
            }
            $this->db->run(
                'UPDATE vente_medicament_lots SET quantite_retournee = quantite_retournee + ?, quantite_restockee = quantite_restockee + ? WHERE id = ?',
                [$take, $restock ? $take : 0, (int) $part['id']]
            );
            if ($restock) {
                $this->stock->move((int) $part['lot_id'], $medicamentId, $take, $type, $motif, $venteId);
            }
            $quantity -= $take;
        }
        if ($quantity !== 0) {
            throw new \LogicException("Vente {$venteId} : lots et quantités rendues incohérents.");
        }
    }

    private function recordPayment(int $venteId, int $amount, string $mode): void
    {
        $this->db->insert('paiements', [
            'vente_id' => $venteId,
            'type' => $amount > 0 ? 'encaissement' : 'remboursement',
            'mode' => $mode,
            'montant' => Money::decimal($amount),
            'utilisateur_id' => $this->audit->user?->id,
            'cree_le' => Clock::now(),
        ]);
        $this->db->run('UPDATE ventes SET montant_paye = montant_paye + CAST(? AS DECIMAL(18,2)) WHERE id = ?', [Money::decimal($amount), $venteId]);
    }
}
