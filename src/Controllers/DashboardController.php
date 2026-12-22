<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Repositories\MasterDataRepository;
use App\Repositories\ScheduleRepository;

final class DashboardController
{
    public function index(): void
    {
        Auth::requireAdmin();
        $masterRepo = new MasterDataRepository();
        $schedRepo = new ScheduleRepository();

        $activePeriod = $masterRepo->getActiveAcademicPeriod();
        $periodId = $activePeriod ? (int) $activePeriod['id'] : null;

        View::render('dashboard/index', [
            'title' => 'Dashboard',
            'activePeriod' => $activePeriod,
            'stats' => $masterRepo->getDashboardStats($periodId),
            'recentLogs' => $schedRepo->getRecentChangeLogs(10),
        ]);
    }
}
