<?php
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0">Faculty &amp; Workload Management</h1>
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

<!-- Bulk Import Card -->
<div class="card border-primary mb-4">
    <div class="card-header bg-primary bg-opacity-10 d-flex justify-content-between align-items-center">
        <span class="fw-semibold text-primary"><i class="bi bi-file-earmark-spreadsheet me-1"></i> Bulk Import Teachers, Subjects, Course Codes &amp; Units (CSV / Excel)</span>
        <a href="<?= View::url('/faculty/import-template') ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-download me-1"></i> Download Sample CSV
        </a>
    </div>
    <div class="card-body">
        <form method="post" action="<?= View::url('/faculty/import') ?>" enctype="multipart/form-data" class="row g-2 align-items-end">
            <?= View::csrfField() ?>
            <input type="hidden" name="academic_period_id" value="<?= (int) $selectedPeriodId ?>">
            <div class="col-md-7">
                <label class="form-label small mb-1">Upload CSV or XLSX file (columns: <code>teacher_name, subject_code, subject_name, units</code>, optional: <code>position, employment_status, session_type, required_hours, maximum_hours</code>)</label>
                <input type="file" name="import_file" class="form-control form-control-sm" accept=".csv,.xlsx,.xls" required>
            </div>
            <div class="col-md-5">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-upload me-1"></i> Import Teachers &amp; Subjects
                </button>
                <span class="small text-secondary ms-2">Then assign any day &amp; time in Schedules.</span>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Add / Edit Faculty</div>
            <div class="card-body">
                <form method="post" action="<?= View::url('/faculty/save') ?>">
                    <?= View::csrfField() ?>
                    <input type="hidden" name="id" id="fac_id">
                    <div class="mb-2">
                        <label class="form-label small">Employee Number</label>
                        <input type="text" class="form-control form-control-sm" name="employee_number" id="fac_emp">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Full Name</label>
                        <input type="text" class="form-control form-control-sm" name="full_name" id="fac_name" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col">
                            <label class="form-label small">Position</label>
                            <input type="text" class="form-control form-control-sm" name="position" id="fac_pos" value="Instructor I">
                        </div>
                        <div class="col">
                            <label class="form-label small">Employment Status</label>
                            <select class="form-select form-select-sm" name="employment_status" id="fac_status">
                                <option value="Full-Time">Full-Time</option>
                                <option value="Part-Time">Part-Time</option>
                                <option value="COS">COS</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Field of Specialization</label>
                        <input type="text" class="form-control form-control-sm" name="field_of_specialization" id="fac_spec">
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" id="fac_active" value="1" checked>
                        <label class="form-check-label small" for="fac_active">Active</label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Save Faculty</button>
                    <button type="reset" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('fac_id').value=''">Clear</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Faculty Directory</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light"><tr><th>Name</th><th>Position</th><th>Status</th><th>Specialization</th><th>Active</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($faculty as $f): ?>
                        <tr>
                            <td class="fw-semibold"><?= View::e($f['full_name']) ?></td>
                            <td class="small"><?= View::e($f['position']) ?></td>
                            <td class="small"><?= View::e($f['employment_status']) ?></td>
                            <td class="small"><?= View::e($f['field_of_specialization']) ?></td>
                            <td><span class="badge bg-<?= $f['is_active'] ? 'success' : 'secondary' ?>"><?= $f['is_active'] ? 'Yes' : 'No' ?></span></td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick='editFaculty(<?= json_encode($f, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                                <form method="post" action="<?= View::url('/faculty/delete') ?>" class="d-inline" onsubmit="return confirm('Remove faculty <?= View::e($f['full_name']) ?>?')">
                                    <?= View::csrfField() ?>
                                    <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Remove</button>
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

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Faculty Workload Limits (Selected Period)</div>
            <div class="card-body">
                <form method="post" action="<?= View::url('/faculty/load-save') ?>" class="row g-2 mb-3 align-items-end">
                    <?= View::csrfField() ?>
                    <input type="hidden" name="academic_period_id" value="<?= (int) $selectedPeriodId ?>">
                    <div class="col-12">
                        <label class="form-label small mb-1">Faculty</label>
                        <select name="faculty_id" class="form-select form-select-sm" required>
                            <?php foreach ($faculty as $f): ?>
                                <option value="<?= (int) $f['id'] ?>"><?= View::e($f['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small mb-1">Required</label>
                        <input type="number" step="0.5" name="required_hours" class="form-control form-control-sm" placeholder="Hours">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small mb-1">Maximum</label>
                        <input type="number" step="0.5" name="maximum_hours" class="form-control form-control-sm" placeholder="Hours">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small mb-1">Approved</label>
                        <input type="number" step="0.5" name="approved_hours" class="form-control form-control-sm" placeholder="Hours">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary btn-sm px-4">Save</button>
                    </div>
                </form>
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>Faculty</th><th>Required</th><th>Max</th><th>Approved</th></tr></thead>
                    <tbody>
                        <?php foreach ($loads as $l): ?>
                        <tr>
                            <td class="small fw-semibold"><?= View::e($l['full_name']) ?></td>
                            <td class="small"><?= $l['required_hours'] ?? '—' ?></td>
                            <td class="small"><?= $l['maximum_hours'] ?? '—' ?></td>
                            <td class="small"><?= $l['approved_hours'] ?? '—' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Other Assignments (Research, Extension, Consultation, etc.)</div>
            <div class="card-body">
                <form method="post" action="<?= View::url('/faculty/other-assignment-save') ?>" class="row g-2 mb-3 align-items-end">
                    <?= View::csrfField() ?>
                    <input type="hidden" name="academic_period_id" value="<?= (int) $selectedPeriodId ?>">
                    <div class="col-12">
                        <label class="form-label small mb-1">Faculty</label>
                        <select name="faculty_id" class="form-select form-select-sm" required>
                            <?php foreach ($faculty as $f): ?>
                                <option value="<?= (int) $f['id'] ?>"><?= View::e($f['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small mb-1">Assignment type</label>
                        <select name="assignment_type" class="form-select form-select-sm">
                            <option value="research">Research</option>
                            <option value="extension">Extension</option>
                            <option value="consultation">Consultation</option>
                            <option value="accreditation">Accreditation</option>
                            <option value="supervision_monitoring">Supervision</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small mb-1">Hrs / Units</label>
                        <input type="number" step="0.5" name="units_or_hours" class="form-control form-control-sm" placeholder="Enter amount">
                    </div>
                    <div class="col-12">
                        <label class="form-label small mb-1">Description</label>
                        <input type="text" name="description" class="form-control form-control-sm" placeholder="Enter details" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary btn-sm">Add Assignment</button>
                    </div>
                </form>
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>Faculty</th><th>Type</th><th>Description</th><th>Hrs/Units</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($otherAssignments as $oa): ?>
                        <tr>
                            <td class="small fw-semibold"><?= View::e($oa['full_name']) ?></td>
                            <td class="small"><span class="badge bg-light text-dark border"><?= View::e($oa['assignment_type']) ?></span></td>
                            <td class="small"><?= View::e($oa['description']) ?></td>
                            <td class="small"><?= $oa['units_or_hours'] ?? '—' ?></td>
                            <td class="text-end">
                                <form method="post" action="<?= View::url('/faculty/other-assignment-delete') ?>" class="d-inline">
                                    <?= View::csrfField() ?>
                                    <input type="hidden" name="id" value="<?= (int) $oa['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">×</button>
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
<script>
function editFaculty(f) {
    document.getElementById('fac_id').value = f.id;
    document.getElementById('fac_emp').value = f.employee_number || '';
    document.getElementById('fac_name').value = f.full_name;
    document.getElementById('fac_pos').value = f.position;
    document.getElementById('fac_status').value = f.employment_status;
    document.getElementById('fac_spec').value = f.field_of_specialization || '';
    document.getElementById('fac_active').checked = !!Number(f.is_active);
}
</script>
