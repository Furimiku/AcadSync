<?php
use App\Core\View;
?>
<h1 class="h3 mb-3">Subjects</h1>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Add / Edit Subject</div>
            <div class="card-body">
                <form method="post" action="<?= View::url('/subjects/save') ?>">
                    <?= View::csrfField() ?>
                    <input type="hidden" name="id" id="sub_id">
                    <div class="mb-2">
                        <label class="form-label small">Subject / Course Code</label>
                        <input type="text" class="form-control" name="subject_code" id="sub_code" placeholder="IT-101" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Subject Name</label>
                        <input type="text" class="form-control" name="subject_name" id="sub_name" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col">
                            <label class="form-label small">Units</label>
                            <input type="number" step="0.5" min="0.5" class="form-control" name="units" id="sub_units" value="3.0" required>
                        </div>
                        <div class="col">
                            <label class="form-label small">Default Session Type</label>
                            <select class="form-select" name="session_type" id="sub_type">
                                <option value="lecture">Lecture</option>
                                <option value="laboratory">Laboratory</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col">
                            <label class="form-label small">Duration Mode</label>
                            <select class="form-select" name="duration_mode" id="sub_mode">
                                <option value="unit_based">Unit-Based</option>
                                <option value="fixed">Fixed Minutes</option>
                            </select>
                        </div>
                        <div class="col">
                            <label class="form-label small">Default Minutes</label>
                            <input type="number" step="30" min="30" class="form-control" name="default_duration_minutes" id="sub_mins" value="180">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Save Subject</button>
                    <button type="reset" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('sub_id').value=''">Clear</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light"><tr><th>Code</th><th>Subject Name</th><th>Units</th><th>Duration</th><th>Type</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($subjects as $s): ?>
                        <tr>
                            <td class="fw-semibold"><?= View::e($s['subject_code']) ?></td>
                            <td><?= View::e($s['subject_name']) ?></td>
                            <td><?= number_format((float) $s['units'], 1) ?></td>
                            <td class="small"><?= View::e($s['duration_mode']) ?> (<?= (int) ($s['default_duration_minutes'] ?? 0) ?>m)</td>
                            <td><span class="badge bg-light text-dark border"><?= View::e(ucfirst($s['session_type'])) ?></span></td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick='editSubject(<?= json_encode($s, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                                <form method="post" action="<?= View::url('/subjects/delete') ?>" class="d-inline" onsubmit="return confirm('Delete this subject?');">
                                    <?= View::csrfField() ?>
                                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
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
<script>
function editSubject(s) {
    document.getElementById('sub_id').value = s.id;
    document.getElementById('sub_code').value = s.subject_code;
    document.getElementById('sub_name').value = s.subject_name;
    document.getElementById('sub_units').value = s.units;
    document.getElementById('sub_type').value = s.session_type;
    document.getElementById('sub_mode').value = s.duration_mode;
    document.getElementById('sub_mins').value = s.default_duration_minutes || '';
}
</script>
