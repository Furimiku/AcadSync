<?php
use App\Core\View;
?>
<div class="card border-danger">
    <div class="card-body text-center py-5">
        <i class="bi bi-shield-lock text-danger fs-1"></i>
        <h1 class="h4 mt-3">403 — Access Denied</h1>
        <p class="text-secondary">Only authorized administrators can perform this action.</p>
        <a href="<?= View::url('/') ?>" class="btn btn-primary">Return to Dashboard</a>
    </div>
</div>
