<?php

class Client
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll()
    {
        $sql = "SELECT c.id, c.nom, c.telephone,
                       COUNT(v.id) AS total_ventes,
                       MAX(v.date_vente) AS derniere_vente
                FROM clients c
                LEFT JOIN ventes v ON v.client_id = c.id
                GROUP BY c.id, c.nom, c.telephone
                ORDER BY c.nom";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function search($keyword)
    {
        $sql = "SELECT c.id, c.nom, c.telephone,
                       COUNT(v.id) AS total_ventes,
                       MAX(v.date_vente) AS derniere_vente
                FROM clients c
                LEFT JOIN ventes v ON v.client_id = c.id
                WHERE c.nom LIKE ? OR c.telephone LIKE ?
                GROUP BY c.id, c.nom, c.telephone
                ORDER BY c.nom";
        $stmt = $this->pdo->prepare($sql);
        $term = '%' . $keyword . '%';
        $stmt->execute([$term, $term]);
        return $stmt->fetchAll();
    }

    public function getById($id)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create($nom, $telephone)
    {
        $stmt = $this->pdo->prepare("INSERT INTO clients (nom, telephone) VALUES (?, ?)");
        return $stmt->execute([$nom, $telephone]);
    }

    public function update($id, $nom, $telephone)
    {
        $stmt = $this->pdo->prepare("UPDATE clients SET nom = ?, telephone = ? WHERE id = ?");
        return $stmt->execute([$nom, $telephone, $id]);
    }

    public function delete($id)
    {
        $stmt = $this->pdo->prepare("DELETE FROM clients WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function hasVentes($id)
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) AS total FROM ventes WHERE client_id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return ((int) $row['total']) > 0;
    }
}
