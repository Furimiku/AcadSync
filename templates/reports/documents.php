<?php
use App\Core\View;
?>
<h1 class="h3 mb-3">Document Center</h1>
<p class="text-secondary small">All four institutional documents are generated directly from the centralized schedule dataset.</p>

<div class="row g-3 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold"><i class="bi bi-building text-primary me-1"></i> Room Utilization</h2>
                <p class="small text-secondary">Monday–Saturday 30-min occupancy grid per room with signatures.</p>
                <a href="<?= View::url('/reports/room-utilization') ?>" class="btn btn-outline-primary btn-sm">Open Generator</a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold"><i class="bi bi-stopwatch text-success me-1"></i> Official Time</h2>
                <p class="small text-secondary">Daily AM/PM IN &amp; OUT and weekly teaching hours per faculty.</p>
                <a href="<?= View::url('/reports/official-time') ?>" class="btn btn-outline-primary btn-sm">Open Generator</a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold"><i class="bi bi-mortarboard text-info me-1"></i> Student Program</h2>
                <p class="small text-secondary">Class timetable by academic period, program, year, and section.</p>
                <a href="<?= View::url('/reports/student-program') ?>" class="btn btn-outline-primary btn-sm">Open Generator</a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold"><i class="bi bi-person-workspace text-warning me-1"></i> Faculty Program</h2>
                <p class="small text-secondary">Faculty teaching load, timetable, units, and other assignments.</p>
                <a href="<?= View::url('/reports/faculty-program') ?>" class="btn btn-outline-primary btn-sm">Open Generator</a>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">Recent Document Exports</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead class="table-light"><tr><th>Generated At</th><th>Document Type</th><th>Period</th><th>File</th><th>By</th></tr></thead>
            <tbody>
                <?php if (empty($recentDocuments)): ?>
                    <tr><td colspan="5" class="text-center text-secondary py-3">No exports generated yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentDocuments as $doc): ?>
                    <tr>
                        <td class="small"><?= View::e($doc['generated_at']) ?></td>
                        <td class="small"><span class="badge bg-secondary"><?= View::e($doc['document_type']) ?></span></td>
                        <td class="small"><?= View::e($doc['academic_year_label'] . ' ' . $doc['semester']) ?></td>
                        <td class="small"><?= View::e($doc['file_path']) ?></td>
                        <td class="small"><?= View::e($doc['user_name'] ?? 'System') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
