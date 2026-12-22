<?php
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 no-print">
    <h1 class="h3 mb-0">Room Utilization</h1>
    <?php if ($period && $room): ?>
    <div class="d-flex gap-2">
        <a href="<?= View::rawUrl('/reports/room-utilization', ['period_id' => $selectedPeriodId, 'room_id' => $selectedRoomId, 'export' => 'pdf']) ?>" class="btn btn-danger btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
        </a>
        <a href="<?= View::rawUrl('/reports/room-utilization', ['period_id' => $selectedPeriodId, 'room_id' => $selectedRoomId, 'export' => 'xlsx']) ?>" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
        </a>
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Print
        </button>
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
            <label class="form-label small mb-1">Room</label>
            <select name="room_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach ($rooms as $r): ?>
                    <option value="<?= (int) $r['id'] ?>" <?= (int) $selectedRoomId === (int) $r['id'] ? 'selected' : '' ?>>
                        <?= View::e($r['room_code'] . ($r['building'] ? ' (' . $r['building'] . ')' : '')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</form>

<?php if ($period && $room): ?>
<div class="card">
    <div class="card-header bg-white">
        <div class="fw-bold">NEUST Peñaranda Off-Campus — Room Utilization</div>
        <div class="small text-secondary">
            Room: <strong><?= View::e($room['room_code']) ?></strong>
            <?= $room['building'] ? ' (' . View::e($room['building']) . ')' : '' ?> |
            <?= View::e($period['academic_year_label'] . ' • ' . $period['semester']) ?>
        </div>
    </div>
    <div class="card-body p-2">
        <?php $mode = 'room'; require __DIR__ . '/_timetable_grid.php'; ?>
    </div>
</div>
<?php endif; ?>
