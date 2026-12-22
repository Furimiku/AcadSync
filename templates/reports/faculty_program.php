<?php
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 no-print">
    <h1 class="h3 mb-0">Faculty Program / Teaching Load</h1>
    <?php if ($period && $faculty): ?>
    <div class="d-flex gap-2">
        <a href="<?= View::rawUrl('/reports/faculty-program', ['period_id' => $selectedPeriodId, 'faculty_id' => $selectedFacultyId, 'export' => 'pdf']) ?>" class="btn btn-danger btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
        </a>
        <a href="<?= View::rawUrl('/reports/faculty-program', ['period_id' => $selectedPeriodId, 'faculty_id' => $selectedFacultyId, 'export' => 'xlsx']) ?>" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
        </a>
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Print
        </button>
    </div>
    <?php endif; ?>
</div>

<form method="get" class="card card-body py-2 mb-3 no-print">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small mb-1">Academic Period</label>
            <select name="period_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach ($periods as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= (int) $selectedPeriodId === (int) $p['id'] ? 'selected' : '' ?>>
                        <?= View::e($p['academic_year_label'] . ' — ' . $p['semester']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small mb-1">Faculty Member</label>
            <select name="faculty_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach ($facultyList as $f): ?>
                    <option value="<?= (int) $f['id'] ?>" <?= (int) $selectedFacultyId === (int) $f['id'] ? 'selected' : '' ?>>
                        <?= View::e($f['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</form>

<?php if ($period && $faculty): ?>
<div class="card mb-3">
    <div class="card-header bg-white">
        <div class="fw-bold">NEUST Peñaranda Off-Campus — Faculty Program</div>
        <div class="small text-secondary">
            Faculty: <strong><?= View::e($faculty['full_name']) ?></strong> |
            Status: <?= View::e($faculty['employment_status']) ?> |
            Specialization: <?= View::e($faculty['field_of_specialization'] ?: '—') ?> |
            <?= View::e($period['academic_year_label'] . ' • ' . $period['semester']) ?>
        </div>
    </div>
    <div class="card-body p-2">
        <?php $mode = 'faculty'; require __DIR__ . '/_timetable_grid.php'; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Teaching Assignments &amp; Units</div>
            <table class="table table-sm mb-0">
                <thead class="table-light"><tr><th>Subject</th><th>Section</th><th>Day &amp; Time</th><th>Room</th><th>Units</th></tr></thead>
                <tbody>
                    <?php foreach ($summary['schedules'] as $s): ?>
                    <tr>
                        <td class="small"><strong><?= View::e($s['subject_code']) ?></strong> — <?= View::e($s['subject_name']) ?></td>
                        <td class="small"><?= View::e($s['section_name']) ?></td>
                        <td class="small"><?= View::e($s['day_of_week'] . ' ' . substr($s['start_time'], 0, 5) . '-' . substr($s['end_time'], 0, 5)) ?></td>
                        <td class="small"><?= View::e($s['room_code'] ?: strtoupper($s['delivery_mode'])) ?></td>
                        <td class="small"><?= number_format((float) $s['units'], 1) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Workload Summary</div>
            <div class="card-body small">
                <div class="d-flex justify-content-between mb-1"><span>Total Teaching Units:</span><strong><?= number_format((float) $summary['total_units'], 2) ?></strong></div>
                <div class="d-flex justify-content-between mb-1"><span>Weekly Teaching Hours:</span><strong><?= number_format((float) $summary['teaching_hours'], 2) ?> hrs</strong></div>
                <div class="d-flex justify-content-between mb-1"><span>Other Assignments:</span><strong><?= number_format((float) $summary['other_hours'], 2) ?> hrs/units</strong></div>
                <hr class="my-2">
                <div class="d-flex justify-content-between"><span>Total Workload:</span><strong><?= number_format((float) $summary['total_workload_hours'], 2) ?></strong></div>
                <?php if ($summary['load_record']): ?>
                    <div class="text-secondary mt-2">
                        Required: <?= $summary['load_record']['required_hours'] ?? '—' ?>h |
                        Max: <?= $summary['load_record']['maximum_hours'] ?? '—' ?>h |
                        Approved: <?= $summary['load_record']['approved_hours'] ?? '—' ?>h
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="card">
            <div class="card-header bg-white fw-semibold">Other Assignments</div>
            <table class="table table-sm mb-0">
                <thead class="table-light"><tr><th>Type</th><th>Description</th><th>Hrs/Units</th></tr></thead>
                <tbody>
                    <?php if (empty($summary['other_assignments'])): ?>
                        <tr><td colspan="3" class="text-center text-secondary small py-2">None</td></tr>
                    <?php else: ?>
                        <?php foreach ($summary['other_assignments'] as $oa): ?>
                        <tr>
                            <td class="small"><?= View::e($oa['assignment_type']) ?></td>
                            <td class="small"><?= View::e($oa['description']) ?></td>
                            <td class="small"><?= $oa['units_or_hours'] ?? '—' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>
