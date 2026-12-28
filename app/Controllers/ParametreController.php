<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Client;
use App\Models\Parametre;
use App\Services\Audit;

final class ParametreController extends Controller
{
    public function __construct(
        private readonly Parametre $settings,
        private readonly Client $clients,
        private readonly Audit $audit,
        private readonly Db $db
    ) {
    }

    public function index(Request $request): void
    {
        $values = $this->settings->all();
        $clients = $this->clients->choices();
        $errors = [];
        if ($request->isPost()) {
            $before = $values;
            $values = $request->only(...array_keys(Parametre::DEFAULTS));
            $validator = (new Validator($values))
                ->text('pharmacie_nom', 'Nom de la pharmacie', 120)
                ->text('pharmacie_adresse', 'Adresse', 255, false)
                ->text('pharmacie_telephone', 'Téléphone', 60, false)
                ->email('pharmacie_email', 'E-mail')
                ->text('facture_mention', 'Mention en bas de facture', 500, false)
                ->integer('jours_alerte_peremption', 'Alerte de péremption', 1, 365)
                ->choice('client_defaut_id', 'Client par défaut', $clients, false);
            if ($validator->ok()) {
                $clean = array_map(strval(...), $validator->clean);
                $this->db->transaction(function () use ($clean, $before): void {
                    $this->settings->save($clean);
                    $this->audit->log('parametres.modification', 'parametres', null, Audit::diff($before, $clean));
                });
                $this->redirect(url('parametres'), 'Informations enregistrées.');
            }
            http_response_code(422);
            $errors = $validator->errors;
        }
        $this->render('parametres', 'Ma pharmacie', ['values' => $values, 'errors' => $errors, 'clients' => $clients]);
    }
}
