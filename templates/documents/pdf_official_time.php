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
        <h2>FACULTY OFFICIAL TIME (TEACHING SCHEDULE)</h2>
    </div>
    <table class="meta">
        <tr>
            <td><strong>Faculty Name:</strong> <?= View::e($faculty['full_name']) ?></td>
            <td style="text-align:right;"><strong>Academic Year / Term:</strong> <?= View::e($period['academic_year_label'] . ' — ' . $period['semester']) ?></td>
        </tr>
        <tr>
            <td><strong>Position:</strong> <?= View::e($faculty['position']) ?></td>
            <td style="text-align:right;"><strong>Employment Status:</strong> <?= View::e($faculty['employment_status']) ?></td>
        </tr>
    </table>
    <table class="grid" style="margin-top:8px;">
        <thead>
            <tr>
                <th>Day</th>
                <th>AM IN</th>
                <th>AM OUT</th>
                <th>PM IN</th>
                <th>PM OUT</th>
                <th>Total Hours</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($computed['days'] as $day => $d): ?>
            <tr>
                <td style="text-align:left; font-weight:bold; padding-left:6px;"><?= View::e($day) ?></td>
                <td><?= $d['am_in'] ? View::e(date('g:i A', strtotime($d['am_in']))) : '—' ?></td>
                <td><?= $d['am_out'] ? View::e(date('g:i A', strtotime($d['am_out']))) : '—' ?></td>
                <td><?= $d['pm_in'] ? View::e(date('g:i A', strtotime($d['pm_in']))) : '—' ?></td>
                <td><?= $d['pm_out'] ? View::e(date('g:i A', strtotime($d['pm_out']))) : '—' ?></td>
                <td><strong><?= number_format((float) $d['total_hours'], 2) ?></strong></td>
            </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="5" style="text-align:right; font-weight:bold; padding-right:6px;">WEEKLY TOTAL HOURS:</td>
                <td><strong><?= number_format((float) $computed['weekly_hours'], 2) ?> hrs</strong></td>
            </tr>
        </tbody>
    </table>
    <p style="font-size:8px; color:#555; margin-top:8px;">
        Note: Generated from approved/published teaching schedules. This record reflects scheduled teaching hours and is not an attendance log.
    </p>
    <table class="sig-table">
        <tr>
            <td><div>Certified Correct:</div><div class="sig-line"><?= View::e($faculty['full_name']) ?></div></td>
            <td><div>Verified by:</div><div class="sig-line">Program Head</div></td>
            <td><div>Approved by:</div><div class="sig-line">Campus Director</div></td>
        </tr>
    </table>
</body>
</html>
