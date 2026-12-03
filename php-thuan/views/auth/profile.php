<?php
$title = 'Hồ sơ cá nhân';
$pageTitle = 'Hồ sơ cá nhân';
$breadcrumbs = [
    ['label' => 'Bảng điều khiển', 'url' => url('/dashboard')],
    ['label' => 'Hồ sơ cá nhân'],
];
?>
<div class="row g-4">
    <div class="col-lg-6">
        <div class="saas-card p-4">
            <h5 class="h6 fw-bold mb-3"><i class="bi bi-person-vcard me-2 text-primary"></i>Thông tin tài khoản</h5>
            <form action="<?= e(url('/ho-so-ca-nhan')) ?>" method="POST" data-loading>
                <?= csrf_field() ?>
                <?= method_field('PUT') ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email đăng nhập</label>
                    <input type="text" class="form-control bg-light" value="<?= e($user['email']) ?>" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Vai trò hệ thống</label>
                    <div>
                        <?php foreach ($roles as $r): ?>
                            <span class="badge bg-primary me-1"><?= e($r) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="name" class="form-label small fw-semibold">Họ và tên</label>
                    <input type="text" id="name" name="name" class="form-control" value="<?= e(old('name', $user['name'])) ?>" required>
                </div>
                <div class="mb-4">
                    <label for="phone" class="form-label small fw-semibold">Số điện thoại</label>
                    <input type="text" id="phone" name="phone" class="form-control" value="<?= e(old('phone', $user['phone'] ?? '')) ?>">
                </div>
                <button type="submit" class="btn btn-primary" data-loading-text="Đang lưu...">
                    <i class="bi bi-check2 me-1"></i>Cập nhật thông tin
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="saas-card p-4">
            <h5 class="h6 fw-bold mb-3"><i class="bi bi-key me-2 text-warning"></i>Đổi mật khẩu</h5>
            <form action="<?= e(url('/ho-so-ca-nhan/doi-mat-khau')) ?>" method="POST" data-loading>
                <?= csrf_field() ?>
                <?= method_field('PUT') ?>
                <div class="mb-3">
                    <label for="current_password" class="form-label small fw-semibold">Mật khẩu hiện tại</label>
                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label small fw-semibold">Mật khẩu mới</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                    <div class="form-text">Tối thiểu 8 ký tự, gồm cả chữ và số.</div>
                </div>
                <div class="mb-4">
                    <label for="password_confirmation" class="form-label small fw-semibold">Xác nhận mật khẩu mới</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-dark" data-loading-text="Đang cập nhật...">
                    <i class="bi bi-shield-check me-1"></i>Đổi mật khẩu
                </button>
            </form>
        </div>
    </div>
</div>

