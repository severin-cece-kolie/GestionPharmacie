<?php

declare(strict_types=1);

namespace Tests\Http;

use Tests\DbTestCase;

/** L'application complete, a travers un vrai serveur HTTP. */
final class HttpTest extends DbTestCase
{
    private static string $base;
    /** @var resource */
    private static $server;
    private string $cookie = '';

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        self::$base = "http://{$address}/index.php";
        $null = ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w'];
        self::$server = proc_open([PHP_BINARY, '-S', $address, '-t', BASE_PATH . '/public'], [1 => $null, 2 => $null], $pipes);
        for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', (int) parse_url(self::$base, PHP_URL_PORT)); $i++) {
            usleep(50_000);
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (isset(self::$server)) {
            proc_terminate(self::$server);
        }
    }

    /** @return array{status:int,headers:string,body:string,location:?string} */
    private function request(string $query, ?array $post = null): array
    {
        $http = ['ignore_errors' => true, 'follow_location' => 0, 'method' => $post === null ? 'GET' : 'POST', 'header' => "Cookie: {$this->cookie}\r\n"];
        if ($post !== null) {
            $http['header'] .= "Content-Type: application/x-www-form-urlencoded\r\n";
            $http['content'] = http_build_query($post);
        }
        $body = file_get_contents(self::$base . '?' . $query, false, stream_context_create(['http' => $http]));
        $headers = implode("\n", $http_response_header);
        if (preg_match_all('/^Set-Cookie: (gp_session=[^;]+)/mi', $headers, $m)) {
            $this->cookie = end($m[1]);
        }
        preg_match('/^Location: (.+)$/mi', $headers, $l);
        return ['status' => (int) substr($http_response_header[0], 9, 3), 'headers' => $headers, 'body' => $body, 'location' => $l[1] ?? null];
    }

    private function post(string $query, array $data = [], string $tokenPage = 'page=compte'): array
    {
        preg_match('/name="_csrf" value="([a-f0-9]+)"/', $this->request($tokenPage)['body'], $m);
        return $this->request($query, ['_csrf' => $m[1]] + $data);
    }

    private function login(string $role): int
    {
        $login = $role . random_int(1000, 999999);
        $id = $this->user($login, $role);
        $this->cookie = '';
        $answer = $this->post('page=connexion', ['identifiant' => $login, 'mot_de_passe' => self::PASSWORD], 'page=connexion');
        self::assertSame('index.php?page=dashboard', $answer['location']);
        return $id;
    }

    public function testAnonymousVisitorsReachNothing(): void
    {
        foreach (require BASE_PATH . '/config/routes.php' as $page => $actions) {
            foreach ($actions as $action => $route) {
                if ($page !== 'connexion') {
                    $answer = $this->request("page={$page}&action={$action}&id=1", str_contains($route[0], 'GET') ? null : ['x' => 1]);
                    self::assertSame([303, 'index.php?page=connexion'], [$answer['status'], $answer['location']], "{$page}/{$action}");
                }
            }
        }
    }

    public function testEveryPageWorksForAdministrator(): void
    {
        $this->login('administrateur');
        $p = $this->product();
        $sale = $this->sales()->create($this->clientId, [$p => 1], 0, 'especes');
        $lot = self::$db->value('SELECT TOP 1 id FROM lots WHERE medicament_id = ?', [$p]);
        $supplier = self::$db->insert('fournisseurs', ['nom' => 'F']);
        $purchase = $this->purchases()->create(
            ['fournisseur_id' => $supplier, 'numero_facture' => null, 'date_achat' => '2026-01-01'],
            [['medicament_id' => $p, 'numero_lot' => 'Z', 'date_expiration' => '2090-01-01', 'quantite' => 1, 'prix_achat' => '1.00']]
        );
        $ids = [
            'ventes' => $sale, 'stocks' => $lot, 'achats' => $purchase, 'medicaments' => $p, 'fournisseurs' => $supplier, 'clients' => $this->clientId,
            'categories' => self::$db->insert('categories', ['nom' => 'C' . $p]), 'employes' => self::$db->insert('employes', ['nom' => 'E', 'fonction' => 'F']),
            'utilisateurs' => $this->user('quelqu.un', 'caissier'),
        ];
        foreach (require BASE_PATH . '/config/routes.php' as $page => $actions) {
            foreach ($actions as $action => $route) {
                if (str_contains($route[0], 'GET') && $page !== 'connexion') {
                    $answer = $this->request("page={$page}&action={$action}&id=" . ($ids[$page] ?? 1) . '&q=a');
                    self::assertSame(200, $answer['status'], "{$page}/{$action}");
                }
            }
        }
    }

    /** Matrice complete : chaque role, chaque adresse, d'apres les droits enregistres. */
    public function testEveryRoleIsLimitedToItsPermissions(): void
    {
        foreach (['pharmacien', 'caissier', 'magasinier'] as $role) {
            $id = $this->login($role);
            $granted = array_column(self::$db->all('SELECT permission FROM role_permissions p INNER JOIN utilisateurs u ON u.role_id = p.role_id WHERE u.id = ?', [$id]), 'permission');
            foreach (require BASE_PATH . '/config/routes.php' as $page => $actions) {
                foreach ($actions as $action => $route) {
                    if (in_array($route[3], [null, 'public'], true) || in_array($route[3], $granted, true)) {
                        continue;
                    }
                    $query = "page={$page}&action={$action}&id=1";
                    $answer = str_contains($route[0], 'GET') ? $this->request($query) : $this->post($query);
                    self::assertSame(403, $answer['status'], "{$role} : {$page}/{$action}");
                }
            }
        }
        $this->login('caissier');
        self::assertStringNotContainsString('Recettes totales', $this->request('page=dashboard')['body']);
    }

    public function testCsrfAndGetCannotChangeData(): void
    {
        $this->login('administrateur');
        $id = $this->sales()->create($this->clientId, [$this->product() => 1], 0, 'especes');
        self::assertSame(405, $this->request("page=ventes&action=delete&id={$id}")['status']);
        foreach ([[], ['_csrf' => str_repeat('a', 64)]] as $forged) {
            $answer = $this->request("page=ventes&action=delete&id={$id}", ['motif' => 'x', 'mode' => 'especes'] + $forged);
            self::assertSame(403, $answer['status']);
            self::assertStringContainsString('Formulaire expiré', $answer['body']);
        }
        self::assertSame('validee', $this->sale($id)['statut']);
        $this->post("page=ventes&action=delete&id={$id}", ['motif' => 'Vrai motif', 'mode' => 'especes']);
        self::assertSame('annulee', $this->sale($id)['statut']);
    }

    public function testClientCanBeAddedFromTheTill(): void
    {
        $this->login('caissier');
        $answer = $this->post('page=clients&action=rapide', ['nom' => 'Aïcha <b>', 'telephone' => '622000111']);
        $client = json_decode($answer['body'], true, 3, JSON_THROW_ON_ERROR);
        self::assertSame([200, 'Aïcha <b> (622000111)'], [$answer['status'], $client['nom']]);
        self::assertSame('Aïcha <b>', self::$db->value('SELECT nom FROM clients WHERE id = ?', [$client['id']]));
        $refused = $this->post('page=clients&action=rapide', ['nom' => '', 'telephone' => '1']);
        self::assertSame(422, $refused['status']);
        self::assertNotEmpty(json_decode($refused['body'], true)['erreur']);
        self::assertSame(403, $this->request('page=clients&action=rapide', ['nom' => 'X', 'telephone' => '1'])['status']);
    }

    public function testBrowserCannotImposePrice(): void
    {
        $this->login('caissier');
        $p = $this->product('1000.00', 10);
        $answer = $this->post('page=ventes&action=create', [
            'client_id' => $this->clientId, 'mode' => 'especes', 'montant_paye' => '1', 'medicaments' => [$p], 'quantites' => [$p => 2],
            'prix' => [$p => 1], 'prix_unitaire' => 1, 'total' => 2, 'total_affiche' => '',
        ]);
        preg_match('/id=(\d+)/', (string) $answer['location'], $m);
        self::assertEquals([2000, 1999], [$this->sale((int) $m[1])['total_net'], $this->sale((int) $m[1])['reste']]);
        foreach (['-2', '1.5', '0', 'abc', '99999999999'] as $quantity) {
            $refused = $this->post('page=ventes&action=create', ['client_id' => $this->clientId, 'mode' => 'especes', 'montant_paye' => '0', 'medicaments' => [$p], 'quantites' => [$p => $quantity]]);
            self::assertSame(422, $refused['status'], $quantity);
        }
        self::assertSame(422, $this->post('page=ventes&action=create', ['medicaments' => 'texte', 'quantites' => 'texte', 'client_id' => ['x']])['status']);
        self::assertSame(8, $this->quantity($p));
    }

    public function testInjectionAndScriptsAreHarmless(): void
    {
        $this->login('administrateur');
        $evil = "<script>alert(1)</script>' OR 1=1--";
        $this->post('page=clients&action=create', ['nom' => $evil, 'telephone' => '1']);
        $body = $this->request('page=clients&q=' . urlencode($evil))['body'];
        self::assertStringNotContainsString('<script>alert', $body);
        self::assertStringContainsString("1\u{00A0}résultat", str_replace('1 résultat', "1\u{00A0}résultat", $body));
        self::assertStringContainsString('Aucun résultat', $this->request('page=clients&q=' . urlencode("zzz' OR '1'='1"))['body']);
        self::assertSame(200, $this->request('page=clients&q[]=1&p[]=2&message=Faux')['status']);
        self::assertStringNotContainsString('Faux', $this->request('page=clients&message=Faux')['body']);
        self::assertSame(404, $this->request('page=clients&action=edit&id=1%20OR%201=1')['status']);
    }

    public function testHeadersCookieAndSessionRenewal(): void
    {
        $first = $this->request('page=connexion');
        $anonymous = $this->cookie;
        foreach (["Content-Security-Policy: default-src 'self'", 'X-Frame-Options: DENY', 'X-Content-Type-Options: nosniff', 'Cache-Control: no-store', 'HttpOnly', 'SameSite=Lax'] as $expected) {
            self::assertStringContainsString($expected, $first['headers']);
        }
        self::assertStringNotContainsString('X-Powered-By', $first['headers']);
        $this->login('caissier');
        self::assertNotSame($anonymous, $this->cookie);
        $connected = $this->cookie;
        $this->post('page=deconnexion');
        $this->cookie = $connected;
        self::assertSame('index.php?page=connexion', $this->request('page=dashboard')['location'], 'Ancien cookie inutilisable');
    }

    public function testDisabledAccountIsDisconnectedImmediately(): void
    {
        $id = $this->login('caissier');
        self::assertSame(200, $this->request('page=ventes')['status']);
        self::$db->update('utilisateurs', $id, ['actif' => 0]);
        self::assertSame(303, $this->request('page=ventes')['status']);
    }

    public function testTemporaryPasswordMustBeReplaced(): void
    {
        $id = $this->login('caissier');
        self::$db->update('utilisateurs', $id, ['doit_changer_mdp' => 1]);
        self::assertSame('index.php?page=compte', $this->request('page=ventes')['location']);
        $this->post('page=compte', ['actuel' => self::PASSWORD, 'nouveau' => 'Fromager-geant-9', 'confirmation' => 'Fromager-geant-9']);
        self::assertSame(200, $this->request('page=ventes')['status']);
    }

    public function testErrorPagesAreStyledWithAndWithoutLogin(): void
    {
        foreach (['', 'caissier'] as $role) {
            $role === '' || $this->login($role);
            foreach (['page=inconnue', 'page=ventes&action=inconnue'] as $query) {
                $answer = $this->request($query);
                self::assertSame(404, $answer['status']);
                self::assertStringContainsString('Page introuvable', $answer['body']);
                self::assertStringContainsString('assets/css/app.css', $answer['body']);
            }
            self::assertSame(405, $this->request('page=ventes&action=delete&id=1')['status']);
        }
    }

    public function testUnexpectedErrorRevealsNothing(): void
    {
        $this->login('administrateur');
        self::$db->pdo()->exec("EXEC sp_rename 'employes', 'employes_x'");
        try {
            $answer = $this->request('page=employes');
        } finally {
            self::$db->pdo()->exec("EXEC sp_rename 'employes_x', 'employes'");
        }
        self::assertSame(500, $answer['status']);
        self::assertStringContainsString('la référence', $answer['body']);
        self::assertDoesNotMatchRegularExpression('/SQLSTATE|employes_x|Db\.php/', $answer['body']);
    }
}
