<?php
use App\Core\Auth;
use App\Core\View;

$isAdmin = Auth::isAdmin();
$periodStart = $selectedPeriod['start_date'] ?? date('Y-m-d');
$periodEnd = $selectedPeriod['end_date'] ?? date('Y-m-d');

$extraHead = '<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css" rel="stylesheet">';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h1 class="h3 mb-0">Schedule Management</h1>
        <p class="text-secondary small mb-0">Monday–Saturday timetable (30-minute visual grid). Overlaps for faculty, rooms, and sections are blocked.</p>
    </div>
    <?php if ($isAdmin): ?>
        <button type="button" class="btn btn-primary btn-sm" onclick="openNewSchedule()">
            <i class="bi bi-plus-lg me-1"></i> New Schedule
        </button>
    <?php endif; ?>
</div>

<?php if (!empty($conflicts)): ?>
<div class="alert alert-danger">
    <div class="fw-bold mb-1"><i class="bi bi-shield-exclamation me-1"></i> Schedule Blocked Due to Conflict(s)</div>
    <ul class="mb-0 small">
        <?php foreach ($conflicts as $c): ?>
            <li>
                <span class="badge bg-dark text-uppercase me-1"><?= View::e($c['conflict_type']) ?></span>
                <?= View::e($c['message']) ?>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<!-- Filter Bar -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Academic Period</label>
                <select name="period_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php foreach ($periods as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= (int) $selectedPeriodId === (int) $p['id'] ? 'selected' : '' ?>>
                            <?= View::e($p['academic_year_label'] . ' — ' . $p['semester']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Room</label>
                <select name="room_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Rooms</option>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= (int) $r['id'] ?>" <?= (int) ($filters['room_id'] ?? 0) === (int) $r['id'] ? 'selected' : '' ?>>
                            <?= View::e($r['room_code']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Faculty</label>
                <select name="faculty_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Faculty</option>
                    <?php foreach ($facultyList as $f): ?>
                        <option value="<?= (int) $f['id'] ?>" <?= (int) ($filters['faculty_id'] ?? 0) === (int) $f['id'] ? 'selected' : '' ?>>
                            <?= View::e($f['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Section</label>
                <select name="section_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Sections</option>
                    <?php foreach ($sections as $sec): ?>
                        <option value="<?= (int) $sec['id'] ?>" <?= (int) ($filters['section_id'] ?? 0) === (int) $sec['id'] ? 'selected' : '' ?>>
                            <?= View::e($sec['section_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <a href="<?= View::rawUrl('/schedules', ['period_id' => $selectedPeriodId]) ?>" class="btn btn-outline-secondary btn-sm w-100">Reset Filters</a>
            </div>
        </form>
    </div>
</div>

<!-- FullCalendar Weekly Timetable -->
<div id="dragAlert" class="alert d-none" role="alert"></div>
<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Weekly Timetable View (Monday–Saturday, 7:00 AM – 10:00 PM — Drag &amp; Drop or Resize to Move)</span>
        <div class="small">
            <span class="badge" style="background:#154c91">Published Lecture</span>
            <span class="badge" style="background:#0d9488">Published Lab</span>
            <span class="badge" style="background:#d97706">Draft</span>
        </div>
    </div>
    <div class="card-body">
        <div id="calendar"></div>
    </div>
</div>

<!-- Tabular Schedule List -->
<div class="card">
    <div class="card-header bg-white fw-semibold">Schedule Records (<?= count($schedules) ?>)</div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Day</th>
                    <th>Time</th>
                    <th>Subject</th>
                    <th>Section</th>
                    <th>Room</th>
                    <th>Faculty</th>
                    <th>Type / Mode</th>
                    <th>Status</th>
                    <?php if ($isAdmin): ?><th class="text-end">Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($schedules)): ?>
                    <tr><td colspan="10" class="text-center text-secondary py-3">No schedules found for the current filters.</td></tr>
                <?php else: ?>
                    <?php foreach ($schedules as $s): ?>
                    <tr>
                        <td>#<?= (int) $s['id'] ?></td>
                        <td class="fw-semibold"><?= View::e($s['day_of_week']) ?></td>
                        <td class="small"><?= View::e(substr($s['start_time'], 0, 5) . ' - ' . substr($s['end_time'], 0, 5)) ?></td>
                        <td><strong><?= View::e($s['subject_code']) ?></strong> <span class="small text-secondary"><?= View::e($s['subject_name']) ?></span></td>
                        <td><span class="badge bg-light text-dark border"><?= View::e($s['section_name']) ?></span></td>
                        <td class="small"><?= View::e($s['room_code'] ?: '—') ?></td>
                        <td class="small"><?= View::e($s['faculty_names'] ?: '—') ?></td>
                        <td class="small"><?= View::e(ucfirst($s['session_type']) . ' / ' . ucfirst($s['delivery_mode'])) ?></td>
                        <td>
                            <span class="badge bg-<?= $s['status'] === 'published' ? 'success' : ($s['status'] === 'draft' ? 'warning text-dark' : 'secondary') ?>">
                                <?= View::e(ucfirst($s['status'])) ?>
                            </span>
                        </td>
                        <?php if ($isAdmin): ?>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-outline-primary btn-sm"
                                    onclick='editSchedule(<?= json_encode($s, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                            <?php if ($s['status'] !== 'published'): ?>
                            <form method="post" action="<?= View::url('/schedules/status') ?>" class="d-inline">
                                <?= View::csrfField() ?>
                                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                <input type="hidden" name="period_id" value="<?= (int) $selectedPeriodId ?>">
                                <input type="hidden" name="status" value="published">
                                <button type="submit" class="btn btn-outline-success btn-sm">Publish</button>
                            </form>
                            <?php endif; ?>
                            <?php if ($s['status'] !== 'cancelled'): ?>
                            <form method="post" action="<?= View::url('/schedules/status') ?>" class="d-inline">
                                <?= View::csrfField() ?>
                                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                <input type="hidden" name="period_id" value="<?= (int) $selectedPeriodId ?>">
                                <input type="hidden" name="status" value="cancelled">
                                <button type="submit" class="btn btn-outline-secondary btn-sm">Cancel</button>
                            </form>
                            <?php endif; ?>
                            <form method="post" action="<?= View::url('/schedules/delete') ?>" class="d-inline" onsubmit="return confirm('Delete schedule #<?= (int) $s['id'] ?>?')">
                                <?= View::csrfField() ?>
                                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                <input type="hidden" name="period_id" value="<?= (int) $selectedPeriodId ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($isAdmin): ?>
<!-- Create/Edit Schedule Modal -->
<div class="modal fade" id="scheduleModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" action="<?= View::url('/schedules/save') ?>">
                <?= View::csrfField() ?>
                <input type="hidden" name="id" id="sched_id">
                <input type="hidden" name="period_id" value="<?= (int) $selectedPeriodId ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="schedModalTitle">New Schedule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-2">
                        <div class="col-md-8">
                            <label class="form-label small">Course Offering (Subject &amp; Section)</label>
                            <select name="course_offering_id" id="sched_offering" class="form-select form-select-sm" required>
                                <?php foreach ($offerings as $o): ?>
                                    <option value="<?= (int) $o['id'] ?>"
                                            data-units="<?= (float) $o['units'] ?>"
                                            data-mode="<?= View::e($o['duration_mode']) ?>"
                                            data-mins="<?= (int) ($o['default_duration_minutes'] ?? 180) ?>"
                                            data-type="<?= View::e($o['default_session_type']) ?>">
                                        <?= View::e($o['subject_code'] . ' — ' . $o['subject_name'] . ' | ' . $o['section_name'] . ' (' . $o['units'] . 'u)') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Room (optional if online)</label>
                            <select name="room_id" id="sched_room" class="form-select form-select-sm">
                                <option value="">— No Physical Room —</option>
                                <?php foreach ($rooms as $r): ?>
                                    <option value="<?= (int) $r['id'] ?>"><?= View::e($r['room_code'] . ' (' . $r['room_type'] . ')') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-md-4">
                            <label class="form-label small">Day of Week</label>
                            <select name="day_of_week" id="sched_day" class="form-select form-select-sm" required>
                                <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $d): ?>
                                    <option value="<?= $d ?>"><?= $d ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Start Time</label>
                            <input type="time" name="start_time" id="sched_start" class="form-control form-control-sm" value="08:00" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small d-flex justify-content-between">
                                <span>End Time</span>
                                <a href="#" class="text-decoration-none" onclick="autoFillEndTime(event)">Auto from units</a>
                            </label>
                            <input type="time" name="end_time" id="sched_end" class="form-control form-control-sm" value="11:00" required>
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-md-3">
                            <label class="form-label small">Start Date</label>
                            <input type="date" name="start_date" id="sched_sdate" class="form-control form-control-sm" value="<?= View::e($periodStart) ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">End Date</label>
                            <input type="date" name="end_date" id="sched_edate" class="form-control form-control-sm" value="<?= View::e($periodEnd) ?>" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Session Type</label>
                            <select name="session_type" id="sched_type" class="form-select form-select-sm">
                                <option value="lecture">Lecture</option>
                                <option value="laboratory">Laboratory</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Delivery Mode</label>
                            <select name="delivery_mode" id="sched_delivery" class="form-select form-select-sm">
                                <option value="onsite">Onsite</option>
                                <option value="hybrid">Hybrid</option>
                                <option value="online">Online</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Status</label>
                            <select name="status" id="sched_status" class="form-select form-select-sm">
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small">Assigned Faculty (select one or more)</label>
                        <div class="border rounded p-2 bg-light" style="max-height:140px; overflow-y:auto;">
                            <div class="row g-1">
                                <?php foreach ($facultyList as $f): ?>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input sched-faculty-cb" type="checkbox" name="faculty_ids[]"
                                               value="<?= (int) $f['id'] ?>" id="fac_cb_<?= (int) $f['id'] ?>">
                                        <label class="form-check-label small" for="fac_cb_<?= (int) $f['id'] ?>">
                                            <?= View::e($f['full_name']) ?>
                                        </label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small">Notes (optional)</label>
                        <input type="text" name="notes" id="sched_notes" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary btn-sm">Save Schedule</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$eventsUrl = View::rawUrl('/schedules/events', array_filter([
    'period_id' => $selectedPeriodId,
    'room_id' => $filters['room_id'] ?? null,
    'faculty_id' => $filters['faculty_id'] ?? null,
    'section_id' => $filters['section_id'] ?? null,
]));
$moveUrl = View::url('/schedules/move');
$csrfToken = \App\Core\Session::csrfToken();
$isAdminJs = $isAdmin ? 'true' : 'false';
$extraScripts = <<<HTML
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
const isAdminUser = {$isAdminJs};
const moveUrl = '{$moveUrl}';
const csrfToken = '{$csrfToken}';
let schedModal = null;

function showDragAlert(ok, message) {
    const el = document.getElementById('dragAlert');
    el.className = 'alert ' + (ok ? 'alert-success' : 'alert-danger');
    el.textContent = message;
    el.classList.remove('d-none');
}

async function handleEventMove(info) {
    const days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
    const s = info.event.extendedProps.schedule;
    const body = new URLSearchParams({
        _csrf: csrfToken,
        id: s.id,
        day_of_week: days[info.event.start.getDay()],
        start_time: info.event.start.toTimeString().slice(0, 5),
        end_time: info.event.end.toTimeString().slice(0, 5)
    });
    try {
        const resp = await fetch(moveUrl, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: body
        });
        const data = await resp.json();
        if (!resp.ok || !data.ok) {
            info.revert();
            const msg = (data.errors && data.errors.length) ? data.errors.join(' ') : 'Could not move schedule due to conflict.';
            showDragAlert(false, msg);
            return;
        }
        s.day_of_week = days[info.event.start.getDay()];
        s.start_time = info.event.start.toTimeString().slice(0, 8);
        s.end_time = info.event.end.toTimeString().slice(0, 8);
        showDragAlert(true, 'Schedule #' + s.id + ' moved to ' + s.day_of_week + ' ' + s.start_time.slice(0,5) + '–' + s.end_time.slice(0,5) + '.');
    } catch (err) {
        info.revert();
        showDragAlert(false, 'Network error while moving schedule.');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const modalEl = document.getElementById('scheduleModal');
    if (modalEl) {
        schedModal = new bootstrap.Modal(modalEl);
    }
    const calendarEl = document.getElementById('calendar');
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'timeGridWeek',
        headerToolbar: false,
        dayHeaderFormat: { weekday: 'long' },
        hiddenDays: [0],
        allDaySlot: false,
        slotMinTime: '07:00:00',
        slotMaxTime: '22:30:00',
        slotDuration: '00:30:00',
        height: 'auto',
        selectable: isAdminUser,
        editable: isAdminUser,
        eventDurationEditable: isAdminUser,
        events: '{$eventsUrl}',
        select: function(info) {
            if (!isAdminUser) return;
            const days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
            openNewSchedule();
            document.getElementById('sched_day').value = days[info.start.getDay()];
            document.getElementById('sched_start').value = info.start.toTimeString().slice(0,5);
            document.getElementById('sched_end').value = info.end.toTimeString().slice(0,5);
        },
        eventClick: function(info) {
            if (!isAdminUser) return;
            const s = info.event.extendedProps.schedule;
            if (s) editSchedule(s);
        },
        eventDrop: handleEventMove,
        eventResize: handleEventMove
    });
    calendar.render();
});

