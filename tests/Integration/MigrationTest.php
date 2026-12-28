<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Db;
use Tests\DbTestCase;

/** Mise a niveau d'une base de la version d'origine contenant des donnees. */
final class MigrationTest extends DbTestCase
{
    private const SNAPSHOT = [
        'SELECT id, nom, prix, quantite, date_expiration FROM medicaments ORDER BY id',
        'SELECT id, nom, telephone FROM clients ORDER BY id',
        'SELECT id, client_id, date_vente, montant_paye FROM ventes ORDER BY id',
        'SELECT id, vente_id, medicament_id, quantite, prix_unitaire FROM vente_medicaments ORDER BY id',
    ];

    public static function setUpBeforeClass(): void
    {
        if (getenv('DB_SERVER') === '') {
            self::markTestSkipped('SQL Server non configuré.');
        }
    }

    protected function setUp(): void
    {
        self::recreate();
        self::$db = Db::connect();
        foreach (preg_split('/^GO\s*$/m', file_get_contents(BASE_PATH . '/tests/fixtures/base_origine.sql')) as $batch) {
            trim($batch) === '' || self::$db->pdo()->exec($batch);
        }
        self::$db->pdo()->exec("INSERT INTO medicaments (nom, prix, quantite, date_expiration) VALUES (N'Paracétamol', 5000, 6, '2090-01-01'), (N'Périmé', 100.50, 3, '2020-01-01'), (N'Vide', 10, 0, '2090-01-01');
            INSERT INTO clients (nom, telephone) VALUES (N'Éric', '620');
            INSERT INTO ventes (client_id, date_vente, montant_paye) VALUES (1, '2024-05-06T10:00:00', 7000), (1, '2024-05-07T10:00:00', 0);
            INSERT INTO vente_medicaments (vente_id, medicament_id, quantite, prix_unitaire) VALUES (1, 1, 2, 4500), (2, 1, 1, 5000), (2, 3, 1, 10)");
    }

    public function testUpgradeKeepsDataAndLegacySalesStayUsable(): void
    {
        $before = array_map(self::$db->all(...), self::SNAPSHOT);
        self::assertStringContainsString('003_stock', self::migrate());
        self::assertSame($before, array_map(self::$db->all(...), self::SNAPSHOT));
        self::assertStringContainsString('déjà à jour', self::migrate());
        $this->assertConsistent();
        self::assertNull(self::$db->value('SELECT TOP 1 prix_achat FROM lots WHERE prix_achat IS NOT NULL'), 'Aucun coût inventé');

        parent::setUp();
        // Ancienne vente a 9000, payee 7000 : retour d'un article a 4500 => reste 4500, 2500 a rembourser.
        self::assertSame(250000, $this->sales()->returnItems(1, [1 => 1], true, 'Erreur', 'especes'));
        self::assertSame(7, $this->quantity(1));
        // Annulation d'une vente dont le medicament n'a plus aucun lot.
        $this->sales()->cancel(2, 'Erreur', 'especes');
        self::assertSame(1, $this->quantity(3));
        self::assertSame(8, $this->quantity(1));
        $this->assertConsistent();
    }

    /** Base ou des tables de meme nom ont ete ajoutees a la main ; 001 deja appliquee, comme apres un premier echec. */
    public function testUpgradeKeepsUnknownTablesUnderAnotherName(): void
    {
        self::$db->pdo()->exec(file_get_contents(BASE_PATH . '/tests/fixtures/tables_intermediaires.sql'));
        self::$db->pdo()->exec("CREATE TABLE migrations (nom VARCHAR(120) NOT NULL PRIMARY KEY, appliquee_le DATETIME2(0) NOT NULL); INSERT INTO migrations VALUES ('001_socle.sql', SYSDATETIME())");
        $before = array_map(self::$db->all(...), self::SNAPSHOT);
        $account = self::$db->all('SELECT * FROM utilisateurs');

        self::assertStringContainsString('3 migration(s)', self::migrate());
        self::assertSame($before, array_map(self::$db->all(...), self::SNAPSHOT));
        self::assertSame($account, self::$db->all('SELECT * FROM utilisateurs_ancien'));
        foreach (['fournisseurs_ancien', 'approvisionnements', 'factures', 'logs_activite'] as $table) {
            self::assertSame('0', (string) self::$db->value("SELECT COUNT(*) FROM {$table}"));
        }
        self::assertStringContainsString('déjà à jour', self::migrate());

        parent::setUp();
        $this->sales()->create($this->clientId, [1 => 1], 0, 'especes');
        $this->assertConsistent();
    }

    public function testExistingSuppliersStopTheUpgradeWithoutChangingAnything(): void
    {
        self::$db->pdo()->exec(file_get_contents(BASE_PATH . '/tests/fixtures/tables_intermediaires.sql'));
        self::$db->pdo()->exec("INSERT INTO fournisseurs (nom, telephone) VALUES (N'Laborex', '620')");
        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(BASE_PATH . '/bin/migrate.php') . ' 2>&1', $output, $code);
        self::assertSame(1, $code);
        self::assertStringContainsString('fournisseurs existante', implode("\n", $output));
        self::assertSame('Laborex', self::$db->value('SELECT nom FROM fournisseurs'));
        self::assertSame('ancien', self::$db->value('SELECT nom_utilisateur FROM utilisateurs'));
    }
}
