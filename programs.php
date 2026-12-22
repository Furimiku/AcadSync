<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$controller = new App\Controllers\MasterDataController();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_GET['action'] ?? $_POST['action'] ?? '');
    match ($action) {
        'save_program' => $controller->saveProgram(),
        'save_section' => $controller->saveSection(),
        'delete_section' => $controller->deleteSection(),
        default => $controller->programs(),
    };
} else {
    $controller->programs();
}
