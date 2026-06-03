<?php

class MedicamentController
{
    private $medicament;

    public function __construct(PDO $pdo)
    {
        $this->medicament = new Medicament($pdo);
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
        $medicaments = $keyword !== '' ? $this->medicament->search($keyword) : $this->medicament->getAll();

        $pageTitle = 'Medicaments';
        $currentPage = 'medicaments';
        require __DIR__ . '/../views/header.php';
        require __DIR__ . '/../views/medicaments/index.php';
        require __DIR__ . '/../views/footer.php';
    }

    public function create()
    {
        $errors = [];
        $old = ['nom' => '', 'prix' => '', 'quantite' => '', 'date_expiration' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->readForm();
            $errors = $this->validate($old);

            if (empty($errors)) {
                try {
                    $this->medicament->create(
                        $old['nom'],
                        $old['prix'],
                        $old['quantite'],
                        $old['date_expiration']
                    );
                    $this->redirect('medicaments', 'Medicament ajoute avec succes.', 'success');
                } catch (Throwable $exception) {
                    $errors[] = 'Une erreur est survenue. Veuillez reessayer.';
                }
            }
        }

        $pageTitle = 'Ajouter un medicament';
        $currentPage = 'medicaments';
        require __DIR__ . '/../views/header.php';
        require __DIR__ . '/../views/medicaments/create.php';
        require __DIR__ . '/../views/footer.php';
    }

    public function edit($id)
    {
        $medicament = $this->medicament->getById($id);

        if (!$medicament) {
            $this->redirect('medicaments', 'Medicament introuvable.', 'danger');
        }

        $errors = [];
        $old = [
            'nom' => $medicament['nom'],
            'prix' => $medicament['prix'],
            'quantite' => $medicament['quantite'],
            'date_expiration' => $this->dateInputValue($medicament['date_expiration']),
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->readForm();
            $errors = $this->validate($old);

            if (empty($errors)) {
                try {
                    $this->medicament->update(
                        $id,
                        $old['nom'],
                        $old['prix'],
                        $old['quantite'],
                        $old['date_expiration']
                    );
                    $this->redirect('medicaments', 'Medicament modifie avec succes.', 'success');
                } catch (Throwable $exception) {
                    $errors[] = 'Une erreur est survenue. Veuillez reessayer.';
                }
            }
        }

        $pageTitle = 'Modifier un medicament';
        $currentPage = 'medicaments';
        require __DIR__ . '/../views/header.php';
        require __DIR__ . '/../views/medicaments/edit.php';
        require __DIR__ . '/../views/footer.php';
    }

    public function delete($id)
    {
        if ($this->medicament->hasVentes($id)) {
            $this->redirect(
                'medicaments',
                'Impossible de supprimer ce medicament car il est lie a des ventes.',
                'danger'
            );
        }

        try {
            $this->medicament->delete($id);
            $this->redirect('medicaments', 'Medicament supprime avec succes.', 'success');
        } catch (Throwable $exception) {
            $this->redirect('medicaments', 'Suppression impossible.', 'danger');
        }
    }

    private function readForm()
    {
        return [
            'nom' => trim($_POST['nom'] ?? ''),
            'prix' => $_POST['prix'] ?? '',
            'quantite' => $_POST['quantite'] ?? '',
            'date_expiration' => $_POST['date_expiration'] ?? '',
        ];
    }

    private function validate(array $data)
    {
        $errors = [];

        if ($data['nom'] === '' || $data['prix'] === '' || $data['quantite'] === '' || $data['date_expiration'] === '') {
            $errors[] = 'Veuillez remplir tous les champs obligatoires.';
        }

        if ($data['prix'] !== '' && (float) $data['prix'] < 0) {
            $errors[] = 'Le prix doit etre superieur ou egal a 0.';
        }

        if ($data['quantite'] !== '' && (int) $data['quantite'] < 0) {
            $errors[] = 'La quantite doit etre superieure ou egale a 0.';
        }

        return $errors;
    }

    private function dateInputValue($value)
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        $timestamp = strtotime((string) $value);
        return $timestamp ? date('Y-m-d', $timestamp) : (string) $value;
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
