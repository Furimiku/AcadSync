<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$controller = new App\Controllers\ReportController();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $controller->generateOfficialTime();
} else {
    $controller->officialTime();
}
