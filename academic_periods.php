<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$controller = new App\Controllers\MasterDataController();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $controller->saveAcademicPeriod();
} else {
    $controller->academicPeriods();
}
