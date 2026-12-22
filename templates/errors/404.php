<?php
use App\Core\View;
?>
<div class="card">
    <div class="card-body text-center py-5">
        <i class="bi bi-search text-secondary fs-1"></i>
        <h1 class="h4 mt-3">404 — Page Not Found</h1>
        <p class="text-secondary">The requested page could not be found.</p>
        <a href="<?= View::url('/') ?>" class="btn btn-primary">Return to Dashboard</a>
    </div>
</div>
