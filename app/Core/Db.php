<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;
use Throwable;

/** Acces a SQL Server. Toutes les valeurs passent par des parametres lies. */
final class Db
{
    private const DEADLOCK = 1205;
    private const UNIQUE_VIOLATIONS = [2601, 2627];

    public function __construct(private readonly PDO $pdo)
    {
    }

    public static function connect(bool $migration = false): self
    {
        if (!in_array('sqlsrv', PDO::getAvailableDrivers(), true)) {
            throw new HttpException(503, "Le pilote PHP pour SQL Server (pdo_sqlsrv) n'est pas activé.");
        }
        $user = Env::get('DB_USERNAME');
        $password = Env::get('DB_PASSWORD');
        if ($migration && Env::get('DB_MIGRATION_USERNAME') !== '') {
            $user = Env::get('DB_MIGRATION_USERNAME');
            $password = Env::get('DB_MIGRATION_PASSWORD');
        }
        $dsn = sprintf(
            'sqlsrv:Server=%s;Database=%s;Encrypt=true;TrustServerCertificate=%s;LoginTimeout=10',
            Env::get('DB_SERVER', 'localhost\SQLEXPRESS'),
            Env::get('DB_DATABASE', 'GestionPharmacie'),
            Env::bool('DB_TRUST_SERVER_CERTIFICATE') ? 'true' : 'false'
        );
        try {
            // Identifiants vides : authentification Windows.
            $pdo = new PDO($dsn, $user !== '' ? $user : null, $user !== '' ? $password : null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $exception) {
            Logger::error('Connexion SQL Server impossible', ['exception' => $exception]);
            throw new HttpException(503, "Connexion à la base de données impossible. Vérifiez que SQL Server est démarré et que le fichier .env est correct.");
        }
        return new self($pdo);
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /** @param list<string|int|bool|null> $params */
    public function run(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        foreach (array_values($params) as $index => $value) {
            $type = match (true) {
                $value === null => PDO::PARAM_NULL,
                is_int($value), is_bool($value) => PDO::PARAM_INT,
                default => PDO::PARAM_STR,
            };
            $statement->bindValue($index + 1, is_bool($value) ? (int) $value : $value, $type);
        }
        $statement->execute();
        return $statement;
    }

    /** @return list<array<string,mixed>> */
    public function all(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public function one(string $sql, array $params = []): ?array
    {
        $statement = $this->run($sql, $params);
        $row = $statement->fetch();
        $statement->closeCursor();
        return $row ?: null;
    }

    public function value(string $sql, array $params = []): mixed
    {
        $row = $this->one($sql, $params);
        return $row === null ? null : reset($row);
    }

    /**
     * Insere une ligne et rend son identifiant.
     * Les noms de table et de colonnes viennent toujours du code, jamais de la requete HTTP.
     * @param array<string,string|int|bool|null> $data
     */
    public function insert(string $table, array $data): int
    {
        $columns = implode(', ', array_keys($data));
        $marks = implode(', ', array_fill(0, count($data), '?'));
        return (int) $this->value("INSERT INTO {$table} ({$columns}) OUTPUT INSERTED.id VALUES ({$marks})", array_values($data));
    }

    /** @param array<string,string|int|bool|null> $data */
    public function update(string $table, int $id, array $data): void
    {
        $set = implode(', ', array_map(static fn (string $column): string => "{$column} = ?", array_keys($data)));
        $this->run("UPDATE {$table} SET {$set} WHERE id = ?", [...array_values($data), $id]);
    }

    /**
     * Tout ou rien. Un interblocage (deux caisses au meme instant) est rejoue
     * automatiquement ; toute autre erreur annule l'ensemble.
     * @template T
     * @param callable():T $work
     * @return T
     */
    public function transaction(callable $work): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $work();
        }
        for ($attempt = 1; ; $attempt++) {
            $this->pdo->beginTransaction();
            try {
                $result = $work();
                $this->pdo->commit();
                return $result;
            } catch (Throwable $exception) {
                try {
                    $this->pdo->rollBack();
                } catch (PDOException) {
                    // SQL Server a deja annule la transaction (cas d'un interblocage).
                }
                $code = $exception instanceof PDOException ? ($exception->errorInfo[1] ?? null) : null;
                if ($code !== self::DEADLOCK || $attempt >= 4) {
                    throw $exception;
                }
                usleep(random_int(20_000, 80_000) * $attempt);
            }
        }
    }

    public static function isUniqueViolation(Throwable $exception): bool
    {
        return $exception instanceof PDOException
            && in_array($exception->errorInfo[1] ?? null, self::UNIQUE_VIOLATIONS, true);
    }

    /**
     * @return array{items:list<array<string,mixed>>,total:int,page:int,pages:int}
     */
    public function paginate(string $select, string $from, string $where, array $params, string $order, int $page, int $perPage = 20): array
    {
        $total = (int) $this->value("SELECT COUNT(*) FROM {$from} WHERE {$where}", $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;
        $items = $this->all(
            "SELECT {$select} FROM {$from} WHERE {$where} ORDER BY {$order} OFFSET {$offset} ROWS FETCH NEXT {$perPage} ROWS ONLY",
            $params
        );
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    /** Motif LIKE « contient », jokers neutralises. A utiliser avec ESCAPE '\'. */
    public static function like(string $term): string
    {
        return '%' . addcslashes($term, '\\%_[') . '%';
    }
}
