<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Medicament.php';
require_once __DIR__ . '/models/Client.php';
require_once __DIR__ . '/models/Vente.php';
require_once __DIR__ . '/models/Statistique.php';
require_once __DIR__ . '/controllers/DashboardController.php';
require_once __DIR__ . '/controllers/MedicamentController.php';
require_once __DIR__ . '/controllers/ClientController.php';
require_once __DIR__ . '/controllers/VenteController.php';
require_once __DIR__ . '/controllers/StatistiqueController.php';

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatMoney($value)
{
    return number_format((float) $value, 0, ',', ' ') . ' GNF';
}

function formatDateValue($value)
{
    if ($value instanceof DateTimeInterface) {
        return $value->format('d/m/Y');
    }

    $timestamp = strtotime((string) $value);
    return $timestamp ? date('d/m/Y', $timestamp) : (string) $value;
}

function formatDateTimeValue($value)
{
    if ($value instanceof DateTimeInterface) {
        return $value->format('d/m/Y H:i');
    }

    $timestamp = strtotime((string) $value);
    return $timestamp ? date('d/m/Y H:i', $timestamp) : (string) $value;
}

$page = $_GET['page'] ?? 'dashboard';
$action = $_GET['action'] ?? 'index';
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

try {
    $database = new Database();
    $pdo = $database->getConnection();

    switch ($page) {
        case 'medicaments':
            (new MedicamentController($pdo))->handle($action, $id);
            break;
        case 'clients':
            (new ClientController($pdo))->handle($action, $id);
            break;
        case 'ventes':
            (new VenteController($pdo))->handle($action, $id);
            break;
        case 'produits_expires':
            (new StatistiqueController($pdo))->produitsExpires();
            break;
        case 'statistiques':
            (new StatistiqueController($pdo))->index();
            break;
        case 'dashboard':
        default:
            (new DashboardController($pdo))->index();
            break;
    }
} catch (Throwable $exception) {
    $pageTitle = 'Erreur';
    $currentPage = 'dashboard';
    require __DIR__ . '/views/header.php';
    ?>
    <div class="content-card">
        <div class="card-head">
            <h5><i class="bi bi-exclamation-triangle me-2"></i>Application indisponible</h5>
        </div>
        <div class="card-body-custom">
            <div class="alert-custom alert-danger-custom">
                <i class="bi bi-x-circle-fill"></i>
                <?= h($exception->getMessage()) ?>
            </div>
        </div>
    </div>
    <?php
    require __DIR__ . '/views/footer.php';
}
