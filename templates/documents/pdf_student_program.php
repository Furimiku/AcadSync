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
        <h2>STUDENT CLASS PROGRAM</h2>
    </div>
    <table class="meta">
        <tr>
            <td><strong>Program &amp; Section:</strong> <?= View::e($section['program_name'] . ' (' . $section['section_name'] . ')') ?></td>
            <td style="text-align:right;"><strong>Academic Year / Term:</strong> <?= View::e($period['academic_year_label'] . ' — ' . $period['semester']) ?></td>
        </tr>
    </table>
    <?php $mode = 'student'; require __DIR__ . '/_pdf_grid.php'; ?>
    <table class="sig-table">
        <tr>
            <td><div>Prepared by:</div><div class="sig-line">Schedule Administrator</div></td>
            <td><div>Verified by:</div><div class="sig-line">Program Head</div></td>
            <td><div>Approved by:</div><div class="sig-line">Campus Director</div></td>
        </tr>
    </table>
</body>
</html>
