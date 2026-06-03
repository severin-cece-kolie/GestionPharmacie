<?php

class Vente
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll()
    {
        $sql = "SELECT v.id, v.date_vente, v.montant_paye, c.nom AS client_nom,
                       ISNULL(SUM(vm.quantite * vm.prix_unitaire), 0) AS total_vente,
                       ISNULL(SUM(vm.quantite), 0) AS nombre_medicaments
                FROM ventes v
                INNER JOIN clients c ON c.id = v.client_id
                LEFT JOIN vente_medicaments vm ON vm.vente_id = v.id
                GROUP BY v.id, v.date_vente, v.montant_paye, c.nom
                ORDER BY v.date_vente DESC, v.id DESC";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function getById($id)
    {
        $sql = "SELECT v.*, c.nom AS client_nom, c.telephone AS client_telephone
                FROM ventes v
                INNER JOIN clients c ON c.id = v.client_id
                WHERE v.id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getDetails($id)
    {
        $sql = "SELECT vm.*, m.nom AS medicament_nom, (vm.quantite * vm.prix_unitaire) AS total_ligne
                FROM vente_medicaments vm
                INNER JOIN medicaments m ON m.id = vm.medicament_id
                WHERE vm.vente_id = ?
                ORDER BY vm.id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    public function create($clientId, $dateVente, $montantPaye, array $items)
    {
        if (empty($items)) {
            throw new RuntimeException('Veuillez selectionner au moins un medicament.');
        }

        $this->pdo->beginTransaction();

        try {
            $itemsPrepares = [];
            $totalVente = 0;

            foreach ($items as $item) {
                $medicamentId = (int) $item['medicament_id'];
                $quantite = (int) $item['quantite'];

                if ($quantite <= 0) {
                    throw new RuntimeException('La quantite doit etre superieure a 0.');
                }

                $medicament = $this->getMedicamentPourVente($medicamentId);

                if (!$medicament) {
                    throw new RuntimeException('Medicament introuvable.');
                }

                if ((int) $medicament['est_expire'] === 1) {
                    throw new RuntimeException('Ce medicament est expire et ne peut pas etre vendu.');
                }

                if ((int) $medicament['quantite'] < $quantite) {
                    throw new RuntimeException('Stock insuffisant pour ce medicament.');
                }

                $prixUnitaire = (float) $medicament['prix'];
                $totalVente += $quantite * $prixUnitaire;
                $itemsPrepares[] = [
                    'medicament_id' => $medicamentId,
                    'quantite' => $quantite,
                    'prix_unitaire' => $prixUnitaire,
                ];
            }

            if ((float) $montantPaye > $totalVente) {
                throw new RuntimeException('Le montant paye depasse le total de la vente.');
            }

            $stmt = $this->pdo->prepare(
                "INSERT INTO ventes (client_id, date_vente, montant_paye)
                 OUTPUT INSERTED.id
                 VALUES (?, ?, ?)"
            );
            $stmt->execute([$clientId, $dateVente, $montantPaye]);
            $venteId = (int) $stmt->fetchColumn();

            foreach ($itemsPrepares as $item) {
                $this->addMedicament(
                    $venteId,
                    $item['medicament_id'],
                    $item['quantite'],
                    $item['prix_unitaire']
                );

                $stmtStock = $this->pdo->prepare(
                    "UPDATE medicaments SET quantite = quantite - ? WHERE id = ? AND quantite >= ?"
                );
                $stmtStock->execute([$item['quantite'], $item['medicament_id'], $item['quantite']]);

                if ($stmtStock->rowCount() === 0) {
                    throw new RuntimeException('Stock insuffisant pour ce medicament.');
                }
            }

            $this->pdo->commit();
            return $venteId;
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    public function addMedicament($venteId, $medicamentId, $quantite, $prixUnitaire)
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO vente_medicaments (vente_id, medicament_id, quantite, prix_unitaire)
             VALUES (?, ?, ?, ?)"
        );
        return $stmt->execute([$venteId, $medicamentId, $quantite, $prixUnitaire]);
    }

    public function delete($id)
    {
        $this->pdo->beginTransaction();

        try {
            $details = $this->getDetails($id);

            foreach ($details as $detail) {
                $stmtStock = $this->pdo->prepare(
                    "UPDATE medicaments SET quantite = quantite + ? WHERE id = ?"
                );
                $stmtStock->execute([$detail['quantite'], $detail['medicament_id']]);
            }

            $stmtDetails = $this->pdo->prepare("DELETE FROM vente_medicaments WHERE vente_id = ?");
            $stmtDetails->execute([$id]);

            $stmtVente = $this->pdo->prepare("DELETE FROM ventes WHERE id = ?");
            $stmtVente->execute([$id]);

            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            return false;
        }
    }

    public function getTotal($id)
    {
        $stmt = $this->pdo->prepare(
            "SELECT ISNULL(SUM(quantite * prix_unitaire), 0) AS total
             FROM vente_medicaments
             WHERE vente_id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? $row['total'] : 0;
    }

    public function reglerReste($id, $montant)
    {
        $stmt = $this->pdo->prepare(
            "UPDATE ventes SET montant_paye = montant_paye + ? WHERE id = ?"
        );
        return $stmt->execute([$montant, $id]);
    }

    private function getMedicamentPourVente($id)
    {
        $sql = "SELECT id, nom, prix, quantite,
                       CASE WHEN date_expiration < CAST(GETDATE() AS DATE) THEN 1 ELSE 0 END AS est_expire
                FROM medicaments
                WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
}
