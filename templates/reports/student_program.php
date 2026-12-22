<?php
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 no-print">
    <h1 class="h3 mb-0">Student Program</h1>
    <?php if ($period && $section): ?>
    <div class="d-flex gap-2">
        <a href="<?= View::rawUrl('/reports/student-program', ['period_id' => $selectedPeriodId, 'section_id' => $selectedSectionId, 'export' => 'pdf']) ?>" class="btn btn-danger btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
        </a>
        <a href="<?= View::rawUrl('/reports/student-program', ['period_id' => $selectedPeriodId, 'section_id' => $selectedSectionId, 'export' => 'xlsx']) ?>" class="btn btn-success btn-sm">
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
            <label class="form-label small mb-1">Program / Year / Section</label>
            <select name="section_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach ($sections as $sec): ?>
                    <option value="<?= (int) $sec['id'] ?>" <?= (int) $selectedSectionId === (int) $sec['id'] ? 'selected' : '' ?>>
                        <?= View::e($sec['program_code'] . ' Year ' . $sec['year_level'] . ' — ' . $sec['section_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</form>

<?php if ($period && $section): ?>
<div class="card">
    <div class="card-header bg-white">
        <div class="fw-bold">NEUST Peñaranda Off-Campus — Student Class Program</div>
        <div class="small text-secondary">
            Course &amp; Section: <strong><?= View::e($section['program_name'] . ' (' . $section['section_name'] . ')') ?></strong> |
            <?= View::e($period['academic_year_label'] . ' • ' . $period['semester']) ?>
        </div>
    </div>
    <div class="card-body p-2">
        <?php $mode = 'student'; require __DIR__ . '/_timetable_grid.php'; ?>
    </div>
</div>
<?php endif; ?>
