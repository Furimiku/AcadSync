<?php
use App\Core\View;
?>
<h1 class="h3 mb-3">Audit &amp; Schedule Change History</h1>
<div class="card">
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Timestamp</th>
                    <th>Schedule ID</th>
                    <th>Action</th>
                    <th>Changed By</th>
                    <th>Before</th>
                    <th>After</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="6" class="text-center text-secondary py-3">No audit entries found.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td class="small text-nowrap"><?= View::e($log['created_at']) ?></td>
                        <td>#<?= (int) $log['schedule_id'] ?></td>
                        <td><span class="badge bg-secondary text-uppercase"><?= View::e($log['action']) ?></span></td>
                        <td class="small"><?= View::e($log['user_name'] ?? 'System') ?></td>
                        <td class="small">
                            <?php if ($log['before_data']): ?>
                                <details><summary class="text-primary" style="cursor:pointer;">View JSON</summary><pre class="small mb-0"><?= View::e($log['before_data']) ?></pre></details>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td class="small">
                            <?php if ($log['after_data']): ?>
                                <details><summary class="text-primary" style="cursor:pointer;">View JSON</summary><pre class="small mb-0"><?= View::e($log['after_data']) ?></pre></details>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
