<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\BusinessException;
use App\Core\Csv;
use App\Core\Db;
use App\Core\HttpException;
use App\Core\Logger;
use App\Core\Money;
use App\Core\Request;
use App\Core\Route;
use App\Core\User;
use App\Core\Validator;
use App\Services\AuthService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CoreTest extends TestCase
{
    #[DataProvider('amounts')]
    public function testMoneyParsing(string $input, ?int $expected): void
    {
        self::assertSame($expected, Money::parse($input));
    }

    public static function amounts(): array
    {
        return [
            ['5000', 500000], ['5 000,50 GNF', 500050], ["5\u{202F}000", 500000], ['0', 0], ['0.1', 10],
            ['-5', null], ['abc', null], ['1e3', null], ['1.234', null], ['', null], ['1.2.3', null], ['0x10', null],
        ];
    }

    public function testMoneyIsExact(): void
    {
        self::assertSame(30, Money::cents('0.10') + Money::cents('.20'));
        self::assertSame(-1250, Money::cents('-12.50'));
        self::assertSame('-0.05', Money::decimal(-5));
        self::assertSame("5\u{00A0}000\u{00A0}GNF", formatMoney('5000.00'));
        self::assertSame("0,50\u{00A0}GNF", formatMoney('.50'));
    }

    public function testValidatorRejectsWhatOldCastsAccepted(): void
    {
        $v = (new Validator(['prix' => 'abc', 'quantite' => '1.5', 'date' => '2026-02-30', 'nom' => '', 'liste' => 'z', 'mail' => 'a@']))
            ->money('prix', 'Prix')->integer('quantite', 'Quantité')->date('date', 'Date')->text('nom', 'Nom', 10)
            ->choice('liste', 'Liste', ['a' => 1])->email('mail', 'E-mail');
        self::assertSame(['prix', 'quantite', 'date', 'nom', 'liste', 'mail'], array_keys($v->errors));
    }

    public function testRequestIgnoresUnexpectedArraysAndControlCharacters(): void
    {
        $r = new Request('POST', ['q' => ['x'], 'id' => '5 OR 1=1'], ['nom' => " a\x00b ", 'l' => 'scalaire'], '');
        self::assertSame('', $r->query('q'));
        self::assertSame('ab', $r->input('nom'));
        self::assertSame([], $r->list('l'));
        $this->expectException(HttpException::class);
        $r->id();
    }

    public function testCsvNeutralisesFormulas(): void
    {
        self::assertSame("'=1+1", Csv::cell('=1+1'));
        self::assertSame("'@SUM(A1)", Csv::cell('@SUM(A1)'));
        self::assertSame('-12.5', Csv::cell('-12.5'));
    }

    public function testLikeEscapesWildcards(): void
    {
        self::assertSame('%50\%\_\[a%', Db::like('50%_[a'));
    }

    public function testLoggerMasksSecrets(): void
    {
        $clean = Logger::clean(['mot_de_passe' => 'x', 'a' => ['csrf_token' => 'y', 'ok' => 1]]);
        self::assertStringNotContainsString('"x"', json_encode($clean));
        self::assertSame(1, $clean['a']['ok']);
        self::assertSame('[masqué]', $clean['a']['csrf_token']);
    }

    public function testEveryRouteIsProtectedAndPointsToRealCode(): void
    {
        $known = array_merge(...array_values(require BASE_PATH . '/config/permissions.php'));
        $open = [];
        foreach (require BASE_PATH . '/config/routes.php' as $page => $actions) {
            foreach ($actions as $action => [$methods, $class, $method, $permission]) {
                self::assertTrue(method_exists($class, $method), "{$page}/{$action}");
                if ($permission === null || $permission === 'public') {
                    $open[] = $page;
                } else {
                    self::assertArrayHasKey($permission, $known, "{$page}/{$action}");
                }
                if (in_array($action, ['delete', 'annuler'], true)) {
                    self::assertSame('POST', $methods, "{$page}/{$action}");
                }
            }
        }
        self::assertSame(['connexion', 'deconnexion', 'compte', 'dashboard'], $open);
        $this->expectException(HttpException::class);
        Route::match(require BASE_PATH . '/config/routes.php', 'ventes', 'inconnue');
    }

    public function testPermissions(): void
    {
        self::assertTrue((new User(1, 'a', 'a', 'administrateur', '', false, []))->can('audit.voir'));
        $cashier = new User(1, 'a', 'a', 'caissier', '', false, ['ventes.voir']);
        self::assertTrue($cashier->can('ventes.voir'));
        self::assertFalse($cashier->can('ventes.annuler'));
    }

    #[DataProvider('weakPasswords')]
    public function testWeakPasswords(string $password): void
    {
        $this->expectException(BusinessException::class);
        AuthService::checkStrength($password, 'mariama');
    }

    public static function weakPasswords(): array
    {
        return [['court'], ['aaaaaaaaaaaa'], ['Mariama-2026'], ['pharmacie2026'], ['1234567890'], [str_repeat('é', 40)]];
    }

    public function testNoDatabaseCredentialsInCode(): void
    {
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(BASE_PATH . '/app', \FilesystemIterator::SKIP_DOTS)) as $file) {
            self::assertDoesNotMatchRegularExpression('/Diddy/', file_get_contents((string) $file), (string) $file);
        }
        self::assertStringNotContainsString('Diddy', file_get_contents(BASE_PATH . '/database.sql'));
    }
}
