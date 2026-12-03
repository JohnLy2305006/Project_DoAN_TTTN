<?php
$isEdit = $user !== null;
$title = $isEdit ? 'Chỉnh sửa tài khoản' : 'Tạo tài khoản';
$pageTitle = $isEdit ? ('Chỉnh sửa tài khoản: ' . $user['name']) : 'Tạo tài khoản người dùng';
$breadcrumbs = [
    ['label' => 'Tài khoản', 'url' => url('/admin/nguoi-dung')],
    ['label' => $isEdit ? 'Chỉnh sửa' : 'Tạo mới'],
];
$actionUrl = $isEdit ? url('/admin/nguoi-dung/' . $user['id']) : url('/admin/nguoi-dung');
$selectedRole = old('role', $currentRole);
$selectedStatus = old('status', $user['status'] ?? 'active');
?>
<div class="saas-card p-4" style="max-width: 720px;">
    <form method="POST" action="<?= e($actionUrl) ?>" data-loading>
        <?= csrf_field() ?>
        <?php if ($isEdit): ?>
            <?= method_field('PUT') ?>
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Họ và tên</label>
                <input type="text" name="name" value="<?= e(old('name', $user['name'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Email</label>
                <input type="email" name="email" value="<?= e(old('email', $user['email'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Số điện thoại</label>
                <input type="text" name="phone" value="<?= e(old('phone', $user['phone'] ?? '')) ?>" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Vai trò</label>
                <select name="role" class="form-select" required>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= e($r['name']) ?>" <?= $selectedRole === $r['name'] ? 'selected' : '' ?>><?= e($r['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Trạng thái</label>
                <select name="status" class="form-select" required>
                    <option value="active" <?= $selectedStatus === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                    <option value="locked" <?= $selectedStatus === 'locked' ? 'selected' : '' ?>><?= $isEdit ? 'Đã khóa' : 'Khóa' ?></option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold"><?= $isEdit ? 'Mật khẩu mới (bỏ trống nếu không đổi)' : 'Mật khẩu' ?></label>
                <input type="password" name="password" class="form-control" <?= $isEdit ? '' : 'required' ?>>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold"><?= $isEdit ? 'Xác nhận mật khẩu mới' : 'Xác nhận mật khẩu' ?></label>
                <input type="password" name="password_confirmation" class="form-control" <?= $isEdit ? '' : 'required' ?>>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2 <?= is_modal_request() ? 'justify-content-end' : '' ?>">
            <?php if (is_modal_request()): ?>
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Đóng</button>
            <?php else: ?>
                <a href="<?= e(url('/admin/nguoi-dung')) ?>" class="btn btn-light border">Quay lại</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary" data-loading-text="Đang lưu...">
                <i class="bi bi-check2 me-1"></i><?= $isEdit ? 'Cập nhật' : 'Lưu tài khoản' ?>
            </button>
        </div>
    </form>
</div>

