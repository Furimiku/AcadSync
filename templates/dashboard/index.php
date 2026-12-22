<?php
use App\Core\Auth;
use App\Core\View;

$isAdmin = Auth::isAdmin();
?>
<section class="card border-0 overflow-hidden mb-4" style="background:linear-gradient(120deg,#0c2d57 0%,#154c91 72%,#2f74c4 100%);">
    <div class="card-body p-4 p-lg-5 text-white">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <div class="badge text-dark mb-3 px-3 py-2" style="background:#f0b429;">AcadSync workspace</div>
                <h1 class="display-6 fw-bold mb-2">Plan smarter. Schedule faster.</h1>
                <p class="lead fs-6 text-white-50 mb-4">Manage academic schedules, resources, and reports from one clear workspace.</p>
                <?php if ($activePeriod): ?>
                    <div class="d-inline-flex align-items-center gap-2 rounded-pill px-3 py-2 bg-white bg-opacity-10 border border-white border-opacity-25">
                        <i class="bi bi-calendar3"></i>
                        <span class="small"><?= View::e($activePeriod['academic_year_label'] . ' • ' . $activePeriod['semester']) ?></span>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-lg-4 d-none d-lg-flex justify-content-end">
                <img src="<?= View::rawUrl('/src/assets/logo.png') ?>" alt="" style="width:150px;height:150px;object-fit:contain;filter:drop-shadow(0 16px 20px rgba(0,0,0,.25));">
            </div>
        </div>
    </div>
</section>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h2 class="h5 mb-0">Quick actions</h2>
</div>
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card h-100 action-card">
            <div class="card-body p-4 d-flex gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:58px;height:58px;background:#dbeafe;color:#154c91;">
                    <i class="bi bi-calendar-week fs-3"></i>
                </div>
                <div>
                    <h3 class="h5">Manage schedule</h3>
                    <p class="text-secondary small mb-3">Create timetable entries and check conflicts.</p>
                    <a href="<?= View::url('/schedules') ?>" class="btn btn-primary">Open timetable <i class="bi bi-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100 action-card">
            <div class="card-body p-4 d-flex gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:58px;height:58px;background:#fee2e2;color:#dc2626;">
                    <i class="bi bi-file-earmark-text fs-3"></i>
                </div>
                <div>
                    <h3 class="h5">View reports</h3>
                    <p class="text-secondary small mb-3">Open utilization reports and printable documents.</p>
                    <a href="<?= View::url('/documents') ?>" class="btn btn-outline-primary">Open reports <i class="bi bi-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h2 class="h5 mb-0">At a glance</h2>
</div>
<div class="row g-3">
    <div class="col-sm-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:#dbeafe;color:#154c91;"><i class="bi bi-calendar-check fs-5"></i></div>
                <div><div class="text-secondary small">Published schedules</div><div class="fs-3 fw-bold text-primary"><?= (int) ($stats['published_schedules'] ?? 0) ?></div></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:#dcfce7;color:#15803d;"><i class="bi bi-people fs-5"></i></div>
                <div><div class="text-secondary small">Faculty</div><div class="fs-3 fw-bold"><?= (int) ($stats['faculty_count'] ?? 0) ?></div></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:#cffafe;color:#0e7490;"><i class="bi bi-door-open fs-5"></i></div>
                <div><div class="text-secondary small">Rooms</div><div class="fs-3 fw-bold"><?= (int) ($stats['room_count'] ?? 0) ?></div></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:46px;height:46px;background:#fef3c7;color:#b45309;"><i class="bi bi-journal-check fs-5"></i></div>
                <div><div class="text-secondary small">Course offerings</div><div class="fs-3 fw-bold"><?= (int) ($stats['offering_count'] ?? 0) ?></div></div>
            </div>
        </div>
    </div>
</div>
