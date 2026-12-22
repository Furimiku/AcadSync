<?php
use App\Core\View;
?>
<div class="row justify-content-center align-items-center" style="min-height:75vh;">
    <div class="col-xl-8 col-lg-9">
        <div class="card border-0 overflow-hidden">
            <div class="row g-0">
                <div class="col-md-5 d-none d-md-flex align-items-center justify-content-center p-4 text-white" style="background:linear-gradient(145deg,#0c2d57,#154c91);">
                    <div class="text-center">
                        <img src="<?= View::rawUrl('/src/assets/logo.png') ?>" alt="AcadSync logo" class="mb-3" style="width:170px;height:170px;object-fit:contain;filter:drop-shadow(0 16px 18px rgba(0,0,0,.25));">
                        <h2 class="h3 fw-bold">AcadSync</h2>
                        <p class="small text-white-50 mb-0">Academic scheduling made clear.</p>
                    </div>
                </div>
                <div class="col-md-7">
                    <div class="card-body p-4 p-lg-5">
                        <div class="d-md-none text-center mb-4">
                            <img src="<?= View::rawUrl('/src/assets/logo.png') ?>" alt="AcadSync logo" style="width:86px;height:86px;object-fit:contain;">
                            <h1 class="h4 mt-2 mb-0">AcadSync</h1>
                        </div>
                        <h1 class="h3 fw-bold mb-1">Welcome back</h1>
                        <p class="text-secondary mb-4">Sign in to manage schedules and reports.</p>
                        <form method="post" action="<?= View::url('/login') ?>">
                            <?= View::csrfField() ?>
                            <div class="mb-3">
                                <label for="email" class="form-label fw-semibold">Email address</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" id="email" name="email" required autofocus placeholder="name@neust.edu.ph">
                                </div>
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label fw-semibold">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                Sign in <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        </form>
                        <div class="small text-secondary text-center mt-4">NEUST Peñaranda Off-Campus • Administrator access</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
