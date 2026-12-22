<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$controller = new App\Controllers\MasterDataController();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_GET['action'] ?? $_POST['action'] ?? 'save');
    match ($action) {
        'delete' => $controller->deleteCourseOffering(),
        default => $controller->saveCourseOffering(),
    };
} else {
    $controller->courseOfferings();
}
