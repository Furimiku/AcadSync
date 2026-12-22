<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;
use App\Repositories\MasterDataRepository;
use App\Repositories\ScheduleRepository;
use App\Services\DocumentService;
use App\Services\OfficialTimeService;
use App\Services\TimetableGridBuilder;
use App\Services\WorkloadService;

final class ReportController
{
    private MasterDataRepository $masterRepo;
    private ScheduleRepository $schedRepo;
    private DocumentService $docService;

    public function __construct()
    {
        $this->masterRepo = new MasterDataRepository();
        $this->schedRepo = new ScheduleRepository();
        $this->docService = new DocumentService();
    }

    public function roomUtilization(): void
    {
        Auth::requireAdmin();
        [$periods, $periodId, $period] = $this->resolvePeriod();
        $rooms = $this->masterRepo->getRooms(true);
        $roomId = !empty($_GET['room_id']) ? (int) $_GET['room_id'] : (!empty($rooms) ? (int) $rooms[0]['id'] : null);
        $room = $roomId ? $this->masterRepo->findRoom($roomId) : null;

        $schedules = ($periodId && $roomId) ? $this->schedRepo->getSchedules([
            'academic_period_id' => $periodId,
            'room_id' => $roomId,
        ]) : [];

        $gridData = TimetableGridBuilder::build($schedules);
        $export = $_GET['export'] ?? '';

        if ($export === 'pdf' && $period && $room) {
            $html = View::renderToString('documents/pdf_room_utilization', [
                'period' => $period,
                'room' => $room,
                'gridData' => $gridData,
                'schedules' => $schedules,
            ]);
            $filename = 'Room_Utilization_' . $room['room_code'] . '.pdf';
            $this->docService->logGeneration('room_utilization', $periodId, 'room', $roomId, $filename, Auth::id());
            $this->docService->streamPdf($html, $filename, 'landscape');
            exit;
        }

        if ($export === 'xlsx' && $period && $room) {
            $filename = 'Room_Utilization_' . $room['room_code'] . '.xlsx';
            $this->docService->logGeneration('room_utilization', $periodId, 'room', $roomId, $filename, Auth::id());
            $this->docService->streamTimetableExcel(
                'NEUST Peñaranda Off-Campus — Room Utilization',
                'Room: ' . $room['room_code'] . ($room['building'] ? ' (' . $room['building'] . ')' : '') . ' | ' . $period['academic_year_label'] . ' • ' . $period['semester'],
                $gridData,
                'room',
                $filename
            );
            exit;
        }

        View::render('reports/room_utilization', [
            'title' => 'Room Utilization',
            'periods' => $periods,
            'selectedPeriodId' => $periodId,
            'period' => $period,
            'rooms' => $rooms,
            'selectedRoomId' => $roomId,
            'room' => $room,
            'gridData' => $gridData,
            'schedules' => $schedules,
        ]);
    }

    public function studentProgram(): void
    {
        Auth::requireAdmin();
        [$periods, $periodId, $period] = $this->resolvePeriod();
        $sections = $this->masterRepo->getSections();
        $sectionId = !empty($_GET['section_id']) ? (int) $_GET['section_id'] : (!empty($sections) ? (int) $sections[0]['id'] : null);
        $section = $sectionId ? $this->masterRepo->findSection($sectionId) : null;

        $schedules = ($periodId && $sectionId) ? $this->schedRepo->getSchedules([
            'academic_period_id' => $periodId,
            'section_id' => $sectionId,
        ]) : [];

        $gridData = TimetableGridBuilder::build($schedules);
        $export = $_GET['export'] ?? '';

        if ($export === 'pdf' && $period && $section) {
            $html = View::renderToString('documents/pdf_student_program', [
                'period' => $period,
                'section' => $section,
                'gridData' => $gridData,
                'schedules' => $schedules,
            ]);
            $filename = 'Student_Program_' . $section['section_name'] . '.pdf';
            $this->docService->logGeneration('student_program', $periodId, 'section', $sectionId, $filename, Auth::id());
            $this->docService->streamPdf($html, $filename, 'landscape');
            exit;
        }

        if ($export === 'xlsx' && $period && $section) {
            $filename = 'Student_Program_' . $section['section_name'] . '.xlsx';
            $this->docService->logGeneration('student_program', $periodId, 'section', $sectionId, $filename, Auth::id());
            $this->docService->streamTimetableExcel(
                'NEUST Peñaranda Off-Campus — Student Class Program',
                'Course & Section: ' . $section['program_name'] . ' (' . $section['section_name'] . ') | ' . $period['academic_year_label'] . ' • ' . $period['semester'],
                $gridData,
                'student',
                $filename
            );
            exit;
        }

        View::render('reports/student_program', [
            'title' => 'Student Program',
            'periods' => $periods,
            'selectedPeriodId' => $periodId,
            'period' => $period,
            'sections' => $sections,
            'selectedSectionId' => $sectionId,
            'section' => $section,
            'gridData' => $gridData,
            'schedules' => $schedules,
        ]);
    }

