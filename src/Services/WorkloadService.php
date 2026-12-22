<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\MasterDataRepository;
use App\Repositories\ScheduleRepository;
use PDO;

final class WorkloadService
{
    private ScheduleRepository $scheduleRepo;
    private MasterDataRepository $masterRepo;

    public function __construct(?PDO $pdo = null)
    {
        $conn = $pdo ?? Database::connection();
        $this->scheduleRepo = new ScheduleRepository($conn);
        $this->masterRepo = new MasterDataRepository($conn);
    }

    /**
     * @return array<string, mixed>
     */
    public function getFacultySummary(int $facultyId, int $periodId, bool $publishedOnly = false): array
    {
        $filters = [
            'faculty_id' => $facultyId,
            'academic_period_id' => $periodId,
        ];
        if ($publishedOnly) {
            $filters['status'] = 'published';
        }
        $schedules = $this->scheduleRepo->getSchedules($filters);
        $otherAssignments = $this->masterRepo->getFacultyOtherAssignments($periodId, $facultyId);
        $loadRecord = $this->masterRepo->getFacultyLoadForPeriod($facultyId, $periodId);

        $teachingHours = 0.0;
        $uniqueOfferings = [];

        foreach ($schedules as $s) {
            $teachingHours += DurationService::hoursBetween($s['start_time'], $s['end_time']);
            $uniqueOfferings[(int) $s['course_offering_id']] = (float) $s['units'];
        }

        $totalUnits = array_sum($uniqueOfferings);
        $otherHours = 0.0;
        foreach ($otherAssignments as $oa) {
            $otherHours += (float) ($oa['units_or_hours'] ?? 0);
        }

        return [
            'schedules' => $schedules,
            'other_assignments' => $otherAssignments,
            'load_record' => $loadRecord,
            'teaching_hours' => round($teachingHours, 2),
            'total_units' => round($totalUnits, 2),
            'other_hours' => round($otherHours, 2),
            'total_workload_hours' => round($teachingHours + $otherHours, 2),
        ];
    }
}
