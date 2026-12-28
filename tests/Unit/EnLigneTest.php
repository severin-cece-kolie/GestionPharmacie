<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\BusinessException;
use App\Services\EnLigne;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EnLigneTest extends TestCase
{
    private const PASSWORD = 'baobab du marche 2027';

    public function testSummaryIsUnreadableWithoutThePassword(): void
    {
        $config = EnLigne::configure('https://exemple.netlify.app/', self::PASSWORD);
        self::assertSame('https://exemple.netlify.app', $config['url']);
        self::assertStringNotContainsString(self::PASSWORD, json_encode($config));

        $package = EnLigne::encrypt(['pharmacie' => 'Pharmacie témoin'], $config);
        self::assertStringNotContainsString($config['cle'], json_encode($package));
        self::assertStringNotContainsString($config['lecture'], json_encode($package));

        // Meme calcul que la page : seul le mot de passe permet de relire.
        $key = substr(hash_pbkdf2('sha256', self::PASSWORD, hex2bin($package['sel']), $package['tours'], 64, true), 0, 32);
        $data = base64_decode($package['donnees']);
        $plain = openssl_decrypt(substr($data, 0, -16), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, base64_decode($package['iv']), substr($data, -16));
        self::assertSame(['pharmacie' => 'Pharmacie témoin'], json_decode(gzdecode($plain), true));
        self::assertNotSame($package['iv'], EnLigne::encrypt([], $config)['iv']);
    }

    #[DataProvider('refused')]
    public function testUnsafeSettingsAreRefused(string $url, string $password): void
    {
        $this->expectException(BusinessException::class);
        EnLigne::configure($url, $password);
    }

    public static function refused(): array
    {
        return [
            'sans chiffrement' => ['http://exemple.netlify.app', self::PASSWORD],
            'avec un chemin' => ['https://exemple.netlify.app/page', self::PASSWORD],
            'trop court' => ['https://exemple.netlify.app', 'court'],
            'accent' => ['https://exemple.netlify.app', 'baobab du marché 2027'],
        ];
    }

    public function testNothingIsSentWithoutNews(): void
    {
        self::assertTrue(EnLigne::mustSend('a', [], 1000));
        self::assertFalse(EnLigne::mustSend('a', ['empreinte' => 'a', 'envoye' => 1000], 1600));
        self::assertTrue(EnLigne::mustSend('b', ['empreinte' => 'a', 'envoye' => 1000], 1600));
        self::assertTrue(EnLigne::mustSend('a', ['empreinte' => 'a', 'envoye' => 1000], 1000 + 6 * 3600));
    }
}