    public function facultyProgram(): void
    {
        Auth::requireAdmin();
        [$periods, $periodId, $period] = $this->resolvePeriod();
        $facultyList = $this->masterRepo->getFaculty(true);
        $facultyId = !empty($_GET['faculty_id']) ? (int) $_GET['faculty_id'] : (!empty($facultyList) ? (int) $facultyList[0]['id'] : null);
        $faculty = $facultyId ? $this->masterRepo->findFaculty($facultyId) : null;

        $workloadService = new WorkloadService();
        $summary = ($periodId && $facultyId)
            ? $workloadService->getFacultySummary($facultyId, $periodId, false)
            : ['schedules' => [], 'other_assignments' => [], 'load_record' => null, 'teaching_hours' => 0, 'total_units' => 0, 'other_hours' => 0, 'total_workload_hours' => 0];

        $gridData = TimetableGridBuilder::build($summary['schedules']);
        $export = $_GET['export'] ?? '';

        if ($export === 'pdf' && $period && $faculty) {
            $html = View::renderToString('documents/pdf_faculty_program', [
                'period' => $period,
                'faculty' => $faculty,
                'summary' => $summary,
                'gridData' => $gridData,
            ]);
            $filename = 'Faculty_Program_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $faculty['full_name']) . '.pdf';
            $this->docService->logGeneration('faculty_program', $periodId, 'faculty', $facultyId, $filename, Auth::id());
            $this->docService->streamPdf($html, $filename, 'landscape');
            exit;
        }

        if ($export === 'xlsx' && $period && $faculty) {
            $filename = 'Faculty_Program_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $faculty['full_name']) . '.xlsx';
            $this->docService->logGeneration('faculty_program', $periodId, 'faculty', $facultyId, $filename, Auth::id());
            $this->docService->streamTimetableExcel(
                'NEUST Peñaranda Off-Campus — Faculty Program',
                'Faculty: ' . $faculty['full_name'] . ' | Status: ' . $faculty['employment_status'] . ' | ' . $period['academic_year_label'] . ' • ' . $period['semester'],
                $gridData,
                'faculty',
                $filename
            );
            exit;
        }

        View::render('reports/faculty_program', [
            'title' => 'Faculty Program',
            'periods' => $periods,
            'selectedPeriodId' => $periodId,
            'period' => $period,
            'facultyList' => $facultyList,
            'selectedFacultyId' => $facultyId,
            'faculty' => $faculty,
            'summary' => $summary,
            'gridData' => $gridData,
        ]);
    }

