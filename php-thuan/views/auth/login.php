<?php
$title = 'Đăng nhập hệ thống';
$errors = flash_errors();
?>
<div class="card border-0 shadow-lg rounded-4 overflow-hidden">
    <div class="card-body p-4 p-md-5 bg-white">
        <h2 class="h5 fw-bold text-dark mb-1">Đăng nhập</h2>
        <p class="text-muted small mb-4">Nhập tài khoản được cấp để truy cập hệ thống quản lý.</p>

        <?php if (! empty($errors)): ?>
            <div class="alert alert-danger py-2 px-3 small mb-3">
                <?= e($errors[0]) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= e(url('/dang-nhap')) ?>" data-loading>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="email" class="form-label small fw-semibold">Địa chỉ email</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                    <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" class="form-control" placeholder="ten@newlife.local" required autofocus>
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label small fw-semibold">Mật khẩu</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                    <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                    <label class="form-check-label small text-secondary" for="remember">Ghi nhớ đăng nhập</label>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" data-loading-text="Đang xác thực...">
                <i class="bi bi-box-arrow-in-right me-1"></i>Đăng nhập
            </button>
        </form>
    </div>
</div>

