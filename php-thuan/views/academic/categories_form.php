<?php
$title = $isEdit ? 'Sửa loại khóa học' : 'Thêm loại khóa học';
$pageTitle = $isEdit ? 'Chỉnh sửa loại khóa học' : 'Thêm loại khóa học mới';
$breadcrumbs = [
    ['label' => 'Loại khóa học', 'url' => url('/dao-tao/loai-khoa-hoc')],
    ['label' => $isEdit ? 'Chỉnh sửa' : 'Thêm mới'],
];
$actionUrl = $isEdit ? url('/dao-tao/loai-khoa-hoc/' . $category['id']) : url('/dao-tao/loai-khoa-hoc');
$selectedGroup = old('nhom_chinh', $category['nhom_chinh'] ?? 'tin_hoc_co_ban');
$selectedStatus = old('trang_thai', $category['trang_thai'] ?? 'hoat_dong');
?>
<div class="saas-card p-4" style="max-width: 700px;">
    <form method="POST" action="<?= e($actionUrl) ?>" data-loading>
        <?= csrf_field() ?>
        <?php if ($isEdit): ?>
            <?= method_field('PUT') ?>
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Mã loại</label>
                <input type="text" name="ma_loai" value="<?= e(old('ma_loai', $category['ma_loai'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Tên loại khóa học</label>
                <input type="text" name="ten_loai" value="<?= e(old('ten_loai', $category['ten_loai'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Nhóm chính</label>
                <select name="nhom_chinh" class="form-select" required>
                    <option value="tin_hoc_co_ban" <?= $selectedGroup === 'tin_hoc_co_ban' ? 'selected' : '' ?>>Tin học cơ bản</option>
                    <option value="tin_hoc_nang_cao" <?= $selectedGroup === 'tin_hoc_nang_cao' ? 'selected' : '' ?>>Tin học nâng cao</option>
                    <option value="khac" <?= $selectedGroup === 'khac' ? 'selected' : '' ?>>Khác</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Thứ tự hiển thị</label>
                <input type="number" name="thu_tu" value="<?= e((string) old('thu_tu', $category['thu_tu'] ?? 1)) ?>" class="form-control" min="0">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Trạng thái</label>
                <select name="trang_thai" class="form-select" required>
                    <option value="hoat_dong" <?= $selectedStatus === 'hoat_dong' ? 'selected' : '' ?>>Hoạt động</option>
                    <option value="ngung_hoat_dong" <?= $selectedStatus === 'ngung_hoat_dong' ? 'selected' : '' ?>>Ngưng hoạt động</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Mô tả</label>
                <textarea name="mo_ta" rows="3" class="form-control"><?= e(old('mo_ta', $category['mo_ta'] ?? '')) ?></textarea>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2 <?= is_modal_request() ? 'justify-content-end' : '' ?>">
            <?php if (is_modal_request()): ?>
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Đóng</button>
            <?php else: ?>
                <a href="<?= e(url('/dao-tao/loai-khoa-hoc')) ?>" class="btn btn-light border">Quay lại</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary" data-loading-text="Đang lưu..."><i class="bi bi-check2 me-1"></i>Lưu thông tin</button>
        </div>
    </form>
</div>

