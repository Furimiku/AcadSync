<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$controller = new App\Controllers\MasterDataController();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['action'] ?? $_GET['action'] ?? 'save');
    match ($action) {
        'delete' => $controller->deleteSubject(),
        default => $controller->saveSubject(),
    };
} else {
    $controller->subjects();
}
