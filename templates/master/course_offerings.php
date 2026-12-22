<?php
use App\Core\View;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Course Offerings</h1>
    <form method="get" class="d-flex align-items-center gap-2">
        <label class="small text-secondary mb-0">Period:</label>
        <select name="period_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <?php foreach ($periods as $p): ?>
                <option value="<?= (int) $p['id'] ?>" <?= (int) $selectedPeriodId === (int) $p['id'] ? 'selected' : '' ?>>
                    <?= View::e($p['academic_year_label'] . ' — ' . $p['semester']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Create Course Offering</div>
            <div class="card-body">
                <form method="post" action="<?= View::url('/course-offerings/save') ?>">
                    <?= View::csrfField() ?>
                    <input type="hidden" name="academic_period_id" value="<?= (int) $selectedPeriodId ?>">
                    <div class="mb-2">
                        <label class="form-label small">Subject</label>
                        <select name="subject_id" class="form-select form-select-sm" required>
                            <?php foreach ($subjects as $sub): ?>
                                <option value="<?= (int) $sub['id'] ?>"><?= View::e($sub['subject_code'] . ' — ' . $sub['subject_name'] . ' (' . $sub['units'] . 'u)') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Section</label>
                        <select name="section_id" class="form-select form-select-sm" required>
                            <?php foreach ($sections as $sec): ?>
                                <option value="<?= (int) $sec['id'] ?>"><?= View::e($sec['section_name'] . ' (' . $sec['program_code'] . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Offering Code (optional)</label>
                        <input type="text" name="offering_code" class="form-control form-control-sm" placeholder="IT101-1A">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Add Offering</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light"><tr><th>Code</th><th>Subject</th><th>Units</th><th>Section</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($offerings as $o): ?>
                        <tr>
                            <td class="small"><?= View::e($o['offering_code'] ?: '—') ?></td>
                            <td><strong><?= View::e($o['subject_code']) ?></strong> — <?= View::e($o['subject_name']) ?></td>
                            <td><?= number_format((float) $o['units'], 1) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= View::e($o['section_name']) ?></span></td>
                            <td class="text-end">
                                <form method="post" action="<?= View::url('/course-offerings/delete') ?>" class="d-inline" onsubmit="return confirm('Delete this course offering?')">
                                    <?= View::csrfField() ?>
                                    <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                                    <input type="hidden" name="academic_period_id" value="<?= (int) $selectedPeriodId ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
