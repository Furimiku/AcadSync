<?php
use App\Core\View;
?>
<h1 class="h3 mb-3">Programs &amp; Sections</h1>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Add / Edit Program</div>
            <div class="card-body">
                <form method="post" action="<?= View::url('/programs/save') ?>">
                    <?= View::csrfField() ?>
                    <input type="hidden" name="id" id="prog_id">
                    <div class="row g-2 mb-2">
                        <div class="col-4">
                            <label class="form-label small">Code</label>
                            <input type="text" class="form-control" name="code" id="prog_code" placeholder="BSIT" required>
                        </div>
                        <div class="col-8">
                            <label class="form-label small">Program Name</label>
                            <input type="text" class="form-control" name="name" id="prog_name" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Save Program</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white fw-semibold">Add / Edit Section</div>
            <div class="card-body">
                <form method="post" action="<?= View::url('/sections/save') ?>">
                    <?= View::csrfField() ?>
                    <input type="hidden" name="id" id="sec_id">
                    <div class="mb-2">
                        <label class="form-label small">Program</label>
                        <select class="form-select" name="program_id" id="sec_program" required>
                            <?php foreach ($programs as $pr): ?>
                                <option value="<?= (int) $pr['id'] ?>"><?= View::e($pr['code'] . ' — ' . $pr['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="form-label small">Year Level</label>
                            <select class="form-select" name="year_level" id="sec_year">
                                <?php foreach ([1,2,3,4,5] as $y): ?>
                                    <option value="<?= $y ?>"><?= $y ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-8">
                            <label class="form-label small">Section Name</label>
                            <input type="text" class="form-control" name="section_name" id="sec_name" placeholder="BSIT-1A" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Save Section</button>
                    <button type="reset" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('sec_id').value=''">Clear</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Programs</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light"><tr><th>Code</th><th>Name</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($programs as $pr): ?>
                        <tr>
                            <td class="fw-semibold"><?= View::e($pr['code']) ?></td>
                            <td><?= View::e($pr['name']) ?></td>
                            <td class="text-end">
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick='editProgram(<?= json_encode($pr, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white fw-semibold">Sections</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light"><tr><th>Program</th><th>Year</th><th>Section</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($sections as $s): ?>
                        <tr>
                            <td><?= View::e($s['program_code']) ?></td>
                            <td>Year <?= (int) $s['year_level'] ?></td>
                            <td class="fw-semibold"><?= View::e($s['section_name']) ?></td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick='editSection(<?= json_encode($s, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                                <form method="post" action="<?= View::url('/sections/delete') ?>" class="d-inline" onsubmit="return confirm('Remove section <?= View::e($s['section_name']) ?>?')">
                                    <?= View::csrfField() ?>
                                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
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
<script>
function editProgram(p) {
    document.getElementById('prog_id').value = p.id;
    document.getElementById('prog_code').value = p.code;
    document.getElementById('prog_name').value = p.name;
}
function editSection(s) {
    document.getElementById('sec_id').value = s.id;
    document.getElementById('sec_program').value = s.program_id;
    document.getElementById('sec_year').value = s.year_level;
    document.getElementById('sec_name').value = s.section_name;
}
</script>
