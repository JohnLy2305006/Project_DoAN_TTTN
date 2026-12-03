<?php
$title = $isEdit ? 'Sửa giảng viên' : 'Thêm giảng viên';
$pageTitle = $isEdit ? ('Cập nhật giảng viên: ' . $teacher['ho_ten']) : 'Thêm giảng viên mới';
$breadcrumbs = [
    ['label' => 'Giảng viên', 'url' => url('/dao-tao/giang-vien')],
    ['label' => $isEdit ? 'Chỉnh sửa' : 'Thêm mới'],
];
$actionUrl = $isEdit ? url('/dao-tao/giang-vien/' . $teacher['id']) : url('/dao-tao/giang-vien');
$selectedStatus = old('trang_thai', $teacher['trang_thai'] ?? 'dang_cong_tac');
?>
<div class="saas-card p-4" style="max-width: 820px;">
    <form method="POST" action="<?= e($actionUrl) ?>" data-loading>
        <?= csrf_field() ?>
        <?php if ($isEdit): ?>
            <?= method_field('PUT') ?>
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Mã giảng viên</label>
                <input type="text" name="ma_giang_vien" value="<?= e(old('ma_giang_vien', $teacher['ma_giang_vien'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Họ và tên</label>
                <input type="text" name="ho_ten" value="<?= e(old('ho_ten', $teacher['ho_ten'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Email</label>
                <input type="email" name="email" value="<?= e(old('email', $teacher['email'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Số điện thoại</label>
                <input type="text" name="so_dien_thoai" value="<?= e(old('so_dien_thoai', $teacher['so_dien_thoai'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Chuyên môn</label>
                <input type="text" name="chuyen_mon" value="<?= e(old('chuyen_mon', $teacher['chuyen_mon'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Trình độ</label>
                <input type="text" name="trinh_do" value="<?= e(old('trinh_do', $teacher['trinh_do'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Ngày sinh</label>
                <input type="date" name="ngay_sinh" value="<?= e(old('ngay_sinh', $teacher['ngay_sinh'] ?? '')) ?>" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Ngày vào làm</label>
                <input type="date" name="ngay_vao_lam" value="<?= e(old('ngay_vao_lam', $teacher['ngay_vao_lam'] ?? date('Y-m-d'))) ?>" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Trạng thái</label>
                <select name="trang_thai" class="form-select" required>
                    <option value="dang_cong_tac" <?= $selectedStatus === 'dang_cong_tac' ? 'selected' : '' ?>>Đang công tác</option>
                    <option value="tam_nghi" <?= $selectedStatus === 'tam_nghi' ? 'selected' : '' ?>>Tạm nghỉ</option>
                    <option value="nghi_viec" <?= $selectedStatus === 'nghi_viec' ? 'selected' : '' ?>>Nghỉ việc</option>
                </select>
            </div>

            <?php if (! $isEdit): ?>
                <div class="col-12 border-top pt-3">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="tao_tai_khoan" value="1" id="taoTaiKhoanGV" <?= old('tao_tai_khoan') ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-semibold" for="taoTaiKhoanGV">Tạo tài khoản đăng nhập cho giảng viên</label>
                    </div>
                    <input type="password" name="mat_khau" class="form-control" placeholder="Mật khẩu đăng nhập (tối thiểu 8 ký tự)">
                </div>
            <?php endif; ?>
        </div>
        <div class="mt-4 d-flex gap-2 <?= is_modal_request() ? 'justify-content-end' : '' ?>">
            <?php if (is_modal_request()): ?>
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Đóng</button>
            <?php else: ?>
                <a href="<?= e(url('/dao-tao/giang-vien')) ?>" class="btn btn-light border">Quay lại</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary" data-loading-text="Đang lưu..."><i class="bi bi-check2 me-1"></i>Lưu giảng viên</button>
        </div>
    </form>
</div>

