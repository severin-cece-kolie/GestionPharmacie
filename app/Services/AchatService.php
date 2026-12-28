<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessException;
use App\Core\Clock;
use App\Core\Db;

final class AchatService
{
    public function __construct(
        private readonly Db $db,
        private readonly StockService $stock,
        private readonly Audit $audit
    ) {
    }

    /**
     * Enregistre une livraison : chaque ligne cree un lot et entre en stock.
     * @param array{fournisseur_id:int,numero_facture:?string,date_achat:string} $header
     * @param list<array{medicament_id:int,numero_lot:string,date_expiration:string,quantite:int,prix_achat:string}> $lines
     */
    public function create(array $header, array $lines, ?string $token = null): int
    {
        if ($lines === []) {
            throw new BusinessException('Ajoutez au moins une ligne.');
        }
        return $this->db->transaction(function () use ($header, $lines, $token): int {
            // Verrou de plage sur le jeton : un double envoi attend, puis retrouve l'achat.
            if ($token !== null && ($existing = $this->db->value('SELECT id FROM achats WITH (UPDLOCK, HOLDLOCK) WHERE jeton = ?', [$token])) !== null) {
                return (int) $existing;
            }
            if ($this->db->value('SELECT 1 FROM fournisseurs WHERE id = ? AND actif = 1', [$header['fournisseur_id']]) === null) {
                throw new BusinessException('Fournisseur introuvable ou archivé.');
            }
            $this->stock->lock(array_column($lines, 'medicament_id'));
            $achatId = $this->db->insert('achats', $header + [
                'utilisateur_id' => $this->audit->user?->id,
                'jeton' => $token,
                'cree_le' => Clock::now(),
            ]);
            foreach ($lines as $line) {
                $lotId = $this->stock->receive($line['medicament_id'], $line['numero_lot'], $line['date_expiration'], $line['quantite'], $line['prix_achat'], 'achat', $achatId);
                $this->db->insert('achat_lignes', [
                    'achat_id' => $achatId,
                    'medicament_id' => $line['medicament_id'],
                    'lot_id' => $lotId,
                    'quantite' => $line['quantite'],
                    'prix_achat' => $line['prix_achat'],
                ]);
            }
            $this->audit->log('achat.creation', 'achat', $achatId, ['lignes' => count($lines)] + $header);
            return $achatId;
        });
    }

    /** Possible seulement si aucun des lots recus n'a bouge. */
    public function cancel(int $achatId, string $motif): void
    {
        $this->db->transaction(function () use ($achatId, $motif): void {
            $status = $this->db->value('SELECT statut FROM achats WITH (UPDLOCK, HOLDLOCK, ROWLOCK) WHERE id = ?', [$achatId]);
            if ($status !== 'recu') {
                throw new BusinessException($status === null ? 'Livraison introuvable.' : 'Cette livraison est déjà annulée.');
            }
            $ids = array_column($this->db->all('SELECT medicament_id FROM achat_lignes WHERE achat_id = ?', [$achatId]), 'medicament_id');
            $products = $this->stock->lock(array_map(intval(...), $ids));
            $lines = $this->db->all(
                'SELECT x.lot_id, x.medicament_id, x.quantite, l.quantite AS restant FROM achat_lignes x INNER JOIN lots l WITH (UPDLOCK) ON l.id = x.lot_id WHERE x.achat_id = ?',
                [$achatId]
            );
            foreach ($lines as $line) {
                if ((int) $line['quantite'] !== (int) $line['restant']) {
                    throw new BusinessException("Annulation impossible : « {$products[(int) $line['medicament_id']]['nom']} » a déjà été vendu ou ajusté. Corrigez plutôt le lot.");
                }
                $this->stock->move((int) $line['lot_id'], (int) $line['medicament_id'], -(int) $line['quantite'], 'annulation_achat', $motif, $achatId);
            }
            $this->db->update('achats', $achatId, ['statut' => 'annule', 'motif_annulation' => $motif]);
            $this->audit->log('achat.annulation', 'achat', $achatId, ['motif' => $motif]);
        });
    }
}