    public function officialTime(): void
    {
        Auth::requireAdmin();
        [$periods, $periodId, $period] = $this->resolvePeriod();
        $facultyList = $this->masterRepo->getFaculty(true);
        $facultyId = !empty($_GET['faculty_id']) ? (int) $_GET['faculty_id'] : (!empty($facultyList) ? (int) $facultyList[0]['id'] : null);
        $faculty = $facultyId ? $this->masterRepo->findFaculty($facultyId) : null;

        $otService = new OfficialTimeService();
        $computed = ($periodId && $facultyId)
            ? $otService->computeForFaculty($facultyId, $periodId, true)
            : ['days' => [], 'weekly_hours' => 0.0, 'record' => null];

        $export = $_GET['export'] ?? '';
        if ($export === 'pdf' && $period && $faculty) {
            $html = View::renderToString('documents/pdf_official_time', [
                'period' => $period,
                'faculty' => $faculty,
                'computed' => $computed,
            ]);
            $filename = 'Official_Time_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $faculty['full_name']) . '.pdf';
            $this->docService->logGeneration('official_time', $periodId, 'faculty', $facultyId, $filename, Auth::id());
            $this->docService->streamPdf($html, $filename, 'portrait');
            exit;
        }

        if ($export === 'xlsx' && $period && $faculty) {
            $rows = [];
            foreach ($computed['days'] as $day => $d) {
                $rows[] = [
                    $day,
                    $d['am_in'] ? date('g:i A', strtotime($d['am_in'])) : '—',
                    $d['am_out'] ? date('g:i A', strtotime($d['am_out'])) : '—',
                    $d['pm_in'] ? date('g:i A', strtotime($d['pm_in'])) : '—',
                    $d['pm_out'] ? date('g:i A', strtotime($d['pm_out'])) : '—',
                    number_format((float) $d['total_hours'], 2),
                ];
            }
            $rows[] = ['WEEKLY TOTAL TEACHING HOURS:', '', '', '', '', number_format((float) $computed['weekly_hours'], 2) . ' hrs'];
            $filename = 'Official_Time_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $faculty['full_name']) . '.xlsx';
            $this->docService->logGeneration('official_time', $periodId, 'faculty', $facultyId, $filename, Auth::id());
            $this->docService->streamExcel(
                'Official Time',
                ['Day', 'AM IN', 'AM OUT', 'PM IN', 'PM OUT', 'Total Hours'],
                $rows,
                $filename
            );
            exit;
        }

        View::render('reports/official_time', [
            'title' => 'Official Time Records',
            'periods' => $periods,
            'selectedPeriodId' => $periodId,
            'period' => $period,
            'facultyList' => $facultyList,
            'selectedFacultyId' => $facultyId,
            'faculty' => $faculty,
            'computed' => $computed,
        ]);
    }

    public function generateOfficialTime(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();

        $facultyId = (int) ($_POST['faculty_id'] ?? 0);
        $periodId = (int) ($_POST['academic_period_id'] ?? 0);
        $status = (string) ($_POST['status'] ?? 'draft');
        if (!in_array($status, ['draft', 'reviewed', 'approved'], true)) {
            $status = 'draft';
        }

        $otService = new OfficialTimeService();
        $otService->generateAndSave($facultyId, $periodId, Auth::id(), $status);
        Session::flash('success', "Official Time Record saved with status '{$status}'.");

        header('Location: ' . View::rawUrl('/reports/official-time', ['period_id' => $periodId, 'faculty_id' => $facultyId]));
        exit;
    }

    public function documents(): void
    {
        Auth::requireAdmin();
        View::render('reports/documents', [
            'title' => 'Document Center',
            'recentDocuments' => $this->docService->getRecentGenerations(25),
        ]);
    }

    public function auditLogs(): void
    {
        Auth::requireAdmin();
        View::render('reports/audit_logs', [
            'title' => 'Audit & Schedule Change History',
            'logs' => $this->schedRepo->getRecentChangeLogs(100),
        ]);
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: ?int, 2: ?array<string, mixed>}
     */
    private function resolvePeriod(): array
    {
        $periods = $this->masterRepo->getAcademicPeriods();
        $activePeriod = $this->masterRepo->getActiveAcademicPeriod();
        $periodId = !empty($_GET['period_id'])
            ? (int) $_GET['period_id']
            : ($activePeriod ? (int) $activePeriod['id'] : null);
        $period = $periodId ? $this->masterRepo->findAcademicPeriod($periodId) : $activePeriod;
        return [$periods, $periodId, $period];
    }
}
