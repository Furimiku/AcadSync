<?php
use App\Core\View;
?>
<h1 class="h3 mb-3">Rooms</h1>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Add / Edit Room</div>
            <div class="card-body">
                <form method="post" action="<?= View::url('/rooms/save') ?>">
                    <?= View::csrfField() ?>
                    <input type="hidden" name="id" id="room_id">
                    <div class="mb-2">
                        <label class="form-label small">Room Code</label>
                        <input type="text" class="form-control" name="room_code" id="room_code" placeholder="RM-101" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Building</label>
                        <input type="text" class="form-control" name="building" id="room_building" placeholder="Main Building">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col">
                            <label class="form-label small">Capacity</label>
                            <input type="number" class="form-control" name="capacity" id="room_capacity" min="1">
                        </div>
                        <div class="col">
                            <label class="form-label small">Room Type</label>
                            <select class="form-select" name="room_type" id="room_type">
                                <option value="classroom">Classroom</option>
                                <option value="laboratory">Laboratory</option>
                                <option value="lecture_hall">Lecture Hall</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" id="room_active" value="1" checked>
                        <label class="form-check-label small" for="room_active">Active</label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Save Room</button>
                    <button type="reset" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('room_id').value=''">Clear</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light"><tr><th>Room</th><th>Building</th><th>Type</th><th>Capacity</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($rooms as $r): ?>
                        <tr>
                            <td class="fw-semibold"><?= View::e($r['room_code']) ?></td>
                            <td><?= View::e($r['building'] ?? '—') ?></td>
                            <td><?= View::e(ucwords(str_replace('_', ' ', $r['room_type']))) ?></td>
                            <td><?= $r['capacity'] ? (int) $r['capacity'] : '—' ?></td>
                            <td><span class="badge bg-<?= $r['is_active'] ? 'success' : 'secondary' ?>"><?= $r['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                            <td class="text-end">
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick='editRoom(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                                <form method="post" action="<?= View::url('/rooms/delete') ?>" class="d-inline" onsubmit="return confirm('Delete this room?');">
                                    <?= View::csrfField() ?>
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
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
function editRoom(r) {
    document.getElementById('room_id').value = r.id;
    document.getElementById('room_code').value = r.room_code;
    document.getElementById('room_building').value = r.building || '';
    document.getElementById('room_capacity').value = r.capacity || '';
    document.getElementById('room_type').value = r.room_type;
    document.getElementById('room_active').checked = !!Number(r.is_active);
}
</script>
