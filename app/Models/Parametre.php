<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

final class Parametre
{
    public const DEFAULTS = [
        'pharmacie_nom' => 'Gestion Pharmacie',
        'pharmacie_adresse' => '',
        'pharmacie_telephone' => '',
        'pharmacie_email' => '',
        'facture_mention' => '',
        'jours_alerte_peremption' => '30',
        'client_defaut_id' => '',
    ];

    /** @var array<string,string>|null */
    private ?array $values = null;

    public function __construct(private readonly Db $db)
    {
    }

    /** @return array<string,string> */
    public function all(): array
    {
        return $this->values ??= array_merge(
            self::DEFAULTS,
            array_intersect_key(array_column($this->db->all('SELECT cle, valeur FROM parametres'), 'valeur', 'cle'), self::DEFAULTS)
        );
    }

    public function alertDays(): int
    {
        return (int) $this->all()['jours_alerte_peremption'];
    }

    /** @param array<string,string> $values */
    public function save(array $values): void
    {
        foreach (array_intersect_key($values, self::DEFAULTS) as $key => $value) {
            $updated = $this->db->run('UPDATE parametres WITH (UPDLOCK, SERIALIZABLE) SET valeur = ? WHERE cle = ?', [$value, $key]);
            if ($updated->rowCount() === 0) {
                $this->db->run('INSERT INTO parametres (cle, valeur) VALUES (?, ?)', [$key, $value]);
            }
        }
        $this->values = null;
    }
}
