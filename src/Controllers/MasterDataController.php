<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Core\View;
use App\Repositories\MasterDataRepository;
use PhpOffice\PhpSpreadsheet\IOFactory;

final class MasterDataController
{
    private MasterDataRepository $repo;

    public function __construct()
    {
        $this->repo = new MasterDataRepository();
    }

    // --- Academic Periods ---
    public function academicPeriods(): void
    {
        Auth::requireAdmin();
        View::render('master/academic_periods', [
            'title' => 'Academic Periods',
            'periods' => $this->repo->getAcademicPeriods(),
        ]);
    }

    public function saveAcademicPeriod(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();
        $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        $data = [
            'academic_year_label' => trim((string) ($_POST['academic_year_label'] ?? '')),
            'semester' => trim((string) ($_POST['semester'] ?? '')),
            'start_date' => trim((string) ($_POST['start_date'] ?? '')),
            'end_date' => trim((string) ($_POST['end_date'] ?? '')),
            'status' => trim((string) ($_POST['status'] ?? 'draft')),
        ];
        if ($data['academic_year_label'] === '' || $data['semester'] === '' || $data['start_date'] === '' || $data['end_date'] === '') {
            Session::flash('error', 'All academic period fields are required.');
        } elseif ($data['end_date'] < $data['start_date']) {
            Session::flash('error', 'End date must be on or after start date.');
        } else {
            $this->repo->saveAcademicPeriod($data, $id);
            Session::flash('success', 'Academic period saved.');
        }
        header('Location: ' . View::url('/academic-periods'));
        exit;
    }

    // --- Programs & Sections ---
    public function programs(): void
    {
        Auth::requireAdmin();
        View::render('master/programs', [
            'title' => 'Programs & Sections',
            'programs' => $this->repo->getPrograms(),
            'sections' => $this->repo->getSections(),
        ]);
    }

    public function saveProgram(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();
        $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($code === '' || $name === '') {
            Session::flash('error', 'Program code and name are required.');
        } else {
            $this->repo->saveProgram(['code' => $code, 'name' => $name], $id);
            Session::flash('success', 'Program saved.');
        }
        header('Location: ' . View::url('/programs'));
        exit;
    }

    public function saveSection(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();
        $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        $data = [
            'program_id' => (int) ($_POST['program_id'] ?? 0),
            'year_level' => (int) ($_POST['year_level'] ?? 1),
            'section_name' => trim((string) ($_POST['section_name'] ?? '')),
        ];
        if ($data['program_id'] <= 0 || $data['section_name'] === '') {
            Session::flash('error', 'Program and section name are required.');
        } else {
            try {
                $this->repo->saveSection($data, $id);
                Session::flash('success', 'Section saved.');
            } catch (\Throwable $e) {
                Session::flash('error', 'Could not save section (it may already exist for that program and year level).');
            }
        }
        header('Location: ' . View::url('/programs'));
        exit;
    }

