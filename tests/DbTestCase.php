<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Clock;
use App\Core\Container;
use App\Core\Db;
use App\Models\Utilisateur;
use App\Services\AchatService;
use App\Services\Audit;
use App\Services\AuthService;
use App\Services\MedicamentService;
use App\Services\StockService;
use App\Services\VenteService;
use PDO;
use PHPUnit\Framework\TestCase;

abstract class DbTestCase extends TestCase
{
    protected const PASSWORD = 'Baobab-solide-77';
    protected static Db $db;
    protected Container $c;
    protected int $clientId;

    public static function setUpBeforeClass(): void
    {
        if (getenv('DB_SERVER') === '') {
            self::markTestSkipped('Définissez TEST_DB_SERVER, TEST_DB_USERNAME et TEST_DB_PASSWORD pour les tests sur SQL Server.');
        }
        self::recreate();
        self::migrate();
        self::$db = Db::connect();
    }

    protected function setUp(): void
    {
        $this->c = new Container('127.0.0.1', self::$db);
        $admin = self::$db->value("SELECT id FROM utilisateurs WHERE identifiant = 'admin.test'");
        $admin ??= $this->user('admin.test', 'administrateur');
        $this->c->get(Audit::class)->user = $this->c->get(Utilisateur::class)->forSession((int) $admin, 1);
        $this->clientId = self::$db->insert('clients', ['nom' => 'Client test', 'telephone' => '600']);
    }

    protected static function recreate(): void
    {
        $name = getenv('DB_DATABASE');
        $pdo = new PDO('sqlsrv:Server=' . getenv('DB_SERVER') . ';Database=master;Encrypt=true;TrustServerCertificate=true', getenv('DB_USERNAME'), getenv('DB_PASSWORD'));
        $pdo->exec("IF DB_ID('{$name}') IS NOT NULL BEGIN ALTER DATABASE [{$name}] SET SINGLE_USER WITH ROLLBACK IMMEDIATE; DROP DATABASE [{$name}]; END");
        $pdo->exec("CREATE DATABASE [{$name}]");
    }

    protected static function migrate(): string
    {
        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(BASE_PATH . '/bin/migrate.php') . ' 2>&1', $output, $code);
        self::assertSame(0, $code, implode("\n", $output));
        return implode("\n", $output);
    }

    protected function user(string $login, string $role): int
    {
        return self::$db->insert('utilisateurs', [
            'nom' => $login,
            'identifiant' => $login,
            'mot_de_passe' => AuthService::hash(self::PASSWORD),
            'role_id' => (int) self::$db->value('SELECT id FROM roles WHERE code = ?', [$role]),
            'doit_changer_mdp' => false,
        ]);
    }

    protected function sales(): VenteService
    {
        return $this->c->get(VenteService::class);
    }

    protected function stock(): StockService
    {
        return $this->c->get(StockService::class);
    }

    protected function purchases(): AchatService
    {
        return $this->c->get(AchatService::class);
    }

    protected function product(string $price = '1000.00', int $quantity = 10, int $expiresInDays = 400, ?string $cost = '600.00'): int
    {
        return $this->c->get(MedicamentService::class)->create(
            ['nom' => 'Produit ' . bin2hex(random_bytes(4)), 'prix' => $price, 'seuil_alerte' => 10, 'categorie_id' => null],
            ['quantite' => $quantity, 'date_expiration' => Clock::inDays($expiresInDays), 'numero_lot' => 'L1', 'prix_achat' => $cost]
        );
    }

    protected function addLot(int $productId, int $quantity, int $expiresInDays, string $number, ?string $cost = '700.00'): int
    {
        return self::$db->transaction(fn (): int => $this->stock()->receive($productId, $number, Clock::inDays($expiresInDays), $quantity, $cost, 'initial'));
    }

    protected function quantity(int $productId): int
    {
        return (int) self::$db->value('SELECT quantite FROM medicaments WHERE id = ?', [$productId]);
    }

    protected function sale(int $id): array
    {
        return self::$db->one('SELECT * FROM vue_ventes WHERE id = ?', [$id]);
    }

    /** Invariants verifies par l'outil livre, sur toute la base. */
    protected function assertConsistent(): void
    {
        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(BASE_PATH . '/bin/check-integrity.php') . ' 2>&1', $output, $code);
        self::assertSame(0, $code, implode("\n", $output));
    }
}
