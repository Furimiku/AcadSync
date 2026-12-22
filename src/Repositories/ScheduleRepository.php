<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ScheduleRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @param array{academic_period_id?: ?int, room_id?: ?int, faculty_id?: ?int, section_id?: ?int, status?: ?string, include_cancelled?: bool} $filters
     * @return array<int, array<string, mixed>>
     */
    public function getSchedules(array $filters = []): array
    {
        $sql = 'SELECT s.*,
                       co.academic_period_id, co.section_id, co.subject_id, co.offering_code,
                       sub.subject_code, sub.subject_name, sub.units,
                       sec.section_name, sec.year_level, sec.program_id,
                       p.code AS program_code, p.name AS program_name,
                       r.room_code, r.building, r.room_type,
                       ap.academic_year_label, ap.semester,
                       GROUP_CONCAT(DISTINCT f.full_name ORDER BY f.full_name SEPARATOR ", ") AS faculty_names,
                       GROUP_CONCAT(DISTINCT f.id ORDER BY f.id SEPARATOR ",") AS faculty_ids
                FROM schedules s
                JOIN course_offerings co ON co.id = s.course_offering_id
                JOIN subjects sub ON sub.id = co.subject_id
                JOIN sections sec ON sec.id = co.section_id
                JOIN programs p ON p.id = sec.program_id
                JOIN academic_periods ap ON ap.id = co.academic_period_id
                LEFT JOIN rooms r ON r.id = s.room_id
                LEFT JOIN schedule_faculty sf ON sf.schedule_id = s.id
                LEFT JOIN faculty f ON f.id = sf.faculty_id
                WHERE 1=1';

        $params = [];

        if (!empty($filters['academic_period_id'])) {
            $sql .= ' AND co.academic_period_id = ?';
            $params[] = (int) $filters['academic_period_id'];
        }
        if (!empty($filters['room_id'])) {
            $sql .= ' AND s.room_id = ?';
            $params[] = (int) $filters['room_id'];
        }
        if (!empty($filters['section_id'])) {
            $sql .= ' AND co.section_id = ?';
            $params[] = (int) $filters['section_id'];
        }
        if (!empty($filters['faculty_id'])) {
            $sql .= ' AND EXISTS (SELECT 1 FROM schedule_faculty sf2 WHERE sf2.schedule_id = s.id AND sf2.faculty_id = ?)';
            $params[] = (int) $filters['faculty_id'];
        }
        if (!empty($filters['status'])) {
            $sql .= ' AND s.status = ?';
            $params[] = $filters['status'];
        } elseif (empty($filters['include_cancelled'])) {
            $sql .= " AND s.status != 'cancelled'";
        }

        $sql .= " GROUP BY s.id
                  ORDER BY FIELD(s.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), s.start_time ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findSchedule(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT s.*,
                    co.academic_period_id, co.section_id, co.subject_id, co.offering_code,
                    sub.subject_code, sub.subject_name, sub.units,
                    sec.section_name, sec.year_level,
                    p.code AS program_code,
                    r.room_code,
                    ap.academic_year_label, ap.semester
             FROM schedules s
             JOIN course_offerings co ON co.id = s.course_offering_id
             JOIN subjects sub ON sub.id = co.subject_id
             JOIN sections sec ON sec.id = co.section_id
             JOIN programs p ON p.id = sec.program_id
             JOIN academic_periods ap ON ap.id = co.academic_period_id
             LEFT JOIN rooms r ON r.id = s.room_id
             WHERE s.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['faculty'] = $this->getScheduleFaculty($id);
        $row['faculty_ids'] = array_map(static fn(array $f): int => (int) $f['faculty_id'], $row['faculty']);
        return $row;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getScheduleFaculty(int $scheduleId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT sf.*, f.full_name, f.position, f.employment_status
             FROM schedule_faculty sf
             JOIN faculty f ON f.id = sf.faculty_id
             WHERE sf.schedule_id = ?
             ORDER BY f.full_name ASC'
        );
        $stmt->execute([$scheduleId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getRecentChangeLogs(int $limit = 50): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT l.*, u.name AS user_name
             FROM schedule_change_logs l
             LEFT JOIN users u ON u.id = l.changed_by
             ORDER BY l.created_at DESC, l.id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
