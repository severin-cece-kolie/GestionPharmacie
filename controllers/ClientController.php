<?php

class ClientController
{
    private $client;

    public function __construct(PDO $pdo)
    {
        $this->client = new Client($pdo);
    }

    public function handle($action, $id = null)
    {
        if ($action === 'create') {
            $this->create();
            return;
        }

        if ($action === 'edit' && $id) {
            $this->edit($id);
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
        $keyword = trim($_GET['q'] ?? '');
        $clients = $keyword !== '' ? $this->client->search($keyword) : $this->client->getAll();

        $pageTitle = 'Clients';
        $currentPage = 'clients';
        require __DIR__ . '/../views/header.php';
        require __DIR__ . '/../views/clients/index.php';
        require __DIR__ . '/../views/footer.php';
    }

    public function create()
    {
        $errors = [];
        $old = ['nom' => '', 'telephone' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->readForm();
            $errors = $this->validate($old);

            if (empty($errors)) {
                try {
                    $this->client->create($old['nom'], $old['telephone']);
                    $this->redirect('clients', 'Client ajoute avec succes.', 'success');
                } catch (Throwable $exception) {
                    $errors[] = 'Une erreur est survenue. Veuillez reessayer.';
                }
            }
        }

        $pageTitle = 'Ajouter un client';
        $currentPage = 'clients';
        require __DIR__ . '/../views/header.php';
        require __DIR__ . '/../views/clients/create.php';
        require __DIR__ . '/../views/footer.php';
    }

    public function edit($id)
    {
        $client = $this->client->getById($id);

        if (!$client) {
            $this->redirect('clients', 'Client introuvable.', 'danger');
        }

        $errors = [];
        $old = ['nom' => $client['nom'], 'telephone' => $client['telephone']];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->readForm();
            $errors = $this->validate($old);

            if (empty($errors)) {
                try {
                    $this->client->update($id, $old['nom'], $old['telephone']);
                    $this->redirect('clients', 'Client modifie avec succes.', 'success');
                } catch (Throwable $exception) {
                    $errors[] = 'Une erreur est survenue. Veuillez reessayer.';
                }
            }
        }

        $pageTitle = 'Modifier un client';
        $currentPage = 'clients';
        require __DIR__ . '/../views/header.php';
        require __DIR__ . '/../views/clients/edit.php';
        require __DIR__ . '/../views/footer.php';
    }

    public function delete($id)
    {
        if ($this->client->hasVentes($id)) {
            $this->redirect(
                'clients',
                'Impossible de supprimer ce client car il est lie a des ventes.',
                'danger'
            );
        }

        try {
            $this->client->delete($id);
            $this->redirect('clients', 'Client supprime avec succes.', 'success');
        } catch (Throwable $exception) {
            $this->redirect('clients', 'Suppression impossible.', 'danger');
        }
    }

    private function readForm()
    {
        return [
            'nom' => trim($_POST['nom'] ?? ''),
            'telephone' => trim($_POST['telephone'] ?? ''),
        ];
    }

    private function validate(array $data)
    {
        $errors = [];

        if ($data['nom'] === '' || $data['telephone'] === '') {
            $errors[] = 'Veuillez remplir tous les champs obligatoires.';
        }

        return $errors;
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
