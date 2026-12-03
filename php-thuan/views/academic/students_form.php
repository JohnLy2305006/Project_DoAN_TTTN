<?php
$title = $isEdit ? 'Sửa hồ sơ học viên' : 'Tiếp nhận học viên';
$pageTitle = $isEdit ? ('Cập nhật hồ sơ: ' . $student['ho_ten']) : 'Tiếp nhận học viên mới';
$breadcrumbs = [
    ['label' => 'Học viên', 'url' => url('/dao-tao/hoc-vien')],
    ['label' => $isEdit ? 'Chỉnh sửa' : 'Tiếp nhận'],
];
$actionUrl = $isEdit ? url('/dao-tao/hoc-vien/' . $student['id']) : url('/dao-tao/hoc-vien');
$selectedGender = old('gioi_tinh', $student['gioi_tinh'] ?? '');
$selectedStatus = old('trang_thai', $student['trang_thai'] ?? 'hoat_dong');
?>
<div class="saas-card p-4" style="max-width: 820px;">
    <form method="POST" action="<?= e($actionUrl) ?>" data-loading>
        <?= csrf_field() ?>
        <?php if ($isEdit): ?>
            <?= method_field('PUT') ?>
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Mã học viên</label>
                <input type="text" name="ma_hoc_vien" value="<?= e(old('ma_hoc_vien', $student['ma_hoc_vien'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Họ và tên</label>
                <input type="text" name="ho_ten" value="<?= e(old('ho_ten', $student['ho_ten'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Ngày sinh</label>
                <input type="date" name="ngay_sinh" value="<?= e(old('ngay_sinh', $student['ngay_sinh'] ?? '')) ?>" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Giới tính</label>
                <select name="gioi_tinh" class="form-select">
                    <option value="">-- Chọn --</option>
                    <option value="nam" <?= $selectedGender === 'nam' ? 'selected' : '' ?>>Nam</option>
                    <option value="nu" <?= $selectedGender === 'nu' ? 'selected' : '' ?>>Nữ</option>
                    <option value="khac" <?= $selectedGender === 'khac' ? 'selected' : '' ?>>Khác</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Trạng thái</label>
                <select name="trang_thai" class="form-select" required>
                    <option value="hoat_dong" <?= $selectedStatus === 'hoat_dong' ? 'selected' : '' ?>>Hoạt động</option>
                    <option value="tam_ngung" <?= $selectedStatus === 'tam_ngung' ? 'selected' : '' ?>>Tạm ngưng</option>
                    <option value="da_tot_nghiep" <?= $selectedStatus === 'da_tot_nghiep' ? 'selected' : '' ?>>Đã tốt nghiệp</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Số điện thoại</label>
                <input type="text" name="so_dien_thoai" value="<?= e(old('so_dien_thoai', $student['so_dien_thoai'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Email</label>
                <input type="email" name="email" value="<?= e(old('email', $student['email'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Địa chỉ</label>
                <input type="text" name="dia_chi" value="<?= e(old('dia_chi', $student['dia_chi'] ?? '')) ?>" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Ngày tạo hồ sơ</label>
                <input type="date" name="ngay_tao_ho_so" value="<?= e(old('ngay_tao_ho_so', $student['ngay_tao_ho_so'] ?? date('Y-m-d'))) ?>" class="form-control">
            </div>

            <?php if (! $isEdit): ?>
                <div class="col-12 border-top pt-3">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="tao_tai_khoan" value="1" id="taoTaiKhoanHV" <?= old('tao_tai_khoan') ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-semibold" for="taoTaiKhoanHV">Đồng thời tạo tài khoản đăng nhập cho học viên</label>
                    </div>
                    <input type="password" name="mat_khau" class="form-control" placeholder="Mật khẩu đăng nhập (nếu bật tạo tài khoản, tối thiểu 8 ký tự)">
                </div>
            <?php endif; ?>
        </div>
        <div class="mt-4 d-flex gap-2 <?= is_modal_request() ? 'justify-content-end' : '' ?>">
            <?php if (is_modal_request()): ?>
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Đóng</button>
            <?php else: ?>
                <a href="<?= e(url('/dao-tao/hoc-vien')) ?>" class="btn btn-light border">Quay lại</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary" data-loading-text="Đang lưu..."><i class="bi bi-check2 me-1"></i>Lưu hồ sơ</button>
        </div>
    </form>
</div>

