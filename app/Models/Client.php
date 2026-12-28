<?php

declare(strict_types=1);

namespace App\Models;

final class Client extends Model
{
    protected const TABLE = 'clients';
    protected const SEARCH = ['nom', 'telephone'];

    public function paginate(string $keyword, int $page): array
    {
        [$where, $params] = $this->searchClause($keyword, 'c.');
        return $this->db->paginate(
            'c.id, c.nom, c.telephone, v.total_ventes, v.derniere_vente, v.du',
            "clients c OUTER APPLY (
                SELECT COUNT(*) AS total_ventes, MAX(date_vente) AS derniere_vente, ISNULL(SUM(reste), 0) AS du
                FROM vue_ventes WHERE client_id = c.id AND statut = 'validee'
            ) v",
            $where,
            $params,
            'c.nom, c.id',
            $page
        );
    }

    /** @return array<int,string> */
    public function choices(): array
    {
        $options = [];
        foreach ($this->db->all('SELECT id, nom, telephone FROM clients ORDER BY nom') as $client) {
            $options[(int) $client['id']] = $client['nom'] . ' (' . $client['telephone'] . ')';
        }
        return $options;
    }

    public function deletionBlocker(int $id): ?string
    {
        return $this->exists('ventes', 'client_id', $id) ? 'Ce client est lié à des ventes : il ne peut pas être supprimé.' : null;
    }
}
