<?php
use App\Core\View;
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<?php require __DIR__ . '/_pdf_styles.php'; ?>
</head>
<body>
    <div class="header">
        <h1>Nueva Ecija University of Science and Technology</h1>
        <p>AcadSync • NEUST Peñaranda Off-Campus</p>
        <h2>FACULTY PROGRAM / TEACHING LOAD</h2>
    </div>
    <table class="meta">
        <tr>
            <td><strong>Faculty:</strong> <?= View::e($faculty['full_name']) ?> (<?= View::e($faculty['position']) ?>)</td>
            <td><strong>Status:</strong> <?= View::e($faculty['employment_status']) ?></td>
            <td style="text-align:right;"><strong>Term:</strong> <?= View::e($period['academic_year_label'] . ' — ' . $period['semester']) ?></td>
        </tr>
        <tr>
            <td colspan="3"><strong>Specialization:</strong> <?= View::e($faculty['field_of_specialization'] ?: '—') ?> | <strong>Teaching Units:</strong> <?= number_format((float) $summary['total_units'], 2) ?> | <strong>Teaching Hours:</strong> <?= number_format((float) $summary['teaching_hours'], 2) ?> hrs | <strong>Other Assignments:</strong> <?= number_format((float) $summary['other_hours'], 2) ?> hrs</td>
        </tr>
    </table>
    <?php $mode = 'faculty'; require __DIR__ . '/_pdf_grid.php'; ?>
    <?php if (!empty($summary['other_assignments'])): ?>
    <p style="margin-top:8px; margin-bottom:2px;"><strong>Other Assignments:</strong></p>
    <table class="grid">
        <thead><tr><th>Type</th><th>Description</th><th>Units / Hours</th></tr></thead>
        <tbody>
            <?php foreach ($summary['other_assignments'] as $oa): ?>
            <tr>
                <td><?= View::e(ucfirst($oa['assignment_type'])) ?></td>
                <td style="text-align:left;"><?= View::e($oa['description']) ?></td>
                <td><?= View::e($oa['units_or_hours'] ?? '—') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    <table class="sig-table">
        <tr>
            <td><div>Conforme:</div><div class="sig-line"><?= View::e($faculty['full_name']) ?></div></td>
            <td><div>Verified by:</div><div class="sig-line">Program Head</div></td>
            <td><div>Approved by:</div><div class="sig-line">Campus Director</div></td>
        </tr>
    </table>
</body>
</html>
