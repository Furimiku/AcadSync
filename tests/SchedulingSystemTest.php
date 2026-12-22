<?php
declare(strict_types=1);

namespace Tests;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Env;
use App\Services\ConflictChecker;
use App\Services\DurationService;
use App\Services\OfficialTimeService;
use App\Services\ScheduleService;
use App\Services\WorkloadService;
use PDO;
use PHPUnit\Framework\TestCase;

final class SchedulingSystemTest extends TestCase
{
    private PDO $pdo;
    private ScheduleService $scheduleService;
    private ConflictChecker $conflictChecker;
    /** @var array<int, int> */
    private array $createdScheduleIds = [];

    protected function setUp(): void
    {
        Env::load(dirname(__DIR__) . '/.env');
        $this->pdo = Database::connection();
        $this->scheduleService = new ScheduleService($this->pdo);
        $this->conflictChecker = new ConflictChecker($this->pdo);
        $this->createdScheduleIds = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->createdScheduleIds as $id) {
            $this->pdo->prepare('DELETE FROM schedules WHERE id = ?')->execute([$id]);
            $this->pdo->prepare('DELETE FROM schedule_change_logs WHERE schedule_id = ?')->execute([$id]);
        }
        Auth::setTestUser(null);
    }

    public function testSeededScheduleConflictAndAllowedScenarios(): void
    {
        // Create a known baseline schedule on Saturday 08:00-11:00 so tests are independent of live DB edits
        $base = $this->scheduleService->saveSchedule([
            'course_offering_id' => 1,
            'room_id' => 1,
            'day_of_week' => 'Saturday',
            'start_time' => '08:00',
            'end_time' => '11:00',
            'start_date' => '2026-08-10',
            'end_date' => '2026-12-18',
            'status' => 'published',
            'faculty_ids' => [1],
        ], 1);
        $this->assertTrue($base['ok']);
        $baseId = $base['schedule_id'];
        $this->createdScheduleIds[] = $baseId;

        // 1. Same faculty, exact same time -> Block
        $res = $this->conflictChecker->validateAndCheck([
            'course_offering_id' => 3, // BSIT-2A
            'room_id' => 2,
            'day_of_week' => 'Saturday',
            'start_time' => '08:00',
            'end_time' => '11:00',
            'start_date' => '2026-08-10',
            'end_date' => '2026-12-18',
            'faculty_ids' => [1],
        ]);
        $this->assertFalse($res['ok']);
        $this->assertSame('faculty', $res['conflicts'][0]['conflict_type']);

        // 2. Same faculty, partial overlap -> Block
        $res = $this->conflictChecker->validateAndCheck([
            'course_offering_id' => 3,
            'room_id' => 2,
            'day_of_week' => 'Saturday',
            'start_time' => '10:00',
            'end_time' => '12:00',
            'start_date' => '2026-08-10',
            'end_date' => '2026-12-18',
            'faculty_ids' => [1],
        ]);
        $this->assertFalse($res['ok']);

        // 3. Same room, partial overlap -> Block
        $res = $this->conflictChecker->validateAndCheck([
            'course_offering_id' => 3,
            'room_id' => 1,
            'day_of_week' => 'Saturday',
            'start_time' => '09:00',
            'end_time' => '10:30',
            'start_date' => '2026-08-10',
            'end_date' => '2026-12-18',
            'faculty_ids' => [2],
        ]);
        $this->assertFalse($res['ok']);
        $this->assertSame('room', $res['conflicts'][0]['conflict_type']);

        // 4. Same section, overlapping subjects -> Block
        $res = $this->conflictChecker->validateAndCheck([
            'course_offering_id' => 2, // Also BSIT-1A
            'room_id' => 2,
            'day_of_week' => 'Saturday',
            'start_time' => '08:30',
            'end_time' => '10:00',
            'start_date' => '2026-08-10',
            'end_date' => '2026-12-18',
            'faculty_ids' => [2],
        ]);
        $this->assertFalse($res['ok']);
        $this->assertSame('section', $res['conflicts'][0]['conflict_type']);

        // 5. Adjacent class (11:00 - 12:30) -> Allow
        $res = $this->conflictChecker->validateAndCheck([
            'course_offering_id' => 2,
            'room_id' => 1,
            'day_of_week' => 'Saturday',
            'start_time' => '11:00',
            'end_time' => '12:30',
            'start_date' => '2026-08-10',
            'end_date' => '2026-12-18',
            'faculty_ids' => [1],
        ]);
        $this->assertTrue($res['ok']);

        // 6. Self-exclusion during edit of baseline schedule -> Allow
        $res = $this->conflictChecker->validateAndCheck([
            'course_offering_id' => 1,
            'room_id' => 1,
            'day_of_week' => 'Saturday',
            'start_time' => '08:00',
            'end_time' => '11:00',
            'start_date' => '2026-08-10',
            'end_date' => '2026-12-18',
            'faculty_ids' => [1],
        ], $baseId);
        $this->assertTrue($res['ok']);

        // 7. Multi-faculty session where one faculty has a conflict -> Block
        $res = $this->conflictChecker->validateAndCheck([
            'course_offering_id' => 3,
            'room_id' => 2,
            'day_of_week' => 'Saturday',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'start_date' => '2026-08-10',
            'end_date' => '2026-12-18',
            'faculty_ids' => [2, 1], // Faculty 1 conflicts
        ]);
        $this->assertFalse($res['ok']);
        $this->assertSame('faculty', $res['conflicts'][0]['conflict_type']);
    }

    public function testCreateCancelledScheduleDoesNotBlockAndAuditLogIsWritten(): void
    {
        $offeringId = (int) $this->pdo->query('SELECT id FROM course_offerings ORDER BY id ASC LIMIT 1')->fetchColumn();
        $saved = $this->scheduleService->saveSchedule([
            'course_offering_id' => $offeringId,
            'room_id' => 2,
            'day_of_week' => 'Friday',
            'start_time' => '13:00',
            'end_time' => '15:00',
            'start_date' => '2026-08-10',
            'end_date' => '2026-12-18',
            'status' => 'cancelled',
            'faculty_ids' => [3],
        ], 1);

        $this->assertTrue($saved['ok']);
        $this->createdScheduleIds[] = $saved['schedule_id'];

        // Overlapping schedule on Friday 13:00-15:00 with same room/faculty/section should be allowed because existing is cancelled
        $check = $this->conflictChecker->validateAndCheck([
            'course_offering_id' => $offeringId,
            'room_id' => 2,
            'day_of_week' => 'Friday',
            'start_time' => '13:00',
            'end_time' => '15:00',
            'start_date' => '2026-08-10',
            'end_date' => '2026-12-18',
            'faculty_ids' => [3],
        ]);
        $this->assertTrue($check['ok']);

        // Verify audit log exists
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM schedule_change_logs WHERE schedule_id = ?');
        $stmt->execute([$saved['schedule_id']]);
        $this->assertGreaterThanOrEqual(1, (int) $stmt->fetchColumn());
    }

    public function testDurationCalculations(): void
    {
        $fixed = DurationService::calculateSubjectDurationMinutes([
            'duration_mode' => 'fixed',
            'default_duration_minutes' => 150,
            'units' => 3,
        ]);
        $this->assertSame(150, $fixed);

        $unitBased = DurationService::calculateSubjectDurationMinutes([
            'duration_mode' => 'unit_based',
            'units' => 3,
        ], 60);
        $this->assertSame(180, $unitBased);
        $this->assertSame(3.0, DurationService::hoursBetween('08:00:00', '11:00:00'));
    }

    public function testOfficialTimeAndWorkload(): void
    {
        $saved = $this->scheduleService->saveSchedule([
            'course_offering_id' => 3,
            'room_id' => 4,
            'day_of_week' => 'Saturday',
            'start_time' => '13:00',
            'end_time' => '16:00',
            'start_date' => '2026-08-10',
            'end_date' => '2026-12-18',
            'status' => 'published',
            'faculty_ids' => [3],
        ], 1);
        $this->assertTrue($saved['ok']);
        $this->createdScheduleIds[] = $saved['schedule_id'];

        $ot = new OfficialTimeService($this->pdo);
        $res = $ot->computeForFaculty(3, 1, true);
        $this->assertSame('13:00:00', $res['days']['Saturday']['pm_in']);
        $this->assertSame('16:00:00', $res['days']['Saturday']['pm_out']);
        $this->assertSame(3.0, $res['days']['Saturday']['total_hours']);
        $this->assertGreaterThanOrEqual(3.0, $res['weekly_hours']);

        $wl = new WorkloadService($this->pdo);
        $summary = $wl->getFacultySummary(3, 1, true);
        $this->assertGreaterThanOrEqual(3.0, $summary['teaching_hours']);
    }

    public function testAuthorizationHelpers(): void
    {
        Auth::setTestUser(['id' => 1, 'name' => 'Admin', 'role' => 'admin']);
        $this->assertTrue(Auth::isAdmin());

        Auth::setTestUser(['id' => 2, 'name' => 'Faculty', 'role' => 'faculty']);
        $this->assertFalse(Auth::isAdmin());
        $this->assertTrue(Auth::check());

        Auth::setTestUser(null);

        // Non-admin accounts must be blocked from signing in
        $this->assertFalse(Auth::attempt('faculty@neust.edu.ph', 'faculty123'));
        $this->assertTrue(Auth::attempt('admin@neust.edu.ph', 'admin123'));
        Auth::logout();
    }
}
