<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$controller = new App\Controllers\MasterDataController();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_GET['action'] ?? $_POST['action'] ?? 'save');
    match ($action) {
        'delete' => $controller->deleteFaculty(),
        'load_save' => $controller->saveFacultyLoad(),
        'other_save' => $controller->saveOtherAssignment(),
        'other_delete' => $controller->deleteOtherAssignment(),
        'import' => $controller->importLoads(),
        default => $controller->saveFaculty(),
    };
} else {
    $controller->faculty();
}