function openNewSchedule() {
    document.getElementById('schedModalTitle').textContent = 'New Schedule';
    document.getElementById('sched_id').value = '';
    document.getElementById('sched_notes').value = '';
    document.querySelectorAll('.sched-faculty-cb').forEach(cb => cb.checked = false);
    if (schedModal) schedModal.show();
}

function editSchedule(s) {
    document.getElementById('schedModalTitle').textContent = 'Edit Schedule #' + s.id;
    document.getElementById('sched_id').value = s.id;
    document.getElementById('sched_offering').value = s.course_offering_id;
    document.getElementById('sched_room').value = s.room_id || '';
    document.getElementById('sched_day').value = s.day_of_week;
    document.getElementById('sched_start').value = s.start_time.slice(0,5);
    document.getElementById('sched_end').value = s.end_time.slice(0,5);
    document.getElementById('sched_sdate').value = s.start_date;
    document.getElementById('sched_edate').value = s.end_date;
    document.getElementById('sched_type').value = s.session_type;
    document.getElementById('sched_delivery').value = s.delivery_mode;
    document.getElementById('sched_status').value = s.status;
    document.getElementById('sched_notes').value = s.notes || '';
    const fids = (s.faculty_ids || '').split(',').filter(Boolean);
    document.querySelectorAll('.sched-faculty-cb').forEach(cb => {
        cb.checked = fids.includes(cb.value);
    });
    if (schedModal) schedModal.show();
}

function autoFillEndTime(e) {
    e.preventDefault();
    const sel = document.getElementById('sched_offering');
    const opt = sel.options[sel.selectedIndex];
    const mins = Number(opt.getAttribute('data-mins') || 180);
    const startVal = document.getElementById('sched_start').value;
    if (!startVal) return;
    const [h, m] = startVal.split(':').map(Number);
    const total = h * 60 + m + mins;
    const eh = String(Math.floor(total / 60) % 24).padStart(2, '0');
    const em = String(total % 60).padStart(2, '0');
    document.getElementById('sched_end').value = eh + ':' + em;
}
</script>
HTML;
?>
