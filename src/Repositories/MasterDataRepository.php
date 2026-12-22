<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class MasterDataRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    // --- Dashboard stats ---
    public function getDashboardStats(?int $academicPeriodId): array
    {
        $published = 0;
        $draft = 0;
        $offerings = 0;

        if ($academicPeriodId !== null) {
            $stmt = $this->pdo->prepare(
                "SELECT s.status, COUNT(*) AS cnt
                 FROM schedules s
                 JOIN course_offerings co ON co.id = s.course_offering_id
                 WHERE co.academic_period_id = ?
                 GROUP BY s.status"
            );
            $stmt->execute([$academicPeriodId]);
            foreach ($stmt->fetchAll() as $row) {
                if ($row['status'] === 'published') {
                    $published = (int) $row['cnt'];
                } elseif ($row['status'] === 'draft') {
                    $draft = (int) $row['cnt'];
                }
            }

            $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM course_offerings WHERE academic_period_id = ?');
            $stmt->execute([$academicPeriodId]);
            $offerings = (int) $stmt->fetchColumn();
        }

        $facultyCount = (int) $this->pdo->query('SELECT COUNT(*) FROM faculty WHERE is_active = 1')->fetchColumn();
        $roomCount = (int) $this->pdo->query('SELECT COUNT(*) FROM rooms WHERE is_active = 1')->fetchColumn();

        return [
            'published_schedules' => $published,
            'draft_schedules' => $draft,
            'faculty_count' => $facultyCount,
            'room_count' => $roomCount,
            'offering_count' => $offerings,
        ];
    }

    // --- Academic Periods ---
    public function getAcademicPeriods(): array
    {
        return $this->pdo->query('SELECT * FROM academic_periods ORDER BY start_date DESC, id DESC')->fetchAll();
    }

    public function getActiveAcademicPeriod(): ?array
    {
        $row = $this->pdo->query("SELECT * FROM academic_periods WHERE status = 'active' ORDER BY start_date DESC LIMIT 1")->fetch();
        if ($row) {
            return $row;
        }
        $fallback = $this->pdo->query('SELECT * FROM academic_periods ORDER BY start_date DESC LIMIT 1')->fetch();
        return $fallback ?: null;
    }

    public function findAcademicPeriod(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM academic_periods WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function saveAcademicPeriod(array $data, ?int $id = null): int
    {
        if ($data['status'] === 'active') {
            $this->pdo->exec("UPDATE academic_periods SET status = 'draft' WHERE status = 'active'");
        }
        if ($id === null) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO academic_periods (academic_year_label, semester, start_date, end_date, status) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $data['academic_year_label'],
                $data['semester'],
                $data['start_date'],
                $data['end_date'],
                $data['status'],
            ]);
            return (int) $this->pdo->lastInsertId();
        }
        $stmt = $this->pdo->prepare(
            'UPDATE academic_periods SET academic_year_label = ?, semester = ?, start_date = ?, end_date = ?, status = ? WHERE id = ?'
        );
        $stmt->execute([
            $data['academic_year_label'],
            $data['semester'],
            $data['start_date'],
            $data['end_date'],
            $data['status'],
            $id,
        ]);
        return $id;
    }

    // --- Programs & Sections ---
    public function getPrograms(): array
    {
        return $this->pdo->query('SELECT * FROM programs ORDER BY code ASC')->fetchAll();
    }

    public function saveProgram(array $data, ?int $id = null): int
    {
        if ($id === null) {
            $stmt = $this->pdo->prepare('INSERT INTO programs (code, name) VALUES (?, ?)');
            $stmt->execute([$data['code'], $data['name']]);
            return (int) $this->pdo->lastInsertId();
        }
        $stmt = $this->pdo->prepare('UPDATE programs SET code = ?, name = ? WHERE id = ?');
        $stmt->execute([$data['code'], $data['name'], $id]);
        return $id;
    }

    public function getSections(): array
    {
        return $this->pdo->query(
            'SELECT s.*, p.code AS program_code, p.name AS program_name
             FROM sections s
             JOIN programs p ON p.id = s.program_id
             ORDER BY p.code ASC, s.year_level ASC, s.section_name ASC'
        )->fetchAll();
    }

    public function findSection(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT s.*, p.code AS program_code, p.name AS program_name
             FROM sections s
             JOIN programs p ON p.id = s.program_id
             WHERE s.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function saveSection(array $data, ?int $id = null): int
    {
        if ($id === null) {
            $stmt = $this->pdo->prepare('INSERT INTO sections (program_id, year_level, section_name) VALUES (?, ?, ?)');
            $stmt->execute([(int) $data['program_id'], (int) $data['year_level'], $data['section_name']]);
            return (int) $this->pdo->lastInsertId();
        }
        $stmt = $this->pdo->prepare('UPDATE sections SET program_id = ?, year_level = ?, section_name = ? WHERE id = ?');
        $stmt->execute([(int) $data['program_id'], (int) $data['year_level'], $data['section_name'], $id]);
        return $id;
    }

    public function deleteSection(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM sections WHERE id = ?');
        $stmt->execute([$id]);
    }

    // --- Rooms ---
    public function getRooms(bool $onlyActive = false): array
    {
        $sql = 'SELECT * FROM rooms' . ($onlyActive ? ' WHERE is_active = 1' : '') . ' ORDER BY room_code ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function findRoom(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM rooms WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function saveRoom(array $data, ?int $id = null): int
    {
        $capacity = $data['capacity'] !== '' && $data['capacity'] !== null ? (int) $data['capacity'] : null;
        if ($id === null) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO rooms (room_code, building, capacity, room_type, is_active) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $data['room_code'],
                $data['building'] ?: null,
                $capacity,
                $data['room_type'],
                (int) ($data['is_active'] ?? 1),
            ]);
            return (int) $this->pdo->lastInsertId();
        }
        $stmt = $this->pdo->prepare(
            'UPDATE rooms SET room_code = ?, building = ?, capacity = ?, room_type = ?, is_active = ? WHERE id = ?'
        );
        $stmt->execute([
            $data['room_code'],
            $data['building'] ?: null,
            $capacity,
            $data['room_type'],
            (int) ($data['is_active'] ?? 1),
            $id,
        ]);
        return $id;
    }

    public function deleteRoom(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM rooms WHERE id = ?');
        $stmt->execute([$id]);
    }

    // --- Subjects ---
    public function getSubjects(): array
    {
        return $this->pdo->query('SELECT * FROM subjects ORDER BY subject_code ASC')->fetchAll();
    }

    public function findSubject(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM subjects WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function saveSubject(array $data, ?int $id = null): int
    {
        $defaultMins = $data['default_duration_minutes'] !== '' && $data['default_duration_minutes'] !== null
            ? (int) $data['default_duration_minutes']
            : null;
        if ($id === null) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO subjects (subject_code, subject_name, units, duration_mode, default_duration_minutes, session_type)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $data['subject_code'],
                $data['subject_name'],
                (float) $data['units'],
                $data['duration_mode'],
                $defaultMins,
                $data['session_type'],
            ]);
            return (int) $this->pdo->lastInsertId();
        }
        $stmt = $this->pdo->prepare(
            'UPDATE subjects SET subject_code = ?, subject_name = ?, units = ?, duration_mode = ?, default_duration_minutes = ?, session_type = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['subject_code'],
            $data['subject_name'],
            (float) $data['units'],
            $data['duration_mode'],
            $defaultMins,
            $data['session_type'],
            $id,
        ]);
        return $id;
    }

    public function deleteSubject(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM subjects WHERE id = ?');
        $stmt->execute([$id]);
    }

    // --- Faculty ---
    public function getFaculty(bool $onlyActive = false): array
    {
        $sql = 'SELECT * FROM faculty' . ($onlyActive ? ' WHERE is_active = 1' : '') . ' ORDER BY full_name ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function findFaculty(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM faculty WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function saveFaculty(array $data, ?int $id = null): int
    {
        if ($id === null) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO faculty (employee_number, full_name, position, employment_status, field_of_specialization, is_active)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $data['employee_number'] ?: null,
                $data['full_name'],
                $data['position'],
                $data['employment_status'],
                $data['field_of_specialization'],
                (int) ($data['is_active'] ?? 1),
            ]);
            return (int) $this->pdo->lastInsertId();
        }
        $stmt = $this->pdo->prepare(
            'UPDATE faculty SET employee_number = ?, full_name = ?, position = ?, employment_status = ?, field_of_specialization = ?, is_active = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['employee_number'] ?: null,
            $data['full_name'],
            $data['position'],
            $data['employment_status'],
            $data['field_of_specialization'],
            (int) ($data['is_active'] ?? 1),
            $id,
        ]);
        return $id;
    }

    public function deleteFaculty(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM faculty WHERE id = ?');
        $stmt->execute([$id]);
    }

    // --- Faculty Loads ---
    public function getFacultyLoads(?int $periodId = null): array
    {
        $sql = 'SELECT fl.*, f.full_name, ap.academic_year_label, ap.semester
                FROM faculty_loads fl
                JOIN faculty f ON f.id = fl.faculty_id
                JOIN academic_periods ap ON ap.id = fl.academic_period_id';
        $params = [];
        if ($periodId !== null) {
            $sql .= ' WHERE fl.academic_period_id = ?';
            $params[] = $periodId;
        }
        $sql .= ' ORDER BY f.full_name ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getFacultyLoadForPeriod(int $facultyId, int $periodId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM faculty_loads WHERE faculty_id = ? AND academic_period_id = ?');
        $stmt->execute([$facultyId, $periodId]);
        return $stmt->fetch() ?: null;
    }

    public function upsertFacultyLoad(array $data): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO faculty_loads (faculty_id, academic_period_id, required_hours, maximum_hours, approved_hours)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                required_hours = VALUES(required_hours),
                maximum_hours = VALUES(maximum_hours),
                approved_hours = VALUES(approved_hours)'
        );
        $stmt->execute([
            (int) $data['faculty_id'],
            (int) $data['academic_period_id'],
            $data['required_hours'] !== '' ? (float) $data['required_hours'] : null,
            $data['maximum_hours'] !== '' ? (float) $data['maximum_hours'] : null,
            $data['approved_hours'] !== '' ? (float) $data['approved_hours'] : null,
        ]);
    }

    // --- Faculty Other Assignments ---
    public function getFacultyOtherAssignments(?int $periodId = null, ?int $facultyId = null): array
    {
        $sql = 'SELECT foa.*, f.full_name, ap.academic_year_label, ap.semester
                FROM faculty_other_assignments foa
                JOIN faculty f ON f.id = foa.faculty_id
                JOIN academic_periods ap ON ap.id = foa.academic_period_id
                WHERE 1=1';
        $params = [];
        if ($periodId !== null) {
            $sql .= ' AND foa.academic_period_id = ?';
            $params[] = $periodId;
        }
        if ($facultyId !== null) {
            $sql .= ' AND foa.faculty_id = ?';
            $params[] = $facultyId;
        }
        $sql .= ' ORDER BY f.full_name ASC, foa.assignment_type ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function saveFacultyOtherAssignment(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO faculty_other_assignments (faculty_id, academic_period_id, assignment_type, description, units_or_hours, start_date, end_date)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $data['faculty_id'],
            (int) $data['academic_period_id'],
            $data['assignment_type'],
            $data['description'],
            $data['units_or_hours'] !== '' ? (float) $data['units_or_hours'] : null,
            $data['start_date'] ?: null,
            $data['end_date'] ?: null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function deleteFacultyOtherAssignment(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM faculty_other_assignments WHERE id = ?');
        $stmt->execute([$id]);
    }

    // --- Course Offerings ---
    public function getCourseOfferings(?int $periodId = null): array
    {
        $sql = 'SELECT co.*,
                       sub.subject_code, sub.subject_name, sub.units, sub.duration_mode, sub.default_duration_minutes, sub.session_type AS default_session_type,
                       sec.section_name, sec.year_level, sec.program_id,
                       p.code AS program_code, p.name AS program_name,
                       ap.academic_year_label, ap.semester, ap.start_date AS period_start, ap.end_date AS period_end
                FROM course_offerings co
                JOIN subjects sub ON sub.id = co.subject_id
                JOIN sections sec ON sec.id = co.section_id
                JOIN programs p ON p.id = sec.program_id
                JOIN academic_periods ap ON ap.id = co.academic_period_id';
        $params = [];
        if ($periodId !== null) {
            $sql .= ' WHERE co.academic_period_id = ?';
            $params[] = $periodId;
        }
        $sql .= ' ORDER BY p.code ASC, sec.year_level ASC, sec.section_name ASC, sub.subject_code ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findCourseOffering(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT co.*,
                    sub.subject_code, sub.subject_name, sub.units, sub.duration_mode, sub.default_duration_minutes,
                    sec.section_name, sec.year_level, sec.program_id,
                    p.code AS program_code,
                    ap.academic_year_label, ap.semester, ap.start_date AS period_start, ap.end_date AS period_end
             FROM course_offerings co
             JOIN subjects sub ON sub.id = co.subject_id
             JOIN sections sec ON sec.id = co.section_id
             JOIN programs p ON p.id = sec.program_id
             JOIN academic_periods ap ON ap.id = co.academic_period_id
             WHERE co.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function saveCourseOffering(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO course_offerings (subject_id, section_id, academic_period_id, offering_code) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $data['subject_id'],
            (int) $data['section_id'],
            (int) $data['academic_period_id'],
            $data['offering_code'] ?: null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function deleteCourseOffering(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM course_offerings WHERE id = ?');
        $stmt->execute([$id]);
    }
}
