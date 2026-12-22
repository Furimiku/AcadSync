<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

final class ConflictChecker
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * Validate business rules and check faculty, room, and section overlaps.
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, errors: array<int, string>, conflicts: array<int, array<string, mixed>>}
     */
    public function validateAndCheck(array $input, ?int $excludeScheduleId = null): array
    {
        $errors = [];
        $conflicts = [];

        $courseOfferingId = (int) ($input['course_offering_id'] ?? 0);
        $roomId = isset($input['room_id']) && $input['room_id'] !== '' && $input['room_id'] !== null
            ? (int) $input['room_id']
            : null;
        $dayOfWeek = (string) ($input['day_of_week'] ?? '');
        $startTime = $this->normalizeTime((string) ($input['start_time'] ?? ''));
        $endTime = $this->normalizeTime((string) ($input['end_time'] ?? ''));
        $startDate = (string) ($input['start_date'] ?? '');
        $endDate = (string) ($input['end_date'] ?? '');
        $facultyIds = array_values(array_unique(array_filter(array_map('intval', (array) ($input['faculty_ids'] ?? [])))));

        $validDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        if (!in_array($dayOfWeek, $validDays, true)) {
            $errors[] = 'Day of week must be Monday through Saturday.';
        }

        if ($startTime === null || $endTime === null) {
            $errors[] = 'Valid start and end times are required.';
        } elseif ($endTime <= $startTime) {
            $errors[] = 'End time must be later than start time.';
        }

        if ($startDate === '' || $endDate === '') {
            $errors[] = 'Start date and end date are required.';
        } elseif ($endDate < $startDate) {
            $errors[] = 'End date cannot be earlier than start date.';
        }

        if (empty($facultyIds)) {
            $errors[] = 'At least one faculty member must be assigned.';
        }

        // Load course offering + academic period
        $stmt = $this->pdo->prepare(
            'SELECT co.*, sec.section_name, sec.program_id, sub.subject_code, sub.subject_name,
                    ap.start_date AS period_start, ap.end_date AS period_end
             FROM course_offerings co
             JOIN sections sec ON sec.id = co.section_id
             JOIN subjects sub ON sub.id = co.subject_id
             JOIN academic_periods ap ON ap.id = co.academic_period_id
             WHERE co.id = ?'
        );
        $stmt->execute([$courseOfferingId]);
        $offering = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$offering) {
            $errors[] = 'Selected course offering does not exist.';
            return ['ok' => false, 'errors' => $errors, 'conflicts' => []];
        }

        if ($startDate !== '' && $endDate !== '') {
            if ($startDate < $offering['period_start'] || $endDate > $offering['period_end']) {
                $errors[] = sprintf(
                    'Schedule date range (%s to %s) must fall within the academic period (%s to %s).',
                    $startDate,
                    $endDate,
                    $offering['period_start'],
                    $offering['period_end']
                );
            }
        }

        // Validate active room if provided
        if ($roomId !== null) {
            $rStmt = $this->pdo->prepare('SELECT id, room_code, is_active FROM rooms WHERE id = ?');
            $rStmt->execute([$roomId]);
            $room = $rStmt->fetch(PDO::FETCH_ASSOC);
            if (!$room || !(bool) $room['is_active']) {
                $errors[] = 'Selected room is inactive or does not exist.';
            }
        }

        // Validate active faculty members
        if (!empty($facultyIds)) {
            $placeholders = implode(',', array_fill(0, count($facultyIds), '?'));
            $fStmt = $this->pdo->prepare("SELECT id, full_name, is_active FROM faculty WHERE id IN ({$placeholders})");
            $fStmt->execute($facultyIds);
            $foundFaculty = [];
            foreach ($fStmt->fetchAll(PDO::FETCH_ASSOC) as $fRow) {
                $foundFaculty[(int) $fRow['id']] = $fRow;
                if (!(bool) $fRow['is_active']) {
                    $errors[] = "Faculty member {$fRow['full_name']} is inactive.";
                }
            }
            if (count($foundFaculty) !== count($facultyIds)) {
                $errors[] = 'One or more selected faculty members do not exist.';
            }
        }

        if (!empty($errors)) {
            return ['ok' => false, 'errors' => $errors, 'conflicts' => []];
        }

        $proposedTime = substr((string) $startTime, 0, 5) . ' - ' . substr((string) $endTime, 0, 5);

        // 1. Faculty overlap checks (each assigned faculty independently)
        foreach ($facultyIds as $facultyId) {
            $sql = "SELECT s.id, s.start_time, s.end_time, sub.subject_code, sub.subject_name, sec.section_name, f.full_name AS faculty_name
                    FROM schedules s
                    JOIN schedule_faculty sf ON sf.schedule_id = s.id
                    JOIN faculty f ON f.id = sf.faculty_id
                    JOIN course_offerings co ON co.id = s.course_offering_id
                    JOIN subjects sub ON sub.id = co.subject_id
                    JOIN sections sec ON sec.id = co.section_id
                    WHERE sf.faculty_id = ?
                      AND s.status != 'cancelled'
                      AND s.day_of_week = ?
                      AND s.start_time < ?
                      AND s.end_time > ?
                      AND s.start_date <= ?
                      AND s.end_date >= ?";
            $params = [$facultyId, $dayOfWeek, $endTime, $startTime, $endDate, $startDate];
            if ($excludeScheduleId !== null) {
                $sql .= ' AND s.id != ?';
                $params[] = $excludeScheduleId;
            }
            $cStmt = $this->pdo->prepare($sql);
            $cStmt->execute($params);
            foreach ($cStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $existingTime = substr($row['start_time'], 0, 5) . ' - ' . substr($row['end_time'], 0, 5);
                $conflicts[] = [
                    'conflict_type' => 'faculty',
                    'conflicting_schedule_id' => (int) $row['id'],
                    'subject' => $row['subject_code'] . ' (' . $row['subject_name'] . ')',
                    'section' => $row['section_name'],
                    'involved' => $row['faculty_name'],
                    'existing_time' => $existingTime,
                    'proposed_time' => $proposedTime,
                    'message' => sprintf(
                        'Faculty conflict: %s is already scheduled for %s (%s) on %s %s (Schedule #%d). Proposed: %s.',
                        $row['faculty_name'],
                        $row['subject_code'],
                        $row['section_name'],
                        $dayOfWeek,
                        $existingTime,
                        (int) $row['id'],
                        $proposedTime
                    ),
                ];
            }
        }

        // 2. Room overlap check
        if ($roomId !== null) {
            $sql = "SELECT s.id, s.start_time, s.end_time, sub.subject_code, sub.subject_name, sec.section_name, r.room_code
                    FROM schedules s
                    JOIN rooms r ON r.id = s.room_id
                    JOIN course_offerings co ON co.id = s.course_offering_id
                    JOIN subjects sub ON sub.id = co.subject_id
                    JOIN sections sec ON sec.id = co.section_id
                    WHERE s.room_id = ?
                      AND s.status != 'cancelled'
                      AND s.day_of_week = ?
                      AND s.start_time < ?
                      AND s.end_time > ?
                      AND s.start_date <= ?
                      AND s.end_date >= ?";
            $params = [$roomId, $dayOfWeek, $endTime, $startTime, $endDate, $startDate];
            if ($excludeScheduleId !== null) {
                $sql .= ' AND s.id != ?';
                $params[] = $excludeScheduleId;
            }
            $cStmt = $this->pdo->prepare($sql);
            $cStmt->execute($params);
            foreach ($cStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $existingTime = substr($row['start_time'], 0, 5) . ' - ' . substr($row['end_time'], 0, 5);
                $conflicts[] = [
                    'conflict_type' => 'room',
                    'conflicting_schedule_id' => (int) $row['id'],
                    'subject' => $row['subject_code'] . ' (' . $row['subject_name'] . ')',
                    'section' => $row['section_name'],
                    'involved' => $row['room_code'],
                    'existing_time' => $existingTime,
                    'proposed_time' => $proposedTime,
                    'message' => sprintf(
                        'Room conflict: %s is already occupied by %s (%s) on %s %s (Schedule #%d). Proposed: %s.',
                        $row['room_code'],
                        $row['subject_code'],
                        $row['section_name'],
                        $dayOfWeek,
                        $existingTime,
                        (int) $row['id'],
                        $proposedTime
                    ),
                ];
            }
        }

        // 3. Section overlap check
        $sql = "SELECT s.id, s.start_time, s.end_time, sub.subject_code, sub.subject_name, sec.section_name
                FROM schedules s
                JOIN course_offerings co ON co.id = s.course_offering_id
                JOIN subjects sub ON sub.id = co.subject_id
                JOIN sections sec ON sec.id = co.section_id
                WHERE co.section_id = ?
                  AND s.status != 'cancelled'
                  AND s.day_of_week = ?
                  AND s.start_time < ?
                  AND s.end_time > ?
                  AND s.start_date <= ?
                  AND s.end_date >= ?";
        $params = [(int) $offering['section_id'], $dayOfWeek, $endTime, $startTime, $endDate, $startDate];
        if ($excludeScheduleId !== null) {
            $sql .= ' AND s.id != ?';
            $params[] = $excludeScheduleId;
        }
        $cStmt = $this->pdo->prepare($sql);
        $cStmt->execute($params);
        foreach ($cStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $existingTime = substr($row['start_time'], 0, 5) . ' - ' . substr($row['end_time'], 0, 5);
            $conflicts[] = [
                'conflict_type' => 'section',
                'conflicting_schedule_id' => (int) $row['id'],
                'subject' => $row['subject_code'] . ' (' . $row['subject_name'] . ')',
                'section' => $row['section_name'],
                'involved' => $row['section_name'],
                'existing_time' => $existingTime,
                'proposed_time' => $proposedTime,
                'message' => sprintf(
                    'Section conflict: %s already has %s on %s %s (Schedule #%d). Proposed: %s.',
                    $row['section_name'],
                    $row['subject_code'],
                    $dayOfWeek,
                    $existingTime,
                    (int) $row['id'],
                    $proposedTime
                ),
            ];
        }

        return [
            'ok' => empty($conflicts),
            'errors' => array_map(static fn(array $c): string => $c['message'], $conflicts),
            'conflicts' => $conflicts,
        ];
    }

    private function normalizeTime(string $time): ?string
    {
        $time = trim($time);
        if (preg_match('/^\d{2}:\d{2}$/', $time)) {
            return $time . ':00';
        }
        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $time)) {
            return $time;
        }
        return null;
    }
}
