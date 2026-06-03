<?php

class VenteController
{
    private $vente;
    private $client;
    private $medicament;

    public function __construct(PDO $pdo)
    {
        $this->vente = new Vente($pdo);
        $this->client = new Client($pdo);
        $this->medicament = new Medicament($pdo);
    }

    public function handle($action, $id = null)
    {
        if ($action === 'create') {
            $this->create();
            return;
        }

        if ($action === 'show' && $id) {
            $this->show($id);
            return;
        }

        if ($action === 'regler' && $id) {
            $this->regler($id);
            return;
        }

        if ($action === 'delete' && $id) {
            $this->delete($id);
            return;
        }

        $this->index();
    }

    public function index()
    {
        $ventes = $this->vente->getAll();

        $pageTitle = 'Ventes';
        $currentPage = 'ventes';
        require __DIR__ . '/../views/header.php';
        require __DIR__ . '/../views/ventes/index.php';
        require __DIR__ . '/../views/footer.php';
    }

    public function create()
    {
        $errors = [];
        $old = [
            'client_id' => '',
            'date_vente' => date('Y-m-d H:i:s'),
            'montant_paye' => '',
            'medicaments' => [],
            'quantites' => [],
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->readForm();
            $errors = $this->validate($old);

            if (empty($errors)) {
                try {
                    $items = $this->buildItems($old);
                    $dateVente = date('Y-m-d H:i:s');
                    $this->vente->create($old['client_id'], $dateVente, $old['montant_paye'], $items);
                    $this->redirect('ventes', 'Vente enregistree avec succes.', 'success');
                } catch (RuntimeException $exception) {
                    $errors[] = $exception->getMessage();
                } catch (Throwable $exception) {
                    $errors[] = 'Une erreur est survenue. Veuillez reessayer.';
                }
            }
        }

        $clients = $this->client->getAll();
        $medicaments = $this->medicament->getAll();

        $pageTitle = 'Enregistrer une vente';
        $currentPage = 'ventes';
        require __DIR__ . '/../views/header.php';
        require __DIR__ . '/../views/ventes/create.php';
        require __DIR__ . '/../views/footer.php';
    }

    public function show($id)
    {
        $vente = $this->vente->getById($id);

        if (!$vente) {
            $this->redirect('ventes', 'Vente introuvable.', 'danger');
        }

        $details = $this->vente->getDetails($id);
        $total = $this->vente->getTotal($id);
        $reste = max(0, (float) $total - (float) $vente['montant_paye']);
        $statutPaiement = $this->getStatutPaiement($total, $vente['montant_paye']);

        $pageTitle = 'Detail de la vente';
        $currentPage = 'ventes';
        require __DIR__ . '/../views/header.php';
        require __DIR__ . '/../views/ventes/show.php';
        require __DIR__ . '/../views/footer.php';
    }

    public function delete($id)
    {
        if ($this->vente->delete($id)) {
            $this->redirect('ventes', 'Vente supprimee avec succes.', 'success');
        }

        $this->redirect('ventes', 'Suppression impossible.', 'danger');
    }

    public function regler($id)
    {
        $vente = $this->vente->getById($id);

        if (!$vente) {
            $this->redirect('ventes', 'Vente introuvable.', 'danger');
        }

        $total = (float) $this->vente->getTotal($id);
        $montantPaye = (float) $vente['montant_paye'];
        $reste = max(0, $total - $montantPaye);
        $errors = [];
        $old = ['montant_complementaire' => $reste];

        if ($reste <= 0) {
            $this->redirect('ventes', 'Cette vente est deja totalement payee.', 'warning');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old['montant_complementaire'] = $_POST['montant_complementaire'] ?? '';
            $montantComplementaire = $this->cleanAmount($old['montant_complementaire']);

            if ($montantComplementaire === null || $montantComplementaire <= 0) {
                $errors[] = 'Le montant complementaire doit etre superieur a 0.';
            } elseif ($montantComplementaire > $reste) {
                $errors[] = 'Le montant depasse le reste a payer.';
            } else {
                try {
                    $this->vente->reglerReste($id, $montantComplementaire);
                    $this->redirect('ventes', 'Paiement complementaire enregistre avec succes.', 'success');
                } catch (Throwable $exception) {
                    $errors[] = 'Une erreur est survenue. Veuillez reessayer.';
                }
            }
        }

        $pageTitle = 'Regler le reste';
        $currentPage = 'ventes';
        require __DIR__ . '/../views/header.php';
        require __DIR__ . '/../views/ventes/regler.php';
        require __DIR__ . '/../views/footer.php';
    }

    private function readForm()
    {
        return [
            'client_id' => $_POST['client_id'] ?? '',
            'date_vente' => date('Y-m-d H:i:s'),
            'montant_paye' => $this->cleanAmount($_POST['montant_paye'] ?? ''),
            'medicaments' => $_POST['medicaments'] ?? [],
            'quantites' => $_POST['quantites'] ?? [],
        ];
    }

    private function validate(array $data)
    {
        $errors = [];

        if ($data['client_id'] === '' || $data['montant_paye'] === null) {
            $errors[] = 'Veuillez remplir tous les champs obligatoires.';
        }

        if ($data['montant_paye'] !== null && (float) $data['montant_paye'] < 0) {
            $errors[] = 'Le montant paye doit etre superieur ou egal a 0.';
        }

        if (empty($data['medicaments'])) {
            $errors[] = 'Veuillez selectionner au moins un medicament.';
        }

        foreach ($data['medicaments'] as $medicamentId) {
            $quantite = (int) ($data['quantites'][$medicamentId] ?? 0);
            if ($quantite <= 0) {
                $errors[] = 'La quantite doit etre superieure a 0.';
                break;
            }
        }

        return $errors;
    }

    private function buildItems(array $data)
    {
        $items = [];

        foreach ($data['medicaments'] as $medicamentId) {
            $items[] = [
                'medicament_id' => (int) $medicamentId,
                'quantite' => (int) ($data['quantites'][$medicamentId] ?? 0),
            ];
        }

        return $items;
    }

    private function cleanAmount($value)
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $value = str_replace(["\xc2\xa0", ' ', 'GNF', 'gnf'], '', $value);
        $value = str_replace(',', '.', $value);
        $value = preg_replace('/[^0-9.\-]/', '', $value);

        if ($value === '' || !is_numeric($value)) {
            return null;
        }

        return (float) $value;
    }

    private function getStatutPaiement($total, $montantPaye)
    {
        $total = (float) $total;
        $montantPaye = (float) $montantPaye;

        if ($montantPaye >= $total) {
            return ['label' => 'Payee', 'class' => 'success'];
        }

        if ($montantPaye > 0) {
            return ['label' => 'Partielle', 'class' => 'warning'];
        }

        return ['label' => 'Non payee', 'class' => 'danger'];
    }

    private function redirect($page, $message, $type)
    {
        header('Location: index.php?' . http_build_query([
            'page' => $page,
            'message' => $message,
            'type' => $type,
        ]));
        exit;
    }
}
