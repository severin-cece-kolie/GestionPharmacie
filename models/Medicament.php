<?php

class Medicament
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll()
    {
        $sql = "SELECT id, nom, prix, quantite, date_expiration,
                       CASE
                           WHEN date_expiration < CAST(GETDATE() AS DATE) THEN 'expire'
                           WHEN date_expiration <= DATEADD(DAY, 30, CAST(GETDATE() AS DATE)) THEN 'bientot'
                           ELSE 'disponible'
                       END AS statut
                FROM medicaments
                ORDER BY nom";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function search($keyword)
    {
        $sql = "SELECT id, nom, prix, quantite, date_expiration,
                       CASE
                           WHEN date_expiration < CAST(GETDATE() AS DATE) THEN 'expire'
                           WHEN date_expiration <= DATEADD(DAY, 30, CAST(GETDATE() AS DATE)) THEN 'bientot'
                           ELSE 'disponible'
                       END AS statut
                FROM medicaments
                WHERE nom LIKE ?
                ORDER BY nom";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['%' . $keyword . '%']);
        return $stmt->fetchAll();
    }

    public function getById($id)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM medicaments WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create($nom, $prix, $quantite, $dateExpiration)
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO medicaments (nom, prix, quantite, date_expiration) VALUES (?, ?, ?, ?)"
        );
        return $stmt->execute([$nom, $prix, $quantite, $dateExpiration]);
    }

    public function update($id, $nom, $prix, $quantite, $dateExpiration)
    {
        $stmt = $this->pdo->prepare(
            "UPDATE medicaments SET nom = ?, prix = ?, quantite = ?, date_expiration = ? WHERE id = ?"
        );
        return $stmt->execute([$nom, $prix, $quantite, $dateExpiration, $id]);
    }

    public function delete($id)
    {
        $stmt = $this->pdo->prepare("DELETE FROM medicaments WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function hasVentes($id)
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) AS total FROM vente_medicaments WHERE medicament_id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return ((int) $row['total']) > 0;
    }

    public function getExpires()
    {
        $sql = "SELECT * FROM medicaments WHERE date_expiration < CAST(GETDATE() AS DATE) ORDER BY date_expiration";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function getBientotExpires()
    {
        $sql = "SELECT *
                FROM medicaments
                WHERE date_expiration >= CAST(GETDATE() AS DATE)
                AND date_expiration <= DATEADD(DAY, 30, CAST(GETDATE() AS DATE))
                ORDER BY date_expiration";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function diminuerStock($id, $quantite)
    {
        $stmt = $this->pdo->prepare(
            "UPDATE medicaments SET quantite = quantite - ? WHERE id = ? AND quantite >= ?"
        );
        $stmt->execute([$quantite, $id, $quantite]);
        return $stmt->rowCount() > 0;
    }
}
