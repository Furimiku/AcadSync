<?php
use App\Core\View;
use App\Services\TimetableGridBuilder;

/** @var array{slots: array<int, string>, grid: array<string, array<string, mixed>>} $gridData */
/** @var string $mode 'room'|'student'|'faculty' */
$mode = $mode ?? 'room';
?>
<div class="table-responsive">
    <table class="table table-bordered table-sm timetable-grid mb-0 bg-white">
        <thead class="table-light text-center">
            <tr>
                <th style="width:110px;">Time</th>
                <?php foreach (TimetableGridBuilder::DAYS as $day): ?>
                    <th><?= $day ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($gridData['slots'] as $slot): ?>
            <tr>
                <td class="text-center text-secondary small fw-semibold text-nowrap">
                    <?= View::e(TimetableGridBuilder::formatSlotLabel($slot)) ?>
                </td>
                <?php foreach (TimetableGridBuilder::DAYS as $day): ?>
                    <?php $cell = $gridData['grid'][$slot][$day]; ?>
                    <?php if ($cell['type'] === 'skip') continue; ?>
                    <?php if ($cell['type'] === 'empty'): ?>
                        <td></td>
                    <?php else: ?>
                        <td rowspan="<?= (int) $cell['rowspan'] ?>" class="bg-primary bg-opacity-10 border-primary align-top p-1">
                            <?php foreach ($cell['items'] as $item): ?>
                                <div class="p-1 mb-1 rounded bg-white border border-primary-subtle">
                                    <div class="fw-bold text-primary"><?= View::e($item['subject_code']) ?></div>
                                    <div class="small"><?= View::e($item['subject_name']) ?></div>
                                    <?php if ($mode === 'room'): ?>
                                        <div class="small text-dark fw-semibold"><?= View::e($item['section_name']) ?></div>
                                        <div class="small text-secondary"><?= View::e($item['faculty_names'] ?: 'Unassigned') ?></div>
                                    <?php elseif ($mode === 'student'): ?>
                                        <div class="small text-dark fw-semibold"><?= View::e($item['room_code'] ?: strtoupper($item['delivery_mode'])) ?></div>
                                        <div class="small text-secondary"><?= View::e($item['faculty_names'] ?: 'Unassigned') ?></div>
                                    <?php else: ?>
                                        <div class="small text-dark fw-semibold"><?= View::e($item['section_name']) ?> • <?= View::e($item['room_code'] ?: strtoupper($item['delivery_mode'])) ?></div>
                                    <?php endif; ?>
                                    <div class="small text-muted">
                                        <?= View::e(ucfirst($item['session_type']) . ' (' . substr($item['start_time'], 0, 5) . '-' . substr($item['end_time'], 0, 5) . ')') ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </td>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
