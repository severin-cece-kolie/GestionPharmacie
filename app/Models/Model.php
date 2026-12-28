<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

/** Operations communes a une table simple. Les constantes viennent du code, jamais de l'utilisateur. */
abstract class Model
{
    protected const TABLE = '';
    protected const SEARCH = ['nom'];
    protected const ORDER = 'nom, id';

    public function __construct(protected readonly Db $db)
    {
    }

    public function find(int $id): ?array
    {
        return $this->db->one('SELECT * FROM ' . static::TABLE . ' WHERE id = ?', [$id]);
    }

    /** @param array<string,mixed> $data */
    public function create(array $data): int
    {
        return $this->db->insert(static::TABLE, $data);
    }

    /** @param array<string,mixed> $data */
    public function update(int $id, array $data): void
    {
        $this->db->update(static::TABLE, $id, $data);
    }

    public function delete(int $id): void
    {
        $this->db->run('DELETE FROM ' . static::TABLE . ' WHERE id = ?', [$id]);
    }

    /** Raison qui interdit la suppression, ou null. */
    public function deletionBlocker(int $id): ?string
    {
        return null;
    }

    public function paginate(string $keyword, int $page): array
    {
        [$where, $params] = $this->searchClause($keyword);
        return $this->db->paginate('*', static::TABLE, $where, $params, static::ORDER, $page);
    }

    /** @return array<int,string> id => nom ; les lignes archivees sont exclues, sauf $keep */
    public function options(?int $keep = null, bool $onlyActive = false): array
    {
        $where = $onlyActive ? 'WHERE actif = 1 OR id = ?' : '';
        $rows = $this->db->all('SELECT id, nom FROM ' . static::TABLE . " {$where} ORDER BY nom", $onlyActive ? [$keep ?? 0] : []);
        return array_column($rows, 'nom', 'id');
    }

    /** @return array{string,list<string>} */
    protected function searchClause(string $keyword, string $alias = ''): array
    {
        if ($keyword === '') {
            return ['1 = 1', []];
        }
        $parts = array_map(static fn (string $column): string => "{$alias}{$column} LIKE ? ESCAPE '\\'", static::SEARCH);
        return ['(' . implode(' OR ', $parts) . ')', array_fill(0, count($parts), Db::like($keyword))];
    }

    protected function exists(string $table, string $column, int $id): bool
    {
        return $this->db->value("SELECT TOP 1 1 FROM {$table} WHERE {$column} = ?", [$id]) !== null;
    }
}
