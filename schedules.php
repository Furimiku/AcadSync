<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$controller = new App\Controllers\ScheduleController();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_GET['action'] ?? $_POST['action'] ?? 'save');
    match ($action) {
        'move' => $controller->move(),
        'status' => $controller->status(),
        'delete' => $controller->delete(),
        default => $controller->save(),
    };
} else {
    $controller->index();
}
