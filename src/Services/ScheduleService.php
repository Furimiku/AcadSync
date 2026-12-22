<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\ScheduleRepository;
use PDO;

final class ScheduleService
{
    private PDO $pdo;
    private ConflictChecker $conflictChecker;
    private ScheduleRepository $repo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->conflictChecker = new ConflictChecker($this->pdo);
        $this->repo = new ScheduleRepository($this->pdo);
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, schedule_id?: int, errors?: array<int, string>, conflicts?: array<int, array<string, mixed>>}
     */
    public function saveSchedule(array $input, ?int $userId, ?int $scheduleId = null): array
    {
        $lockName = 'neust_sched_write_lock';
        $lockStmt = $this->pdo->prepare('SELECT GET_LOCK(?, 10)');
        $lockStmt->execute([$lockName]);
        $acquired = (int) $lockStmt->fetchColumn() === 1;

        if (!$acquired) {
            return [
                'ok' => false,
                'errors' => ['Could not acquire scheduling lock. Please retry.'],
                'conflicts' => [],
            ];
        }

        try {
            $this->pdo->beginTransaction();

            $check = $this->conflictChecker->validateAndCheck($input, $scheduleId);
            if (!$check['ok']) {
                $this->pdo->rollBack();
                return [
                    'ok' => false,
                    'errors' => $check['errors'],
                    'conflicts' => $check['conflicts'],
                ];
            }

            $roomId = isset($input['room_id']) && $input['room_id'] !== '' ? (int) $input['room_id'] : null;
            $startTime = strlen((string) $input['start_time']) === 5 ? $input['start_time'] . ':00' : $input['start_time'];
            $endTime = strlen((string) $input['end_time']) === 5 ? $input['end_time'] . ':00' : $input['end_time'];
            $facultyIds = array_values(array_unique(array_filter(array_map('intval', (array) ($input['faculty_ids'] ?? [])))));

            $beforeData = $scheduleId !== null ? $this->repo->findSchedule($scheduleId) : null;

            if ($scheduleId === null) {
                $stmt = $this->pdo->prepare(
                    'INSERT INTO schedules
                     (course_offering_id, room_id, day_of_week, start_time, end_time, start_date, end_date, session_type, delivery_mode, status, notes)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    (int) $input['course_offering_id'],
                    $roomId,
                    $input['day_of_week'],
                    $startTime,
                    $endTime,
                    $input['start_date'],
                    $input['end_date'],
                    $input['session_type'] ?? 'lecture',
                    $input['delivery_mode'] ?? 'onsite',
                    $input['status'] ?? 'draft',
                    $input['notes'] ?? null,
                ]);
                $scheduleId = (int) $this->pdo->lastInsertId();
                $action = 'created';
            } else {
                $stmt = $this->pdo->prepare(
                    'UPDATE schedules
                     SET course_offering_id = ?, room_id = ?, day_of_week = ?, start_time = ?, end_time = ?,
                         start_date = ?, end_date = ?, session_type = ?, delivery_mode = ?, status = ?, notes = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    (int) $input['course_offering_id'],
                    $roomId,
                    $input['day_of_week'],
                    $startTime,
                    $endTime,
                    $input['start_date'],
                    $input['end_date'],
                    $input['session_type'] ?? 'lecture',
                    $input['delivery_mode'] ?? 'onsite',
                    $input['status'] ?? 'draft',
                    $input['notes'] ?? null,
                    $scheduleId,
                ]);
                $this->pdo->prepare('DELETE FROM schedule_faculty WHERE schedule_id = ?')->execute([$scheduleId]);
                $action = 'updated';
            }

            $sfStmt = $this->pdo->prepare(
                'INSERT INTO schedule_faculty (schedule_id, faculty_id, assignment_role) VALUES (?, ?, ?)'
            );
            foreach ($facultyIds as $fid) {
                $sfStmt->execute([$scheduleId, $fid, $input['assignment_role'] ?? 'Instructor']);
            }

            $afterData = $this->repo->findSchedule($scheduleId);
            $this->writeAuditLog($scheduleId, $userId, $action, $beforeData, $afterData);

            $this->pdo->commit();
            return ['ok' => true, 'schedule_id' => $scheduleId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return [
                'ok' => false,
                'errors' => ['Database error: ' . $e->getMessage()],
                'conflicts' => [],
            ];
        } finally {
            $relStmt = $this->pdo->prepare('SELECT RELEASE_LOCK(?)');
            $relStmt->execute([$lockName]);
        }
    }

    public function updateStatus(int $scheduleId, string $status, ?int $userId): bool
    {
        if (!in_array($status, ['draft', 'published', 'cancelled'], true)) {
            return false;
        }
        $this->pdo->beginTransaction();
        try {
            $before = $this->repo->findSchedule($scheduleId);
            if (!$before) {
                $this->pdo->rollBack();
                return false;
            }
            $stmt = $this->pdo->prepare('UPDATE schedules SET status = ? WHERE id = ?');
            $stmt->execute([$status, $scheduleId]);
            $after = $this->repo->findSchedule($scheduleId);
            $this->writeAuditLog($scheduleId, $userId, 'status_' . $status, $before, $after);
            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return false;
        }
    }

    public function deleteSchedule(int $scheduleId, ?int $userId): bool
    {
        $this->pdo->beginTransaction();
        try {
            $before = $this->repo->findSchedule($scheduleId);
            if (!$before) {
                $this->pdo->rollBack();
                return false;
            }
            $stmt = $this->pdo->prepare('DELETE FROM schedules WHERE id = ?');
            $stmt->execute([$scheduleId]);
            $this->writeAuditLog($scheduleId, $userId, 'deleted', $before, null);
            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return false;
        }
    }

    private function writeAuditLog(int $scheduleId, ?int $userId, string $action, ?array $before, ?array $after): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO schedule_change_logs (schedule_id, changed_by, action, before_data, after_data)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $scheduleId,
            $userId,
            $action,
            $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
            $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE) : null,
        ]);
    }
}
