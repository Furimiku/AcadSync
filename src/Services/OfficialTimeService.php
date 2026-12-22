<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Env;
use App\Repositories\ScheduleRepository;
use PDO;

final class OfficialTimeService
{
    private const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    private PDO $pdo;
    private ScheduleRepository $scheduleRepo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->scheduleRepo = new ScheduleRepository($this->pdo);
    }

    /**
     * Compute daily AM/PM IN/OUT and totals from teaching schedules.
     *
     * @return array{days: array<string, array<string, mixed>>, weekly_hours: float, record: ?array<string, mixed>}
     */
    public function computeForFaculty(int $facultyId, int $periodId, bool $publishedOnly = true): array
    {
        $filters = [
            'faculty_id' => $facultyId,
            'academic_period_id' => $periodId,
        ];
        if ($publishedOnly) {
            $filters['status'] = 'published';
        }
        $schedules = $this->scheduleRepo->getSchedules($filters);

        $includeGaps = strtolower((string) (Env::get('OFFICIAL_TIME_INCLUDE_GAPS', 'false') ?? 'false')) === 'true';

        $byDay = [];
        foreach (self::DAYS as $day) {
            $byDay[$day] = [];
        }
        foreach ($schedules as $s) {
            $byDay[$s['day_of_week']][] = $s;
        }

        $daysResult = [];
        $weeklyHours = 0.0;

        foreach (self::DAYS as $day) {
            $daySchedules = $byDay[$day];
            $amStarts = [];
            $amEnds = [];
            $pmStarts = [];
            $pmEnds = [];
            $teachingMinutes = 0;

            foreach ($daySchedules as $s) {
                $st = substr($s['start_time'], 0, 8);
                $et = substr($s['end_time'], 0, 8);
                $teachingMinutes += DurationService::minutesBetween($st, $et);

                if ($st < '12:00:00') {
                    $amStarts[] = $st;
                    $amEnds[] = $et <= '12:00:00' ? $et : '12:00:00';
                }
                if ($et > '12:00:00') {
                    $pmStarts[] = $st >= '12:00:00' ? $st : '12:00:00';
                    $pmEnds[] = $et;
                }
            }

            $amIn = !empty($amStarts) ? min($amStarts) : null;
            $amOut = !empty($amEnds) ? max($amEnds) : null;
            $pmIn = !empty($pmStarts) ? min($pmStarts) : null;
            $pmOut = !empty($pmEnds) ? max($pmEnds) : null;

            if ($includeGaps && !empty($daySchedules)) {
                $spanMinutes = 0;
                if ($amIn !== null && $amOut !== null) {
                    $spanMinutes += DurationService::minutesBetween($amIn, $amOut);
                }
                if ($pmIn !== null && $pmOut !== null) {
                    $spanMinutes += DurationService::minutesBetween($pmIn, $pmOut);
                }
                $dayHours = round($spanMinutes / 60, 2);
            } else {
                $dayHours = round($teachingMinutes / 60, 2);
            }

            $weeklyHours += $dayHours;

            $daysResult[$day] = [
                'day_of_week' => $day,
                'am_in' => $amIn,
                'am_out' => $amOut,
                'pm_in' => $pmIn,
                'pm_out' => $pmOut,
                'total_hours' => $dayHours,
                'sessions_count' => count($daySchedules),
            ];
        }

        $record = $this->findRecord($facultyId, $periodId);

        return [
            'days' => $daysResult,
            'weekly_hours' => round($weeklyHours, 2),
            'record' => $record,
        ];
    }

    public function generateAndSave(int $facultyId, int $periodId, ?int $userId, string $status = 'draft'): int
    {
        $computed = $this->computeForFaculty($facultyId, $periodId, true);

        $this->pdo->beginTransaction();
        try {
            $existing = $this->findRecord($facultyId, $periodId);
            if ($existing) {
                $recordId = (int) $existing['id'];
                $stmt = $this->pdo->prepare(
                    'UPDATE official_time_records SET status = ?, generated_at = NOW(), generated_by = ? WHERE id = ?'
                );
                $stmt->execute([$status, $userId, $recordId]);
                $this->pdo->prepare('DELETE FROM official_time_entries WHERE official_time_record_id = ?')->execute([$recordId]);
            } else {
                $stmt = $this->pdo->prepare(
                    'INSERT INTO official_time_records (faculty_id, academic_period_id, status, generated_at, generated_by)
                     VALUES (?, ?, ?, NOW(), ?)'
                );
                $stmt->execute([$facultyId, $periodId, $status, $userId]);
                $recordId = (int) $this->pdo->lastInsertId();
            }

            $entryStmt = $this->pdo->prepare(
                'INSERT INTO official_time_entries (official_time_record_id, day_of_week, am_in, am_out, pm_in, pm_out, total_hours)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($computed['days'] as $day => $row) {
                $entryStmt->execute([
                    $recordId,
                    $day,
                    $row['am_in'],
                    $row['am_out'],
                    $row['pm_in'],
                    $row['pm_out'],
                    $row['total_hours'],
                ]);
            }

            $this->pdo->commit();
            return $recordId;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function findRecord(int $facultyId, int $periodId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM official_time_records WHERE faculty_id = ? AND academic_period_id = ?');
        $stmt->execute([$facultyId, $periodId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
