<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;
use App\Repositories\MasterDataRepository;
use App\Repositories\ScheduleRepository;
use App\Services\ScheduleService;

final class ScheduleController
{
    private ScheduleRepository $repo;
    private MasterDataRepository $masterRepo;
    private ScheduleService $service;

    public function __construct()
    {
        $this->repo = new ScheduleRepository();
        $this->masterRepo = new MasterDataRepository();
        $this->service = new ScheduleService();
    }

    public function index(): void
    {
        Auth::requireAdmin();

        $periods = $this->masterRepo->getAcademicPeriods();
        $activePeriod = $this->masterRepo->getActiveAcademicPeriod();
        $periodId = isset($_GET['period_id']) && $_GET['period_id'] !== ''
            ? (int) $_GET['period_id']
            : ($activePeriod ? (int) $activePeriod['id'] : null);

        $filters = [
            'academic_period_id' => $periodId,
            'room_id' => !empty($_GET['room_id']) ? (int) $_GET['room_id'] : null,
            'faculty_id' => !empty($_GET['faculty_id']) ? (int) $_GET['faculty_id'] : null,
            'section_id' => !empty($_GET['section_id']) ? (int) $_GET['section_id'] : null,
            'include_cancelled' => true,
        ];

        $schedules = $this->repo->getSchedules($filters);
        $conflictsFlash = Session::flash('conflicts_json');
        $conflicts = $conflictsFlash ? json_decode($conflictsFlash, true) : [];

        $selectedPeriod = $periodId ? $this->masterRepo->findAcademicPeriod($periodId) : $activePeriod;

        View::render('schedules/index', [
            'title' => 'Schedule Management',
            'periods' => $periods,
            'selectedPeriod' => $selectedPeriod,
            'selectedPeriodId' => $periodId,
            'filters' => $filters,
            'schedules' => $schedules,
            'offerings' => $this->masterRepo->getCourseOfferings($periodId),
            'rooms' => $this->masterRepo->getRooms(true),
            'facultyList' => $this->masterRepo->getFaculty(true),
            'sections' => $this->masterRepo->getSections(),
            'conflicts' => is_array($conflicts) ? $conflicts : [],
        ]);
    }

    public function events(): void
    {
        Auth::requireAdmin();
        $filters = [
            'academic_period_id' => !empty($_GET['period_id']) ? (int) $_GET['period_id'] : null,
            'room_id' => !empty($_GET['room_id']) ? (int) $_GET['room_id'] : null,
            'faculty_id' => !empty($_GET['faculty_id']) ? (int) $_GET['faculty_id'] : null,
            'section_id' => !empty($_GET['section_id']) ? (int) $_GET['section_id'] : null,
            'include_cancelled' => false,
        ];
        $schedules = $this->repo->getSchedules($filters);

        // Anchor to current week Monday..Saturday for FullCalendar weekly timeGridWeek
        $dayMap = [
            'Monday' => 1,
            'Tuesday' => 2,
            'Wednesday' => 3,
            'Thursday' => 4,
            'Friday' => 5,
            'Saturday' => 6,
        ];
        $monday = new \DateTimeImmutable('monday this week');

        $events = [];
        foreach ($schedules as $s) {
            $offset = ($dayMap[$s['day_of_week']] ?? 1) - 1;
            $dateStr = $monday->modify("+{$offset} days")->format('Y-m-d');
            $color = match ($s['status']) {
                'published' => ($s['session_type'] === 'laboratory' ? '#0d9488' : '#154c91'),
                'draft' => '#d97706',
                default => '#64748b',
            };
            $events[] = [
                'id' => (int) $s['id'],
                'title' => sprintf(
                    "%s (%s)\n%s • %s",
                    $s['subject_code'],
                    $s['section_name'],
                    $s['room_code'] ?: strtoupper($s['delivery_mode']),
                    $s['faculty_names'] ?: 'Unassigned'
                ),
                'start' => $dateStr . 'T' . $s['start_time'],
                'end' => $dateStr . 'T' . $s['end_time'],
                'backgroundColor' => $color,
                'borderColor' => $color,
                'extendedProps' => [
                    'schedule' => $s,
                ],
            ];
        }

        header('Content-Type: application/json');
        echo json_encode($events);
        exit;
    }