    public function deleteSection(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $this->repo->deleteSection($id);
                Session::flash('success', 'Section removed.');
            } catch (\Throwable $e) {
                Session::flash('error', 'Cannot remove section because it is linked to existing course offerings.');
            }
        }
        header('Location: ' . View::url('/programs'));
        exit;
    }

    // --- Rooms ---
    public function rooms(): void
    {
        Auth::requireAdmin();
        View::render('master/rooms', [
            'title' => 'Rooms',
            'rooms' => $this->repo->getRooms(),
        ]);
    }

    public function saveRoom(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();
        $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        $data = [
            'room_code' => trim((string) ($_POST['room_code'] ?? '')),
            'building' => trim((string) ($_POST['building'] ?? '')),
            'capacity' => $_POST['capacity'] ?? null,
            'room_type' => trim((string) ($_POST['room_type'] ?? 'classroom')),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        if ($data['room_code'] === '') {
            Session::flash('error', 'Room code is required.');
        } else {
            $this->repo->saveRoom($data, $id);
            Session::flash('success', 'Room saved.');
        }
        header('Location: ' . View::url('/rooms'));
        exit;
    }

    public function deleteRoom(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $this->repo->deleteRoom($id);
                Session::flash('success', 'Room deleted.');
            } catch (\Throwable $e) {
                Session::flash('error', 'Cannot delete room because it is linked to existing schedules.');
            }
        }
        header('Location: ' . View::url('/rooms'));
        exit;
    }

    // --- Subjects ---
    public function subjects(): void
    {
        Auth::requireAdmin();
        View::render('master/subjects', [
            'title' => 'Subjects',
            'subjects' => $this->repo->getSubjects(),
        ]);
    }

    public function saveSubject(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();
        $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        $data = [
            'subject_code' => strtoupper(trim((string) ($_POST['subject_code'] ?? ''))),
            'subject_name' => trim((string) ($_POST['subject_name'] ?? '')),
            'units' => (float) ($_POST['units'] ?? 3),
            'duration_mode' => trim((string) ($_POST['duration_mode'] ?? 'unit_based')),
            'default_duration_minutes' => $_POST['default_duration_minutes'] ?? null,
            'session_type' => trim((string) ($_POST['session_type'] ?? 'lecture')),
        ];
        if ($data['subject_code'] === '' || $data['subject_name'] === '') {
            Session::flash('error', 'Subject code and name are required.');
        } else {
            $this->repo->saveSubject($data, $id);
            Session::flash('success', 'Subject saved.');
        }
        header('Location: ' . View::url('/subjects'));
        exit;
    }

    public function deleteSubject(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $this->repo->deleteSubject($id);
                Session::flash('success', 'Subject deleted.');
            } catch (\Throwable $e) {
                Session::flash('error', 'Cannot delete subject because it is linked to course offerings or schedules.');
            }
        }
        header('Location: ' . View::url('/subjects'));
        exit;
    }

    // --- Faculty & Workload ---
    public function faculty(): void
    {
        Auth::requireAdmin();
        $periods = $this->repo->getAcademicPeriods();
        $activePeriod = $this->repo->getActiveAcademicPeriod();
        $periodId = isset($_GET['period_id']) ? (int) $_GET['period_id'] : ($activePeriod ? (int) $activePeriod['id'] : null);

        View::render('master/faculty', [
            'title' => 'Faculty & Workload',
            'faculty' => $this->repo->getFaculty(),
            'periods' => $periods,
            'selectedPeriodId' => $periodId,
            'loads' => $this->repo->getFacultyLoads($periodId),
            'otherAssignments' => $this->repo->getFacultyOtherAssignments($periodId),
        ]);
    }

    public function saveFaculty(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();
        $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        $data = [
            'employee_number' => trim((string) ($_POST['employee_number'] ?? '')),
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'position' => trim((string) ($_POST['position'] ?? 'Instructor I')),
            'employment_status' => trim((string) ($_POST['employment_status'] ?? 'Full-Time')),
            'field_of_specialization' => trim((string) ($_POST['field_of_specialization'] ?? '')),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        if ($data['full_name'] === '') {
            Session::flash('error', 'Faculty full name is required.');
        } else {
            $this->repo->saveFaculty($data, $id);
            Session::flash('success', 'Faculty record saved.');
        }
        header('Location: ' . View::url('/faculty'));
        exit;
    }

    public function deleteFaculty(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $this->repo->deleteFaculty($id);
                Session::flash('success', 'Faculty member removed.');
            } catch (\Throwable $e) {
                Session::flash('error', 'Cannot remove faculty member because they are assigned to existing schedules. Unassign or delete those schedules first, or mark the faculty as inactive.');
            }
        }
        header('Location: ' . View::url('/faculty'));
        exit;
    }

    public function saveFacultyLoad(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();
        $this->repo->upsertFacultyLoad([
            'faculty_id' => $_POST['faculty_id'] ?? 0,
            'academic_period_id' => $_POST['academic_period_id'] ?? 0,
            'required_hours' => $_POST['required_hours'] ?? '',
            'maximum_hours' => $_POST['maximum_hours'] ?? '',
            'approved_hours' => $_POST['approved_hours'] ?? '',
        ]);
        Session::flash('success', 'Faculty workload limits saved.');
        header('Location: ' . View::rawUrl('/faculty', ['period_id' => (int) ($_POST['academic_period_id'] ?? 0)]));
        exit;
    }

    public function saveOtherAssignment(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();
        $periodId = (int) ($_POST['academic_period_id'] ?? 0);
        $this->repo->saveFacultyOtherAssignment([
            'faculty_id' => $_POST['faculty_id'] ?? 0,
            'academic_period_id' => $periodId,
            'assignment_type' => $_POST['assignment_type'] ?? 'other',
            'description' => trim((string) ($_POST['description'] ?? '')),
            'units_or_hours' => $_POST['units_or_hours'] ?? '',
            'start_date' => $_POST['start_date'] ?? '',
            'end_date' => $_POST['end_date'] ?? '',
        ]);
        Session::flash('success', 'Non-teaching assignment added.');
        header('Location: ' . View::rawUrl('/faculty', ['period_id' => $periodId]));
        exit;
    }

    public function deleteOtherAssignment(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->repo->deleteFacultyOtherAssignment($id);
            Session::flash('success', 'Assignment removed.');
        }
        header('Location: ' . View::url('/faculty'));
        exit;
    }

    // --- Bulk Import (Teachers, Subjects, Course Codes & Units) ---
    public function importLoads(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();

        if (empty($_FILES['import_file']['tmp_name'])) {
            Session::flash('error', 'Please select a CSV or Excel (.xlsx) file to import.');
            header('Location: ' . View::url('/faculty'));
            exit;
        }

        $tmpPath = $_FILES['import_file']['tmp_name'];
        $origName = strtolower((string) ($_FILES['import_file']['name'] ?? ''));
        $periodId = !empty($_POST['academic_period_id']) ? (int) $_POST['academic_period_id'] : null;

        try {
            $rows = [];
            if (str_ends_with($origName, '.xlsx') || str_ends_with($origName, '.xls')) {
                $spreadsheet = IOFactory::load($tmpPath);
                $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
            } else {
                $handle = fopen($tmpPath, 'rb');
                if ($handle !== false) {
                    while (($data = fgetcsv($handle)) !== false) {
                        $rows[] = $data;
                    }
                    fclose($handle);
                }
            }

            if (count($rows) < 2) {
                Session::flash('error', 'The uploaded file has no data rows.');
                header('Location: ' . View::url('/faculty'));
                exit;
            }

            $header = array_map(static fn($h): string => strtolower(trim((string) $h)), $rows[0]);
            $pdo = Database::connection();
            $pdo->beginTransaction();

            $facultyCreated = 0;
            $subjectsSaved = 0;

            for ($i = 1, $n = count($rows); $i < $n; $i++) {
                $raw = $rows[$i];
                if (count(array_filter($raw, static fn($v): bool => trim((string) $v) !== '')) === 0) {
                    continue;
                }
                $row = [];
                foreach ($header as $idx => $colName) {
                    $row[$colName] = trim((string) ($raw[$idx] ?? ''));
                }

                $teacherName = $row['teacher_name'] ?? $row['faculty_name'] ?? $row['full_name'] ?? '';
                $subjectCode = strtoupper($row['subject_code'] ?? $row['course_code'] ?? '');
                $subjectName = $row['subject_name'] ?? $row['course_title'] ?? $subjectCode;
                $units = (float) ($row['units'] ?? 3.0);
                $position = $row['position'] ?? 'Instructor I';
                $status = $row['employment_status'] ?? 'Full-Time';
                $specialization = $row['specialization'] ?? $row['field_of_specialization'] ?? '';
                $sessionType = in_array(strtolower($row['session_type'] ?? ''), ['lecture', 'laboratory', 'other'], true)
                    ? strtolower($row['session_type'])
                    : 'lecture';

                $facultyId = null;
                if ($teacherName !== '') {
                    $fStmt = $pdo->prepare('SELECT id FROM faculty WHERE LOWER(full_name) = LOWER(?) LIMIT 1');
                    $fStmt->execute([$teacherName]);
                    $existingF = $fStmt->fetchColumn();
                    if ($existingF) {
                        $facultyId = (int) $existingF;
                    } else {
                        $facultyId = $this->repo->saveFaculty([
                            'employee_number' => $row['employee_number'] ?? '',
                            'full_name' => $teacherName,
                            'position' => $position,
                            'employment_status' => $status,
                            'field_of_specialization' => $specialization,
                            'is_active' => 1,
                        ]);
                        $facultyCreated++;
                    }
                }

                if ($subjectCode !== '') {
                    $sStmt = $pdo->prepare('SELECT id FROM subjects WHERE subject_code = ? LIMIT 1');
                    $sStmt->execute([$subjectCode]);
                    $existingS = $sStmt->fetchColumn();
                    $this->repo->saveSubject([
                        'subject_code' => $subjectCode,
                        'subject_name' => $subjectName !== '' ? $subjectName : $subjectCode,
                        'units' => $units > 0 ? $units : 3.0,
                        'duration_mode' => 'unit_based',
                        'default_duration_minutes' => (int) round(($units > 0 ? $units : 3.0) * 60),
                        'session_type' => $sessionType,
                    ], $existingS ? (int) $existingS : null);
                    $subjectsSaved++;
                }

                if ($facultyId !== null && $periodId !== null && (!empty($row['required_hours']) || !empty($row['approved_hours']))) {
                    $this->repo->upsertFacultyLoad([
                        'faculty_id' => $facultyId,
                        'academic_period_id' => $periodId,
                        'required_hours' => $row['required_hours'] ?? '',
                        'maximum_hours' => $row['maximum_hours'] ?? '',
                        'approved_hours' => $row['approved_hours'] ?? '',
                    ]);
                }
            }

            $pdo->commit();
            Session::flash('success', "Import complete: {$facultyCreated} new faculty added, {$subjectsSaved} subject(s) imported/updated. You can now assign them to any day and time in Schedule Management.");
        } catch (\Throwable $e) {
            if (Database::connection()->inTransaction()) {
                Database::connection()->rollBack();
            }
            Session::flash('error', 'Import failed: ' . $e->getMessage());
        }

        header('Location: ' . View::url('/faculty'));
        exit;
    }

    public function downloadImportTemplate(): void
    {
        Auth::requireAdmin();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="faculty_subject_import_template.csv"');
        $out = fopen('php://output', 'wb');
        fputcsv($out, ['teacher_name', 'position', 'employment_status', 'subject_code', 'subject_name', 'units', 'session_type', 'required_hours', 'maximum_hours']);
        fputcsv($out, ['Prof. Ana Villanueva', 'Instructor I', 'Full-Time', 'IT-301', 'Systems Integration and Architecture', '3.0', 'lecture', '18', '24']);
        fputcsv($out, ['Prof. Mark Mendoza', 'Instructor II', 'Part-Time', 'IT-302', 'Web Systems and Technologies', '3.0', 'laboratory', '12', '15']);
        fclose($out);
        exit;
    }

    // --- Course Offerings ---
    public function courseOfferings(): void
    {
        Auth::requireAdmin();
        $periods = $this->repo->getAcademicPeriods();
        $activePeriod = $this->repo->getActiveAcademicPeriod();
        $periodId = isset($_GET['period_id']) ? (int) $_GET['period_id'] : ($activePeriod ? (int) $activePeriod['id'] : null);

        View::render('master/course_offerings', [
            'title' => 'Course Offerings',
            'periods' => $periods,
            'selectedPeriodId' => $periodId,
            'offerings' => $this->repo->getCourseOfferings($periodId),
            'subjects' => $this->repo->getSubjects(),
            'sections' => $this->repo->getSections(),
        ]);
    }

    public function saveCourseOffering(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();
        $periodId = (int) ($_POST['academic_period_id'] ?? 0);
        try {
            $this->repo->saveCourseOffering([
                'subject_id' => $_POST['subject_id'] ?? 0,
                'section_id' => $_POST['section_id'] ?? 0,
                'academic_period_id' => $periodId,
                'offering_code' => trim((string) ($_POST['offering_code'] ?? '')),
            ]);
            Session::flash('success', 'Course offering created.');
        } catch (\Throwable $e) {
            Session::flash('error', 'Could not create course offering (it may already exist for this section and period).');
        }
        header('Location: ' . View::rawUrl('/course-offerings', ['period_id' => $periodId]));
        exit;
    }

    public function deleteCourseOffering(): void
    {
        Auth::requireAdmin();
        Auth::requireCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $periodId = (int) ($_POST['academic_period_id'] ?? 0);
        try {
            $this->repo->deleteCourseOffering($id);
            Session::flash('success', 'Course offering removed.');
        } catch (\Throwable $e) {
            Session::flash('error', 'Cannot delete course offering because it already has schedules.');
        }
        header('Location: ' . View::rawUrl('/course-offerings', ['period_id' => $periodId]));
        exit;
    }
}
