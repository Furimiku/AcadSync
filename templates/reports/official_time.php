<?php
use App\Core\Auth;
use App\Core\View;

$isAdmin = Auth::isAdmin();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 no-print">
    <h1 class="h3 mb-0">Official Time Records</h1>
    <?php if ($period && $faculty): ?>
    <div class="d-flex gap-2">
        <a href="<?= View::rawUrl('/reports/official-time', ['period_id' => $selectedPeriodId, 'faculty_id' => $selectedFacultyId, 'export' => 'pdf']) ?>" class="btn btn-danger btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
        </a>
        <a href="<?= View::rawUrl('/reports/official-time', ['period_id' => $selectedPeriodId, 'faculty_id' => $selectedFacultyId, 'export' => 'xlsx']) ?>" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
        </a>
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
<div class="alert alert-info small no-print">
    <i class="bi bi-info-circle me-1"></i>
    Official Time values are derived from <strong>published</strong> teaching schedules. They represent scheduled teaching time, not physical attendance logs.
</div>

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <div>
            <div class="fw-bold"><?= View::e($faculty['full_name']) ?> — <?= View::e($faculty['position']) ?></div>
            <div class="small text-secondary"><?= View::e($period['academic_year_label'] . ' • ' . $period['semester']) ?></div>
        </div>
        <div>
            <?php $recStatus = $computed['record']['status'] ?? 'not_saved'; ?>
            <span class="badge bg-<?= $recStatus === 'approved' ? 'success' : ($recStatus === 'reviewed' ? 'info' : 'secondary') ?>">
                Record Status: <?= View::e(strtoupper($recStatus)) ?>
            </span>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-0 text-center">
            <thead class="table-light">
                <tr>
                    <th>Day</th>
                    <th>AM IN</th>
                    <th>AM OUT</th>
                    <th>PM IN</th>
                    <th>PM OUT</th>
                    <th>Daily Total Hours</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($computed['days'] as $day => $d): ?>
                <tr>
                    <td class="fw-semibold text-start ps-3"><?= View::e($day) ?></td>
                    <td><?= $d['am_in'] ? View::e(date('g:i A', strtotime($d['am_in']))) : '—' ?></td>
                    <td><?= $d['am_out'] ? View::e(date('g:i A', strtotime($d['am_out']))) : '—' ?></td>
                    <td><?= $d['pm_in'] ? View::e(date('g:i A', strtotime($d['pm_in']))) : '—' ?></td>
                    <td><?= $d['pm_out'] ? View::e(date('g:i A', strtotime($d['pm_out']))) : '—' ?></td>
                    <td class="fw-semibold"><?= number_format((float) $d['total_hours'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="table-light fw-bold">
                    <td colspan="5" class="text-end pe-3">WEEKLY TOTAL TEACHING HOURS:</td>
                    <td><?= number_format((float) $computed['weekly_hours'], 2) ?> hrs</td>
                </tr>
            </tbody>
        </table>
    </div>
    <?php if ($isAdmin): ?>
    <div class="card-footer bg-white d-flex justify-content-end gap-2 no-print">
        <form method="post" action="<?= View::url('/reports/official-time/generate') ?>" class="d-flex gap-2 align-items-center">
            <?= View::csrfField() ?>
            <input type="hidden" name="faculty_id" value="<?= (int) $selectedFacultyId ?>">
            <input type="hidden" name="academic_period_id" value="<?= (int) $selectedPeriodId ?>">
            <select name="status" class="form-select form-select-sm" style="width:auto;">
                <option value="draft">Save as Draft</option>
                <option value="reviewed">Mark Reviewed</option>
                <option value="approved">Mark Approved</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Save Official Time Record</button>
        </form>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>