    public function save(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();

        $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        $periodId = (int) ($_POST['period_id'] ?? 0);

        $result = $this->service->saveSchedule([
            'course_offering_id' => $_POST['course_offering_id'] ?? 0,
            'room_id' => $_POST['room_id'] ?? null,
            'day_of_week' => $_POST['day_of_week'] ?? '',
            'start_time' => $_POST['start_time'] ?? '',
            'end_time' => $_POST['end_time'] ?? '',
            'start_date' => $_POST['start_date'] ?? '',
            'end_date' => $_POST['end_date'] ?? '',
            'session_type' => $_POST['session_type'] ?? 'lecture',
            'delivery_mode' => $_POST['delivery_mode'] ?? 'onsite',
            'status' => $_POST['status'] ?? 'draft',
            'notes' => $_POST['notes'] ?? null,
            'faculty_ids' => $_POST['faculty_ids'] ?? [],
        ], Auth::id(), $id);

        if ($result['ok']) {
            Session::flash('success', $id ? "Schedule #{$id} updated successfully." : "Schedule #{$result['schedule_id']} created successfully.");
        } else {
            Session::flash('error', implode(' ', $result['errors'] ?? ['Could not save schedule.']));
            if (!empty($result['conflicts'])) {
                Session::flash('conflicts_json', json_encode($result['conflicts']));
            }
        }

        header('Location: ' . View::rawUrl('/schedules', ['period_id' => $periodId]));
        exit;
    }

    public function move(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();

        header('Content-Type: application/json');

        $id = (int) ($_POST['id'] ?? 0);
        $existing = $this->repo->findSchedule($id);
        if (!$existing) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'errors' => ['Schedule not found.']]);
            exit;
        }

        $result = $this->service->saveSchedule([
            'course_offering_id' => $existing['course_offering_id'],
            'room_id' => $existing['room_id'],
            'day_of_week' => (string) ($_POST['day_of_week'] ?? $existing['day_of_week']),
            'start_time' => (string) ($_POST['start_time'] ?? $existing['start_time']),
            'end_time' => (string) ($_POST['end_time'] ?? $existing['end_time']),
            'start_date' => $existing['start_date'],
            'end_date' => $existing['end_date'],
            'session_type' => $existing['session_type'],
            'delivery_mode' => $existing['delivery_mode'],
            'status' => $existing['status'],
            'notes' => $existing['notes'],
            'faculty_ids' => $existing['faculty_ids'],
        ], Auth::id(), $id);

        if (!$result['ok']) {
            http_response_code(422);
        }
        echo json_encode($result);
        exit;
    }

    public function status(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();

        $id = (int) ($_POST['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');
        $periodId = (int) ($_POST['period_id'] ?? 0);

        if ($this->service->updateStatus($id, $status, Auth::id())) {
            Session::flash('success', "Schedule #{$id} marked as {$status}.");
        } else {
            Session::flash('error', 'Failed to update schedule status.');
        }

        header('Location: ' . View::rawUrl('/schedules', ['period_id' => $periodId]));
        exit;
    }

    public function delete(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();

        $id = (int) ($_POST['id'] ?? 0);
        $periodId = (int) ($_POST['period_id'] ?? 0);

        if ($this->service->deleteSchedule($id, Auth::id())) {
            Session::flash('success', "Schedule #{$id} deleted and logged.");
        } else {
            Session::flash('error', 'Failed to delete schedule.');
        }

        header('Location: ' . View::rawUrl('/schedules', ['period_id' => $periodId]));
        exit;
    }
}
