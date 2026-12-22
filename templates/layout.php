<?php
use App\Core\Auth;
use App\Core\Session;
use App\Core\View;

$user = Auth::user();
$isAdmin = Auth::isAdmin();
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$flashSuccess = Session::flash('success');
$flashError = Session::flash('error');
$setupScripts = ['academic_periods.php', 'programs.php', 'rooms.php', 'subjects.php', 'faculty.php', 'course_offerings.php'];
$setupMenuOpen = in_array($currentScript, $setupScripts, true);
$pageTitle = ($title ?? 'Dashboard') . ' — AcadSync';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= View::e($pageTitle) ?></title>
    <link rel="icon" type="image/png" href="<?= View::rawUrl('/src/assets/logo.png') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --neust-navy: #0c2d57;
            --neust-blue: #154c91;
            --neust-gold: #f0b429;
            --app-bg: #f3f6fb;
        }
        body {
            background:
                radial-gradient(circle at 100% 0%, rgba(21,76,145,.09), transparent 28rem),
                var(--app-bg);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            color: #1e293b;
        }
        .navbar-neust {
            background: linear-gradient(105deg, var(--neust-navy), var(--neust-blue));
            border-bottom: 3px solid var(--neust-gold);
            box-shadow: 0 8px 24px rgba(12,45,87,.18);
            min-height: 68px;
        }
        .app-logo {
            width: 46px;
            height: 46px;
            object-fit: contain;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,.18));
        }
        .navbar-brand {
            letter-spacing: .01em;
            font-size: 1.18rem;
        }
        .app-sidebar {
            background: rgba(255,255,255,.96) !important;
            box-shadow: 8px 0 24px rgba(15,23,42,.05);
        }
        .sidebar-nav {
            gap: .25rem;
        }
        .sidebar-nav .nav-link {
            color: #334155;
            border-radius: .65rem;
            padding: .68rem .78rem;
            font-weight: 600;
            font-size: .9rem;
            transition: background-color .16s ease, color .16s ease, transform .16s ease;
        }
        .sidebar-nav .nav-link:hover,
        .sidebar-nav .nav-link.active {
            background: #eaf2ff;
            color: var(--neust-blue);
            transform: translateX(2px);
        }
        .sidebar-nav .setup-links {
            padding: .15rem 0 .15rem .75rem;
            border-left: 2px solid #dbeafe;
            margin-left: .78rem;
        }
        .sidebar-nav .setup-links .nav-link {
            padding: .42rem .55rem;
            font-size: .84rem;
        }
        .card {
            border: 1px solid rgba(226,232,240,.9);
            border-radius: 1rem;
            box-shadow: 0 10px 30px rgba(15,23,42,.07);
        }
        .btn {
            border-radius: .65rem;
        }
        .btn-primary {
            box-shadow: 0 5px 14px rgba(21,76,145,.22);
        }
        .app-main {
            max-width: 1480px;
        }
        .action-card,
        .stat-card {
            transition: transform .18s ease, box-shadow .18s ease;
        }
        .action-card:hover,
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 36px rgba(15,23,42,.12);
        }
        .form-control,
        .form-select {
            border-radius: .65rem;
            border-color: #cbd5e1;
        }
        .form-control:focus,
        .form-select:focus {
            border-color: #6ea8fe;
            box-shadow: 0 0 0 .25rem rgba(13,110,253,.12);
        }
        .timetable-grid th, .timetable-grid td {
            font-size: 0.82rem;
            vertical-align: middle;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .container-fluid { padding: 0 !important; }
        }
    </style>
    <?= $extraHead ?? '' ?>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-neust no-print">
    <div class="container-fluid px-3">
        <a class="navbar-brand fw-semibold d-flex align-items-center gap-2" href="<?= View::url('/') ?>">
            <img class="app-logo" src="<?= View::rawUrl('/src/assets/logo.png') ?>" alt="AcadSync logo">
            <span>AcadSync</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="topNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                <?php if ($user): ?>
                    <li class="nav-item">
                        <span class="navbar-text text-light small me-2">
                            <i class="bi bi-person-circle me-1"></i>
                            <?= View::e($user['name']) ?>
                            <span class="badge bg-warning text-dark ms-1 text-uppercase"><?= View::e($user['role']) ?></span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <form method="post" action="<?= View::url('/logout') ?>" class="d-inline">
                            <?= View::csrfField() ?>
                            <button type="submit" class="btn btn-outline-light btn-sm">
                                <i class="bi bi-box-arrow-right"></i> Logout
                            </button>
                        </form>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="btn btn-warning btn-sm fw-semibold" href="<?= View::url('/login') ?>">Sign In</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <?php if ($user): ?>
        <aside class="col-lg-2 col-md-3 app-sidebar border-end min-vh-100 py-3 px-3 no-print">
            <nav class="nav flex-column sidebar-nav">
                <a class="nav-link <?= $currentScript === 'index.php' ? 'active' : '' ?>" href="<?= View::url('/') ?>">
                    <i class="bi bi-speedometer2 me-2"></i>Dashboard
                </a>
                <a class="nav-link <?= $currentScript === 'schedules.php' ? 'active' : '' ?>" href="<?= View::url('/schedules') ?>">
                    <i class="bi bi-calendar-week me-2"></i>Manage Schedule
                </a>
                <a class="nav-link <?= $currentScript === 'documents.php' ? 'active' : '' ?>" href="<?= View::url('/documents') ?>">
                    <i class="bi bi-file-earmark-text me-2"></i>Reports & Documents
                </a>

                <?php if ($isAdmin): ?>
                <a class="nav-link" data-bs-toggle="collapse" href="#setupMenu" role="button" aria-expanded="<?= $setupMenuOpen ? 'true' : 'false' ?>" aria-controls="setupMenu">
                    <i class="bi bi-gear me-2"></i>System Setup
                </a>
                <div class="collapse <?= $setupMenuOpen ? 'show' : '' ?> setup-links" id="setupMenu">
                    <a class="nav-link <?= $currentScript === 'academic_periods.php' ? 'active' : '' ?>" href="<?= View::url('/academic-periods') ?>">Academic Periods</a>
                    <a class="nav-link <?= $currentScript === 'programs.php' ? 'active' : '' ?>" href="<?= View::url('/programs') ?>">Programs &amp; Sections</a>
                    <a class="nav-link <?= $currentScript === 'rooms.php' ? 'active' : '' ?>" href="<?= View::url('/rooms') ?>">Rooms</a>
                    <a class="nav-link <?= $currentScript === 'subjects.php' ? 'active' : '' ?>" href="<?= View::url('/subjects') ?>">Subjects</a>
                    <a class="nav-link <?= $currentScript === 'faculty.php' ? 'active' : '' ?>" href="<?= View::url('/faculty') ?>">Faculty &amp; Workload</a>
                    <a class="nav-link <?= $currentScript === 'course_offerings.php' ? 'active' : '' ?>" href="<?= View::url('/course-offerings') ?>">Course Offerings</a>
                </div>
                <a class="nav-link <?= $currentScript === 'audit_logs.php' ? 'active' : '' ?>" href="<?= View::url('/audit-logs') ?>">
                    <i class="bi bi-clock-history me-2"></i>Change History
                </a>
                <?php endif; ?>
            </nav>
        </aside>
        <?php endif; ?>

        <main class="<?= $user ? 'col-lg-10 col-md-9' : 'col-12' ?> app-main py-4 px-4">
            <?php if ($flashSuccess): ?>
                <div class="alert alert-success alert-dismissible fade show no-print" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i><?= View::e($flashSuccess) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($flashError): ?>
                <div class="alert alert-danger alert-dismissible fade show no-print" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= View::e($flashError) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?= $content ?>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.alert-dismissible').forEach(function(alert) {
    window.setTimeout(function() {
        if (!alert.isConnected) {
            return;
        }
        bootstrap.Alert.getOrCreateInstance(alert).close();
    }, 5000);
});
</script>
<?= $extraScripts ?? '' ?>
</body>
</html>
