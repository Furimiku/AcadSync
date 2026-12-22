<?php
use App\Core\View;
use App\Services\TimetableGridBuilder;
?>
<table class="grid">
    <thead>
        <tr>
            <th style="width:72px;">Time</th>
            <?php foreach (TimetableGridBuilder::DAYS as $day): ?>
                <th><?= $day ?></th>
            <?php endforeach; ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($gridData['slots'] as $slot): ?>
        <tr>
            <td><?= View::e(TimetableGridBuilder::formatSlotLabel($slot)) ?></td>
            <?php foreach (TimetableGridBuilder::DAYS as $day): ?>
                <?php $cell = $gridData['grid'][$slot][$day]; ?>
                <?php if ($cell['type'] === 'skip') continue; ?>
                <?php if ($cell['type'] === 'empty'): ?>
                    <td></td>
                <?php else: ?>
                    <td rowspan="<?= (int) $cell['rowspan'] ?>" class="occupied">
                        <?php foreach ($cell['items'] as $item): ?>
                            <div>
                                <strong><?= View::e($item['subject_code']) ?></strong><br>
                                <?= View::e($item['subject_name']) ?><br>
                                <?php if ($mode === 'room'): ?>
                                    <?= View::e($item['section_name']) ?><br>
                                    <?= View::e($item['faculty_names'] ?: '') ?>
                                <?php elseif ($mode === 'student'): ?>
                                    <?= View::e($item['room_code'] ?: strtoupper($item['delivery_mode'])) ?><br>
                                    <?= View::e($item['faculty_names'] ?: '') ?>
                                <?php else: ?>
                                    <?= View::e($item['section_name'] . ' | ' . ($item['room_code'] ?: strtoupper($item['delivery_mode']))) ?>
                                <?php endif; ?>
                                <br><em><?= View::e(ucfirst($item['session_type'])) ?></em>
                            </div>
                        <?php endforeach; ?>
                    </td>
                <?php endif; ?>
            <?php endforeach; ?>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
