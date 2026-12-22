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
        <h2>ROOM UTILIZATION</h2>
    </div>
    <table class="meta">
        <tr>
            <td><strong>Room:</strong> <?= View::e($room['room_code']) ?> <?= $room['building'] ? '(' . View::e($room['building']) . ')' : '' ?></td>
            <td style="text-align:right;"><strong>Academic Year / Term:</strong> <?= View::e($period['academic_year_label'] . ' — ' . $period['semester']) ?></td>
        </tr>
    </table>
    <?php $mode = 'room'; require __DIR__ . '/_pdf_grid.php'; ?>
    <table class="sig-table">
        <tr>
            <td><div>Prepared by:</div><div class="sig-line">Schedule Administrator</div></td>
            <td><div>Verified by:</div><div class="sig-line">Program Head / Coordinator</div></td>
            <td><div>Approved by:</div><div class="sig-line">Campus Director</div></td>
        </tr>
    </table>
</body>
</html>
