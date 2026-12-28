<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\BusinessException;
use App\Core\HttpException;
use App\Core\User;
use App\Models\Utilisateur;
use App\Services\AuthService;
use App\Services\UtilisateurService;
use Tests\DbTestCase;

final class CompteTest extends DbTestCase
{
    private function role(string $code): int
    {
        return (int) self::$db->value('SELECT id FROM roles WHERE code = ?', [$code]);
    }

    private function actor(int $id): User
    {
        return $this->c->get(Utilisateur::class)->forSession($id, 1);
    }

    public function testLoginThenThrottling(): void
    {
        $auth = $this->c->get(AuthService::class);
        $id = $this->user('caisse.a', 'caissier');
        self::assertSame($id, $auth->attempt('Caisse.A', self::PASSWORD)['id']);
        self::assertStringStartsWith('$argon2id$', self::$db->value('SELECT mot_de_passe FROM utilisateurs WHERE id = ?', [$id]));
        $messages = [];
        for ($i = 0; $i < 6; $i++) {
            try {
                $auth->attempt('caisse.a', $i < 5 ? 'mauvais-mot' : self::PASSWORD);
            } catch (BusinessException $e) {
                $messages[] = $e->getMessage();
            }
        }
        self::assertCount(6, $messages);
        self::assertStringContainsString('Trop de tentatives', $messages[5], 'Bloqué même avec le bon mot de passe');
        self::assertStringNotContainsString('mauvais-mot', json_encode(self::$db->all('SELECT * FROM audit_log'), JSON_THROW_ON_ERROR));
    }

    public function testDisabledAccountAndUnknownAccountGiveTheSameMessage(): void
    {
        $auth = $this->c->get(AuthService::class);
        self::$db->update('utilisateurs', $this->user('parti', 'caissier'), ['actif' => 0]);
        $messages = [];
        foreach (['parti', 'inconnu'] as $login) {
            try {
                $auth->attempt($login, self::PASSWORD);
            } catch (BusinessException $e) {
                $messages[] = $e->getMessage();
            }
        }
        self::assertSame(['Identifiant ou mot de passe incorrect.', 'Identifiant ou mot de passe incorrect.'], $messages);
    }

    public function testNobodyGrantsMoreThanTheyHave(): void
    {
        $service = $this->c->get(UtilisateurService::class);
        $role = $this->role('caissier');
        self::$db->run("INSERT INTO role_permissions (role_id, permission) VALUES (?, 'utilisateurs.gerer')", [$role]);
        $actor = $this->actor($this->user('chef', 'caissier'));
        self::assertSame([$role], array_keys($service->assignableRoles($actor)));
        $data = ['nom' => 'X', 'identifiant' => 'x.y.z', 'role_id' => $this->role('administrateur'), 'employe_id' => null, 'actif' => 1];
        try {
            $service->create($actor, $data, self::PASSWORD);
            self::fail('Escalade verticale.');
        } catch (BusinessException) {
        }
        foreach ([
            fn () => $service->editable($actor, (int) self::$db->value("SELECT id FROM utilisateurs WHERE identifiant = 'admin.test'")),
            fn () => $service->savePermissions($actor, [$role => ['audit.voir']]),
        ] as $attack) {
            try {
                $attack();
                self::fail('Escalade verticale.');
            } catch (HttpException $e) {
                self::assertSame(403, $e->status);
            }
        }
        self::$db->run("DELETE FROM role_permissions WHERE role_id = ? AND permission = 'utilisateurs.gerer'", [$role]);
    }

    public function testRoleChangeClosesSessionsAndOwnRoleIsLocked(): void
    {
        $service = $this->c->get(UtilisateurService::class);
        $users = $this->c->get(Utilisateur::class);
        $admin = $this->actor((int) self::$db->value("SELECT id FROM utilisateurs WHERE identifiant = 'admin.test'"));
        $id = $this->user('mobile', 'pharmacien');
        $service->update($admin, $id, ['nom' => 'M', 'identifiant' => 'mobile', 'role_id' => $this->role('caissier'), 'employe_id' => null, 'actif' => 1]);
        self::assertNull($users->forSession($id, 1));
        $this->expectException(BusinessException::class);
        $service->update($admin, $admin->id, ['nom' => 'A', 'identifiant' => 'admin.test', 'role_id' => $this->role('caissier'), 'employe_id' => null, 'actif' => 1]);
    }
}
