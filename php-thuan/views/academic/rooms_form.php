<?php
$title = $isEdit ? 'Sửa phòng học' : 'Thêm phòng học';
$pageTitle = $isEdit ? 'Chỉnh sửa phòng học' : 'Thêm phòng học mới';
$breadcrumbs = [
    ['label' => 'Phòng học', 'url' => url('/dao-tao/phong-hoc')],
    ['label' => $isEdit ? 'Chỉnh sửa' : 'Thêm mới'],
];
$actionUrl = $isEdit ? url('/dao-tao/phong-hoc/' . $room['id']) : url('/dao-tao/phong-hoc');
$selectedStatus = old('trang_thai', $room['trang_thai'] ?? 'san_sang');
?>
<div class="saas-card p-4" style="max-width: 720px;">
    <form method="POST" action="<?= e($actionUrl) ?>" data-loading>
        <?= csrf_field() ?>
        <?php if ($isEdit): ?>
            <?= method_field('PUT') ?>
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Mã phòng</label>
                <input type="text" name="ma_phong" value="<?= e(old('ma_phong', $room['ma_phong'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Tên phòng</label>
                <input type="text" name="ten_phong" value="<?= e(old('ten_phong', $room['ten_phong'] ?? '')) ?>" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Vị trí</label>
                <input type="text" name="vi_tri" value="<?= e(old('vi_tri', $room['vi_tri'] ?? '')) ?>" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Sức chứa</label>
                <input type="number" name="suc_chua" value="<?= e((string) old('suc_chua', $room['suc_chua'] ?? 20)) ?>" class="form-control" min="1" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Trạng thái</label>
                <select name="trang_thai" class="form-select" required>
                    <option value="san_sang" <?= $selectedStatus === 'san_sang' ? 'selected' : '' ?>>Sẵn sàng</option>
                    <option value="bao_tri" <?= $selectedStatus === 'bao_tri' ? 'selected' : '' ?>>Bảo trì</option>
                    <option value="ngung_su_dung" <?= $selectedStatus === 'ngung_su_dung' ? 'selected' : '' ?>>Ngưng sử dụng</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Trang thiết bị</label>
                <textarea name="trang_thiet_bi" rows="3" class="form-control"><?= e(old('trang_thiet_bi', $room['trang_thiet_bi'] ?? '')) ?></textarea>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2 <?= is_modal_request() ? 'justify-content-end' : '' ?>">
            <?php if (is_modal_request()): ?>
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Đóng</button>
            <?php else: ?>
                <a href="<?= e(url('/dao-tao/phong-hoc')) ?>" class="btn btn-light border">Quay lại</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary" data-loading-text="Đang lưu..."><i class="bi bi-check2 me-1"></i>Lưu phòng học</button>
        </div>
    </form>
</div>

