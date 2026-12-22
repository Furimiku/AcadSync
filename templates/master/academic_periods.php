<?php
use App\Core\View;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Academic Periods</h1>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Add / Edit Academic Period</div>
            <div class="card-body">
                <form method="post" action="<?= View::url('/academic-periods/save') ?>">
                    <?= View::csrfField() ?>
                    <input type="hidden" name="id" id="period_id">
                    <div class="mb-2">
                        <label class="form-label small">Academic Year Label</label>
                        <input type="text" class="form-control" name="academic_year_label" id="period_ay" placeholder="2026-2027" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Semester</label>
                        <select class="form-select" name="semester" id="period_sem" required>
                            <option value="1st Semester">1st Semester</option>
                            <option value="2nd Semester">2nd Semester</option>
                            <option value="Midyear">Midyear</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col">
                            <label class="form-label small">Start Date</label>
                            <input type="date" class="form-control" name="start_date" id="period_start" required>
                        </div>
                        <div class="col">
                            <label class="form-label small">End Date</label>
                            <input type="date" class="form-control" name="end_date" id="period_end" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Status</label>
                        <select class="form-select" name="status" id="period_status">
                            <option value="draft">Draft</option>
                            <option value="active">Active</option>
                            <option value="archived">Archived</option>
                        </select>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm">Save Period</button>
                        <button type="reset" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('period_id').value=''">Clear</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Academic Year</th>
                            <th>Semester</th>
                            <th>Date Range</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($periods as $p): ?>
                        <tr>
                            <td class="fw-semibold"><?= View::e($p['academic_year_label']) ?></td>
                            <td><?= View::e($p['semester']) ?></td>
                            <td class="small"><?= View::e($p['start_date']) ?> to <?= View::e($p['end_date']) ?></td>
                            <td>
                                <span class="badge bg-<?= $p['status'] === 'active' ? 'success' : ($p['status'] === 'draft' ? 'warning text-dark' : 'secondary') ?>">
                                    <?= View::e(ucfirst($p['status'])) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-outline-primary btn-sm"
                                        onclick='editPeriod(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
function editPeriod(p) {
    document.getElementById('period_id').value = p.id;
    document.getElementById('period_ay').value = p.academic_year_label;
    document.getElementById('period_sem').value = p.semester;
    document.getElementById('period_start').value = p.start_date;
    document.getElementById('period_end').value = p.end_date;
    document.getElementById('period_status').value = p.status;
}
</script>
